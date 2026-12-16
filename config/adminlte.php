<?php



/*
|--------------------------------------------------------------------------
| Menus de los maestros (un archivo por persona)
|--------------------------------------------------------------------------
| Cada persona agrega sus opciones SOLO en config/maestros/menu/<nombre>.php.
| Las entradas padre de abajo juntan las opciones de las tres personas.
*/
$menusMaestros = [
    require __DIR__ . '/maestros/menu/stephania.php',
    require __DIR__ . '/maestros/menu/maria.php',
    require __DIR__ . '/maestros/menu/jose.php',
];
$opcionesDe = fn (string $seccion) => array_merge(...array_map(fn ($m) => $m[$seccion] ?? [], $menusMaestros));
$entradasMaestros = array_values(array_filter([
    ['text' => 'Calendario y Evaluación', 'icon' => 'fas fa-fw fa-calendar-day', 'submenu' => $opcionesDe('calendario')],
    ['text' => 'Notas', 'icon' => 'fas fa-fw fa-clipboard-check', 'submenu' => $opcionesDe('notas')],
    ['text' => 'Institución', 'icon' => 'fas fa-fw fa-school', 'submenu' => $opcionesDe('institucion')],
], fn ($entrada) => ! empty($entrada['submenu'])));
if ($entradasMaestros) {
    array_unshift($entradasMaestros, ['header' => 'MAESTROS DE NOTAS']);
}

return [


    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    */

    'title' => '',
    'title_prefix' => ' ',
    'title_postfix' => ' | Sistema de Inscripción',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    */

    'use_ico_only' => true,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    */

    'google_fonts' => [
        'allowed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Logo
    |--------------------------------------------------------------------------
    */

    'logo' => '<b>Sistema de Inscripción</b>',
    'logo_img' => 'vendor/adminlte/dist/img/liceo_logo.pn',
    'logo_img_class' => 'brand-image img-circle elevation-3',
    'logo_img_xl' => null,
    'logo_img_xl_class' => 'brand-image-xs',
    'logo_img_alt' => '',

    /*
    |--------------------------------------------------------------------------
    | Authentication Logo
    |--------------------------------------------------------------------------
    */

    'auth_logo' => [
        'enabled' => true,
        'img' => [
            'path' => 'vendor/adminlte/dist/img/liceo_logo.png',
            'alt' => 'Auth Logo',
            'class' => '',
            'width' => 50,
            'height' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preloader Animation
    |--------------------------------------------------------------------------
    */

    'preloader' => [
        'enabled' => true,
        'mode' => 'fullscreen',
        'img' => [
            'path' => 'vendor/adminlte/dist/img/liceo_logo.png',
            'alt' => 'AdminLTE Preloader Image',
            'effect' => 'animation__shake',
            'width' => 140,
            'height' => 140,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Menu
    |--------------------------------------------------------------------------
    */

    'usermenu_enabled' => true,
    'usermenu_header' => true,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => false,

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => true,
    'layout_fixed_navbar' => true,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,

    /*
    |--------------------------------------------------------------------------
    | Authentication Views Classes
    |--------------------------------------------------------------------------
    */

    'classes_auth_card' => 'card-outline card-primary',
    'classes_auth_header' => '',
    'classes_auth_body' => '',
    'classes_auth_footer' => '',
    'classes_auth_icon' => '',
    'classes_auth_btn' => 'btn-flat btn-primary',

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Classes
    |--------------------------------------------------------------------------
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-dark-primary elevation-4',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    */

    'sidebar_mini' => 'lg',
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => false,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    /*
    |--------------------------------------------------------------------------
    | Control Sidebar (Right Sidebar)
    |--------------------------------------------------------------------------
    */

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cog',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => false,
    'right_sidebar_push' => false,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',

    /*
    |--------------------------------------------------------------------------
    | URLs
    |--------------------------------------------------------------------------
    */

    'use_route_url' => false,
    'dashboard_url' => 'home',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'register_url' => 'register',
    'password_reset_url' => 'password/reset',
    'password_email_url' => 'password/email',
    'profile_url' => false,
    'disable_darkmode_routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Laravel Asset Bundling
    |--------------------------------------------------------------------------
    */

    'laravel_asset_bundling' => false,
    'laravel_css_path' => 'css/app.css',
    'laravel_js_path' => 'js/app.js',

    /*
    |--------------------------------------------------------------------------
    | Custom CSS
    |--------------------------------------------------------------------------
    */

    'custom_css' => [
        'css/admin-custom.css',
        'css/design-system.css',
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    */

    'menu' => [

        // Buscador
        [
            'type' => 'sidebar-menu-search',
            'text' => 'Buscar...',
        ],


        // ================== PANEL PRINCIPAL ==================
        [
            'text' => 'Panel Principal',
            'url' => 'home',
            'icon' => 'fas fa-fw fa-tachometer-alt',
            'active' => ['home', 'home/*', 'dashboard/*', 'portal-representante*'],
        ],

        // ================== CONFIGURACIÓN BASE ==================
        [
            'text' => 'Calendario Escolar',
            'url'  => 'admin/anio_escolar',
            'icon' => 'fas fa-calendar-check',
            'can'  => 'calendario.ver',
        ],



        // ============================================================
        //  HORARIOS
        // ============================================================
        [
            'text' => 'Horarios',
            'icon' => 'fas fa-clock',
            'submenu' => [
                [
                    'text' => 'Gestión de Horarios',
                    'url' => 'admin/horario',
                    'icon' => 'fas fa-calendar-alt',
                    'active' => ['admin/horario', 'admin/horario/create', 'admin/horario/*/edit'],
                    'can' => ['horarios.ver', 'portal_horarios.ver_docente'],
                ],
                [
                    'text' => 'Configuración',
                    'url' => 'admin/horario/configuracion',
                    'icon' => 'fas fa-sliders-h',
                    'active' => ['admin/horario/configuracion*', 'admin/horario/posiciones*'],
                    'can' => 'horarios.gestionar',
                ],
                [
                    'text' => 'Horario del Personal',
                    'url' => 'admin/horario-laboral',
                    'icon' => 'fas fa-user-clock',
                    'active' => ['admin/horario-laboral*'],
                    'can' => 'horario_laboral.ver',
                ],
            ],
        ],

                // ================== MAESTROS DE NOTAS Y CALENDARIO ==================
        // Se arman desde config/maestros/menu/*.php (no editar aqui).
        ...$entradasMaestros,

        ['header' => 'INSCRIPCIONES'],

        // ================== INSCRIPCIONES ==================
        [
            'text' => 'INSCRIPCIONES',
            'icon' => 'fas fa-fw fa-clipboard-list',
            'submenu' => [
                [
                    'text' => 'Nuevo Ingreso',
                    'url' => 'admin/transacciones/inscripcion',
                    'icon' => 'fas fa-fw fa-user-plus',
                    'active' => ['admin/transacciones/inscripcion', 'admin/transacciones/inscripcion/*'],
                    'can'  => 'inscripciones.ver',
                ],
                [
                    'text' => 'Prosecución',
                    'url' => 'admin/transacciones/inscripcion_prosecucion',
                    'icon' => 'fas fa-fw fa-user-graduate',
                    'active' => ['admin/transacciones/inscripcion_prosecucion', 'admin/transacciones/inscripcion_prosecucion/*'],
                    'can'  => 'prosecucion.ver',
                ],

                [
                    'text' => 'Histórico de Inscripciones Estudiantil',
                    'url'  => 'admin/historico',
                    'icon' => 'fas fa-history',
                    'can'  => 'historico.ver',
                ],

                [
                    'text' => 'Historial del Percentil',
                    'url' => 'admin/transacciones/percentil',
                    'icon' => 'fas fa-fw fa-chart-line',
                    'active' => ['admin/transacciones/percentil', 'admin/transacciones/percentil/*'],
                    'can'  => 'percentil.ver',
                ],
                [
                    'text' => 'Gestión de Secciones',
                    'url' => 'admin/secciones',
                    'icon' => 'fas fa-fw fa-chalkboard-teacher',
                    'active' => ['admin/secciones', 'admin/secciones/*'],
                    'can'  => 'secciones.ver',
                ],
            ],
        ],

        /*
        ['header' => 'ASISTENCIA'],

        [
            'text' => 'Asistencia',
            'icon' => 'fas fa-fw fa-calendar-check',
            'submenu' => [
                [
                    'text' => 'Permisos y Reposos',
                    'url' => 'admin/permisos_reposos',
                    'icon' => 'fas fa-fw fa-calendar-check',
                    'active' => ['admin/permisos_reposos', 'admin/permisos_reposos/*'],
                    'can'  => 'permisos_reposos.ver',
                ],
                [
                    'text' => 'Gestión de Inasistencias',
                    'url' => 'admin/inasistencia',
                    'icon' => 'fas fa-clipboard-list',
                    'can'  => 'inasistencia_docente.ver',
                ],
            ],
        ],
        */
        // ================== EVALUACIÓN ==================

        ['header' => 'INFORMACION ACADÉMICA'],

        // ================== PERSONAS ==================
        [
            'text' => 'Alumnos',
            'url' => 'admin/alumnos',
            'icon' => 'fas fa-fw fa-user-graduate',
            'active' => ['admin/alumnos', 'admin/alumnos/*'],
            'can'  => 'alumnos.ver',
        ],

        [
            'text' => 'Representantes',
            'url' => 'representante',
            'icon' => 'fas fa-fw fa-user-tie',
            'active' => ['representante', 'representante/*'],
            'can'  => 'representantes.ver',
        ],



        // ============================================================
        //  GESTIÓN DOCENTES
        // ============================================================
        ['header' => 'GESTIÓN DE DOCENTES'],

        [
            'text' => 'DOCENTES',
            'icon' => 'fas fa-chalkboard-teacher',
            'submenu' => [
                [
                    'text' => 'Listado de Docentes',
                    'url'  => 'admin/docente',
                    'icon' => 'fas fa-user',
                    'can'  => 'personal.ver',
                ],
                [
                    'text' => 'Asignar Area Formación',
                    'url'  => 'admin/transacciones/docente_area_grado',
                    'icon' => 'fas fa-book-reader',
                    'can'  => 'asignacion_docente.ver',
                ],
                [
                    'text' => 'Estudios Realizados',
                    'url'  => 'admin/estudios_realizados',
                    'icon' => 'fas fa-user-graduate',
                    'can'  => 'estudios_realizados.ver',
                ],
                [
                    'text' => 'Expresiones Literarias',
                    'url'  => 'admin/expresion_literaria',
                    'icon' => 'fas fa-feather-alt',
                    'can'  => 'catalogos.ver',
                ],
            ],
        ],




        // ============================================================
        //  GESTIÓN ACADÉMICA Y CONFIGURACIÓN GENERAL
        // ============================================================
        ['header' => 'CONFIGURACIÓN GENERAL'],

        [
            'text' => 'CONFIGURACIONES',
            'icon' => 'fas fa-fw fa-cogs',
            'submenu' => [
                ['header' => 'GESTIÓN ACADÉMICA'],

                [
                    'text' => 'Niveles Academicos',
                    'url' => 'admin/grado',
                    'icon' => 'fas fa-fw fa-layer-group',
                    'active' => ['admin/grado', 'admin/grado/*'],
                    'can'  => 'grados.ver',
                ],

                /*
                [
                    'text' => 'Bloques Horarios',
                    'url' => 'admin/horario/configuracion',
                    'icon' => 'fas fa-fw fa-clock',
                    'active' => ['admin/horario/configuracion*', 'admin/bloque_horario*'],
                    'can'  => 'horarios.gestionar',
                ],

                [
                    'text' => 'Gestion de permisos y reposos',
                    'url' => 'admin/permisos_reposos',
                    'icon' => 'fas fa-fw fa-clock',
                    'active' => ['admin/permisos_reposos', 'admin/permisos_reposos/*'],
                    'can'  => 'permisos_reposos.ver',
                ],
                */

                [
                    'text' => 'Aulas',
                    'url' => 'aulas',
                    'icon' => 'fas fa-fw fa-door-open',
                    'active' => ['aulas', 'aulas/*'],
                    'can'  => 'aulas.ver',
                ],


                // Asignaciones
                [

                    'text' => 'ASIGNACIONES',
                    'icon' => 'fas fa-fw fa-link',
                    'active' => ['admin/transacciones/grado_area_formacion*', 'admin/transacciones/area_estudio_realizado*', 'admin/transacciones/docente*'],
                    'submenu' => [
                        [
                            'text' => 'Áreas de Formación',
                            'url'  => 'admin/area_formacion',
                            'icon' => 'fas fa-book-open',
                            'can'  => 'areas_formacion.ver',
                        ],
                        [
                            'text' => 'Niveles Academicos → Área de Formacion',
                            'url'  => 'admin/transacciones/grado_area_formacion',
                            'icon' => 'fas fa-link',
                            'can'  => 'grado_area_formacion.ver',
                        ],
                        [
                            'text' => 'Área de Formacion → Estudios Realizados',
                            'url'  => 'admin/transacciones/area_estudio_realizado',
                            'icon' => 'fas fa-arrow-right',
                            'can'  => 'area_estudio_realizado.ver',
                        ],
                        [
                            'text' => 'Asignar Aulas a Seccion',
                            'url' => 'admin/seccion_aula',
                            'icon' => 'fas fa-fw fa-door-open',
                            'active' => ['admin/seccion_aula', 'admin/seccion_aula/*'],
                            'can'  => 'aulas.ver',
                        ],
                    ],
                ],

                ['header' => 'DATOS PERSONALES'],

                [

                    'text' => 'DATOS',
                    'icon' => 'fas fa-fw fa-user',
                    'active' => ['admin/etnia_indigena*', 'admin/discapacidad*', 'admin/ocupacion*'],
                    'submenu' => [
                        [
                            'text' => 'Etnias Indígenas',
                            'url'  => 'admin/etnia_indigena',
                            'icon' => 'fas fa-users',
                            'can'  => 'catalogos.ver',
                        ],
                        [
                            'text' => 'Discapacidades',
                            'url'  => 'admin/discapacidad',
                            'icon' => 'fas fa-wheelchair',
                            'can'  => 'catalogos.ver',
                        ],
                        [
                            'text' => 'Ocupaciones',
                            'url'  => 'admin/ocupacion',
                            'icon' => 'fas fa-briefcase',
                            'can'  => 'catalogos.ver',
                        ],
                    ],
                ],

                ['header' => 'UBICACIÓN GEOGRÁFICA'],

                [
                    'text' => 'UBICACIONES',
                    'icon' => 'fas fa-fw fa-map-marker-alt',
                    'active' => ['admin/estado*', 'admin/municipio*', 'admin/localidad*'],
                    'submenu' => [
                        [
                            'text' => 'Paises',
                            'url'  => 'admin/pais',
                            'icon' => 'fas fa-flag',
                            'can'  => 'ubicacion_geografica.ver',
                        ],
                        [
                            'text' => 'Estados',
                            'url'  => 'admin/estado',
                            'icon' => 'fas fa-map',
                            'can'  => 'ubicacion_geografica.ver',
                        ],
                        [
                            'text' => 'Municipios',
                            'url'  => 'admin/municipio',
                            'icon' => 'fas fa-city',
                            'can'  => 'ubicacion_geografica.ver',
                        ],
                        [
                            'text' => 'Localidades',
                            'url'  => 'admin/localidad',
                            'icon' => 'fas fa-home',
                            'can'  => 'ubicacion_geografica.ver',
                        ],
                    ],
                ],

                ['header' => 'PARAMETROS GENERALES'],

                [
                    'text' => 'PARAMETROS GENERALES',
                    'icon' => 'fas fa-fw fa-cogs',
                    'active' => ['admin/banco*', 'admin/prefijo_telefono*', 'admin/institucion_procedencia*'],
                    'submenu' => [
                        [
                            'text' => 'Bancos',
                            'url'  => 'admin/banco',
                            'icon' => 'fas fa-university',
                            'can'  => 'catalogos.ver',
                        ],
                        [
                            'text' => 'Prefijos de Teléfono',
                            'url'  => 'admin/prefijo_telefono',
                            'icon' => 'fas fa-phone',
                            'can'  => 'catalogos.ver',
                        ],
                        [
                            'text' => 'Instituciones de Procedencia',
                            'url'  => 'admin/institucion_procedencia',
                            'icon' => 'fas fa-school',
                            'can'  => 'instituciones.ver',
                        ],
                    ],
                ],
            ],
        ],

        // ============================================================
        //  PORTAL DEL REPRESENTANTE
        // ============================================================
        ['header' => 'PORTAL DEL REPRESENTANTE', 'can' => 'portal-representante-menu'],

        [
            'text'   => 'Mis Representados',
            'url'    => 'portal-representante/mis-representados',
            'icon'   => 'fas fa-users',
            'active' => ['portal-representante/mis-representados*'],
            'can'    => 'portal-representante-menu',
        ],
        [
            'text'   => 'Inscripción por Prosecución',
            'url'    => 'portal-representante/prosecucion',
            'icon'   => 'fas fa-sync-alt',
            'active' => ['portal-representante/prosecucion*'],
            'can'    => ['portal_prosecucion.registrar', 'portal_prosecucion.ver_planilla'],
        ],
        [
            'text'   => 'Grupos Estables',
            'url'    => 'portal-representante/grupos-estables',
            'icon'   => 'fas fa-futbol',
            'active' => ['portal-representante/grupos-estables*'],
            'can'    => ['portal_prosecucion.registrar', 'portal_prosecucion.ver_planilla'],
        ],
        [
            'text'   => 'Mi Carnet',
            'url'    => 'portal-representante/carnet',
            'icon'   => 'fas fa-id-card',
            'active' => ['portal-representante/carnet*'],
            'can'    => ['portal_carnets.ver_estudiante'],
        ],

        // ============================================================
        //  ADMINISTRACIÓN Y SEGURIDAD
        // ============================================================
        ['header' => 'SEGURIDAD Y ACCESOS'],

        [
            'text' => 'Roles y Permisos',
            'route' => 'admin.roles.index',
            'icon' => 'fas fa-user-shield',
            'active' => ['admin/roles', 'admin/roles/*'],
            'can'  => 'roles.gestionar',
        ],
        [
            'text' => 'Gestión de Usuarios',
            'route' => 'admin.usuarios.index',
            'icon' => 'fas fa-users-cog',
            'can'  => 'usuarios.gestionar_modulos',
        ],
        [
            'text' => 'Auditoría',
            'route' => 'admin.auditoria.index',
            'icon' => 'fas fa-history',
            'can'  => 'auditoria.ver',
        ],
    ],


    /*
    |--------------------------------------------------------------------------
    | Menu Filters
    |--------------------------------------------------------------------------
    */

    'filters' => [
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins Initialization
    |--------------------------------------------------------------------------
    */

    'plugins' => [
        'Datatables' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css',
                ],
            ],
        ],
        'Select2' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/js/select2.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/css/select2.css',
                ],
            ],
        ],
        'Chartjs' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.0/Chart.bundle.min.js',
                ],
            ],
        ],
        'Sweetalert2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => 'https://cdn.jsdelivr.net/npm/sweetalert2@8',
                ],
            ],
        ],
        'Pace' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => 'https://cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/themes/blue/pace-theme-center-radar.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => 'https://cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js',
                ],
            ],
        ],
        'bootstrap' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => 'https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => 'https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IFrame
    |--------------------------------------------------------------------------
    */

    'iframe' => [
        'default_tab' => [
            'url' => null,
            'title' => null,
        ],
        'buttons' => [
            'close' => true,
            'close_all' => true,
            'close_all_other' => true,
            'scroll_left' => true,
            'scroll_right' => true,
            'fullscreen' => true,
        ],
        'options' => [
            'loading_screen' => 1000,
            'auto_show_new_tab' => true,
            'use_navbar_items' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Livewire
    |--------------------------------------------------------------------------
    */

    'livewire' => false,
];
