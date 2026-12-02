<x-base-layout>
    <div class="task-index-wrapper exec-board" style="min-height: 100vh;">
        <!-- ==========================================
             HEADER DEL COMMAND CENTER (RESPONSIVE)
             ========================================== -->
        <header class="index-header mb-4 pb-3 border-bottom d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div class="header-titles">
                <span class="system-tag text-uppercase fw-semibold d-inline-block mb-1" style="color: #475569; letter-spacing: 1px; font-size: 0.72rem;">
                    <i class="fas fa-chart-line me-1"></i> BI &amp; Gobierno Documental
                </span>
                <h1 class="main-title fw-bold mb-1" style="color: #0f172a; letter-spacing: -0.5px;">Tablero Estratégico ECM</h1>
                <p class="main-subtitle text-muted mb-0" style="font-size: 0.84rem;">
                    Indicadores ministeriales, trazabilidad digital y auditoría topográfica.
                    <span class="d-none d-md-inline text-secondary fst-italic"> · Pase el cursor sobre cualquier KPI para ver su columna en <code>MaeAsociado</code>.</span>
                </p>
            </div>
            <div class="header-actions d-flex flex-wrap gap-2 w-100 w-lg-auto justify-content-start justify-content-lg-end no-print">
                <button type="button" id="btn-export-stats-pdf" class="btn-ghost-corporate shadow-sm" title="Abre todas las categorías y descarga el reporte estadístico en PDF">
                    <i class="fas fa-file-pdf text-danger me-1"></i> <span>Exportar Estadísticas PDF</span>
                </button>
                <a href="{{ route('asociados.maestro.create') }}" class="btn-corporate-black shadow-sm">
                    <i class="fas fa-folder-plus me-1"></i> <span>Nuevo Expediente</span>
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
            <!-- Encabezado exclusivo visible al exportar PDF -->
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
                     CATEGORÍA 01: POBLACIÓN Y ESTATUS MINISTERIAL (ÚNICA DESPLEGADA AL INICIO)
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
                                    <a href="{{ route('asociados.maestro.index') }}" class="kpi-exec-link">
                                        <div class="kpi-exec" data-campos="id" data-desc="Conteo total de expedientes en mae_asociados">
                                            <div class="kpi-exec-head">
                                                <span class="kpi-exec-label">Población Total</span>
                                                <span class="kpi-exec-tag">100%</span>
                                            </div>
                                            <div class="kpi-exec-val">{{ number_format($total) }}</div>
                                            <div class="kpi-exec-foot">Registros en directorio</div>
                                        </div>
                                    </a>
                                </div>

                                <!-- 2. Expedientes Activos -->
                                <div class="col">
                                    <a href="{{ route('asociados.maestro.index', ['filter' => 'activos']) }}" class="kpi-exec-link">
                                        <div class="kpi-exec accent-emerald" data-campos="estado" data-desc="Registros con estado Activo o Vigente">
                                            <div class="kpi-exec-head">
                                                <span class="kpi-exec-label">Estado Activo</span>
                                                <span class="kpi-exec-tag tag-emerald">{{ $pct($activosCount) }}%</span>
                                            </div>
                                            <div class="kpi-exec-val">{{ number_format($activosCount) }}</div>
                                            <div class="kpi-exec-foot">Activo / Vigente</div>
                                        </div>
                                    </a>
                                </div>

                                <!-- 3. Inactivos / Retirados -->
                                <div class="col">
                                    <a href="{{ route('asociados.maestro.index', ['filter' => 'inactivos']) }}" class="kpi-exec-link">
                                        <div class="kpi-exec accent-rose" data-campos="estado" data-desc="Registros con estado Inactivo, Retirado o Suspendido">
                                            <div class="kpi-exec-head">
                                                <span class="kpi-exec-label">Inactivos / Ret.</span>
                                                <span class="kpi-exec-tag tag-rose">{{ $pct($inactivosCount) }}%</span>
                                            </div>
                                            <div class="kpi-exec-val">{{ number_format($inactivosCount) }}</div>
                                            <div class="kpi-exec-foot">Inactivo / Retirado / Susp.</div>
                                        </div>
                                    </a>
                                </div>

                                <!-- 4. Pastor Activo -->
                                <div class="col">
                                    <div class="kpi-exec" data-campos="estado_pastor" data-desc="Estatus ministerial activo en ejercicio">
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
                                    <div class="kpi-exec" data-campos="especificacion" data-desc="Clasificación o cargo ministerial predominante">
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
                                    <div class="kpi-exec" data-campos="licencia" data-desc="Asociados con tipo de licencia pastoral asignada">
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
                     CATEGORÍA 02: DEMOGRAFÍA, NÚCLEO FAMILIAR Y COBERTURA (INICIA CONTRAÍDA)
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
                                    <div class="kpi-exec" data-campos="cedula_esposa, nombre_esposa" data-desc="Expedientes con documento de cónyuge registrado">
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
                                    <div class="kpi-exec" data-campos="estado_civil" data-desc="Estado civil con mayor frecuencia en el directorio">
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
                                    <div class="kpi-exec" data-campos="fecha_nacimiento" data-desc="Promedio de edad calculado desde fecha_nacimiento">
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
                                    <div class="kpi-exec" data-campos="fecha_afiliacion" data-desc="Promedio de años desde fecha_afiliacion">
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
                                    <div class="kpi-exec" data-campos="distrito_actual, ciudad_distrito, iglesia_actual" data-desc="Distritos, ciudades y congregaciones únicas activas">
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
                                    <div class="kpi-exec" data-campos="whatsapp, correo_pastor, celular_pastor" data-desc="Cobertura de WhatsApp y correo electrónico del pastor">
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
                     CATEGORÍA 03: TRAZABILIDAD DIGITAL Y AUDITORÍA ECM (INICIA CONTRAÍDA)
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
                                    <a href="{{ route('asociados.ecm.index') }}" class="kpi-exec-link">
                                        <div class="kpi-exec" data-campos="escaneado" data-desc="Expedientes marcados como escaneados (true / Sí)">
                                            <div class="kpi-exec-head">
                                                <span class="kpi-exec-label">Escaneados</span>
                                                <span class="kpi-exec-tag">{{ $pct($escaneadosCount) }}%</span>
                                            </div>
                                            <div class="kpi-exec-val">{{ number_format($escaneadosCount) }}</div>
                                            <div class="kpi-exec-foot">{{ number_format($pendientesEscaneo) }} sin escanear</div>
                                        </div>
                                    </a>
                                </div>

                                <!-- 14. Cargados ECM -->
                                <div class="col">
                                    <a href="{{ route('asociados.ecm.index', ['estado_digitalizacion' => '1']) }}" class="kpi-exec-link">
                                        <div class="kpi-exec accent-slate" data-campos="cargado_ecm" data-desc="Expedientes subidos a la plataforma ECM">
                                            <div class="kpi-exec-head">
                                                <span class="kpi-exec-label">Cargados ECM</span>
                                                <span class="kpi-exec-tag">{{ $pct($cargadosEcmCount) }}%</span>
                                            </div>
                                            <div class="kpi-exec-val">{{ number_format($cargadosEcmCount) }}</div>
                                            <div class="kpi-exec-foot">{{ number_format($pendientesCargaEcm) }} sin cargar</div>
                                        </div>
                                    </a>
                                </div>

                                <!-- 15. Validado Archivo -->
                                <div class="col">
                                    <a href="{{ route('asociados.ecm.index') }}" class="kpi-exec-link">
                                        <div class="kpi-exec accent-emerald" data-campos="validado_archivo, cargado_ecm" data-desc="Auditoría documental aprobada en archivo">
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
                                    </a>
                                </div>

                                <!-- 16. Pendientes Validación ECM -->
                                <div class="col">
                                    <a href="{{ route('asociados.ecm.index', ['estado_digitalizacion' => '1']) }}" class="kpi-exec-link">
                                        <div class="kpi-exec accent-amber" data-campos="validado_archivo, cargado_ecm" data-desc="Cargados en ECM con validado_archivo pendiente">
                                            <div class="kpi-exec-head">
                                                <span class="kpi-exec-label">Por Validar ECM</span>
                                                <span class="kpi-exec-tag tag-amber">Cola</span>
                                            </div>
                                            <div class="kpi-exec-val">{{ number_format($pendientesValidarArchivo) }}</div>
                                            <div class="kpi-exec-foot">Subidos sin aprobación</div>
                                        </div>
                                    </a>
                                </div>

                                <!-- 17. Con Link ECM -->
                                <div class="col">
                                    <div class="kpi-exec" data-campos="ubicacion_ecm_link" data-desc="Expedientes con URL directa al repositorio ECM">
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
                                    <div class="kpi-exec" data-campos="doc_formulario_afiliacion, doc_autorizacion_datos, doc_cedula_pastor, doc_cedula_esposa, doc_licencia_pastoral, doc_registro_matrimonio, doc_id_hijos" data-desc="Expedientes con los 7 anexos en estado Entregado">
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
                     CATEGORÍA 04: ARCHIVO FÍSICO, CUSTODIA Y TOPOGRAFÍA (INICIA CONTRAÍDA)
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
                                    <div class="kpi-exec" data-campos="radicado" data-desc="Expedientes con código de radicado asignado">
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
                                    <a href="{{ route('asociados.maestro.index', ['filter' => 'pendientes']) }}" class="kpi-exec-link">
                                        <div class="kpi-exec accent-rose" data-campos="radicado" data-desc="Expedientes sin código de radicado físico">
                                            <div class="kpi-exec-head">
                                                <span class="kpi-exec-label">Sin Radicar</span>
                                                <span class="kpi-exec-tag tag-rose">{{ $pct($pendientesRadicado) }}%</span>
                                            </div>
                                            <div class="kpi-exec-val">{{ number_format($pendientesRadicado) }}</div>
                                            <div class="kpi-exec-foot">Sin código de archivo</div>
                                        </div>
                                    </a>
                                </div>

                                <!-- 21. Con Ubicación Carpeta -->
                                <div class="col">
                                    <div class="kpi-exec" data-campos="ubicacion_carpeta" data-desc="Expedientes con signatura topográfica de carpeta">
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
                                    <div class="kpi-exec" data-campos="cantidad_folios" data-desc="Sumatoria total de folios físicos inventariados">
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
                                    <div class="kpi-exec" data-campos="numero_caja, custodia_actual" data-desc="Total de cajas distintas registradas en archivo">
                                        <div class="kpi-exec-head">
                                            <span class="kpi-exec-label">Cajas Archivo</span>
                                            <span class="kpi-exec-tag">Unid.</span>
                                        </div>
                                        <div class="kpi-exec-val">{{ number_format($totalCajas) }}</div>
                                        <div class="kpi-exec-foot">Unidades de conservación</div>
                                    </div>
                                </div>

                                <!-- 24. Conservación Óptima / Novedades -->
                                <div class="col">
                                    <div class="kpi-exec" data-campos="estado_conservacion, observaciones_archivo" data-desc="Expedientes con estado de conservación Bueno">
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
                     CATEGORÍA 05: ANÁLISIS GRÁFICO Y SOPORTES DOCUMENTALES (INICIA CONTRAÍDA)
                     ========================================== -->
                <div class="accordion-item exec-acc-item">
                    <h2 class="accordion-header" id="headingCat05">
                        <button class="accordion-button exec-acc-btn collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCat05" aria-expanded="false" aria-controls="collapseCat05">
                            <span class="exec-acc-num">05</span>
                            <span class="exec-acc-title">Distribución Analítica y Completitud Documental</span>
                            <span class="exec-acc-summary ms-auto me-3 d-none d-sm-inline">
                                Gráficas · Embudo ECM · 7 Anexos
                            </span>
                        </button>
                    </h2>
                    <div id="collapseCat05" class="accordion-collapse collapse" aria-labelledby="headingCat05" data-bs-parent="#kpiCategoriesAccordion">
                        <div class="accordion-body p-3">
                            <div class="row g-3">
                                <!-- Gráfica 1: Especificación Ministerial -->
                                <div class="col-12 col-md-6 col-xl-3">
                                    <div class="card border shadow-none h-100 rounded-3" style="border-color: #e2e8f0 !important;" data-campos="especificacion" data-desc="Distribución por rol ministerial">
                                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.7rem; color: #334155; letter-spacing: 0.5px;">Rol Ministerial</h6>
                                            <span class="text-muted" style="font-size: 0.65rem;">especificacion</span>
                                        </div>
                                        <div class="card-body px-3 pb-3 pt-2 d-flex justify-content-center align-items-center" style="position: relative; height: 235px;">
                                            @if(empty($especificaciones))
                                                <span class="text-muted small">Sin datos suficientes</span>
                                            @else
                                                <canvas id="ministerialChart"></canvas>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Gráfica 2: Licencias Pastorales -->
                                <div class="col-12 col-md-6 col-xl-3">
                                    <div class="card border shadow-none h-100 rounded-3" style="border-color: #e2e8f0 !important;" data-campos="licencia" data-desc="Distribución por tipo de licencia pastoral">
                                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.7rem; color: #334155; letter-spacing: 0.5px;">Licencias Pastorales</h6>
                                            <span class="text-muted" style="font-size: 0.65rem;">licencia</span>
                                        </div>
                                        <div class="card-body px-3 pb-3 pt-2 d-flex justify-content-center align-items-center" style="position: relative; height: 235px;">
                                            @if(empty($licencias))
                                                <span class="text-muted small">Sin datos suficientes</span>
                                            @else
                                                <canvas id="licenciasChart"></canvas>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Embudo ECM + Conservación -->
                                <div class="col-12 col-md-6 col-xl-3">
                                    <div class="card border shadow-none h-100 rounded-3" style="border-color: #e2e8f0 !important;">
                                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.7rem; color: #334155; letter-spacing: 0.5px;">Embudo ECM</h6>
                                            <span class="text-muted" style="font-size: 0.65rem;">Pipeline</span>
                                        </div>
                                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                                            @php
                                                $pEscaneado = $pct($ecmPipeline['escaneados']);
                                                $pCargado   = $pct($ecmPipeline['cargados']);
                                                $pValidado  = $pct($ecmPipeline['validados']);
                                            @endphp

                                            <div>
                                                <div class="mb-3 kpi-inspectable" data-campos="escaneado" data-desc="Fase 1: Digitalización física">
                                                    <div class="d-flex justify-content-between mb-1" style="font-size: 0.76rem;">
                                                        <span class="fw-semibold text-dark">1. Escaneados</span>
                                                        <span class="fw-bold text-secondary">{{ number_format($ecmPipeline['escaneados']) }} ({{ $pEscaneado }}%)</span>
                                                    </div>
                                                    <div class="progress" style="height: 6px; background-color: #f1f5f9;">
                                                        <div class="progress-bar" style="width: {{ $pEscaneado }}%; background-color: #64748b;"></div>
                                                    </div>
                                                </div>

                                                <div class="mb-3 kpi-inspectable" data-campos="cargado_ecm" data-desc="Fase 2: Carga en plataforma ECM">
                                                    <div class="d-flex justify-content-between mb-1" style="font-size: 0.76rem;">
                                                        <span class="fw-semibold text-dark">2. Plataforma ECM</span>
                                                        <span class="fw-bold" style="color: #0f172a;">{{ number_format($ecmPipeline['cargados']) }} ({{ $pCargado }}%)</span>
                                                    </div>
                                                    <div class="progress" style="height: 6px; background-color: #f1f5f9;">
                                                        <div class="progress-bar" style="width: {{ $pCargado }}%; background-color: #1e293b;"></div>
                                                    </div>
                                                </div>

                                                <div class="mb-2 kpi-inspectable" data-campos="validado_archivo" data-desc="Fase 3: Control de calidad aprobado">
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
                                <div class="col-12 col-md-6 col-xl-3">
                                    <div class="card border shadow-none h-100 rounded-3" style="border-color: #e2e8f0 !important;">
                                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.7rem; color: #334155; letter-spacing: 0.5px;">Soportes Entregados</h6>
                                            <span class="text-muted" style="font-size: 0.65rem;">7 Anexos</span>
                                        </div>
                                        <div class="card-body p-3">
                                            @foreach($anexosStats as $docNombre => $docInfo)
                                                @php $pDoc = $pct($docInfo['ok']); @endphp
                                                <div class="mb-2 kpi-inspectable" data-campos="{{ $docInfo['campo'] }}" data-desc="Anexo: {{ $docNombre }} (Entregado)">
                                                    <div class="d-flex justify-content-between" style="font-size: 0.73rem;">
                                                        <span class="text-dark text-truncate pe-2">{{ $docNombre }}</span>
                                                        <span class="fw-semibold text-muted" style="font-variant-numeric: tabular-nums;">{{ $docInfo['ok'] }}/{{ $total }} ({{ $pDoc }}%)</span>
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
             FILA 3: AUDITORÍA RECIENTE CON HOVER PREVIEW
             ========================================== -->
        <div class="card border shadow-none mb-5 rounded-3 no-print" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold text-uppercase small m-0" style="color: #334155; letter-spacing: 0.5px;">
                    <i class="fas fa-history me-2 text-secondary"></i> Últimos Ingresos al Repositorio
                </h6>
                <a href="{{ route('asociados.maestro.index') }}" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem;">Explorar Directorio</a>
            </div>
            <div class="card-body p-0">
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
                        <tbody>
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
        .kpi-exec-link {
            text-decoration: none;
            color: inherit;
            display: block;
            height: 100%;
        }
        .kpi-exec {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 0.65rem 0.8rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: border-color 0.15s ease, background-color 0.15s ease;
            cursor: default;
        }
        .kpi-exec-link .kpi-exec {
            cursor: pointer;
        }
        .kpi-exec:hover {
            border-color: #94a3b8;
            background-color: #fcfdfe;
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
            cursor: help;
            border-radius: 4px;
            padding: 2px 4px;
            margin: 0 -4px;
            transition: background-color 0.12s ease;
        }
        .kpi-inspectable:hover {
            background-color: #f8fafc;
        }

        /* Tooltip Flotante Fixed (nunca se sale de la ventana) */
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

        /* Reglas de Impresión / Exportación PDF limpia de la sección estadística */
        @media print {
            body * {
                visibility: hidden;
            }
            #seccion-estadistica-pdf,
            #seccion-estadistica-pdf * {
                visibility: visible;
            }
            #seccion-estadistica-pdf {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .pdf-only-header {
                display: block !important;
            }
            .no-print,
            .exec-accordion .exec-acc-btn::after {
                display: none !important;
            }
            .exec-accordion .accordion-collapse {
                display: block !important;
                height: auto !important;
            }
            .exec-acc-item {
                break-inside: avoid;
                page-break-inside: avoid;
                margin-bottom: 10px !important;
                border: 1px solid #cbd5e1 !important;
            }
        }
    </style>

    <!-- ==========================================
         SCRIPTS: CHART.JS, SMART TOOLTIP Y EXPORT PDF
         ========================================== -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Chart.defaults.font.family = "'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
            Chart.defaults.color = '#64748b';

            // 1. Gráfica Especificación Ministerial
            const ministerialData = @json($especificaciones);
            if (Object.keys(ministerialData).length > 0) {
                new Chart(document.getElementById('ministerialChart').getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(ministerialData),
                        datasets: [{
                            data: Object.values(ministerialData),
                            backgroundColor: ['#0f172a', '#475569', '#059669', '#94a3b8', '#cbd5e1'],
                            borderWidth: 2,
                            borderColor: '#ffffff',
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '74%',
                        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 7, font: { size: 11 } } } }
                    }
                });
            }

            // 2. Gráfica Licencias Pastorales
            const licenciasData = @json($licencias);
            if (Object.keys(licenciasData).length > 0) {
                new Chart(document.getElementById('licenciasChart').getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(licenciasData),
                        datasets: [{
                            data: Object.values(licenciasData),
                            backgroundColor: ['#1e293b', '#059669', '#64748b', '#d97706', '#cbd5e1'],
                            borderWidth: 2,
                            borderColor: '#ffffff',
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '74%',
                        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 7, font: { size: 11 } } } }
                    }
                });
            }

            // 3. Exportar Sección Estadística a PDF (despliega todas temporalmente y restaura la vista única)
            const exportPdfBtn = document.getElementById('btn-export-stats-pdf');
            if (exportPdfBtn) {
                exportPdfBtn.addEventListener('click', async function () {
                    const statsSection = document.getElementById('seccion-estadistica-pdf');
                    const pdfHeader    = statsSection.querySelector('.pdf-only-header');
                    const collapses    = statsSection.querySelectorAll('.accordion-collapse');
                    const buttons      = statsSection.querySelectorAll('.accordion-button');

                    // Guardar estado previo (solo una categoría abierta) y abrir todas para el PDF
                    const prevStates = Array.from(collapses).map(el => el.classList.contains('show'));
                    collapses.forEach(el => el.classList.add('show'));
                    buttons.forEach(btn => {
                        btn.classList.remove('collapsed');
                        btn.setAttribute('aria-expanded', 'true');
                    });
                    if (pdfHeader) pdfHeader.classList.remove('d-none');

                    const originalHtml = this.innerHTML;
                    this.disabled = true;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> <span>Generando PDF...</span>';

                    try {
                        if (typeof html2pdf !== 'undefined') {
                            const opt = {
                                margin:       [8, 8, 8, 8],
                                filename:     'reporte_estadistico_ecm_{{ now()->format("Y_m_d_His") }}.pdf',
                                image:        { type: 'jpeg', quality: 0.96 },
                                html2canvas:  { scale: 2, useCORS: true, backgroundColor: '#ffffff', scrollY: 0 },
                                jsPDF:        { unit: 'mm', format: 'letter', orientation: 'landscape' },
                                pagebreak:    { mode: ['avoid-all', 'css', 'legacy'] }
                            };
                            await html2pdf().set(opt).from(statsSection).save();
                        } else {
                            window.print();
                        }
                    } finally {
                        // Restaurar exactamente la categoría única que estaba desplegada
                        if (pdfHeader) pdfHeader.classList.add('d-none');
                        collapses.forEach((el, idx) => {
                            el.classList.toggle('show', prevStates[idx]);
                            if (buttons[idx]) {
                                buttons[idx].classList.toggle('collapsed', !prevStates[idx]);
                                buttons[idx].setAttribute('aria-expanded', prevStates[idx] ? 'true' : 'false');
                            }
                        });
                        this.disabled = false;
                        this.innerHTML = originalHtml;
                    }
                });
            }

            // 4. Smart Tooltip Anti-Desbordamiento (Viewport Clamping en 4 bordes)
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

            // 5. Tarjeta Preview del Expediente Físico (con anti-desbordamiento)
            const previewCard = document.getElementById('archive-preview-card');
            const nombreTriggers = document.querySelectorAll('.nombre-trigger');

            nombreTriggers.forEach(trigger => {
                trigger.addEventListener('mouseenter', function () {
                    const row = this.closest('tr');

                    document.getElementById('p-nombre').textContent = row.getAttribute('data-nombre');
                    document.getElementById('p-ubicacion').textContent = row.getAttribute('data-ubicacion');
                    document.getElementById('p-caja').textContent = row.getAttribute('data-caja');
                    document.getElementById('p-folios').textContent = row.getAttribute('data-folios');
                    document.getElementById('p-fecha').textContent = row.getAttribute('data-fecha');
                    document.getElementById('p-custodia').textContent = row.getAttribute('data-custodia');
                    document.getElementById('p-observaciones').textContent = row.getAttribute('data-observaciones');

                    const conservacion = row.getAttribute('data-conservacion');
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

                trigger.addEventListener('mousemove', function (e) {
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

                trigger.addEventListener('mouseleave', function () {
                    previewCard.style.opacity = '0';
                    setTimeout(() => { if (previewCard.style.opacity === '0') previewCard.style.display = 'none'; }, 150);
                });
            });
        });
    </script>
</x-base-layout>
