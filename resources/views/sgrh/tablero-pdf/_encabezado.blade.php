{{-- Encabezado y pie corporativos. Variables: $titulo, $alcanceTexto, $filtrosTexto. --}}
<div class="pie">
    <table>
        <tr>
            <td style="width: 34%"><span class="sitio">app.corpentunida.org.co</span> · Corpentunida</td>
            <td style="text-align: center">{{ $titulo }} · {{ $alcanceTexto }} · generado {{ now()->format('d/m/Y h:i a') }}</td>
            <td style="width: 15%; text-align: right"><span class="pag"></span></td>
        </tr>
    </table>
</div>

<table class="enc">
    <tr>
        <td class="logo"><img src="{{ public_path('assets/images/logo/corpentunida-logo-pdf.png') }}" alt="Corpentunida" style="width: 160px;"></td>
        <td class="titulo">
            <h1>{{ $titulo }}</h1>
            <div class="sitio">Talento Humano · app.corpentunida.org.co</div>
        </td>
    </tr>
</table>
<div class="franja"></div>
<div class="franja2"></div>
<div class="sub">
    {{ $alcanceTexto }} ·
    @foreach ($filtrosTexto as $n => $v){{ $n }}:&nbsp;<strong>{{ $v }}</strong>@if (!$loop->last) · @endif @endforeach
</div>
