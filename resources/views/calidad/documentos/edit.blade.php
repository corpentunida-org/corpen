<x-base-layout>
    <div class="row mb-3 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Editar metadatos · {{ $documento->radicado }}</h2>
            <p class="text-muted mb-0">Cada cambio queda en el historial del documento. Para cambiar el PDF usa «Subir nueva versión» en la ficha.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="{{ route('calidad.documentos.show', $documento) }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Volver a la ficha</a>
        </div>
    </div>

    <form method="POST" action="{{ route('calidad.documentos.update', $documento) }}">
        @csrf @method('PUT')
        @include('calidad.documentos._form')
        <div class="text-end mb-4">
            <button class="btn btn-primary px-4"><i class="bi bi-save"></i> Guardar cambios</button>
        </div>
    </form>
</x-base-layout>
