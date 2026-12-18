@if (isset($cfgReporte))
    <style>
        @page {
            margin: {{ (int) $cfgReporte->margen_superior }}mm {{ (int) $cfgReporte->margen_derecho }}mm {{ (int) $cfgReporte->margen_inferior }}mm {{ (int) $cfgReporte->margen_izquierdo }}mm;
        }
        body {
            font-family: "{{ $cfgReporte->fuente }}", DejaVu Sans, Arial, Helvetica, sans-serif !important;
            font-size: {{ number_format((float) $cfgReporte->tamano_fuente, 1, '.', '') }}pt !important;
        }
        .titulo-planilla,
        .tabla thead th,
        .sec-titulo {
            border-color: {{ $cfgReporte->color_primario }} !important;
        }
        .titulo-planilla,
        .tabla thead th {
            background-color: {{ $cfgReporte->color_primario }} !important;
        }
        .titulo-boletin,
        .titulo,
        .encabezado-mppe {
            color: {{ $cfgReporte->color_primario }} !important;
        }
        .encabezado {
            border-bottom-color: {{ $cfgReporte->color_acento }} !important;
        }
        img[alt="Logo"] {
            width: {{ (int) $cfgReporte->logo_tamano_px }}px !important;
            height: auto !important;
        }
    </style>
@endif
