@if (isset($cfgReporte))
    @if (! empty($cfgReporte->campos_extra))
        <div style="margin-top: 8px; padding: 5px 8px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 8px;">
            @foreach ($cfgReporte->campos_extra as $ex)
                <span style="margin-right: 14px;">
                    @if (! empty($ex['etiqueta']))
                        <strong>{{ $ex['etiqueta'] }}:</strong>
                    @endif
                    {{ $ex['valor'] ?? '' }}
                </span>
            @endforeach
        </div>
    @endif

    @if (! empty($cfgReporte->pie_pagina) && ($cfgReporte->clave ?? '') !== 'constancia_estudio')
        <div style="margin-top: 6px; font-size: 7.5px; color: #475569; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 4px;">
            {{ $cfgReporte->pie_pagina }}
        </div>
    @endif
@endif
