<?php

namespace App\Http\Controllers\Reservas;

use App\Http\Controllers\Controller;
use App\Models\Reserva\Res_inmueble;
use App\Models\Reserva\Res_inmueble_foto;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReservaInmueble;
use App\Http\Controllers\AuditoriaController;

class ResInmuebleController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    private function auditoria($accion)
    {
        $auditoriaController = app(AuditoriaController::class);
        $auditoriaController->create($accion, 'RESERVAS');
    }

    public function index()
    {
        $inmuebles = Res_inmueble::with('fotosrel')
            ->get()
            ->map(function ($inmueble) {
                $inmueble->fotosrel->map(function ($foto) {
                    // Solo se firma el enlace (sin exists(): una petición a S3 por foto hacía lenta la página)
                    $url = $foto->urlTemporalS3($foto->attached);
                    if ($url !== '#') {
                        $foto->url = $url;
                    }
                    return $foto;
                });
                return $inmueble;
            });
        return view('reserva.inmuebles.index', compact('inmuebles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('reserva.inmuebles.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:150',
            'descripcion' => 'required|string|max:500',
            'direccion' => 'required|string|max:200',
            'ciudad' => 'required|string|max:100',
            'maps' => 'required|url',
            'imagenes.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $inmueblecreado = Res_inmueble::create([
            'name' => $request->nombre,
            'description' => $request->descripcion,
            'address' => $request->direccion,
            'city' => $request->ciudad,
            'ubicacion' => $request->maps,
        ]);

        if ($request->hasFile('imagenes')) {
            $basePath = 'corpentunida/reserva/inmueble_' . $inmueblecreado->id;
            foreach ($request->file('imagenes') as $foto) {
                // store() (no put()): put() devuelve un booleano, no la ruta real, y con la
                // misma $basePath para todas las fotos cada una sobreescribía a la anterior en
                // S3. store() genera un nombre único por archivo dentro de $basePath.
                $path = $foto->store($basePath, 's3');

                Res_inmueble_foto::create([
                    'res_inmueble_id' => $inmueblecreado->id,
                    'attached' => $path,
                ]);
            }
        }
        return redirect()->route('reserva.crudinmuebles.index')->with('success', 'Se agregó correctamente el nuevo inmueble');
    }

    /**
     * Display the specified resource.
     */
    public function show(Res_inmueble $inmueble)
    {
        if (!$inmueble->active) {
            return redirect()->route('reserva.reserva.index')->with('error', 'El inmueble seleccionado no está disponible para reservas en este momento.');
        }
        $inmueble->load('fotosrel');
        $inmueble->fotosrel->transform(function ($foto) {
            $foto->ruta = Storage::disk('s3')->temporaryUrl($foto->attached, now()->addMinutes(5));
            return $foto;
        });

        return view('reserva.index', compact('inmueble'));
    }

    public function toggle($id)
    {
        $inmueble = Res_inmueble::findOrFail($id);
        $inmueble->active = !$inmueble->active;
        $inmueble->save();
        $this->auditoria('Cambio de estado de un apartamento. Estado: ' . ($inmueble->active ? 'Activo' : 'Inactivo'), ' en ', $inmueble->id);
        return back()->with('success', 'El estado del inmueble ha sido actualizado correctamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit()
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update() {}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy()
    {
        //
    }
}
