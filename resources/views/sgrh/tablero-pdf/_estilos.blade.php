{{-- Estilo corporativo compartido por los PDF de tableros SGRH (azul #09165D, amarillo #FFB500). --}}
<style>
    @page { margin: 22px 28px 40px 28px; }
    * { font-family: DejaVu Sans, Arial, sans-serif; }
    body { font-size: 9px; color: #1f2433; margin: 0; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #d9dce6; padding: 3px 5px; text-align: left; vertical-align: top; }
    th { background: #09165D; color: #ffffff; border-color: #09165D; font-weight: bold; }
    tr:nth-child(even) td { background: #f6f7fb; }
    .der { text-align: right; }
    h2 { font-size: 10.5px; color: #09165D; margin: 14px 0 5px 0; padding-left: 6px; border-left: 4px solid #FFB500; text-transform: uppercase; letter-spacing: .3px; }

    .enc td { border: none; background: none; padding: 0; vertical-align: middle; }
    .enc .logo { width: 170px; }
    .enc .titulo { text-align: right; }
    .enc h1 { font-size: 16px; color: #09165D; margin: 0 0 2px 0; }
    .enc .sitio { color: #8a6a00; font-size: 8.5px; font-weight: bold; }
    .franja { height: 3px; background: #09165D; margin-top: 8px; }
    .franja2 { height: 2px; background: #FFB500; margin-bottom: 6px; }
    .sub { color: #4b5168; margin-bottom: 9px; }

    .kpis td { width: 16%; padding: 6px 7px; background: #f3f5fa; border: 1px solid #d9dce6; border-top: 3px solid #09165D; }
    .kpis .v { font-size: 15px; font-weight: bold; color: #09165D; }
    .kpis .r { color: #4b5168; font-size: 7.5px; text-transform: uppercase; letter-spacing: .3px; }
    .kpis .n { color: #4b5168; font-size: 8px; }
    .barra { height: 8px; background: #09165D; }
    .hoy { color: #09165D; font-weight: bold; }

    .pie { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 7.5px; color: #4b5168; border-top: 2px solid #09165D; padding-top: 3px; }
    .pie td { border: none; background: none; padding: 0; }
    .pie .sitio { color: #09165D; font-weight: bold; }
    .pie .pag:after { content: "Página " counter(page); }
    .salto { page-break-before: always; }
</style>
