<?php

namespace App\Http\Controllers\Calidad;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calidad\GuardarCatalogoRequest;
use App\Models\Calidad\EstadoDocumento;
use App\Models\Calidad\Serie;
use App\Models\Calidad\TipoDocumental;
use App\Models\Correspondencia\Trd;
use App\Services\Calidad\CatalogoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Pantalla de configuración: tipos documentales, series/subseries y estados (permiso calidad.catalogos.gestionar). */
class CatalogoController extends Controller
{
    public function __construct(private CatalogoService $catalogos)
    {
    }

    public function index(string $catalogo = 'tipos'): View
    {
        $this->catalogos->definicion($catalogo);

        return view('calidad.catalogos.index', [
            'catalogo'   => $catalogo,
            'catalogos'  => CatalogoService::CATALOGOS,
            'tipos'      => TipoDocumental::orderBy('nombre')->get(),
            'series'     => Serie::with('padre:id,nombre,codigo', 'trd:id_trd,serie_documental')->get()
                ->sortBy(fn ($s) => ($s->padre?->codigo ?? $s->codigo) . ' ' . ($s->padre ? $s->codigo : ''))->values(),
            'estados'    => EstadoDocumento::orderBy('orden')->orderBy('nombre')->get(),
            'usos'       => collect(array_keys(CatalogoService::CATALOGOS))->mapWithKeys(fn ($c) => [$c => $this->catalogos->conteoUsos($c)])->all(),
            'principales' => Serie::whereNull('parent_id')->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
            'trds'       => Trd::orderBy('serie_documental')->get(['id_trd', 'serie_documental']),
            'colores'    => CatalogoService::COLORES,
        ]);
    }

    public function store(GuardarCatalogoRequest $request, string $catalogo): RedirectResponse
    {
        $item = $this->catalogos->crear($catalogo, $request->validated());

        return redirect()->route('calidad.catalogos.index', $catalogo)
            ->with('success', ucfirst($this->catalogos->definicion($catalogo)['singular']) . " «{$item->nombre}» creado.");
    }

    public function update(GuardarCatalogoRequest $request, string $catalogo, int $id): RedirectResponse
    {
        $item = $this->catalogos->actualizar($catalogo, $this->catalogos->buscar($catalogo, $id), $request->validated());

        return redirect()->route('calidad.catalogos.index', $catalogo)->with('success', "«{$item->nombre}» actualizado.");
    }

    public function destroy(string $catalogo, int $id): RedirectResponse
    {
        $item = $this->catalogos->buscar($catalogo, $id);
        $this->catalogos->eliminar($catalogo, $item);

        return redirect()->route('calidad.catalogos.index', $catalogo)->with('success', "«{$item->nombre}» eliminado.");
    }
}
