<x-base-layout>

    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Calidad · Información Documentada</h2>
            <p class="text-muted mb-0">Documentos organizados por carpetas y protegidos por área.</p>
        </div>
        @if ($puedeAreas)
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="{{ route('calidad.areas.index') }}" class="btn btn-outline-primary">
                    <i class="bi bi-people"></i> Usuarios por área
                </a>
            </div>
        @endif
    </div>

    <div class="mb-3">
        @include('calidad.busqueda._caja')
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Documentos que puedes ver</p>
                    <h3 class="fw-bold mb-0">{{ number_format($totalVisibles, 0, ',', '.') }}</h3>
                    @if ($esAdministrador)
                        <span class="badge bg-primary-subtle text-primary mt-2">Administrador documental: ves todos</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card h-100">
                <div class="card-body">
                    <p class="text-muted small mb-2">Mis áreas</p>
                    @forelse ($misAreas as $m)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <span><strong>{{ $m->area?->codigo }}</strong> · {{ $m->area?->nombre }}</span>
                            <span class="badge bg-light text-dark text-capitalize">{{ $m->rol }}</span>
                        </div>
                    @empty
                        <p class="mb-0 text-muted">
                            Aún no perteneces a ningún área. Solo verás documentos públicos y los que te compartan
                            directamente. Pídele al administrador documental que te asigne a tu área.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-4">
        <a href="{{ route('calidad.carpetas.explorar') }}" class="btn btn-primary"><i class="bi bi-folder2-open"></i> Abrir el explorador</a>
        <a href="{{ route('calidad.busqueda.index') }}" class="btn btn-outline-primary"><i class="bi bi-sliders"></i> Búsqueda avanzada</a>
    </div>
    <div class="alert alert-light border mt-3 mb-0">
        <i class="bi bi-info-circle"></i>
        Para subir un documento, abre el explorador, entra a la carpeta y pulsa «Subir documento».
    </div>

    @include('calidad.partials.mensajes')
</x-base-layout>
