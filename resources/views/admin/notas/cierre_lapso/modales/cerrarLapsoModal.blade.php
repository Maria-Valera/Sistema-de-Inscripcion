<div class="modal fade" id="modalCerrarLapso" tabindex="-1" aria-labelledby="modalCerrarLapsoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern">
            <div class="modal-header-delete">
                <div class="modal-icon-delete"><i class="fas fa-lock"></i></div>
                <h5 class="modal-title-delete" id="modalCerrarLapsoLabel">Cerrar oficialmente {{ $lapso->nombre }}</h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-delete">
                <p class="mb-2">
                    ¿Confirmas el <strong>cierre oficial de {{ $lapso->nombre }}</strong>?
                </p>
                <ul class="text-muted small mb-0 ps-3">
                    <li>Se calculará la <strong>nota del lapso</strong> (promedio de cortes redondeado con la regla <strong>{{ $config?->regla_redondeo?->label() }}</strong>).</li>
                    <li>Se calculará la <strong>nota definitiva acumulada</strong> y condición de aprobación (&ge; {{ $config?->nota_aprobatoria ?? 10 }}).</li>
                    <li>Las notas oficiales se copiarán y <strong>congelarán en <code>nota_lapsos</code></strong> para el boletín (en todos los años y secciones).</li>
                    <li>El proceso correrá <strong>en segundo plano en el servidor</strong> (puedes cerrar sesión y continuará ejecutándose) y activará temporalmente el <strong>modo solo consulta</strong> para todos los usuarios.</li>
                    <li>Cualquier celda vacía quedará con <strong>0</strong> y los docentes sin cargar aparecerán en la <strong>lista de alerta</strong>.</li>
                </ul>
            </div>
            <div class="modal-footer-delete">
                <form action="{{ route('admin.cierre_lapso.cerrar', $lapso) }}" method="POST" class="w-100">
                    @csrf
                    <div class="footer-buttons">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn-modal-delete">
                            <i class="fas fa-lock me-1"></i> Sí, cerrar lapso
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
