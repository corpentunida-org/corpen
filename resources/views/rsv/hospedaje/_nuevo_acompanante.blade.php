{{-- Acompañante no registrado que llega al ingreso. $i: índice ('__I__' en la plantilla JS), $n: valores previos. --}}
<div class="hs-nuevo" data-nuevo>
    <div class="d-flex justify-content-between align-items-center mb-1">
        <span class="small fw-semibold"><i class="bi bi-person-plus"></i> Acompañante agregado</span>
        <button type="button" class="btn btn-sm btn-outline-danger hs-quitar" data-quitar aria-label="Quitar acompañante"><i class="bi bi-x-lg"></i> Quitar</button>
    </div>
    <div class="row g-1">
        <div class="col-12 col-md-3"><input name="nuevos[{{ $i }}][nombre]" value="{{ $n['nombre'] ?? '' }}" class="form-control form-control-sm" placeholder="Nombres" required data-campo="nombre"></div>
        <div class="col-12 col-md-3"><input name="nuevos[{{ $i }}][apellidos]" value="{{ $n['apellidos'] ?? '' }}" class="form-control form-control-sm" placeholder="Apellidos" data-campo="apellidos"></div>
        <div class="col-12 col-md-3"><input name="nuevos[{{ $i }}][numero_documento]" value="{{ $n['numero_documento'] ?? '' }}" inputmode="numeric" class="form-control form-control-sm" placeholder="Documento"></div>
        <div class="col-12 col-md-3"><input name="nuevos[{{ $i }}][parentesco]" value="{{ $n['parentesco'] ?? '' }}" list="lista-parentescos" maxlength="50" class="form-control form-control-sm" placeholder="Parentesco"></div>
    </div>
</div>
