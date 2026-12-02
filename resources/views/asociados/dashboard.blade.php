<x-base-layout>
    <div class="task-index-wrapper exec-board pb-5" style="min-height: 100vh; background-color: #f8fafc;">
        <!-- ==========================================
             MENÚ SUPERIOR MINIMALISTA DEL MÓDULO ECM
             ========================================== -->
        <nav aria-label="Navegación Módulo ECM" class="ecm-top-menubar d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom no-print">
            <div class="d-flex flex-wrap align-items-center gap-1">
                <span class="fw-bold text-uppercase me-2 px-2 py-1 rounded bg-dark text-white" style="font-size: 0.68rem; letter-spacing: 0.8px;">
                    ECM
                </span>

                <a href="{{ route('asociados.dashboard') }}" class="ecm-nav-link {{ request()->routeIs('asociados.dashboard') ? 'active' : '' }}">
                    Tablero
                </a>
                <a href="{{ route('asociados.maestro.index') }}" class="ecm-nav-link {{ request()->routeIs('asociados.maestro.index') ? 'active' : '' }}">
                    Directorio
                </a>
                <a href="{{ route('asociados.ecm.index') }}" class="ecm-nav-link {{ request()->routeIs('asociados.ecm.*') ? 'active' : '' }}">
                    Expedientes
                </a>
                @candirect('ecm.sincronizacionmasiva.index')
                    <a href="{{ route('asociados.sincronizar.index') }}" class="ecm-nav-link {{ request()->routeIs('asociados.sincronizar.*') ? 'active' : '' }}">
                        Sincronización
                    </a>
                @endcandirect
            </div>

            <a href="{{ route('asociados.maestro.create') }}" class="btn btn-sm btn-link text-decoration-none fw-semibold text-primary px-2 py-1" style="font-size: 0.78rem;">
                <i class="bi bi-plus-lg me-1"></i>Nuevo Asociado
            </a>
        </nav>

        <!-- ==========================================
             CABECERA DEL COMMAND CENTER (SOBRIA)
             ========================================== -->
        <header class="bg-white border rounded-3 p-3 px-md-4 mb-4 shadow-none d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3" style="border-color: #e2e8f0 !important; border-top: 3px solid #0f172a !important;">
            <div class="header-titles">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-light text-dark border text-uppercase fw-bold" style="font-size: 0.66rem; letter-spacing: 0.6px;">
                        <i class="fas fa-chart-line me-1 text-secondary"></i> BI &amp; Gobierno Documental
                    </span>
                    <span class="text-muted small" style="font-size: 0.75rem;">
                        ECM <span class="mx-1">/</span> <strong class="text-dark">Tablero Estratégico</strong>
                    </span>
                </div>
                <h1 class="h4 fw-bold mb-1" style="color: #0f172a; letter-spacing: -0.4px;">Tablero Estratégico ECM</h1>
                <p class="text-muted mb-0" style="font-size: 0.82rem;">
                    Haga clic en cualquier KPI o segmento para filtrar la tabla inferior ·
                    <span class="d-none d-md-inline text-secondary fst-italic">Pase el cursor para ver su columna en <code>MaeAsociado</code>.</span>
                </p>
            </div>
            <div class="header-actions d-flex flex-wrap gap-2 w-100 w-lg-auto justify-content-start justify-content-lg-end no-print">
                <button type="button" id="btn-export-stats-pdf" class="btn btn-sm btn-light border text-dark fw-semibold px-3 py-2" style="font-size: 0.76rem;" title="Abre todas las categorías y descarga el reporte estadístico en PDF">
                    <i class="fas fa-file-pdf text-danger me-1"></i> <span>Exportar Estadísticas PDF</span>
                </button>
                <a href="{{ route('asociados.maestro.create') }}" class="btn btn-sm btn-dark fw-semibold px-3 py-2" style="font-size: 0.76rem;">
                    <i class="fas fa-folder-plus me-1 text-info"></i> <span>Nuevo Expediente</span>
                </a>
            </div>
        </header>

        @php
            $pct = fn($val) => $total > 0 ? round(($val / $total) * 100) : 0;

            $topEspec      = collect($especificaciones)->sortDesc();
            $topEspecLabel = $topEspec->keys()->first() ?? 'N/A';
            $topEspecVal   = $topEspec->first() ?? 0;

            $topLic      = collect($licencias)->sortDesc();
            $topLicLabel = $topLic->keys()->first() ?? 'N/A';
            $topLicVal   = $topLic->first() ?? 0;

            $topCivil      = collect($estadosCiviles)->sortDesc();
            $topCivilLabel = $topCivil->keys()->first() ?? 'N/A';
            $topCivilVal   = $topCivil->first() ?? 0;
        @endphp

        <!-- =====================================================================
             SECCIÓN ESTADÍSTICA EXPORTABLE A PDF (ACORDEÓN EXCLUSIVO)
             ===================================================================== -->
        <section id="seccion-estadistica-pdf" class="mb-4">
            <div class="pdf-only-header d-none mb-3 pb-2 border-bottom">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong class="text-uppercase" style="font-size: 0.72rem; color: #475569; letter-spacing: 0.8px;">Corpentunida · Gobierno Documental ECM</strong>
                        <h4 class="fw-bold m-0" style="color: #0f172a;">Reporte Estadístico Maestro de Asociados</h4>
                    </div>
                    <div class="text-end" style="font-size: 0.75rem; color: #64748b;">
                        <div>Generado: <strong>{{ now()->format('d/m/Y H:i') }}</strong></div>
                        <div>Población Analizada: <strong>{{ number_format($total) }} expedientes</strong></div>
                    </div>
                </div>
            </div>

            <div class="accordion exec-accordion" id="kpiCategoriesAccordion">

                <!-- ==========================================
                     CATEGORÍA 01: POBLACIÓN Y ESTATUS MINISTERIAL
                     ========================================== -->
                <div class="accordion-item exec-acc-item mb-2">
                    <h2 class="accordion-header" id="headingCat01">
                        <button class="accordion-button exec-acc-btn" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCat01" aria-expanded="true" aria-controls="collapseCat01">
                            <span class="exec-acc-num">01</span>
                            <span class="exec-acc-title">Población y Estatus Ministerial</span>
                            <span class="exec-acc-summary ms-auto me-3 d-none d-sm-inline">
                                Total: <strong>{{ number_format($total) }}</strong> · Activos: <strong>{{ $pct($activosCount) }}%</strong>
                            </span>
                        </button>
                    </h2>
                    <div id="collapseCat01" class="accordion-collapse collapse show" aria-labelledby="headingCat01" data-bs-parent="#kpiCategoriesAccordion">
                        <div class="accordion-body p-3">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-6 g-2">
                                <!-- 1. Población Total -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="total" data-kpi-title="Población Total" data-campos="id" data-desc="Clic para listar todo el directorio en la tabla inferior">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Población Total</span>
                                            <span class="kpi-exec-tag">100%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($total) }}</div>
                                        <div class="kpi-exec-foot">Registros en directorio</div>
                                    </div>
                                </div>

                                <!-- 2. Expedientes Activos -->
                                <div class="col">
                                    <div class="kpi-exec accent-emerald kpi-clickable" data-kpi="activos" data-kpi-title="Estado Activo" data-campos="estado" data-desc="Clic para filtrar asociados Activos / Vigentes">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Estado Activo</span>
                                            <span class="kpi-exec-tag tag-emerald">{{ $pct($activosCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($activosCount) }}</div>
                                        <div class="kpi-exec-foot">Activo / Vigente</div>
                                    </div>
                                </div>

                                <!-- 3. Inactivos / Retirados -->
                                <div class="col">
                                    <div class="kpi-exec accent-rose kpi-clickable" data-kpi="inactivos" data-kpi-title="Inactivos / Retirados" data-campos="estado" data-desc="Clic para filtrar asociados Inactivos, Retirados o Suspendidos">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Inactivos / Ret.</span>
                                            <span class="kpi-exec-tag tag-rose">{{ $pct($inactivosCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($inactivosCount) }}</div>
                                        <div class="kpi-exec-foot">Inactivo / Retirado / Susp.</div>
                                    </div>
                                </div>

                                <!-- 4. Pastor Activo -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="pastor_activo" data-kpi-title="Pastor Activo" data-campos="estado_pastor" data-desc="Clic para filtrar asociados con estado_pastor Activo">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Pastor Activo</span>
                                            <span class="kpi-exec-tag">{{ $pct($pastorActivoCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($pastorActivoCount) }}</div>
                                        <div class="kpi-exec-foot">En ejercicio ministerial</div>
                                    </div>
                                </div>

                                <!-- 5. Especificación Principal -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="especificacion" data-kpi-valor="{{ $topEspecLabel }}" data-kpi-title="Rol: {{ $topEspecLabel }}" data-campos="especificacion" data-desc="Clic para filtrar asociados con rol {{ $topEspecLabel }}">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Rol Mayoritario</span>
                                            <span class="kpi-exec-tag">{{ $pct($topEspecVal) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val kpi-exec-text" title="{{ $topEspecLabel }}">{{ $topEspecLabel }}</div>
                                        <div class="kpi-exec-foot">{{ number_format($topEspecVal) }} asociados</div>
                                    </div>
                                </div>

                                <!-- 6. Con Licencia Pastoral -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_licencia" data-kpi-title="Con Licencia Pastoral" data-campos="licencia" data-desc="Clic para filtrar asociados con licencia pastoral asignada">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Con Licencia</span>
                                            <span class="kpi-exec-tag">{{ $pct($conLicenciaCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($conLicenciaCount) }}</div>
                                        <div class="kpi-exec-foot">Top: {{ $topLicLabel }} ({{ $topLicVal }})</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     CATEGORÍA 02: DEMOGRAFÍA, NÚCLEO FAMILIAR Y COBERTURA
                     ========================================== -->
                <div class="accordion-item exec-acc-item mb-2">
                    <h2 class="accordion-header" id="headingCat02">
                        <button class="accordion-button exec-acc-btn collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCat02" aria-expanded="false" aria-controls="collapseCat02">
                            <span class="exec-acc-num">02</span>
                            <span class="exec-acc-title">Demografía, Núcleo Familiar y Cobertura</span>
                            <span class="exec-acc-summary ms-auto me-3 d-none d-sm-inline">
                                Cónyuge: <strong>{{ $pct($conConyugeCount) }}%</strong> · Distritos: <strong>{{ $distritosCount }}</strong>
                            </span>
                        </button>
                    </h2>
                    <div id="collapseCat02" class="accordion-collapse collapse" aria-labelledby="headingCat02" data-bs-parent="#kpiCategoriesAccordion">
                        <div class="accordion-body p-3">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-6 g-2">
                                <!-- 7. Con Cónyuge Registrado -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_conyuge" data-kpi-title="Con Cónyuge Registrado" data-campos="cedula_esposa, nombre_esposa" data-desc="Clic para filtrar expedientes con cédula de cónyuge">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Con Cónyuge</span>
                                            <span class="kpi-exec-tag">{{ $pct($conConyugeCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($conConyugeCount) }}</div>
                                        <div class="kpi-exec-foot">Cédula cónyuge registrada</div>
                                    </div>
                                </div>

                                <!-- 8. Estado Civil Principal -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="estado_civil" data-kpi-valor="{{ $topCivilLabel }}" data-kpi-title="Estado Civil: {{ $topCivilLabel }}" data-campos="estado_civil" data-desc="Clic para filtrar asociados con estado civil {{ $topCivilLabel }}">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Estado Civil Top</span>
                                            <span class="kpi-exec-tag">{{ $pct($topCivilVal) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val kpi-exec-text" title="{{ $topCivilLabel }}">{{ $topCivilLabel }}</div>
                                        <div class="kpi-exec-foot">{{ number_format($topCivilVal) }} registros</div>
                                    </div>
                                </div>

                                <!-- 9. Edad Promedio -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_nacimiento" data-kpi-title="Con Fecha de Nacimiento" data-campos="fecha_nacimiento" data-desc="Clic para ver asociados con fecha de nacimiento registrada">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Edad Promedio</span>
                                            <span class="kpi-exec-tag">Años</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ $edadPromedio }}</div>
                                        <div class="kpi-exec-foot">Media etaria calculada</div>
                                    </div>
                                </div>

                                <!-- 10. Antigüedad Ministerial -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_afiliacion" data-kpi-title="Con Fecha de Afiliación" data-campos="fecha_afiliacion" data-desc="Clic para ver asociados con fecha de afiliación registrada">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Antigüedad Prom.</span>
                                            <span class="kpi-exec-tag">Años</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ $antiguedadPromedio }}</div>
                                        <div class="kpi-exec-foot">Desde fecha afiliación</div>
                                    </div>
                                </div>

                                <!-- 11. Distritos / Ciudades -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_distrito" data-kpi-title="Con Distrito Asignado" data-campos="distrito_actual, ciudad_distrito, iglesia_actual" data-desc="Clic para filtrar expedientes con distrito asignado">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Distritos / Ciudades</span>
                                            <span class="kpi-exec-tag">Geo</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ $distritosCount }} <span class="kpi-exec-sep">/ {{ $ciudadesCount }}</span></div>
                                        <div class="kpi-exec-foot">{{ number_format($iglesiasCount) }} congregaciones</div>
                                    </div>
                                </div>

                                <!-- 12. Contactabilidad Digital -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_contacto" data-kpi-title="Con WhatsApp o Correo" data-campos="whatsapp, correo_pastor, celular_pastor" data-desc="Clic para filtrar expedientes con WhatsApp o correo registrado">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">WhatsApp / Email</span>
                                            <span class="kpi-exec-tag">{{ $pct($conWhatsappCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($conWhatsappCount) }} <span class="kpi-exec-sep">/ {{ number_format($conCorreoCount) }}</span></div>
                                        <div class="kpi-exec-foot">Cobertura de contacto</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     CATEGORÍA 03: TRAZABILIDAD DIGITAL Y AUDITORÍA ECM
                     ========================================== -->
                <div class="accordion-item exec-acc-item mb-2">
                    <h2 class="accordion-header" id="headingCat03">
                        <button class="accordion-button exec-acc-btn collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCat03" aria-expanded="false" aria-controls="collapseCat03">
                            <span class="exec-acc-num">03</span>
                            <span class="exec-acc-title">Trazabilidad Digital y Auditoría ECM</span>
                            <span class="exec-acc-summary ms-auto me-3 d-none d-sm-inline">
                                Validado Archivo: <strong class="text-success">{{ $pct($validadosArchivoCount) }}%</strong> · Por Validar: <strong>{{ number_format($pendientesValidarArchivo) }}</strong>
                            </span>
                        </button>
                    </h2>
                    <div id="collapseCat03" class="accordion-collapse collapse" aria-labelledby="headingCat03" data-bs-parent="#kpiCategoriesAccordion">
                        <div class="accordion-body p-3">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-6 g-2">
                                <!-- 13. Escaneados -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="escaneados" data-kpi-title="Escaneados" data-campos="escaneado" data-desc="Clic para filtrar expedientes escaneados">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Escaneados</span>
                                            <span class="kpi-exec-tag">{{ $pct($escaneadosCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($escaneadosCount) }}</div>
                                        <div class="kpi-exec-foot">{{ number_format($pendientesEscaneo) }} sin escanear</div>
                                    </div>
                                </div>

                                <!-- 14. Cargados ECM -->
                                <div class="col">
                                    <div class="kpi-exec accent-slate kpi-clickable" data-kpi="cargados_ecm" data-kpi-title="Cargados en ECM" data-campos="cargado_ecm" data-desc="Clic para filtrar expedientes cargados en plataforma ECM">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Cargados ECM</span>
                                            <span class="kpi-exec-tag">{{ $pct($cargadosEcmCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($cargadosEcmCount) }}</div>
                                        <div class="kpi-exec-foot">{{ number_format($pendientesCargaEcm) }} sin cargar</div>
                                    </div>
                                </div>

                                <!-- 15. Validado Archivo -->
                                <div class="col">
                                    <div class="kpi-exec accent-emerald kpi-clickable" data-kpi="validado_archivo" data-kpi-title="Validado Archivo" data-campos="validado_archivo, cargado_ecm" data-desc="Clic para filtrar expedientes validados por archivo">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label fw-bold" style="color: #0f172a;">Validado Archivo</span>
                                            <span class="kpi-exec-tag tag-emerald">{{ $pct($validadosArchivoCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($validadosArchivoCount) }}</div>
                                        <div class="progress my-1" style="height: 3px; background: #e2e8f0;">
                                            <div class="progress-bar" style="width: {{ $pct($validadosArchivoCount) }}%; background-color: #059669;"></div>
                                        </div>
                                        <div class="kpi-exec-foot">{{ number_format($pendientesValidarArchivo) }} cargados por validar</div>
                                    </div>
                                </div>

                                <!-- 16. Pendientes Validación ECM -->
                                <div class="col">
                                    <div class="kpi-exec accent-amber kpi-clickable" data-kpi="por_validar_ecm" data-kpi-title="Por Validar en ECM" data-campos="validado_archivo, cargado_ecm" data-desc="Clic para filtrar expedientes cargados sin validación">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Por Validar ECM</span>
                                            <span class="kpi-exec-tag tag-amber">Cola</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($pendientesValidarArchivo) }}</div>
                                        <div class="kpi-exec-foot">Subidos sin aprobación</div>
                                    </div>
                                </div>

                                <!-- 17. Con Link ECM -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_link_ecm" data-kpi-title="Con Link ECM" data-campos="ubicacion_ecm_link" data-desc="Clic para filtrar expedientes con URL directa al ECM">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Con Link ECM</span>
                                            <span class="kpi-exec-tag">{{ $pct($conLinkEcmCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($conLinkEcmCount) }}</div>
                                        <div class="kpi-exec-foot">Enlace directo activo</div>
                                    </div>
                                </div>

                                <!-- 18. Expedientes 100% Completos -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="soportes_completos" data-kpi-title="7/7 Soportes Entregados" data-campos="doc_formulario_afiliacion, doc_autorizacion_datos, doc_cedula_pastor, doc_cedula_esposa, doc_licencia_pastoral, doc_registro_matrimonio, doc_id_hijos" data-desc="Clic para filtrar expedientes con los 7 anexos entregados">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">7/7 Soportes OK</span>
                                            <span class="kpi-exec-tag">{{ $pct($expedientes100Completos) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($expedientes100Completos) }}</div>
                                        <div class="kpi-exec-foot">Anexos entregados al 100%</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     CATEGORÍA 04: ARCHIVO FÍSICO, CUSTODIA Y TOPOGRAFÍA
                     ========================================== -->
                <div class="accordion-item exec-acc-item mb-2">
                    <h2 class="accordion-header" id="headingCat04">
                        <button class="accordion-button exec-acc-btn collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCat04" aria-expanded="false" aria-controls="collapseCat04">
                            <span class="exec-acc-num">04</span>
                            <span class="exec-acc-title">Archivo Físico, Custodia y Topografía</span>
                            <span class="exec-acc-summary ms-auto me-3 d-none d-sm-inline">
                                Radicados: <strong>{{ $pct($radicadosCount) }}%</strong> · Folios: <strong>{{ number_format($totalFolios) }}</strong> · Cajas: <strong>{{ number_format($totalCajas) }}</strong>
                            </span>
                        </button>
                    </h2>
                    <div id="collapseCat04" class="accordion-collapse collapse" aria-labelledby="headingCat04" data-bs-parent="#kpiCategoriesAccordion">
                        <div class="accordion-body p-3">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-6 g-2">
                                <!-- 19. Radicados -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="radicados" data-kpi-title="Expedientes Radicados" data-campos="radicado" data-desc="Clic para filtrar expedientes con código de radicado">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Radicados</span>
                                            <span class="kpi-exec-tag">{{ $pct($radicadosCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($radicadosCount) }}</div>
                                        <div class="kpi-exec-foot">Con código asignado</div>
                                    </div>
                                </div>

                                <!-- 20. Sin Radicar -->
                                <div class="col">
                                    <div class="kpi-exec accent-rose kpi-clickable" data-kpi="sin_radicar" data-kpi-title="Sin Radicar" data-campos="radicado" data-desc="Clic para filtrar expedientes pendientes de radicado">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Sin Radicar</span>
                                            <span class="kpi-exec-tag tag-rose">{{ $pct($pendientesRadicado) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($pendientesRadicado) }}</div>
                                        <div class="kpi-exec-foot">Sin código de archivo</div>
                                    </div>
                                </div>

                                <!-- 21. Con Ubicación Carpeta -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_carpeta" data-kpi-title="Con Ubicación de Carpeta" data-campos="ubicacion_carpeta" data-desc="Clic para filtrar expedientes con carpeta asignada">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Con Carpeta</span>
                                            <span class="kpi-exec-tag">{{ $pct($conCarpetaCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($conCarpetaCount) }}</div>
                                        <div class="kpi-exec-foot">Signatura topográfica</div>
                                    </div>
                                </div>

                                <!-- 22. Folios Totales -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_folios" data-kpi-title="Con Folios Inventariados" data-campos="cantidad_folios" data-desc="Clic para filtrar expedientes con folios registrados">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Folios Totales</span>
                                            <span class="kpi-exec-tag">Físico</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($totalFolios) }}</div>
                                        <div class="kpi-exec-foot">Prom. {{ $total > 0 ? round($totalFolios / $total, 1) : 0 }} folios / exp.</div>
                                    </div>
                                </div>

                                <!-- 23. Cajas en Custodia -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="con_caja" data-kpi-title="Con Caja Asignada" data-campos="numero_caja, custodia_actual" data-desc="Clic para filtrar expedientes ubicados en caja">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Cajas Archivo</span>
                                            <span class="kpi-exec-tag">Unid.</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($totalCajas) }}</div>
                                        <div class="kpi-exec-foot">Unidades de conservación</div>
                                    </div>
                                </div>

                                <!-- 24. Conservación Óptima -->
                                <div class="col">
                                    <div class="kpi-exec kpi-clickable" data-kpi="estado_bueno" data-kpi-title="Conservación: Bueno" data-campos="estado_conservacion, observaciones_archivo" data-desc="Clic para filtrar expedientes en buen estado de conservación">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Estado Bueno</span>
                                            <span class="kpi-exec-tag">{{ $pct($conservacionBuenaCount) }}%</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($conservacionBuenaCount) }}</div>
                                        <div class="kpi-exec-foot">{{ number_format($conNovedadArchivoCount) }} con observación</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     CATEGORÍA 05: ANÁLISIS GRÁFICO INTERACTIVO Y SOPORTES
                     ========================================== -->
                <div class="accordion-item exec-acc-item" id="pdf-charts-block">
                    <h2 class="accordion-header" id="headingCat05">
                        <button class="accordion-button exec-acc-btn collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCat05" aria-expanded="false" aria-controls="collapseCat05">
                            <span class="exec-acc-num">05</span>
                            <span class="exec-acc-title">Distribución Analítica y Completitud Documental</span>
                            <span class="exec-acc-summary ms-auto me-3 d-none d-sm-inline">
                                Clic en cualquier anillo o barra para filtrar · Embudo ECM · 7 Anexos
                            </span>
                        </button>
                    </h2>
                    <div id="collapseCat05" class="accordion-collapse collapse" aria-labelledby="headingCat05" data-bs-parent="#kpiCategoriesAccordion">
                        <div class="accordion-body p-3">
                            <div class="row g-3 pdf-charts-row">
                                <!-- Gráfica 1: Especificación Ministerial -->
                                <div class="col-12 col-md-6 col-xl-3 pdf-chart-col">
                                    <div class="card border shadow-none h-100 rounded-3" style="border-color: #e2e8f0 !important;" data-campos="especificacion" data-desc="Clic en un segmento del anillo para filtrar este rol en la tabla inferior">
                                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.7rem; color: #334155; letter-spacing: 0.5px;">Rol Ministerial</h6>
                                            <span class="badge bg-light text-secondary border pdf-hide-badge" style="font-size: 0.62rem;">Interactivo</span>
                                        </div>
                                        <div class="card-body px-3 pb-3 pt-2 d-flex justify-content-center align-items-center chart-box-wrap" style="position: relative; height: 245px; cursor: pointer;">
                                            @if(empty($especificaciones))
                                                <span class="text-muted small">Sin datos suficientes</span>
                                            @else
                                                <canvas id="ministerialChart"></canvas>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Gráfica 2: Licencias Pastorales -->
                                <div class="col-12 col-md-6 col-xl-3 pdf-chart-col">
                                    <div class="card border shadow-none h-100 rounded-3" style="border-color: #e2e8f0 !important;" data-campos="licencia" data-desc="Clic en un segmento del anillo para filtrar esta licencia en la tabla inferior">
                                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.7rem; color: #334155; letter-spacing: 0.5px;">Licencias Pastorales</h6>
                                            <span class="badge bg-light text-secondary border pdf-hide-badge" style="font-size: 0.62rem;">Interactivo</span>
                                        </div>
                                        <div class="card-body px-3 pb-3 pt-2 d-flex justify-content-center align-items-center chart-box-wrap" style="position: relative; height: 245px; cursor: pointer;">
                                            @if(empty($licencias))
                                                <span class="text-muted small">Sin datos suficientes</span>
                                            @else
                                                <canvas id="licenciasChart"></canvas>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Embudo ECM + Conservación -->
                                <div class="col-12 col-md-6 col-xl-3 pdf-chart-col">
                                    <div class="card border shadow-none h-100 rounded-3" style="border-color: #e2e8f0 !important;">
                                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.7rem; color: #334155; letter-spacing: 0.5px;">Embudo ECM</h6>
                                            <span class="text-muted pdf-hide-badge" style="font-size: 0.65rem;">Interactivo</span>
                                        </div>
                                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                                            @php
                                                $pEscaneado = $pct($ecmPipeline['escaneados']);
                                                $pCargado   = $pct($ecmPipeline['cargados']);
                                                $pValidado  = $pct($ecmPipeline['validados']);
                                            @endphp

                                            <div>
                                                <div class="mb-3 kpi-inspectable kpi-clickable" data-kpi="escaneados" data-kpi-title="Embudo: Escaneados" data-campos="escaneado" data-desc="Clic para filtrar expedientes escaneados">
                                                    <div class="d-flex justify-content-between mb-1" style="font-size: 0.76rem;">
                                                        <span class="fw-semibold text-dark">1. Escaneados</span>
                                                        <span class="fw-bold text-secondary">{{ number_format($ecmPipeline['escaneados']) }} ({{ $pEscaneado }}%)</span>
                                                    </div>
                                                    <div class="progress" style="height: 6px; background-color: #f1f5f9;">
                                                        <div class="progress-bar" style="width: {{ $pEscaneado }}%; background-color: #64748b;"></div>
                                                    </div>
                                                </div>

                                                <div class="mb-3 kpi-inspectable kpi-clickable" data-kpi="cargados_ecm" data-kpi-title="Embudo: Plataforma ECM" data-campos="cargado_ecm" data-desc="Clic para filtrar expedientes cargados en ECM">
                                                    <div class="d-flex justify-content-between mb-1" style="font-size: 0.76rem;">
                                                        <span class="fw-semibold text-dark">2. Plataforma ECM</span>
                                                        <span class="fw-bold" style="color: #0f172a;">{{ number_format($ecmPipeline['cargados']) }} ({{ $pCargado }}%)</span>
                                                    </div>
                                                    <div class="progress" style="height: 6px; background-color: #f1f5f9;">
                                                        <div class="progress-bar" style="width: {{ $pCargado }}%; background-color: #1e293b;"></div>
                                                    </div>
                                                </div>

                                                <div class="mb-2 kpi-inspectable kpi-clickable" data-kpi="validado_archivo" data-kpi-title="Embudo: Validado Archivo" data-campos="validado_archivo" data-desc="Clic para filtrar expedientes validados en archivo">
                                                    <div class="d-flex justify-content-between mb-1" style="font-size: 0.76rem;">
                                                        <span class="fw-semibold text-dark">3. Validado Archivo</span>
                                                        <span class="fw-bold" style="color: #059669;">{{ number_format($ecmPipeline['validados']) }} ({{ $pValidado }}%)</span>
                                                    </div>
                                                    <div class="progress" style="height: 6px; background-color: #f1f5f9;">
                                                        <div class="progress-bar" style="width: {{ $pValidado }}%; background-color: #059669;"></div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="pt-2 border-top d-flex flex-wrap gap-1 kpi-inspectable" data-campos="estado_conservacion" data-desc="Distribución por estado de conservación físico">
                                                @foreach($estadosConservacion as $estCons => $cantCons)
                                                    <span class="badge bg-light text-dark border fw-normal" style="font-size: 0.68rem;">
                                                        {{ $estCons }}: <strong>{{ $cantCons }}</strong>
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Completitud de Soportes Documentales (7 Anexos) -->
                                <div class="col-12 col-md-6 col-xl-3 pdf-chart-col">
                                    <div class="card border shadow-none h-100 rounded-3" style="border-color: #e2e8f0 !important;">
                                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.7rem; color: #334155; letter-spacing: 0.5px;">Soportes Entregados</h6>
                                            <span class="text-muted pdf-hide-badge" style="font-size: 0.65rem;">Interactivo</span>
                                        </div>
                                        <div class="card-body p-3">
                                            @foreach($anexosStats as $docNombre => $docInfo)
                                                @php $pDoc = $pct($docInfo['ok']); @endphp
                                                <div class="mb-2 kpi-inspectable kpi-clickable" data-kpi="anexo_entregado" data-kpi-valor="{{ $docInfo['campo'] }}" data-kpi-title="Soporte: {{ $docNombre }}" data-campos="{{ $docInfo['campo'] }}" data-desc="Clic para filtrar asociados con {{ $docNombre }} entregado">
                                                    <div class="d-flex justify-content-between" style="font-size: 0.73rem;">
                                                        <span class="text-dark text-truncate pe-2">{{ $docNombre }}</span>
                                                        <span class="fw-semibold text-muted text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $docInfo['ok'] }}/{{ $total }} ({{ $pDoc }}%)</span>
                                                    </div>
                                                    <div class="progress" style="height: 4px; background-color: #f1f5f9;">
                                                        <div class="progress-bar" style="width: {{ $pDoc }}%; background-color: {{ $pDoc >= 80 ? '#059669' : ($pDoc >= 50 ? '#334155' : '#d97706') }};"></div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /accordion -->
        </section><!-- /seccion-estadistica-pdf -->

        <!-- ==========================================
             FILA 3: TABLA DINÁMICA (ÚLTIMOS INGRESOS / EXPLORADOR FILTRADO POR KPI)
             ========================================== -->
        <div id="dynamic-repository-card" class="card border shadow-none mb-5 rounded-3 no-print" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h6 id="repo-table-title" class="fw-bold text-uppercase small m-0" style="color: #334155; letter-spacing: 0.5px;">
                        <i class="fas fa-history me-2 text-secondary"></i> Últimos Ingresos al Repositorio
                    </h6>
                    <span id="repo-active-filter-badge" class="badge bg-dark text-white d-none" style="font-size: 0.72rem; font-weight: 600;">
                        Filtro: --
                    </span>
                    <button type="button" id="btn-clear-kpi-filter" class="btn btn-sm btn-outline-danger py-0 px-2 d-none" style="font-size: 0.72rem;">
                        <i class="fas fa-times me-1"></i> Quitar filtro
                    </button>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 w-100 w-md-auto justify-content-md-end">
                    <div class="input-group input-group-sm" style="max-width: 260px;">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                        <input type="text" id="repo-search-input" class="form-control border-start-0" placeholder="Buscar cédula, nombre, distrito..." autocomplete="off">
                        <button type="button" id="btn-clear-search" class="btn btn-outline-secondary d-none" title="Limpiar búsqueda">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <a href="{{ route('asociados.maestro.index') }}" class="btn btn-sm btn-outline-dark text-nowrap" style="font-size: 0.75rem;">Explorar Directorio</a>
                </div>
            </div>

            <div class="card-body p-0 position-relative">
                <div id="repo-loading-overlay" class="d-none position-absolute top-0 start-0 w-100 h-100 justify-content-center align-items-center" style="background: rgba(255,255,255,0.75); z-index: 10;">
                    <div class="spinner-border spinner-border-sm text-dark me-2" role="status"></div>
                    <span class="small fw-semibold text-dark">Filtrando expedientes...</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0" id="table-asociados">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Cédula</th>
                                <th>Nombre Completo</th>
                                <th>Distrito / Ciudad</th>
                                <th>Rol / Licencia</th>
                                <th>Estado Expediente</th>
                                <th class="text-center pe-4">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="repo-table-body">
                            @forelse($ultimosIngresos as $asociado)
                                <tr data-ubicacion="{{ $asociado->ubicacion_carpeta ?? 'No asignada' }}"
                                    data-caja="{{ $asociado->numero_caja ?? 'N/A' }}"
                                    data-folios="{{ $asociado->cantidad_folios ?? '0' }}"
                                    data-fecha="{{ $asociado->fecha_ingreso_archivo ? \Carbon\Carbon::parse($asociado->fecha_ingreso_archivo)->format('d/m/Y') : 'No registrada' }}"
                                    data-conservacion="{{ $asociado->estado_conservacion ?? 'No evaluado' }}"
                                    data-custodia="{{ $asociado->custodia_actual ?? 'Archivo Central' }}"
                                    data-observaciones="{{ $asociado->observaciones_archivo ?? 'Sin observaciones adicionales.' }}"
                                    data-nombre="{{ $asociado->nombre_completo }}">

                                    <td class="ps-4 fw-bold text-nowrap" style="color: #0f172a; font-variant-numeric: tabular-nums;">{{ $asociado->cedula }}</td>

                                    <td class="fw-bold text-dark nombre-trigger text-nowrap" style="cursor: pointer; position: relative;">
                                        <span title="Ver detalles del archivo físico">{{ $asociado->nombre_completo }}</span>
                                        <i class="fas fa-info-circle text-secondary opacity-50 ms-1 small"></i>
                                    </td>

                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="text-dark fw-semibold">{{ $asociado->distrito?->NOM_DIST ?? $asociado->distrito_actual ?? 'N/A' }}</span>
                                            <small class="text-muted"><i class="fas fa-map-marker-alt me-1 opacity-50"></i>{{ $asociado->ciudad?->nombre ?? $asociado->ciudad_distrito ?? 'Sin ciudad' }}</small>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $asociado->especificacion ?? $asociado->estado_pastor ?? 'No definido' }}</span>
                                        @if($asociado->licencia)
                                            <span class="badge bg-white text-secondary border">{{ $asociado->licencia }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="status-badge-large {{ $asociado->estado == 'Activo' ? 'st-completed' : 'st-danger' }}" style="padding: 0.3rem 0.8rem; font-size: 0.75rem;">
                                            <i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle; margin-right: 3px;"></i> {{ $asociado->estado ?? 'Activo' }}
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('asociados.maestro.show', $asociado->id) }}" class="btn btn-sm btn-light border" title="Auditar Expediente">
                                                <i class="fas fa-folder-open text-dark"></i>
                                            </a>
                                            <a href="{{ route('asociados.maestro.edit', $asociado->id) }}" class="btn btn-sm btn-light border" title="Editar">
                                                <i class="fas fa-pen text-secondary"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-folder-open fs-1 text-light mb-3 d-block"></i>
                                        No hay registros recientes.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="repo-pagination-footer" class="card-footer bg-white border-top py-2 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 d-none">
                <small id="repo-pagination-info" class="text-muted" style="font-size: 0.75rem;">Mostrando 0 de 0</small>
                <nav aria-label="Paginación de filtro KPI">
                    <ul id="repo-pagination-links" class="pagination pagination-sm m-0"></ul>
                </nav>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TOOLTIP FLOTANTE ANTI-DESBORDAMIENTO (MaeAsociado)
         ========================================== -->
    <div id="kpi-field-tooltip" class="kpi-field-tooltip shadow-lg no-print" style="display: none;">
        <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
            <span class="text-uppercase fw-bold" style="font-size: 0.6rem; letter-spacing: 0.8px; color: #94a3b8;">
                <i class="fas fa-database me-1"></i> MaeAsociado
            </span>
            <button type="button" id="copy-field-btn" class="btn btn-sm py-0 px-1 border-0" style="font-size: 0.66rem; color: #cbd5e1;" title="Copiar nombre de columna">
                <i class="far fa-copy me-1"></i><span id="copy-field-text">Copiar</span>
            </button>
        </div>
        <code id="kpi-field-code" class="d-block fw-semibold" style="font-size: 0.78rem; color: #f8fafc; word-break: break-word; line-height: 1.3;">--</code>
        <div id="kpi-field-desc" class="mt-1 pt-1 border-top" style="font-size: 0.67rem; color: #cbd5e1; border-color: #334155 !important; line-height: 1.25;">--</div>
    </div>

    <!-- ==========================================
         TARJETA FLOTANTE (HOVER PREVIEW CARD)
         ========================================== -->
    <div id="archive-preview-card" class="archive-preview-card shadow-lg border-0 no-print" style="display: none;">
        <div class="preview-header bg-dark text-white p-3 rounded-top d-flex align-items-center">
            <i class="fas fa-box-archive fa-2x me-3 text-info"></i>
            <div>
                <span class="preview-tag text-uppercase" style="font-size: 0.65rem; letter-spacing: 1px; color: #adb5bd;">Expediente Físico</span>
                <h6 id="p-nombre" class="preview-title m-0 fw-bold">Nombre Asociado</h6>
            </div>
        </div>
        <div class="preview-body p-3 bg-white rounded-bottom">
            <div class="preview-grid d-grid gap-3 mb-3" style="grid-template-columns: 1fr 1fr;">
                <div class="p-item">
                    <span class="p-label d-block text-muted small"><i class="fas fa-folder me-1 text-warning"></i> Ubicación</span>
                    <strong id="p-ubicacion" class="text-dark">--</strong>
                </div>
                <div class="p-item">
                    <span class="p-label d-block text-muted small"><i class="fas fa-box me-1 text-warning"></i> N° Caja</span>
                    <strong id="p-caja" class="text-dark">--</strong>
                </div>
                <div class="p-item">
                    <span class="p-label d-block text-muted small"><i class="fas fa-file-lines me-1 text-primary"></i> Folios</span>
                    <strong id="p-folios" class="text-dark">--</strong>
                </div>
                <div class="p-item">
                    <span class="p-label d-block text-muted small"><i class="fas fa-calendar-day me-1 text-primary"></i> Ingreso</span>
                    <strong id="p-fecha" class="text-dark">--</strong>
                </div>
            </div>
            <hr class="text-muted opacity-25 my-2">
            <div class="mb-2 d-flex justify-content-between align-items-center">
                <span class="p-label text-muted small"><i class="fas fa-shield-heart me-1"></i> Conservación</span>
                <div id="p-conservacion" class="badge">--</div>
            </div>
            <div class="mb-2 d-flex justify-content-between align-items-center">
                <span class="p-label text-muted small"><i class="fas fa-user-shield me-1"></i> Custodia</span>
                <strong id="p-custodia" class="text-dark small">--</strong>
            </div>
            <div class="preview-notes bg-light p-2 rounded mt-2 border">
                <span class="p-label text-muted small fw-bold d-block mb-1">Observaciones:</span>
                <p id="p-observaciones" class="m-0 small text-dark fst-italic">--</p>
            </div>
        </div>
    </div>

    @include('asociados.partials.styles')

    <!-- ESTILOS EJECUTIVOS, ACORDEÓN, TOOLTIP Y PDF -->
    <style>
        /* Barra superior plana y limpia */
        .ecm-top-menubar .ecm-nav-link {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.65rem;
            border-radius: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .ecm-top-menubar .ecm-nav-link:hover {
            background-color: #f1f5f9;
            color: #0f172a;
        }
        .ecm-top-menubar .ecm-nav-link.active {
            background-color: #0f172a;
            color: #ffffff;
        }

        .exec-board {
            background-color: #f8fafc !important;
        }

        /* Acordeón Corporativo Minimalista */
        .exec-accordion .exec-acc-item {
            background-color: #ffffff;
            border: 1px solid #e2e8f0 !important;
            border-radius: 8px !important;
            overflow: hidden;
        }
        .exec-accordion .exec-acc-btn {
            background-color: #ffffff;
            color: #0f172a;
            padding: 0.65rem 1rem;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            box-shadow: none !important;
        }
        .exec-accordion .exec-acc-btn:not(.collapsed) {
            background-color: #f8fafc;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
        }
        .exec-accordion .exec-acc-btn::after {
            background-size: 0.85rem;
            width: 0.85rem;
            height: 0.85rem;
        }
        .exec-acc-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #0f172a;
            color: #ffffff;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 4px;
            margin-right: 0.6rem;
            font-variant-numeric: tabular-nums;
        }
        .exec-acc-summary {
            font-size: 0.72rem;
            font-weight: 500;
            text-transform: none;
            letter-spacing: 0;
            color: #64748b;
        }

        /* Tarjetas KPI Minimalistas */
        .kpi-exec {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 0.65rem 0.8rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }
        .kpi-clickable {
            cursor: pointer !important;
        }
        .kpi-exec:hover {
            border-color: #94a3b8;
            background-color: #fcfdfe;
        }
        .kpi-exec.kpi-active-filter {
            border-color: #0f172a !important;
            background-color: #f1f5f9 !important;
            box-shadow: inset 0 0 0 1px #0f172a;
        }
        .kpi-inspectable.kpi-active-filter {
            background-color: #e2e8f0 !important;
            outline: 1px solid #0f172a;
        }
        .kpi-exec.accent-emerald { border-top: 2px solid #059669; }
        .kpi-exec.accent-rose    { border-top: 2px solid #e11d48; }
        .kpi-exec.accent-amber   { border-top: 2px solid #d97706; }
        .kpi-exec.accent-slate   { border-top: 2px solid #1e293b; }

        .kpi-exec-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 0.25rem;
        }
        .kpi-exec-label {
            font-size: 0.68rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .kpi-exec-val {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.3px;
        }
        .kpi-exec-val.kpi-exec-text {
            font-size: 1.02rem;
            padding: 0.14rem 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .kpi-exec-sep {
            font-size: 0.85rem;
            font-weight: 500;
            color: #94a3b8;
        }
        .kpi-exec-foot {
            font-size: 0.68rem;
            color: #94a3b8;
            margin-top: 0.22rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .kpi-exec-tag {
            font-size: 0.63rem;
            font-weight: 600;
            padding: 1px 6px;
            border-radius: 4px;
            background: #f1f5f9;
            color: #475569;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }
        .kpi-exec-tag.tag-emerald { background: #ecfdf5; color: #047857; }
        .kpi-exec-tag.tag-rose    { background: #fff1f2; color: #be123c; }
        .kpi-exec-tag.tag-amber   { background: #fffbeb; color: #b45309; }

        .kpi-inspectable {
            border-radius: 4px;
            padding: 3px 5px;
            margin: 0 -5px;
            transition: background-color 0.12s ease;
        }
        .kpi-inspectable:hover {
            background-color: #f8fafc;
        }

        /* Tooltip Flotante Fixed */
        .kpi-field-tooltip {
            position: fixed;
            z-index: 10500;
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid #334155;
            border-radius: 7px;
            padding: 0.5rem 0.7rem;
            width: max-content;
            max-width: min(310px, calc(100vw - 24px));
            pointer-events: auto;
        }

        .archive-preview-card {
            position: fixed;
            z-index: 10400;
            width: min(320px, calc(100vw - 24px));
            background: #fff;
            border-radius: 8px;
            pointer-events: none;
            transition: opacity 0.15s ease-in-out;
        }

        /* Paginación sobria corporativa */
        .pagination .page-link {
            color: #0f172a;
            border-color: #e2e8f0;
            font-size: 0.75rem;
        }
        .pagination .page-item.active .page-link {
            background-color: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }

        /* =====================================================================
           SANDBOX AISLADO EN (0,0) DEL BODY PARA CAPTURA DE PDF SIN SIDEBAR
           ===================================================================== */
        .pdf-sandbox-wrapper {
            position: absolute;
            top: 0;
            left: 0;
            width: 980px;
            background: #ffffff;
            z-index: -1;
            pointer-events: none;
        }
        .pdf-export-mode {
            width: 980px !important;
            max-width: 980px !important;
            background: #ffffff !important;
            padding: 8px 10px !important;
            margin: 0 !important;
            box-sizing: border-box !important;
        }
        .pdf-export-mode .pdf-only-header {
            display: block !important;
        }
        .pdf-export-mode .accordion-collapse {
            display: block !important;
            height: auto !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
        .pdf-export-mode .exec-acc-item {
            overflow: visible !important;
            margin-bottom: 10px !important;
            border: 1px solid #cbd5e1 !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
        .pdf-export-mode .exec-acc-btn {
            padding: 0.45rem 0.8rem !important;
            background-color: #f8fafc !important;
            border-bottom: 1px solid #cbd5e1 !important;
        }
        .pdf-export-mode .exec-acc-btn::after,
        .pdf-export-mode .pdf-hide-badge {
            display: none !important;
        }
        .pdf-export-mode .accordion-body {
            padding: 0.65rem !important;
        }
        .pdf-export-mode .row-cols-xl-6 > * {
            flex: 0 0 auto !important;
            width: 33.333333% !important;
            max-width: 33.333333% !important;
        }
        .pdf-export-mode .text-truncate,
        .pdf-export-mode .kpi-exec-label,
        .pdf-export-mode .kpi-exec-foot,
        .pdf-export-mode .kpi-exec-val.kpi-exec-text {
            white-space: normal !important;
            overflow: visible !important;
            text-overflow: clip !important;
        }
        .pdf-export-mode .kpi-exec {
            padding: 0.5rem 0.7rem !important;
            border-color: #cbd5e1 !important;
        }
        .pdf-export-mode .pdf-charts-row {
            display: flex !important;
            flex-wrap: wrap !important;
        }
        .pdf-export-mode .pdf-chart-col {
            flex: 0 0 50% !important;
            width: 50% !important;
            max-width: 50% !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
        .pdf-export-mode .chart-box-wrap {
            height: 220px !important;
            padding: 8px !important;
        }

        @media print {
            @page {
                size: letter landscape;
                margin: 10mm;
            }
            html, body {
                background: #ffffff !important;
                height: auto !important;
                overflow: visible !important;
            }
            nav, aside, .sidebar, .navbar, .index-header, .no-print,
            .exec-accordion .exec-acc-btn::after,
            .pdf-hide-badge {
                display: none !important;
            }
            .task-index-wrapper, .exec-board, main, .container, .container-fluid {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                background: #ffffff !important;
                overflow: visible !important;
            }
            .pdf-only-header {
                display: block !important;
            }
            .exec-accordion .accordion-collapse {
                display: block !important;
                height: auto !important;
                visibility: visible !important;
                opacity: 1 !important;
            }
            .exec-acc-item {
                break-inside: avoid;
                page-break-inside: avoid;
                margin-bottom: 10px !important;
                border: 1px solid #cbd5e1 !important;
            }
            .exec-acc-item .row-cols-xl-6 > * {
                flex: 0 0 auto !important;
                width: 33.333333% !important;
            }
            .pdf-chart-col {
                flex: 0 0 50% !important;
                width: 50% !important;
                max-width: 50% !important;
            }
            .text-truncate,
            .kpi-exec-label,
            .kpi-exec-foot,
            .kpi-exec-val.kpi-exec-text {
                white-space: normal !important;
                overflow: visible !important;
                text-overflow: clip !important;
            }
        }
    </style>

    <!-- ==========================================
         SCRIPTS: TODOS LOS KPIS Y GRÁFICOS INTERACTIVOS + PDF
         ========================================== -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Chart.defaults.font.family = "'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
            Chart.defaults.color = '#64748b';

            const filterEndpoint = @json(route('asociados.dashboard'));

            const filterState = {
                kpi: null,
                valor: null,
                titulo: null,
                search: '',
                page: 1
            };

            const tableTitleEl      = document.getElementById('repo-table-title');
            const filterBadgeEl     = document.getElementById('repo-active-filter-badge');
            const clearFilterBtn    = document.getElementById('btn-clear-kpi-filter');
            const searchInputEl     = document.getElementById('repo-search-input');
            const clearSearchBtn    = document.getElementById('btn-clear-search');
            const tableBodyEl       = document.getElementById('repo-table-body');
            const loadingOverlayEl  = document.getElementById('repo-loading-overlay');
            const paginationFooter  = document.getElementById('repo-pagination-footer');
            const paginationInfoEl  = document.getElementById('repo-pagination-info');
            const paginationLinksEl = document.getElementById('repo-pagination-links');
            const repoCardEl        = document.getElementById('dynamic-repository-card');
            const clickableKpis     = document.querySelectorAll('.kpi-clickable');

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function actualizarResaltadoKpiActivo() {
                clickableKpis.forEach(el => {
                    const elKpi   = el.getAttribute('data-kpi');
                    const elValor = el.getAttribute('data-kpi-valor') || null;
                    const isMatch = filterState.kpi === elKpi && (filterState.valor || null) === elValor;
                    el.classList.toggle('kpi-active-filter', isMatch);
                });
            }

            async function cargarTablaFiltrada(scrollToTable = false) {
                const params = new URLSearchParams();
                params.append('ajax_filter', '1');

                if (filterState.kpi) {
                    params.append('kpi', filterState.kpi);
                }
                if (filterState.valor) {
                    params.append('valor', filterState.valor);
                }
                if (filterState.search.trim() !== '') {
                    params.append('search', filterState.search.trim());
                }
                params.append('page', filterState.page);

                loadingOverlayEl.classList.remove('d-none');
                loadingOverlayEl.classList.add('d-flex');

                try {
                    const response = await fetch(`${filterEndpoint}?${params.toString()}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (!response.ok) {
                        throw new Error(`Error HTTP ${response.status}`);
                    }

                    const res = await response.json();

                    if (filterState.kpi) {
                        tableTitleEl.innerHTML = `<i class="fas fa-filter me-2 text-dark"></i> Expedientes Filtrados (${res.total})`;
                        filterBadgeEl.textContent = filterState.titulo || filterState.kpi;
                        filterBadgeEl.classList.remove('d-none');
                        clearFilterBtn.classList.remove('d-none');
                    } else if (filterState.search.trim() !== '') {
                        tableTitleEl.innerHTML = `<i class="fas fa-search me-2 text-dark"></i> Resultados de Búsqueda (${res.total})`;
                        filterBadgeEl.classList.add('d-none');
                        clearFilterBtn.classList.add('d-none');
                    } else {
                        tableTitleEl.innerHTML = `<i class="fas fa-history me-2 text-secondary"></i> Últimos Ingresos al Repositorio`;
                        filterBadgeEl.classList.add('d-none');
                        clearFilterBtn.classList.add('d-none');
                    }

                    if (!res.data || res.data.length === 0) {
                        tableBodyEl.innerHTML = `
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-folder-open fs-2 text-light mb-2 d-block"></i>
                                    No se encontraron expedientes para este criterio.
                                </td>
                            </tr>
                        `;
                    } else {
                        tableBodyEl.innerHTML = res.data.map(item => `
                            <tr data-ubicacion="${escapeHtml(item.ubicacion)}"
                                data-caja="${escapeHtml(item.caja)}"
                                data-folios="${escapeHtml(item.folios)}"
                                data-fecha="${escapeHtml(item.fecha_ingreso)}"
                                data-conservacion="${escapeHtml(item.conservacion)}"
                                data-custodia="${escapeHtml(item.custodia)}"
                                data-observaciones="${escapeHtml(item.observaciones)}"
                                data-nombre="${escapeHtml(item.nombre_completo)}">
                                <td class="ps-4 fw-bold text-nowrap" style="color: #0f172a; font-variant-numeric: tabular-nums;">${escapeHtml(item.cedula)}</td>
                                <td class="fw-bold text-dark nombre-trigger text-nowrap" style="cursor: pointer; position: relative;">
                                    <span title="Ver detalles del archivo físico">${escapeHtml(item.nombre_completo)}</span>
                                    <i class="fas fa-info-circle text-secondary opacity-50 ms-1 small"></i>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="text-dark fw-semibold">${escapeHtml(item.distrito_nombre)}</span>
                                        <small class="text-muted"><i class="fas fa-map-marker-alt me-1 opacity-50"></i>${escapeHtml(item.ciudad_nombre)}</small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">${escapeHtml(item.especificacion)}</span>
                                    ${item.licencia ? `<span class="badge bg-white text-secondary border">${escapeHtml(item.licencia)}</span>` : ''}
                                </td>
                                <td>
                                    <span class="status-badge-large ${item.estado === 'Activo' ? 'st-completed' : 'st-danger'}" style="padding: 0.3rem 0.8rem; font-size: 0.75rem;">
                                        <i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle; margin-right: 3px;"></i> ${escapeHtml(item.estado)}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="btn-group" role="group">
                                        <a href="${escapeHtml(item.show_url)}" class="btn btn-sm btn-light border" title="Auditar Expediente">
                                            <i class="fas fa-folder-open text-dark"></i>
                                        </a>
                                        <a href="${escapeHtml(item.edit_url)}" class="btn btn-sm btn-light border" title="Editar">
                                            <i class="fas fa-pen text-secondary"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        `).join('');
                    }

                    if (res.is_filtered && res.total > 0) {
                        paginationFooter.classList.remove('d-none');
                        paginationInfoEl.textContent = `Mostrando ${res.from} a ${res.to} de ${res.total} registros`;
                        renderPaginationLinks(res.current_page, res.last_page);
                    } else {
                        paginationFooter.classList.add('d-none');
                        paginationLinksEl.innerHTML = '';
                    }

                    if (scrollToTable && repoCardEl) {
                        repoCardEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                } catch (err) {
                    console.error('Error filtrando tabla del dashboard:', err);
                    tableBodyEl.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center py-4 text-danger">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                No se pudo cargar el filtro (${escapeHtml(err.message)}). Verifique la consola o recargue la página.
                            </td>
                        </tr>
                    `;
                } finally {
                    loadingOverlayEl.classList.add('d-none');
                    loadingOverlayEl.classList.remove('d-flex');
                }
            }

            function renderPaginationLinks(current, last) {
                if (last <= 1) {
                    paginationLinksEl.innerHTML = '';
                    return;
                }

                let html = '';
                html += `<li class="page-item ${current === 1 ? 'disabled' : ''}">
                            <button type="button" class="page-link" data-page="${current - 1}">&laquo;</button>
                         </li>`;

                const startPage = Math.max(1, current - 2);
                const endPage   = Math.min(last, current + 2);

                for (let p = startPage; p <= endPage; p++) {
                    html += `<li class="page-item ${p === current ? 'active' : ''}">
                                <button type="button" class="page-link" data-page="${p}">${p}</button>
                             </li>`;
                }

                html += `<li class="page-item ${current === last ? 'disabled' : ''}">
                            <button type="button" class="page-link" data-page="${current + 1}">&raquo;</button>
                         </li>`;

                paginationLinksEl.innerHTML = html;
            }

            paginationLinksEl.addEventListener('click', function (e) {
                const btn = e.target.closest('button[data-page]');
                if (!btn || btn.parentElement.classList.contains('disabled')) return;
                filterState.page = parseInt(btn.getAttribute('data-page'), 10);
                cargarTablaFiltrada(false);
            });

            function activarFiltroUnificado(kpi, valor, titulo) {
                const valorNorm = valor || null;
                if (filterState.kpi === kpi && (filterState.valor || null) === valorNorm) {
                    filterState.kpi = null;
                    filterState.valor = null;
                    filterState.titulo = null;
                } else {
                    filterState.kpi = kpi;
                    filterState.valor = valorNorm;
                    filterState.titulo = titulo;
                }
                filterState.page = 1;
                actualizarResaltadoKpiActivo();
                cargarTablaFiltrada(true);
            }

            clickableKpis.forEach(el => {
                el.addEventListener('click', function () {
                    const kpi    = this.getAttribute('data-kpi');
                    const valor  = this.getAttribute('data-kpi-valor') || null;
                    const titulo = this.getAttribute('data-kpi-title') || kpi;
                    activarFiltroUnificado(kpi, valor, titulo);
                });
            });

            let searchDebounce = null;
            searchInputEl.addEventListener('input', function () {
                clearTimeout(searchDebounce);
                clearSearchBtn.classList.toggle('d-none', this.value.trim() === '');
                searchDebounce = setTimeout(() => {
                    filterState.search = this.value;
                    filterState.page = 1;
                    cargarTablaFiltrada(false);
                }, 320);
            });

            clearSearchBtn.addEventListener('click', function () {
                searchInputEl.value = '';
                clearSearchBtn.classList.add('d-none');
                filterState.search = '';
                filterState.page = 1;
                cargarTablaFiltrada(false);
            });

            clearFilterBtn.addEventListener('click', function () {
                filterState.kpi = null;
                filterState.valor = null;
                filterState.titulo = null;
                filterState.page = 1;
                actualizarResaltadoKpiActivo();
                cargarTablaFiltrada(false);
            });

            let ministerialChartInstance = null;
            let licenciasChartInstance   = null;

            const ministerialColors = ['#0f172a', '#475569', '#059669', '#94a3b8', '#cbd5e1', '#334155', '#0284c7', '#7c3aed', '#e11d48', '#d97706'];
            const licenciasColors   = ['#1e293b', '#059669', '#64748b', '#d97706', '#cbd5e1', '#475569', '#0284c7'];

            const ministerialData = @json($especificaciones);
            const ministerialCanvas = document.getElementById('ministerialChart');
            if (ministerialCanvas && Object.keys(ministerialData).length > 0) {
                ministerialChartInstance = new Chart(ministerialCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(ministerialData),
                        datasets: [{
                            data: Object.values(ministerialData),
                            backgroundColor: ministerialColors,
                            borderWidth: 2,
                            borderColor: '#ffffff',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        cutout: '72%',
                        onClick: (event, elements, chart) => {
                            if (elements.length > 0) {
                                const label = chart.data.labels[elements[0].index];
                                activarFiltroUnificado('especificacion', label, `Rol: ${label}`);
                            }
                        },
                        onHover: (event, elements) => {
                            event.native.target.style.cursor = elements.length > 0 ? 'pointer' : 'default';
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, boxWidth: 7, padding: 8, font: { size: 10 } }
                            }
                        }
                    }
                });
            }

            const licenciasData = @json($licencias);
            const licenciasCanvas = document.getElementById('licenciasChart');
            if (licenciasCanvas && Object.keys(licenciasData).length > 0) {
                licenciasChartInstance = new Chart(licenciasCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(licenciasData),
                        datasets: [{
                            data: Object.values(licenciasData),
                            backgroundColor: licenciasColors,
                            borderWidth: 2,
                            borderColor: '#ffffff',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        cutout: '72%',
                        onClick: (event, elements, chart) => {
                            if (elements.length > 0) {
                                const label = chart.data.labels[elements[0].index];
                                activarFiltroUnificado('licencia', label, `Licencia: ${label}`);
                            }
                        },
                        onHover: (event, elements) => {
                            event.native.target.style.cursor = elements.length > 0 ? 'pointer' : 'default';
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, boxWidth: 7, padding: 8, font: { size: 10 } }
                            }
                        }
                    }
                });
            }

            const collapseCat05 = document.getElementById('collapseCat05');
            if (collapseCat05) {
                collapseCat05.addEventListener('shown.bs.collapse', function () {
                    if (ministerialChartInstance) ministerialChartInstance.resize();
                    if (licenciasChartInstance) licenciasChartInstance.resize();
                });
            }

            function renderOffscreenDoughnutDataUrl(dataObj, colors, width = 440, height = 215) {
                const keys = Object.keys(dataObj || {});
                if (keys.length === 0) return null;

                const offCanvas = document.createElement('canvas');
                offCanvas.width  = width;
                offCanvas.height = height;

                const values = Object.values(dataObj);
                const sum = values.reduce((acc, v) => acc + Number(v || 0), 0);
                const manyItems = keys.length > 7;

                const labelsWithValues = keys.map((k, idx) => {
                    const val = Number(values[idx] || 0);
                    const pct = sum > 0 ? Math.round((val / sum) * 100) : 0;
                    return `${k}: ${val} (${pct}%)`;
                });

                const tempChart = new Chart(offCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: labelsWithValues,
                        datasets: [{
                            data: values,
                            backgroundColor: colors,
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: false,
                        maintainAspectRatio: false,
                        animation: false,
                        devicePixelRatio: 2,
                        cutout: '64%',
                        layout: {
                            padding: { top: 4, bottom: 4, left: 4, right: 4 }
                        },
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    usePointStyle: true,
                                    boxWidth: 7,
                                    padding: manyItems ? 5 : 9,
                                    color: '#1e293b',
                                    font: { size: manyItems ? 9 : 10.5, weight: '600' }
                                }
                            }
                        }
                    }
                });

                const dataUrl = offCanvas.toDataURL('image/png', 1.0);
                tempChart.destroy();
                return dataUrl;
            }

            const exportPdfBtn = document.getElementById('btn-export-stats-pdf');
            if (exportPdfBtn) {
                exportPdfBtn.addEventListener('click', async function () {
                    const statsSection = document.getElementById('seccion-estadistica-pdf');
                    const originalHtml = this.innerHTML;
                    this.disabled = true;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> <span>Generando PDF...</span>';

                    let sandbox = null;

                    try {
                        const clone = statsSection.cloneNode(true);
                        clone.removeAttribute('id');
                        clone.classList.add('pdf-export-mode');

                        const chartConfigs = [
                            { canvasId: 'ministerialChart', data: ministerialData, colors: ministerialColors },
                            { canvasId: 'licenciasChart',   data: licenciasData,   colors: licenciasColors }
                        ];

                        chartConfigs.forEach(cfg => {
                            const clonedCanvas = clone.querySelector(`#${cfg.canvasId}`);
                            if (!clonedCanvas) return;

                            const imgDataUrl = renderOffscreenDoughnutDataUrl(cfg.data, cfg.colors, 440, 215);
                            if (imgDataUrl) {
                                const img = document.createElement('img');
                                img.src = imgDataUrl;
                                img.style.width = '100%';
                                img.style.height = '210px';
                                img.style.objectFit = 'contain';
                                img.style.display = 'block';
                                clonedCanvas.replaceWith(img);
                            }
                        });

                        sandbox = document.createElement('div');
                        sandbox.className = 'pdf-sandbox-wrapper';
                        sandbox.appendChild(clone);
                        document.body.appendChild(sandbox);

                        await new Promise(resolve => setTimeout(resolve, 120));

                        if (typeof html2pdf !== 'undefined') {
                            const opt = {
                                margin:      [7, 7, 7, 7],
                                filename:    'reporte_estadistico_ecm_{{ now()->format("Y_m_d_His") }}.pdf',
                                image:       { type: 'png', quality: 1.0 },
                                html2canvas: {
                                    scale: 2,
                                    useCORS: true,
                                    backgroundColor: '#ffffff',
                                    x: 0,
                                    y: 0,
                                    scrollX: 0,
                                    scrollY: 0,
                                    width: 980,
                                    windowWidth: 980
                                },
                                jsPDF:       { unit: 'mm', format: 'letter', orientation: 'landscape' },
                                pagebreak:   { mode: ['avoid-all', 'css', 'legacy'] }
                            };

                            await html2pdf().set(opt).from(clone).save();
                        } else {
                            window.print();
                        }
                    } catch (error) {
                        console.error('Error exportando PDF con html2pdf, usando impresión nativa:', error);
                        window.print();
                    } finally {
                        if (sandbox && sandbox.parentNode) {
                            sandbox.parentNode.removeChild(sandbox);
                        }
                        this.disabled = false;
                        this.innerHTML = originalHtml;
                    }
                });
            }

            const fieldTooltip = document.getElementById('kpi-field-tooltip');
            const fieldCodeEl  = document.getElementById('kpi-field-code');
            const fieldDescEl  = document.getElementById('kpi-field-desc');
            const copyBtn      = document.getElementById('copy-field-btn');
            const copyTextEl   = document.getElementById('copy-field-text');
            const inspectables = document.querySelectorAll('[data-campos]');
            let hideTimeout    = null;

            function positionSmartTooltip(e) {
                const margin = 12;
                const offset = 14;
                const vw = window.innerWidth;
                const vh = window.innerHeight;

                const rect = fieldTooltip.getBoundingClientRect();
                const tw = rect.width || 240;
                const th = rect.height || 70;

                let left = e.clientX + offset;
                if (left + tw > vw - margin) {
                    left = e.clientX - tw - offset;
                }
                left = Math.max(margin, Math.min(left, vw - tw - margin));

                let top = e.clientY - th - offset;
                if (top < margin) {
                    top = e.clientY + offset;
                }
                top = Math.max(margin, Math.min(top, vh - th - margin));

                fieldTooltip.style.left = left + 'px';
                fieldTooltip.style.top  = top + 'px';
            }

            inspectables.forEach(el => {
                el.addEventListener('mouseenter', function (e) {
                    clearTimeout(hideTimeout);
                    fieldCodeEl.textContent = this.getAttribute('data-campos');
                    fieldDescEl.textContent = this.getAttribute('data-desc') || 'Campo del modelo MaeAsociado';
                    copyTextEl.textContent  = 'Copiar';
                    fieldTooltip.style.display = 'block';
                    positionSmartTooltip(e);
                });

                el.addEventListener('mousemove', function (e) {
                    positionSmartTooltip(e);
                });

                el.addEventListener('mouseleave', function () {
                    hideTimeout = setTimeout(() => {
                        fieldTooltip.style.display = 'none';
                    }, 180);
                });
            });

            fieldTooltip.addEventListener('mouseenter', () => clearTimeout(hideTimeout));
            fieldTooltip.addEventListener('mouseleave', () => { fieldTooltip.style.display = 'none'; });

            copyBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const textToCopy = fieldCodeEl.textContent.trim();
                if (!textToCopy || textToCopy === '--') return;

                navigator.clipboard.writeText(textToCopy).then(() => {
                    copyTextEl.textContent = 'Copiado';
                    setTimeout(() => { copyTextEl.textContent = 'Copiar'; }, 1200);
                });
            });

            const previewCard = document.getElementById('archive-preview-card');

            tableBodyEl.addEventListener('mouseover', function (e) {
                const trigger = e.target.closest('.nombre-trigger');
                if (!trigger) return;

                const row = trigger.closest('tr');
                if (!row) return;

                document.getElementById('p-nombre').textContent = row.getAttribute('data-nombre');
                document.getElementById('p-ubicacion').textContent = row.getAttribute('data-ubicacion');
                document.getElementById('p-caja').textContent = row.getAttribute('data-caja');
                document.getElementById('p-folios').textContent = row.getAttribute('data-folios');
                document.getElementById('p-fecha').textContent = row.getAttribute('data-fecha');
                document.getElementById('p-custodia').textContent = row.getAttribute('data-custodia');
                document.getElementById('p-observaciones').textContent = row.getAttribute('data-observaciones');

                const conservacion = row.getAttribute('data-conservacion') || '';
                const pConservacion = document.getElementById('p-conservacion');
                pConservacion.textContent = conservacion.toUpperCase();

                pConservacion.className = 'badge fw-bold p-1 px-2 ';
                if (conservacion.toLowerCase().includes('buen') || conservacion.toLowerCase().includes('óptim')) {
                    pConservacion.classList.add('bg-success-light', 'text-success', 'border', 'border-success');
                } else if (conservacion.toLowerCase().includes('regular') || conservacion.toLowerCase().includes('escas')) {
                    pConservacion.classList.add('bg-warning-light', 'text-warning', 'border', 'border-warning');
                } else {
                    pConservacion.classList.add('bg-danger-light', 'text-danger', 'border', 'border-danger');
                }

                previewCard.style.display = 'block';
                previewCard.style.opacity = '1';
            });

            tableBodyEl.addEventListener('mousemove', function (e) {
                if (!e.target.closest('.nombre-trigger')) return;

                const margin = 12;
                const cardWidth = previewCard.offsetWidth || 320;
                const cardHeight = previewCard.offsetHeight || 240;

                let leftPos = e.clientX + 18;
                if (leftPos + cardWidth > window.innerWidth - margin) {
                    leftPos = e.clientX - cardWidth - 18;
                }
                leftPos = Math.max(margin, Math.min(leftPos, window.innerWidth - cardWidth - margin));

                let topPos = e.clientY - (cardHeight / 2);
                topPos = Math.max(margin, Math.min(topPos, window.innerHeight - cardHeight - margin));

                previewCard.style.left = leftPos + 'px';
                previewCard.style.top = topPos + 'px';
            });

            tableBodyEl.addEventListener('mouseout', function (e) {
                const trigger = e.target.closest('.nombre-trigger');
                if (!trigger) return;
                if (trigger.contains(e.relatedTarget)) return;

                previewCard.style.opacity = '0';
                setTimeout(() => { if (previewCard.style.opacity === '0') previewCard.style.display = 'none'; }, 150);
            });
        });
    </script>
</x-base-layout>
