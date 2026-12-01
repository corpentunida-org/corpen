<?php

/*
 * Módulo Calidad · Gestión documental.
 */
return [

    // Tamaño máximo del PDF, en MB.
    'tamano_maximo_mb' => (int) env('CALIDAD_DOC_TAMANO_MAX_MB', 20),

    // Disco donde se guardan los PDF: 'local' en desarrollo, 's3' en producción.
    // Ruta física: {codigo_area}/{año}/{uuid}.pdf (el nombre original solo queda en la BD).
    'disco' => env('CALIDAD_DOC_DISCO', env('FILESYSTEM_DISK', 'local')),
    'carpeta_base' => env('CALIDAD_DOC_CARPETA', 'calidad/documentos'),

    // Minutos de validez de las URL firmadas de vista previa y descarga.
    'url_firmada_minutos' => (int) env('CALIDAD_DOC_URL_MINUTOS', 10),

    // Radicado: {AREA}-{TIPO}-{AÑO}-{CONSECUTIVO}
    'radicado' => [
        'formato' => '{AREA}-{TIPO}-{ANIO}-{CONSECUTIVO}',
        'digitos_consecutivo' => 4,
        // Patrón para reconocer un radicado escrito en la búsqueda rápida.
        'patron' => '/^[A-Z0-9]{2,10}-[A-Z0-9]{2,10}-\d{4}-\d{1,8}$/i',
    ],

    // Indexación (ProcesarDocumentoJob).
    'indexacion' => [
        'cola' => env('CALIDAD_DOC_COLA', 'default'),
        'caracteres_por_fragmento' => 1500,
        // OCR para PDF escaneados (requiere tesseract en el contenedor; apagado por defecto).
        'ocr' => (bool) env('CALIDAD_DOC_OCR', false),
        'ocr_idioma' => env('CALIDAD_DOC_OCR_IDIOMA', 'spa'),
        // Si una página trae menos caracteres que esto, se considera escaneada.
        'min_caracteres_pagina' => 20,
    ],

    // Ventana «por vencer» del filtro de búsqueda: días antes de fecha_vencimiento.
    'alerta_vencimiento_dias' => (int) env('CALIDAD_DOC_ALERTA_DIAS', 30),

    // Avisos por correo (calidad:alertas-vencimiento): un aviso por hito, en días antes del
    // vencimiento. 0 = vence hoy o ya venció. Cada hito se avisa una sola vez por documento.
    'alerta_vencimiento_hitos' => array_values(array_unique(array_map('intval', array_filter(
        explode(',', (string) env('CALIDAD_DOC_ALERTA_HITOS', '30,7,0')),
        fn ($h) => is_numeric(trim($h)) && (int) $h >= 0,
    )))),

    // Ocultar en el explorador las carpetas sin ningún documento visible para el usuario.
    'ocultar_carpetas_vacias' => (bool) env('CALIDAD_DOC_OCULTAR_VACIAS', false),

    // Palabras clave mínimas en el formulario.
    'minimo_etiquetas' => 2,
];
