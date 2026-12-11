<?php

namespace App\Http\Controllers\Rsv;

use App\Http\Controllers\Controller;
use App\Models\Rsv\Review;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class ReviewController extends Controller
{
    /**
     * Resuelve el id de rsv_tipo_receptor para una reseña de CLIENTE.
     * Busca primero un tipo "Cliente/Huésped"; si no hay, toma el primero del catálogo.
     */
    private function resolverTipoReceptorCliente(): ?int
    {
        try {
            if (!class_exists(\App\Models\Rsv\TipoReceptor::class)) {
                return null;
            }

            $col = \Illuminate\Support\Facades\Schema::hasColumn('rsv_tipo_receptor', 'name')
                ? 'name' : 'nombre';

            $tipo = \App\Models\Rsv\TipoReceptor::query()
                ->where(function ($w) use ($col) {
                    $w->where($col, 'like', '%cliente%')
                      ->orWhere($col, 'like', '%huesped%')
                      ->orWhere($col, 'like', '%huésped%');
                })
                ->orderBy('id')
                ->first();

            if (!$tipo) {
                $tipo = \App\Models\Rsv\TipoReceptor::query()->orderBy('id')->first();
            }

            return $tipo?->id;
        } catch (\Throwable $e) {
            Log::warning('resolverTipoReceptorCliente: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Display a listing of the resource.
     * Soporte Dual (Web/JSON) con filtros y paginación.
     * FIX: filtros con las columnas REALES (id_user_autor · puntuacion).
     */
    public function index(Request $request): View|JsonResponse|RedirectResponse
    {
        try {
            $query = Review::query();

            if ($request->has('id_rsv_reservas')) {
                $query->where('id_rsv_reservas', $request->id_rsv_reservas);
            }

            if ($request->has('id_user')) {
                // Columna real: id_user_autor
                $query->where('id_user_autor', $request->id_user);
            }

            if ($request->has('calificacion')) {
                // Columna real: puntuacion
                $query->where('puntuacion', $request->calificacion);
            }

            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where('comentario', 'like', "%{$search}%");
            }

            $perPage = $request->get('per_page', 15);
            $reviews = $query->orderBy('created_at', 'desc')->paginate($perPage);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Listado de reseñas obtenido exitosamente.',
                    'data' => $reviews,
                ], 200);
            }

            return view('rsv.reviews.index', compact('reviews'));

        } catch (Throwable $e) {
            Log::error('Error en ReviewController@index: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ocurrió un error al obtener el listado de reseñas.',
                    'error' => config('app.debug') ? $e->getMessage() : null,
                ], 500);
            }

            return back()->with('error', 'Ocurrió un error al obtener el listado de reseñas.');
        }
    }

    public function create(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Método no implementado para API REST.',
        ], 405);
    }

    /**
     * Store a newly created resource in storage.
     * FIX 1364: incluye id_rsv_tipo_receptor (columna NOT NULL sin default),
     * resuelto automáticamente como el tipo "Cliente" del catálogo.
     */
    public function store(Request $request): JsonResponse
    {
        // Una sola encuesta por reserva: todos los aspectos (Review::ASPECTOS) en «aspectos[Clave]»
        // con 1-5 estrellas o vacío (sin estrellas no cuenta en promedios ni conteos) y UN comentario.
        // Compatibilidad: un envío antiguo de un solo aspecto (calificacion/puntuacion + tipo_evaluacion)
        // se convierte a ese formato.
        if (!$request->has('aspectos')) {
            $una = $request->input('calificacion', $request->input('puntuacion'));
            $request->merge(['aspectos' => [($request->input('tipo_evaluacion') ?: 'General') => $una]]);
        }
        // Claves sin distinguir mayúsculas («general» → «General»)
        $normal = [];
        foreach ((array) $request->input('aspectos', []) as $k => $v) {
            $clave = collect(array_keys(Review::ASPECTOS))->first(fn ($a) => strcasecmp($a, (string) $k) === 0) ?? $k;
            $normal[$clave] = $v;
        }
        $request->merge(['aspectos' => $normal]);
        $aspectosIn = array_filter((array) $request->input('aspectos', []), fn ($v) => $v !== null && $v !== '');
        $estrellas  = array_map('intval', $aspectosIn);
        $minimo     = $estrellas ? min($estrellas) : null;

        $validatedData = $request->validate([
            'id_rsv_reservas' => 'required|exists:rsv_reservas,id',
            'id_user'         => 'required|integer',
            'aspectos'        => ['array', function ($attr, $valor, $fail) {
                $desconocidos = array_diff(array_keys((array) $valor), array_keys(Review::ASPECTOS));
                if ($desconocidos) {
                    $fail('Aspecto no válido: ' . implode(', ', $desconocidos) . '.');
                }
            }],
            'aspectos.*'      => 'nullable|integer|min:1|max:5',
            // Comentario obligatorio si no hay ninguna estrella o si algún aspecto tiene menos de 4.
            'comentario'      => [
                \Illuminate\Validation\Rule::requiredIf($minimo === null || $minimo < 4),
                'nullable', 'string', 'max:2000',
            ],
            'id_rsv_tipo_receptor' => 'nullable|integer|exists:rsv_tipo_receptor,id',
        ], [
            'comentario.required' => $minimo === null
                ? 'Escribe un comentario o califica con estrellas.'
                : 'Algún aspecto tiene menos de 4 estrellas: cuéntanos qué pasó en el comentario.',
        ], [
            'aspectos.*' => 'estrellas',
            'comentario' => 'comentario',
        ]);

        // Solo el titular califica su reserva, y el autor es siempre el usuario autenticado
        if (!\App\Services\Rsv\RsvAcceso::esTitular((int) $validatedData['id_rsv_reservas'])) {
            return \App\Services\Rsv\RsvAcceso::denegado('Solo puedes calificar tus propias reservas.');
        }
        $validatedData['id_user'] = \Illuminate\Support\Facades\Auth::id();

        // Las reservas canceladas, anuladas o rechazadas no se califican
        $estadoRes = mb_strtolower((string) optional(optional(\App\Models\Rsv\Reserva::with('status')
            ->find($validatedData['id_rsv_reservas']))->status)->name);
        if (str_contains($estadoRes, 'cancela') || str_contains($estadoRes, 'anula') || str_contains($estadoRes, 'rechaz')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'id_rsv_reservas' => 'Las reservas canceladas no se pueden calificar.',
            ]);
        }

        // Una sola calificación por reserva
        $yaCalificada = Review::where('id_rsv_reservas', $validatedData['id_rsv_reservas'])
            ->where('id_user_autor', $validatedData['id_user'])->exists();
        if ($yaCalificada) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'id_rsv_reservas' => 'Ya calificaste esta reserva.',
            ]);
        }

        DB::beginTransaction();

        try {
            // ── Tipo de receptor (obligatorio en la tabla): el elegido, o el automático ──
            $idTipoReceptor = $validatedData['id_rsv_tipo_receptor'] ?? $this->resolverTipoReceptorCliente();

            if (!$idTipoReceptor) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede registrar la reseña: el catálogo rsv_tipo_receptor está vacío. Configure al menos un tipo (ej. "Cliente").',
                ], 422);
            }

            // Fila «General» siempre (lleva el comentario); los demás aspectos solo si tienen estrellas
            $creadas = [];
            foreach (array_keys(Review::ASPECTOS) as $clave) {
                $valor = isset($estrellas[$clave]) ? $estrellas[$clave] : null;
                $esGeneral = $clave === 'General';
                if (!$esGeneral && $valor === null) {
                    continue;
                }
                $creadas[] = Review::create([
                    'id_rsv_reservas'      => $validatedData['id_rsv_reservas'],
                    'id_user_autor'        => $validatedData['id_user'],
                    'id_rsv_tipo_receptor' => $idTipoReceptor,   // ← FIX 1364
                    'puntuacion'           => $valor,            // NULL = sin estrellas
                    'comentario'           => $esGeneral ? ($validatedData['comentario'] ?? null) : null,
                    'tipo_evaluacion'      => $clave,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Calificación guardada.',
                'data'    => $creadas,
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error en ReviewController@store: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al registrar la reseña.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $review = Review::find($id);

            if (!$review) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reseña solicitada no existe.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Reseña obtenida exitosamente.',
                'data'    => $review,
            ], 200);

        } catch (Throwable $e) {
            Log::error('Error en ReviewController@show: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener la reseña.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function edit(string $id): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Método no implementado para API REST.',
        ], 405);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        DB::beginTransaction();

        try {
            $review = Review::find($id);

            if (!$review) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reseña solicitada no existe.',
                ], 404);
            }

            $validatedData = $request->validate([
                'calificacion' => 'sometimes|required|integer|min:1|max:5',
                'comentario'   => 'nullable|string',
            ]);

            // Mapeo a columnas reales (la vista/controlador usan calificacion)
            $datos = [];
            if (array_key_exists('calificacion', $validatedData)) { $datos['puntuacion'] = $validatedData['calificacion']; }
            if (array_key_exists('comentario', $validatedData))   { $datos['comentario']  = $validatedData['comentario']; }

            DB::transaction(function () use ($review, $datos) {
                $review->update($datos);
            });

            return response()->json([
                'success' => true,
                'message' => 'Reseña actualizada exitosamente.',
                'data'    => $review->fresh(),
            ], 200);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('Error en ReviewController@update: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar la reseña.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        DB::beginTransaction();

        try {
            $review = Review::find($id);

            if (!$review) {
                return response()->json([
                    'success' => false,
                    'message' => 'La reseña solicitada no existe.',
                ], 404);
            }

            DB::transaction(function () use ($review) {
                $review->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Reseña eliminada exitosamente.',
            ], 200);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('Error en ReviewController@destroy: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al eliminar la reseña.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
