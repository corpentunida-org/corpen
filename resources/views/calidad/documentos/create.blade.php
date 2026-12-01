<x-base-layout>
    <div class="row mb-3 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Registrar documento</h2>
            <p class="text-muted mb-0">El documento no se guarda hasta que el formulario esté completo y sea válido.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="{{ route('calidad.carpetas.explorar', $carpetaSel ?: null) }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <form method="POST" action="{{ route('calidad.documentos.store') }}" enctype="multipart/form-data">
        @csrf
        @include('calidad.documentos._form')
        <div class="text-end mb-4">
            <button class="btn btn-primary px-4"><i class="bi bi-cloud-arrow-up"></i> Registrar documento</button>
        </div>
    </form>
</x-base-layout>
