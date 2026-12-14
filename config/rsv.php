<?php

/*
 * Módulo Rsv (reservas) · parámetros configurables.
 */
return [

    // Módulo Hospedador (control presencial de llegadas y salidas)
    'hospedaje' => [
        // Llegada anticipada con el apartamento libre: false = se permite con alerta;
        // true = además exige que un administrador la autorice (ingreso excepcional).
        'anticipado_requiere_autorizacion' => (bool) env('RSV_HOSPEDAJE_ANTICIPADO_AUTORIZACION', false),
        // Hora desde la que se recibe al asociado el día de llegada (solo informativa en la ficha).
        'hora_checkin' => env('RSV_HOSPEDAJE_HORA_CHECKIN', '15:00'),
        // Hora límite de llegada (del día de llegada): antes de ella no se puede marcar «Incumplida».
        'hora_limite_llegada' => env('RSV_HOSPEDAJE_HORA_LIMITE_LLEGADA', '23:59'),
        'max_fotos'   => 10,
        'max_foto_kb' => 5120,
        // Formatos de foto aceptados (heic/heif: fotos de iPhone).
        'foto_mimes'  => 'jpg,jpeg,png,webp,heic,heif',
    ],

    'encuestas' => [
        // Días que tiene el asociado para responder desde que se envía
        'dias_vigencia' => (int) env('RSV_ENCUESTA_DIAS_VIGENCIA', 15),

        // Recordatorios: días después del envío (uno por cada valor)
        'recordatorios_dias' => [3, 7],

        // Al activar el envío solo se toman salidas de los últimos N días (evita encuestar
        // estadías viejas); en la operación diaria cubre los días sin ejecutar.
        'dias_atras_maximo' => (int) env('RSV_ENCUESTA_DIAS_ATRAS', 15),

        // Estados de reserva que reciben encuesta cuando ya pasó la fecha de salida
        // (Completada se marca a mano: no se espera a que alguien la cierre).
        'estados_elegibles' => ['Confirmada', 'Hospedado / En Curso', 'Completada'],

        // Umbral de alerta: calificación general o algún aspecto <= este valor
        'umbral_alerta' => 2,

        // Fotos de daños
        'max_fotos' => 3,
        'max_foto_kb' => 5120,
    ],

    // Chat de soporte del Portal Asociado: se atiende desde el panel (agentes en línea). Siempre
    // se ofrece además pasar la conversación a WhatsApp con el número corporativo.
    'soporte' => [
        // Número con indicativo, solo dígitos (p. ej. 573001234567). Vacío = no se muestra el botón.
        'whatsapp' => preg_replace('/\D+/', '', (string) env('RSV_WHATSAPP_NUMERO', '')),
        'horario' => [
            'zona'     => 'America/Bogota',
            'dias'     => [1, 2, 3, 4, 5],   // ISO: 1 = lunes … 7 = domingo
            'desde'    => '08:00',
            'hasta'    => '16:30',
            'festivos' => true,              // festivos de Colombia (calculador de SGRH) = no hábil
        ],
    ],

];
