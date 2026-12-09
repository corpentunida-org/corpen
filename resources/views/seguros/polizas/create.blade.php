<x-base-layout>
    <x-error />
    <div class="col-xxl-12 col-xl-12">
        <div class="card border-top-0">
            <div class="card-header p-0">
                <ul class="nav nav-tabs flex-wrap w-100 text-center customers-nav-tabs" id="myTab" role="tablist">
                    <li class="nav-item flex-fill border-top" role="presentation">
                        <a class="nav-link active" data-bs-toggle="tab" data-bs-target="#securityTab"
                            aria-selected="true">Crear una Poliza</a>
                    </li>
                </ul>
            </div>
            <div class="tab-content">
                <div class="tab-pane fade p-4 active show col-lg-12 p-4" id="securityTab" role="tabpanel">
                    <form action={{ route('seguros.poliza.store') }} method="POST" id="formAddPoliza"
                        novalidate>
                        @csrf
                        @method('POST')
                        <div class="mb-3 d-flex align-items-center justify-content-between">
                            <h5 class="fw-bold mb-0 me-4">
                                <span class="d-block mb-2">Tercero: </span>
                            </h5>
                        </div>
                        <div class="row">
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Cédula<span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="tercedula" value="{{ old('tercedula') }}" required>
                            </div>
                            <div class="col-lg-8 mb-4">
                                <label class="form-label">Nombre<span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="ternombre" value="{{ old('ternombre') }}" required>
                            </div>
                        </div>

                        {{-- Aviso: la cédula no está en la Maestra de Terceros → opción de agregarla --}}
                        <div class="alert alert-danger mb-4 {{ session('tercero_inexistente') || old('agregar_tercero') ? '' : 'd-none' }}" id="avisoTerceroInexistente">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <i class="bi bi-person-x"></i> <strong>Tercero inexistente:</strong>
                                    la cédula <strong id="cedulaInexistente">{{ old('tercedula') }}</strong> no está en la Maestra de Terceros
                                    <span id="detalleSiasoft">{{ str_contains((string) session('error'), 'no se pudo consultar Siasoft') ? 'y no se pudo consultar Siasoft (avisa a Sistemas)' : 'ni como pastor o músico en Siasoft' }}</span>.
                                    ¿Deseas agregarlo?
                                </div>
                                <button type="button" class="btn btn-sm btn-primary" id="btnAgregarTercero">
                                    <i class="bi bi-person-plus"></i> Sí, agregarlo
                                </button>
                            </div>
                            <div class="mt-3 {{ old('agregar_tercero') ? '' : 'd-none' }}" id="panelAgregarTercero">
                                <input type="hidden" name="agregar_tercero" id="agregarTercero" value="{{ old('agregar_tercero') ? 1 : 0 }}">
                                <div class="small mb-2 text-dark">Se agregará a la Maestra de Terceros con estos nombres y con la fecha de nacimiento, género, teléfono y distrito de abajo. Revisa que el orden sea correcto.</div>
                                <div class="row g-2">
                                    <div class="col-md-3"><label class="form-label small mb-1">Primer nombre<span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm text-uppercase" name="ter_nom1" value="{{ old('ter_nom1') }}"></div>
                                    <div class="col-md-3"><label class="form-label small mb-1">Segundo nombre</label>
                                        <input type="text" class="form-control form-control-sm text-uppercase" name="ter_nom2" value="{{ old('ter_nom2') }}"></div>
                                    <div class="col-md-3"><label class="form-label small mb-1">Primer apellido<span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm text-uppercase" name="ter_apl1" value="{{ old('ter_apl1') }}"></div>
                                    <div class="col-md-3"><label class="form-label small mb-1">Segundo apellido</label>
                                        <input type="text" class="form-control form-control-sm text-uppercase" name="ter_apl2" value="{{ old('ter_apl2') }}"></div>
                                </div>
                                <button type="button" class="btn btn-sm btn-link px-0 mt-1" id="btnCancelarAgregar">No agregarlo</button>
                            </div>
                        </div>
                        <div class="alert alert-success py-2 small mb-4 d-none" id="avisoTerceroExiste"></div>
                        <div class="row">
                            <div class="col-lg-3 mb-4">
                                <label class="form-label">Fecha Nacimiento<span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="fechaNacimiento" id="fechaNacimiento"
                                    value="{{ old('fechaNacimiento') }}" required>
                            </div>
                            <div class="col-lg-3 mb-4">
                                <label class="form-label">Género<span class="text-danger">*</span></label>
                                <select name="tergenero" class="form-control">
                                    <option value="V">Masculino</option>
                                    <option value="H">Femenino</option>
                                </select>
                            </div>
                            <div class="col-lg-3 mb-4">
                                <label class="form-label">Teléfono<span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="tertelefono" value="{{ old('tertelefono') }}">
                            </div>
                            <div class="col-lg-3 mb-4">
                                <label class="form-label">Distrito<span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="terdistrito" value="{{ old('terdistrito') }}">
                            </div>
                        </div>
                        <div class="mb-3 d-flex align-items-center justify-content-between">
                            <h5 class="fw-bold mb-0 me-4">
                                <span class="d-block mb-2">Póliza: </span>
                            </h5>
                        </div>
                        <div class="row">
                            <div class="col-lg-2 mb-4">
                                <label class="form-label">Edad</label>
                                <input type="text" class="form-control" id="edad" name="edad" disabled>
                            </div>
                            <div class="col-lg-10 mb-4">
                                <label class="form-label">Plan<span class="text-danger">*</span></label>
                                <select name="selectPlanes" class="form-control" id="selectPlanes" required>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Porcentaje Extraprima</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="extra_prima" id="inputextraprima"
                                        value="0" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Descuento Valor</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" name="desval" value="0" id="inputbeneval">
                                </div>
                            </div>
                            <div class="col-lg-4 mb-4">
                                <label class="form-label">Descuento Porcentaje</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="despor" min="0" max="100" value="0"
                                        id="inputbenepor">
                                    <span class="input-group-text">%</span>
                                </div>
                                <div class="fs-12 fw-normal text-muted text-truncate-1-line pt-1">
                                    <div class="custom-control custom-checkbox" style="display: none;"
                                        id="inputbeneficios">
                                        <input type="checkbox" class="form-check-input ml-3" id="checkbox2"
                                            name="agregarbene" value=true>
                                        <label class="form-check-label" for="checkbox2">Agregar valor descuento o
                                            porcentaje a la tabla beneficios</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3 d-flex align-items-center justify-content-between">
                            <h5 class="fw-bold mb-0 me-4">
                                <span class="d-block mb-2">Asegurado: </span>
                            </h5>
                        </div>
                        <div class="nav-link mb-4" id="checkchangevalaseg">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="checkbox1" name="estitular"
                                    value="1" checked>
                                <label class="custom-control-label c-pointer" for="checkbox1">El registro que esta
                                    creando es un TITULAR</label>
                            </div>
                        </div>
                        <div class="col-lg-3 mb-4" id="divestitular">
                            <label class="form-label">Total valor a pagar grupo Familiar<span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-text">$</div>
                                <input class="form-control" type="number" name="valorpagaraseguradora"
                                    id="valorpagaraseguradora" required>
                            </div>
                        </div>

                        <div class="col-lg-3 mb-4">
                            <label class="form-label">Valor a Pagar Individual<span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-text">$</div>
                                <input class="form-control" type="number" name="valorindividual" id="valorindividual"
                                    required>
                                <input type="hidden" id="primaaseguradora">
                            </div>
                        </div>
                        <div class="row" id="divnottitular">
                            <div class="col-lg-3 mb-4">
                                <label class="form-label">Titular Asociado<span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="titularasegurado" required>
                            </div>
                            <div class="col-lg-3 mb-4">
                                <label class="form-label">Parentesco<span class="text-danger">*</span></label>
                                <select name="parentesco" class="form-control">
                                    <option value="CO">CONYUGUE</option>
                                    <option value="HI">HERMANO</option>
                                    <option value="HI">HIJO</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex flex-row-reverse gap-2 mt-2">
                            <button type="submit" class="btn btn-success mt-4">
                                <i class="feather-plus me-2"></i>
                                <span>Crear Poliza</span>
                            </button>
                        </div>
                    </form>
                    <div class="mb-3 d-flex align-items-center justify-content-between">
                        <h5 class="fw-bold mb-0 me-4">
                            <span class="d-block mb-2">Plan: </span>
                            <span class="fs-12 d-block fw-normal text-muted">Descuento General por Corpentunida</span>
                        </h5>
                    </div>
                    <div class="row">
                        <div class="col-lg-3 mb-4">
                            <label class="form-label">Pastor</label>
                            <div class="input-group">
                                <div class="input-group-text">$</div>
                                <input class="form-control" type="number" id="pastordescuentocorpen">
                            </div>
                        </div>    
                        <div class="col-lg-3 mb-4">
                            <label class="form-label">Asegurados</label>
                            <div class="input-group">
                                <input class="form-control" value="10" type="number" id="aseguradodescuentocorpen">
                                <div class="input-group-text">%</div>
                            </div>
                        </div>                  
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        $(document).ready(function () {
            function toggleContenedor() {
                if ($('#checkbox1').is(':checked')) {
                    $('#divnottitular').hide();
                    $('#divestitular').show();
                    $('[name="titularasegurado"]').prop('required', false);
                } else {
                    $('#divnottitular').show();
                    $('#divestitular').hide();
                    $('[name="valorpagaraseguradora"]').prop('required', false);
                }
            }
            $('#checkbox1').change(function () {
                toggleContenedor();
            });
            toggleContenedor();

            $('#fechaNacimiento').on('change', function () {
                const fechaNac = new Date(this.value);
                const hoy = new Date();
                if (isNaN(fechaNac)) {
                    $('#edad').val('');
                    return;
                }
                let edad = hoy.getFullYear() - fechaNac.getFullYear();
                const cumpleEsteAño = hoy.getMonth() > fechaNac.getMonth() ||
                    (hoy.getMonth() === fechaNac.getMonth() && hoy.getDate() >= fechaNac.getDate());
                if (!cumpleEsteAño) {
                    edad--;
                }
                if (edad >= 0) {
                    $('#edad').val(edad);
                    $.ajax({
                        url: "{{ route('seguros.planes.getplanes', ['edad' => '__EDAD__']) }}"
                            .replace('__EDAD__', edad),
                        type: 'GET',
                        success: function (planes) {
                            const $select = $('#selectPlanes');
                            $select.empty().append(
                                '<option value="">Seleccione un plan</option>');
                            planes.forEach(function (plan) {
                                //console.log(plan);
                                $select.append(
                                    `<option value="${plan.id}"
                                        data-as="${plan.prima_asegurado}" 
                                        data-pas="${plan.prima_pastor}" data-base="${plan.prima_aseguradora}">                                        
                                        ${plan.convenio?.nombre ?? 'SIN CONVENIO'} - ${plan.name} - 
                                        $${Number(plan.valor).toLocaleString('es-CO')} - 
                                        $${Number(plan.prima_aseguradora).toLocaleString('es-CO')}
                                    </option>`
                                );
                            });
                        },
                        error: function () {
                            alert('No se pudieron cargar los planes.');
                        }
                    });
                    /* $descuendoedadcorpenpastor = 0;
                    if (edad >= 65) {
                        $descuendoedadcorpenpastor = 50646;
                    else if (edad > 65 && edad <= 70) {
                        $descuendoedadcorpenpastor = 40127;
                    }
                    else if (edad < 70) {
                        $descuendoedadcorpenpastor = 22594;
                    }
                    $('#pastordescuentocorpen').val($descuendoedadcorpenpastor); */
                } else {
                    $('#edad').val('');
                }
            });

            // ---- Tercero: ¿está en la Maestra de Terceros? ----
            const $aviso = $('#avisoTerceroInexistente'), $panel = $('#panelAgregarTercero'), $ok = $('#avisoTerceroExiste');
            function activarAgregar(si) {
                $('#agregarTercero').val(si ? 1 : 0);
                $panel.toggleClass('d-none', !si);
                $('#btnAgregarTercero').toggleClass('d-none', si);
                $('[name="ter_nom1"], [name="ter_apl1"]').prop('required', si);
            }
            // «NOMBRE1 NOMBRE2 APELLIDO1 APELLIDO2» → campos separados (el usuario puede corregir)
            function repartirNombre() {
                const p = ($('[name="ternombre"]').val() || '').trim().toUpperCase().split(/\s+/).filter(Boolean);
                if (!p.length || $('[name="ter_nom1"]').val() || $('[name="ter_apl1"]').val()) return;
                const r = p.length >= 4 ? [p[0], p[1], p[2], p.slice(3).join(' ')]
                        : p.length === 3 ? [p[0], '', p[1], p[2]]
                        : [p[0], '', p[1] || '', ''];
                ['ter_nom1', 'ter_nom2', 'ter_apl1', 'ter_apl2'].forEach((n, i) => $(`[name="${n}"]`).val(r[i]));
            }
            $('#btnAgregarTercero').on('click', function () { repartirNombre(); activarAgregar(true); });
            $('#btnCancelarAgregar').on('click', function () { activarAgregar(false); });
            activarAgregar($('#agregarTercero').val() === '1');

            $('[name="tercedula"]').on('change', function () {
                const ced = (this.value || '').trim();
                $aviso.addClass('d-none'); $ok.addClass('d-none');
                if (!ced) return;
                $.getJSON("{{ route('seguros.poliza.tercero', ['cedula' => '__CED__']) }}".replace('__CED__', encodeURIComponent(ced)), function (t) {
                    if (t.en_seguros) {
                        $ok.removeClass('alert-success').addClass('alert-warning').text('Esta cédula ya está registrada en Seguros; no se puede crear otra póliza con ella.').removeClass('d-none');
                        activarAgregar(false);
                    } else if (t.existe) {
                        $ok.removeClass('alert-warning').addClass('alert-success')
                            .text('Tercero encontrado en ' + (t.origen === 'siasoft' ? 'Siasoft' : 'la Maestra de Terceros') + ': ' + t.nombre).removeClass('d-none');
                        activarAgregar(false);
                        if (!$('[name="ternombre"]').val() && t.nombre) $('[name="ternombre"]').val(t.nombre);
                        if (!$('[name="tertelefono"]').val() && t.telefono) $('[name="tertelefono"]').val(t.telefono);
                        if (!$('#fechaNacimiento').val() && t.fec_nac) $('#fechaNacimiento').val(t.fec_nac).trigger('change');
                    } else {
                        $('#cedulaInexistente').text(ced);
                        $('#detalleSiasoft').text(t.siasoft === 'sin_conexion' ? 'y no se pudo consultar Siasoft (avisa a Sistemas)' : 'ni como pastor o músico en Siasoft');
                        $aviso.removeClass('d-none');
                    }
                });
            });

            // Si el formulario volvió con datos (tras un error), recalcula edad y planes.
            if ($('#fechaNacimiento').val()) {
                $('#fechaNacimiento').trigger('change');
            }

            $('#formAddPoliza').submit(function (event) {
                var form = this;
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                    $(form).addClass('was-validated');
                }
            });

            function crearbeneficio() {
                const val1 = parseFloat($('#inputbenepor').val());
                const val2 = parseFloat($('#inputbeneval').val());
                if ((val1 > 0 && !isNaN(val1)) || (val2 > 0 && !isNaN(val2))) {
                    $('#inputbeneficios').show();
                } else {
                    $('#inputbeneficios').hide();
                }
            }
            $('#inputbenepor, #inputbeneval').on('input', crearbeneficio);
            $('#inputbenepor, #inputbeneval').on('input', crearbeneficio);

            function selectValorDeTexto(texto) {
                let matches = texto.match(/\$\d{1,3}(?:\.\d{3})*/g);
                if (matches && matches.length > 0) {
                    let ultimoValor = matches[matches.length - 1];
                    let numero = parseInt(ultimoValor.replace(/\$/g, '').replace(/\./g, ''));
                    return numero;
                }
                return 0;
            }

            function selectvalorapagar() {
                $('#selectPlanes, #checkbox1').on('change', function () {
                    let option = $('#selectPlanes').find("option:selected");
                    let estaTitular = $('#checkbox1').is(':checked');
                    let base = estaTitular
                        ? option.data('pas')
                        : option.data('as');
                    
                    $('#valorindividual').val(base);
                    console.log(option.data('base'));
                    $('#primaaseguradora').val(option.data('base'));
                });
            }
            $('#selectPlanes').on('change', selectvalorapagar);
            $('#checkbox1').on('change', selectvalorapagar);

            selectvalorapagar();

            $('#inputextraprima').on('blur', function () {
                console.log($('#primaaseguradora').val());
                valorBase = parseFloat($('#primaaseguradora').val());
                valormasextra = valorBase * (1 + (parseFloat($(this).val()) / 100))
                $('#valorindividual').val(Math.floor(valormasextra));
            });
            
            /* function calculoextraprima() {
                let extraprima = parseFloat($('#valorindividual').val()) || 0;
                let base = parseFloat($('#valorindividual').val()) || 0;
                if (extraprima > 0) {
                    valor = base + (base * extraprima / 100)
                    $('#valorindividual').val(valor);
                }
                else {
                    selectvalorapagar();
                }
            } 
            $('#inputextraprima').on('input', calculoextraprima);*/
           
        });
    </script>
</x-base-layout>