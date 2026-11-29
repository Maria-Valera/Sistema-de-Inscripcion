{{-- Estilos del asistente de año nuevo: idéntico al fondo inmersivo de Seleccionar Año --}}
<link rel="stylesheet" href="{{ asset('css/index.css') }}">
<link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
<style>
    /* Reset & ocultar navbar, sidebar y footer idéntico a Seleccionar Año */
    body.layout-auth-fullscreen {
        overflow: hidden !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    body.layout-auth-fullscreen .main-header,
    body.layout-auth-fullscreen .navbar,
    body.layout-auth-fullscreen .main-sidebar,
    body.layout-auth-fullscreen .sidebar,
    body.layout-auth-fullscreen [class*="sidebar-dark-"],
    body.layout-auth-fullscreen .main-footer {
        display: none !important;
    }
    body.layout-auth-fullscreen .content-wrapper,
    body.layout-auth-fullscreen:not(.sidebar-mini-md):not(.sidebar-mini-xs):not(.layout-top-nav) .content-wrapper {
        margin: 0 !important;
        padding: 0 !important;
        background: transparent !important;
    }
    body.layout-auth-fullscreen .nav-item [data-widget="pushmenu"] {
        display: none !important;
    }

    /* Fondo Asistente con imagen fija, capa oscura y centrado total Flexbox */
    body.layout-auth-fullscreen .bg-asistente {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        margin: 0 !important;
        padding: 24px !important;
        background-image: url('{{ asset("HomePage/comunidad/login.jpeg") }}') !important;
        background-size: cover !important;
        background-position: center !important;
        background-repeat: no-repeat !important;
        display: flex !important;
        align-items: center !important;      /* Centrado vertical */
        justify-content: center !important;  /* Centrado horizontal */
        z-index: 1000 !important;
        overflow-y: auto !important;
    }

    body.layout-auth-fullscreen .bg-asistente::before {
        content: "" !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        background-color: rgba(15, 23, 42, 0.7) !important;
        z-index: 1 !important;
        pointer-events: none !important;
    }

    /* Contenedor interior centrado */
    .asistente-content,
    body.layout-auth-fullscreen .bg-asistente > .asistente-content,
    body.layout-auth-fullscreen .bg-asistente > .asistente {
        position: relative !important;
        z-index: 1001 !important;
        width: 100% !important;
        max-width: 900px !important;
        margin: auto !important; /* Centrado perfecto con scroll seguro */
    }

    /* Stepper centrado con ancho máximo acotado */
    .stepper-clean-wrapper {
        background: transparent;
        margin-bottom: 1.5rem;
        display: flex;
        justify-content: center;
        width: 100%;
    }
    .stepper-clean {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        max-width: 780px;
        margin: 0 auto;
    }
        align-items: center;
        justify-content: space-between;
        width: 100%;
    }
    .stepper-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        position: relative;
        flex-shrink: 0;
    }
    .stepper-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 700;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }
    .stepper-label {
        display: flex;
        flex-direction: column;
    }
    .stepper-step-num {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .stepper-step-title {
        font-size: 14px;
        line-height: 1.2;
    }

    /* Paso completado: verde con check */
    .stepper-item.completed .stepper-circle {
        background-color: #10B981;
        color: #FFFFFF;
        border: 2px solid #34D399;
        box-shadow: 0 0 12px rgba(16, 185, 129, 0.4);
    }
    .stepper-item.completed .stepper-step-title {
        color: #F8FAFC;
        font-weight: 600;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    .stepper-item.completed .stepper-step-num {
        color: #34D399;
    }

    /* Paso actual: azul institucional sólido */
    .stepper-item.active .stepper-circle {
        background-color: #4A6FC1;
        color: #FFFFFF;
        border: 2px solid #93C5FD;
        box-shadow: 0 0 16px rgba(74, 111, 193, 0.6);
    }
    .stepper-item.active .stepper-step-title {
        color: #FFFFFF;
        font-weight: 700;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.7);
    }
    .stepper-item.active .stepper-step-num {
        color: #93C5FD;
    }

    /* Pasos pendientes: círculos grises semitransparentes y texto claro */
    .stepper-item.pending .stepper-circle {
        background-color: rgba(255, 255, 255, 0.12);
        color: rgba(255, 255, 255, 0.7);
        border: 2px solid rgba(255, 255, 255, 0.25);
        backdrop-filter: blur(4px);
    }
    .stepper-item.pending .stepper-step-title {
        color: rgba(255, 255, 255, 0.75);
        font-weight: 500;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.4);
    }
    .stepper-item.pending .stepper-step-num {
        color: rgba(255, 255, 255, 0.45);
    }

    /* Línea conectora sutil */
    .stepper-divider {
        flex: 1;
        height: 2px;
        background-color: rgba(255, 255, 255, 0.25);
        margin: 0 1rem;
        transition: all 0.3s ease;
    }
    .stepper-divider.completed {
        background-color: #10B981;
        box-shadow: 0 0 6px rgba(16, 185, 129, 0.5);
    }

    /* Tarjeta Principal Blanca */
    .asistente-tarjeta {
        background: #FFFFFF;
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.15);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.35), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }

    /* Cabecera Hero Blanca */
    .asistente-cabecera {
        padding: 1.5rem 2rem;
        background: #FFFFFF;
        border-bottom: 1px solid #E2E8F0;
        display: flex;
        align-items: center;
        gap: 1.15rem;
    }
    .asistente-cabecera-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background-color: #EFF6FF;
        color: #4A6FC1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .asistente-cabecera-text h5 {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1E293B;
        margin: 0;
    }
    .asistente-cabecera-text p {
        margin: 0.25rem 0 0;
        color: #64748B;
        font-size: 14px;
        line-height: 1.4;
    }

    .asistente-cuerpo {
        padding: 2rem;
    }

    /* Nota informativa estilo pastel */
    .nota-info {
        background-color: #F8FAFC;
        border-left: 4px solid #4A6FC1;
        border-radius: 8px;
        padding: 0.85rem 1.15rem;
        margin-bottom: 1.5rem;
        color: #334155;
        font-size: 13.5px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        line-height: 1.5;
    }
    .nota-info i {
        color: #4A6FC1;
        font-size: 16px;
        margin-top: 2px;
        flex-shrink: 0;
    }

    /* Floating Labels modernos (56px, 8px radius) */
    .floating-group {
        position: relative;
        margin-bottom: 0.75rem;
        width: 100%;
    }
    .floating-group .form-control,
    .floating-group input.form-control,
    .floating-group select.form-select,
    .floating-group select.form-control {
        width: 100% !important;
        height: 56px !important;
        padding-top: 22px !important;
        padding-bottom: 6px !important;
        padding-left: 14px !important;
        padding-right: 14px !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 8px !important;
        background-color: #FFFFFF !important;
        font-size: 15px !important;
        font-weight: 500 !important;
        color: #1E293B !important;
        box-shadow: none !important;
        line-height: 1.25 !important;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out !important;
    }
    .floating-group .form-control:focus,
    .floating-group input.form-control:focus,
    .floating-group select.form-select:focus,
    .floating-group select.form-control:focus {
        border-color: #4A6FC1 !important;
        box-shadow: 0 0 0 3px rgba(74, 111, 193, 0.15) !important;
        outline: none !important;
    }
    .floating-group .form-control.is-invalid,
    .floating-group input.form-control.is-invalid,
    .floating-group .form-control.campo-invalido {
        border-color: #EF4444 !important;
        box-shadow: 0 0 0 1px #EF4444 !important;
    }
    .floating-group label {
        position: absolute !important;
        top: 7px !important;
        left: 14px !important;
        font-size: 11.5px !important;
        color: #64748B !important;
        font-weight: 600 !important;
        pointer-events: none !important;
        margin-bottom: 0 !important;
        line-height: 1 !important;
        z-index: 2 !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
        transition: color 0.15s ease-in-out !important;
    }
    .floating-group:focus-within label {
        color: #4A6FC1 !important;
    }

    .mensaje-error {
        display: block;
        color: #EF4444;
        font-size: 0.8rem;
        margin-top: 4px;
        font-weight: 500;
    }

    /* Resumen (Paso 3) - 3 columnas por defecto cuando hay 1 solo lapso */
    .resumen {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }

    /* Distribución asimétrica balanceada ÚNICAMENTE cuando hay múltiples lapsos */
    .resumen.resumen-multi-lapsos {
        grid-template-columns: 1fr 1.25fr;
        grid-template-areas:
            "anio lapsos"
            "cal lapsos";
        align-items: stretch;
    }
    .resumen.resumen-multi-lapsos .resumen-card-anio { grid-area: anio; }
    .resumen.resumen-multi-lapsos .resumen-card-lapsos { grid-area: lapsos; }
    .resumen.resumen-multi-lapsos .resumen-card-cal { grid-area: cal; }

    @media (max-width: 992px) {
        .resumen {
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        }
    }

    @media (max-width: 768px) {
        .resumen.resumen-multi-lapsos {
            grid-template-columns: 1fr;
            grid-template-areas:
                "anio"
                "lapsos"
                "cal";
        }
    }
    .resumen-card {
        background: #FFFFFF;
        border-radius: 12px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        padding: 1.25rem;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .resumen-card-header {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        margin-bottom: 0.75rem;
    }
    .resumen-card-header h6 {
        font-size: 15px;
        font-weight: 700;
        color: #1E293B;
        margin: 0;
    }
    .resumen-card-body {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }
    .resumen-card-body p {
        margin: 0;
        color: #64748B;
        font-size: 13.5px;
        line-height: 1.45;
        font-weight: 400;
    }

    /* Botones y Footer */
    .acciones {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-top: 2rem;
        padding-top: 1.25rem;
        border-top: 1px solid #E2E8F0;
    }
    .btn-primary-modern {
        background-color: #4A6FC1 !important;
        color: #FFFFFF !important;
        border: none !important;
        border-radius: 8px !important;
        padding: 0.65rem 1.5rem !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 8px !important;
        box-shadow: 0 2px 4px rgba(74, 111, 193, 0.25) !important;
        text-decoration: none !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }
    .btn-primary-modern:hover {
        background-color: #3B5998 !important;
        color: #FFFFFF !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 6px rgba(74, 111, 193, 0.35) !important;
        text-decoration: none !important;
    }
    .btn-primary-modern:active {
        transform: translateY(0) !important;
    }

    .btn-secondary-modern {
        background-color: #FFFFFF !important;
        color: #334155 !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        padding: 0.65rem 1.25rem !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 8px !important;
        text-decoration: none !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }
    .btn-secondary-modern:hover {
        background-color: #F8FAFC !important;
        border-color: #94A3B8 !important;
        color: #0F172A !important;
        text-decoration: none !important;
    }

    @media (max-width: 768px) {
        body.layout-auth-fullscreen .bg-asistente {
            padding: 1.5rem 0.75rem 2.5rem !important;
        }
        .stepper-clean {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        .stepper-divider {
            display: none;
        }
        .asistente-cuerpo, .asistente-cabecera {
            padding: 1.25rem;
        }
        .acciones {
            flex-direction: column-reverse;
            gap: 0.75rem;
        }
        .acciones .btn-primary-modern,
        .acciones .btn-secondary-modern {
            width: 100%;
        }
    }
</style>
