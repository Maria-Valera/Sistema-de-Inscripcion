<style>
    @page {
        size: letter landscape;
        margin: 10mm 12mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 8.5pt;
        color: #1E293B;
        margin: 0;
        padding: 0;
    }

    .pdf-header-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        border-bottom: 2px solid #4A6FC1;
    }

    .pdf-header-table td {
        border: none;
        padding: 4px 6px 8px 6px;
        vertical-align: middle;
    }

    .pdf-logo {
        width: 82px;
        height: auto;
    }

    .pdf-institucion {
        font-size: 11pt;
        font-weight: bold;
        color: #1E293B;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
    }

    .pdf-titulo {
        font-size: 10pt;
        font-weight: bold;
        color: #4A6FC1;
        margin: 3px 0 0 0;
    }

    .pdf-subtitulo {
        font-size: 8pt;
        color: #64748B;
        margin: 2px 0 0 0;
    }

    .pdf-meta-right {
        text-align: right;
        font-size: 8pt;
        color: #475569;
        line-height: 1.4;
    }

    .pdf-meta-badge {
        display: inline-block;
        background-color: #EFF6FF;
        color: #1E3A8A;
        border: 1px solid #BFDBFE;
        border-radius: 4px;
        padding: 2px 6px;
        font-weight: bold;
        font-size: 8pt;
    }

    .pdf-grid {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .pdf-grid th {
        background-color: #4A6FC1;
        color: #FFFFFF;
        border: 1px solid #3B5BA5;
        padding: 5px 4px;
        text-align: center;
        font-size: 8.5pt;
        font-weight: bold;
    }

    .pdf-grid td {
        border: 1px solid #CBD5E1;
        padding: 4px 5px;
        vertical-align: middle;
        text-align: center;
        font-size: 8pt;
        word-wrap: break-word;
    }

    .pdf-grid td.bloque-col {
        background-color: #F8FAFC;
        font-weight: bold;
        color: #1E293B;
        width: 14%;
    }

    .pdf-grid .bloque-hora {
        display: block;
        font-weight: normal;
        font-size: 7.5pt;
        color: #475569;
        margin-top: 2px;
    }

    .pdf-footer {
        margin-top: 8px;
        font-size: 7.5pt;
        color: #64748B;
        text-align: right;
    }
</style>

@php
    $logoPath = public_path('img/logo-ven.webp');
    $nombreInstitucion = $institucion->nombre_institucion ?? 'Institución Educativa';
    $anioTexto = ($anio && $anio->inicio_anio_escolar && $anio->cierre_anio_escolar)
        ? $anio->inicio_anio_escolar->format('Y') . ' - ' . $anio->cierre_anio_escolar->format('Y')
        : 'N/D';
@endphp

<table class="pdf-header-table">
    <tr>
        <td style="width: 14%; text-align: left;">
            @if(file_exists($logoPath))
                <img src="{{ $logoPath }}" alt="Logo" class="pdf-logo">
            @endif
        </td>
        <td style="width: 62%; text-align: center;">
            <p class="pdf-institucion">{{ $nombreInstitucion }}</p>
            <p class="pdf-titulo">{{ $titulo ?? 'Reporte de Horario' }}</p>
            @if(!empty($subtitulo))
                <p class="pdf-subtitulo">{{ $subtitulo }}</p>
            @endif
        </td>
        <td style="width: 24%;" class="pdf-meta-right">
            <span class="pdf-meta-badge">Año Escolar {{ $anioTexto }}</span><br>
            <span>Emisión: {{ now()->format('d/m/Y H:i') }}</span>
        </td>
    </tr>
</table>
