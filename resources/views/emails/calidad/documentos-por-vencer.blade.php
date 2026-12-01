<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentos por vencer</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.5; color: #333; max-width: 680px; margin: 0 auto; padding: 20px; }
        .header { background-color: #1e3a5f; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
        .content { background-color: #f9f9f9; padding: 20px; border: 1px solid #ddd; border-top: none; }
        .footer { background-color: #f1f1f1; padding: 15px; text-align: center; font-size: 12px; color: #666; border: 1px solid #ddd; border-top: none; border-radius: 0 0 5px 5px; }
        table { width: 100%; border-collapse: collapse; background: #fff; font-size: 14px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; vertical-align: top; }
        th { background-color: #eef2f7; }
        .vencido { color: #b91c1c; font-weight: bold; }
        .pronto { color: #b45309; font-weight: bold; }
        a { color: #1e3a5f; }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="margin:0; font-size: 20px;">Documentos de Calidad por vencer</h1>
    </div>

    <div class="content">
        <p>Hola {{ $usuario->name }},</p>
        <p>
            Estos documentos de tu área tienen fecha de vencimiento cercana o ya vencida. Revisa si hay
            que actualizarlos (nueva versión), cambiar su fecha de vencimiento o su estado.
        </p>

        <table>
            <thead>
                <tr>
                    <th>Radicado</th>
                    <th>Documento</th>
                    <th>Área</th>
                    <th>Vencimiento</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($avisos as $aviso)
                    @php($doc = $aviso['documento'])
                    <tr>
                        <td><a href="{{ route('calidad.documentos.show', $doc) }}">{{ $doc->radicado }}</a></td>
                        <td>{{ $doc->titulo }}</td>
                        <td>{{ $doc->area?->codigo }} · {{ $doc->area?->nombre }}</td>
                        <td>
                            {{ $doc->fecha_vencimiento->format('d/m/Y') }}<br>
                            <span class="{{ $aviso['dias'] <= 0 ? 'vencido' : ($aviso['dias'] <= 7 ? 'pronto' : '') }}">
                                {{ ucfirst(\App\Services\Calidad\AlertasVencimiento::plazo($aviso['dias'])) }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p style="font-size: 13px; color:#555; margin-top: 15px;">
            Recibirás un aviso a los {{ collect(config('documentos.alerta_vencimiento_hitos'))->sortDesc()->filter()->implode(', ') }} días
            y el día del vencimiento; cada aviso se envía una sola vez.
        </p>
    </div>

    <div class="footer">
        Mensaje automático del módulo Calidad (gestión documental). No respondas a este correo.
    </div>
</body>
</html>
