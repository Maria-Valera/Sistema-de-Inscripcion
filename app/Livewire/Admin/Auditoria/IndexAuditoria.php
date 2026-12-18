<?php

namespace App\Livewire\Admin\Auditoria;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithPagination;

class IndexAuditoria extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Filtros de búsqueda
    public $searchUsuario = '';
    public $filtroAccion = '';
    public $filtroModelo = '';
    public $fechaDesde = '';
    public $fechaHasta = '';
    public $perPage = 15;

    // Reseteo de paginación al cambiar filtros
    public function updatingSearchUsuario()
    {
        $this->resetPage();
    }

    public function updatingFiltroAccion()
    {
        $this->resetPage();
    }

    public function updatingFiltroModelo()
    {
        $this->resetPage();
    }

    public function updatingFechaDesde()
    {
        $this->resetPage();
    }

    public function updatingFechaHasta()
    {
        $this->resetPage();
    }

    public function limpiarFiltros()
    {
        $this->reset(['searchUsuario', 'filtroAccion', 'filtroModelo', 'fechaDesde', 'fechaHasta']);
        $this->resetPage();
    }

    public function render()
    {
        // Verificar autorización explícita
        abort_unless(auth()->user()->can('auditoria.ver'), 403, 'No tiene permiso para consultar las auditorías del sistema.');

        $query = Auditoria::with('usuario')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        if (!empty($this->searchUsuario)) {
            $busqueda = trim($this->searchUsuario);
            $query->where(function ($q) use ($busqueda) {
                $q->where('usuario_email', 'like', "%{$busqueda}%")
                  ->orWhereHas('usuario', function ($u) use ($busqueda) {
                      $u->where('name', 'like', "%{$busqueda}%")
                        ->orWhere('email', 'like', "%{$busqueda}%");
                  });
            });
        }

        if (!empty($this->filtroAccion)) {
            $query->where('accion', $this->filtroAccion);
        }

        if (!empty($this->filtroModelo)) {
            $modeloFiltro = trim($this->filtroModelo);
            $query->where(function ($q) use ($modeloFiltro) {
                $q->where('auditable_type', 'like', "%{$modeloFiltro}%");
            });
        }

        if (!empty($this->fechaDesde)) {
            $query->whereDate('created_at', '>=', $this->fechaDesde);
        }

        if (!empty($this->fechaHasta)) {
            $query->whereDate('created_at', '<=', $this->fechaHasta);
        }

        $auditorias = $query->paginate($this->perPage);

        $userIds = $auditorias->getCollection()
            ->where('auditable_type', User::class)
            ->pluck('auditable_id')
            ->filter()
            ->unique()
            ->values();

        $usuariosAfectados = $userIds->isNotEmpty()
            ? User::whereIn('id', $userIds)->get()->keyBy('id')
            : collect();

        // Obtener listas de opciones para los desplegables de filtro
        $accionesDisponibles = Auditoria::select('accion')
            ->distinct()
            ->whereNotNull('accion')
            ->orderBy('accion')
            ->pluck('accion');

        $modelosDisponibles = Auditoria::select('auditable_type')
            ->distinct()
            ->whereNotNull('auditable_type')
            ->orderBy('auditable_type')
            ->pluck('auditable_type');

        return view('livewire.admin.auditoria.index-auditoria', [
            'auditorias'          => $auditorias,
            'usuariosAfectados'   => $usuariosAfectados,
            'accionesDisponibles' => $accionesDisponibles,
            'modelosDisponibles'  => $modelosDisponibles,
        ]);
    }

    public function etiquetaEntidad(?string $auditableType): string
    {
        if (!$auditableType) {
            return '';
        }

        $base = class_basename($auditableType);

        return match ($base) {
            'User'                   => 'Usuario',
            'Inscripcion'            => 'Inscripción',
            'InscripcionProsecucion' => 'Prosecución',
            'Alumno'                 => 'Alumno',
            'Persona'                => 'Persona',
            'Role'                   => 'Rol',
            'Docente'                => 'Docente',
            'Representante'          => 'Representante',
            'AnioEscolar'            => 'Año Escolar',
            'DocenteAreaGrado'       => 'Asignación Docente',
            'ActaEntrevista'         => 'Acta de Entrevista',
            default                  => $base,
        };
    }

    public function etiquetaAccion(?string $accion): string
    {
        $accionRaw = strtolower(trim((string) $accion));
        if ($accionRaw === '') {
            return '';
        }

        return match ($accionRaw) {
            'crear_rol'                => 'Rol creado',
            'actualizar_rol'           => 'Rol actualizado',
            'sincronizar_permisos_rol' => 'Permisos del rol actualizados',
            'eliminar_rol'             => 'Rol eliminado',
            'crear'                    => 'Registro creado',
            'actualizar'               => 'Registro actualizado',
            'eliminar'                 => 'Registro eliminado',
            'correo_corregido'         => 'Correo corregido',
            'usuario_estado_cambiado'  => 'Estado de usuario cambiado',
            'acceso_reenviado'         => 'Acceso reenviado',
            'acceso_denegado'          => 'Acceso denegado',
            'login'                    => 'Inicio de sesión',
            'logout'                   => 'Cierre de sesión',
            'modulo_asignado'          => 'Módulo asignado',
            'modulo_retirado'          => 'Módulo retirado',
            default                    => ucwords(str_replace('_', ' ', $accionRaw)),
        };
    }

    public function formatearDescripcion(Auditoria $auditoria, Collection $usuariosAfectados): string
    {
        return $this->detalleAuditoria($auditoria, $usuariosAfectados)['texto'];
    }

    /**
     * Construye el texto legible y un tooltip opcional cuando la lista se trunca.
     *
     * @return array{texto: string, tooltip: ?string}
     */
    public function detalleAuditoria(Auditoria $auditoria, Collection $usuariosAfectados): array
    {
        $desc = trim((string) ($auditoria->descripcion ?? ''));
        if (preg_match('/\[Ruta:\s*[^\]]+\]/i', $desc, $m)) {
            $desc = trim(str_replace($m[0], '', $desc));
        }

        $accion = strtolower(trim((string) ($auditoria->accion ?? '')));

        if ($accion === 'sincronizar_permisos_rol' && (is_array($auditoria->valores_anteriores) || is_array($auditoria->valores_nuevos))) {
            return $this->formatearSincronizacionPermisos($auditoria, $desc);
        }

        if ($accion === 'crear_rol' && is_array($auditoria->valores_nuevos)) {
            return $this->formatearRolPermisos($auditoria, $desc, true);
        }

        if ($accion === 'eliminar_rol' && is_array($auditoria->valores_anteriores)) {
            return $this->formatearRolPermisos($auditoria, $desc, false);
        }

        $esGenerica = $desc === ''
            || str_starts_with($desc, 'Se creó ')
            || str_starts_with($desc, 'Se actualizó ')
            || str_starts_with($desc, 'Se eliminó ')
            || str_starts_with($desc, 'Ruta:');

        if (!$esGenerica) {
            return ['texto' => $desc, 'tooltip' => null];
        }

        $entidad = $this->etiquetaEntidad($auditoria->auditable_type) ?: 'Registro';
        $idTexto = $auditoria->auditable_id ? "#{$auditoria->auditable_id}" : '';
        $objetivo = trim("{$entidad} {$idTexto}");

        if ($auditoria->auditable_type === User::class && $auditoria->auditable_id) {
            $userAfectado = $usuariosAfectados->get($auditoria->auditable_id);
            if ($userAfectado) {
                $objetivo = $userAfectado->email ?: $userAfectado->name;
            }
        }

        if ($accion === 'actualizar' && is_array($auditoria->valores_nuevos) && !empty($auditoria->valores_nuevos)) {
            $nuevos = array_filter(
                $auditoria->valores_nuevos,
                fn ($k) => $k !== 'updated_at',
                ARRAY_FILTER_USE_KEY
            );

            if (!empty($nuevos)) {
                return $this->formatearActualizacionModelo($auditoria, $objetivo, $nuevos);
            }
        }

        $texto = match ($accion) {
            'crear'    => "Se creó {$objetivo}",
            'eliminar' => "Se eliminó {$objetivo}",
            default    => $desc !== '' ? $desc : "Acción en {$objetivo}",
        };

        return ['texto' => $texto, 'tooltip' => null];
    }

    private function formatearSincronizacionPermisos(Auditoria $auditoria, string $desc): array
    {
        $antes = array_values(array_map('strval', $auditoria->valores_anteriores['permissions'] ?? []));
        $despues = array_values(array_map('strval', $auditoria->valores_nuevos['permissions'] ?? []));

        $agregados = array_values(array_diff($despues, $antes));
        $quitados = array_values(array_diff($antes, $despues));

        $rolNombre = $this->extraerNombreRol($desc, $auditoria->auditable_id);

        if (empty($agregados) && empty($quitados)) {
            return ['texto' => "Rol {$rolNombre} — Sin cambios en permisos", 'tooltip' => null];
        }

        $partes = [];
        $tooltipPartes = [];

        if (!empty($agregados)) {
            $count = count($agregados);
            $etiqueta = $count > 5 ? "+ Agregados ({$count})" : '+ Agregados';
            $partes[] = "{$etiqueta}: " . $this->truncarLista($agregados, 5);
            $tooltipPartes[] = "+ Agregados ({$count}): " . implode(', ', $agregados);
        }

        if (!empty($quitados)) {
            $count = count($quitados);
            $etiqueta = $count > 5 ? "− Quitados ({$count})" : '− Quitados';
            $partes[] = "{$etiqueta}: " . $this->truncarLista($quitados, 5);
            $tooltipPartes[] = "− Quitados ({$count}): " . implode(', ', $quitados);
        }

        $hayTruncado = count($agregados) > 5 || count($quitados) > 5;

        return [
            'texto'   => "Rol {$rolNombre} — Permisos actualizados. " . implode(' | ', $partes),
            'tooltip' => $hayTruncado ? implode(' | ', $tooltipPartes) : null,
        ];
    }

    private function formatearRolPermisos(Auditoria $auditoria, string $desc, bool $esCreacion): array
    {
        $datos = $esCreacion ? ($auditoria->valores_nuevos ?? []) : ($auditoria->valores_anteriores ?? []);
        $nombre = trim((string) ($datos['name'] ?? ''));
        if ($nombre === '') {
            $nombre = $this->extraerNombreRol($desc, $auditoria->auditable_id);
        }

        $permisos = array_values(array_map('strval', $datos['permissions'] ?? []));
        $count = count($permisos);
        $permLabel = $count === 1 ? 'permiso' : 'permisos';

        if ($count === 0) {
            $texto = $esCreacion
                ? "Rol {$nombre} creado sin permisos"
                : "Rol {$nombre} eliminado (sin permisos)";

            return ['texto' => $texto, 'tooltip' => null];
        }

        $listaTruncada = $this->truncarLista($permisos, 5);
        $texto = $esCreacion
            ? "Rol {$nombre} creado con {$count} {$permLabel}: {$listaTruncada}"
            : "Rol {$nombre} eliminado (tenía {$count} {$permLabel}): {$listaTruncada}";

        $tooltip = $count > 5 ? implode(', ', $permisos) : null;

        return ['texto' => $texto, 'tooltip' => $tooltip];
    }

    private function formatearActualizacionModelo(Auditoria $auditoria, string $objetivo, array $nuevos): array
    {
        $traducciones = [
            'email'                 => 'correo',
            'status'                => 'estado',
            'name'                  => 'nombre',
            'activo'                => 'activo',
            'telefono'              => 'teléfono',
            'direccion'             => 'dirección',
            'primer_nombre'         => 'nombre',
            'primer_apellido'       => 'apellido',
            'email_verified_at'     => 'verificación de correo',
            'debe_cambiar_password' => 'cambio de contraseña',
            'ultimo_acceso_at'      => 'último acceso',
        ];

        $anteriores = is_array($auditoria->valores_anteriores) ? $auditoria->valores_anteriores : [];

        if (count($nuevos) === 1) {
            $campo = array_key_first($nuevos);
            $campoLabel = $traducciones[$campo] ?? str_replace('_', ' ', $campo);
            $despuesTexto = $this->formatearValorCampo($campo, $nuevos[$campo]);

            if (array_key_exists($campo, $anteriores)) {
                $antesTexto = $this->formatearValorCampo($campo, $anteriores[$campo]);
                return [
                    'texto'   => "Se cambió {$campoLabel} de {$objetivo}: {$antesTexto} → {$despuesTexto}",
                    'tooltip' => null,
                ];
            }

            return [
                'texto'   => "Se cambió {$campoLabel} de {$objetivo} a {$despuesTexto}",
                'tooltip' => null,
            ];
        }

        $cambios = [];
        foreach ($nuevos as $campo => $valorNuevo) {
            $campoLabel = $traducciones[$campo] ?? str_replace('_', ' ', $campo);
            $despuesTexto = $this->formatearValorCampo($campo, $valorNuevo);

            if (array_key_exists($campo, $anteriores)) {
                $antesTexto = $this->formatearValorCampo($campo, $anteriores[$campo]);
                $cambios[] = "{$campoLabel} ({$antesTexto} → {$despuesTexto})";
            } else {
                $cambios[] = "{$campoLabel} ({$despuesTexto})";
            }
        }

        $total = count($cambios);
        $resumen = $this->truncarLista($cambios, 4);

        return [
            'texto'   => "Se actualizaron {$total} campos de {$objetivo}: {$resumen}",
            'tooltip' => $total > 4 ? implode(', ', $cambios) : null,
        ];
    }

    private function formatearValorCampo(string $campo, mixed $valor): string
    {
        if ($campo === 'activo') {
            return $valor ? 'activo' : 'inactivo';
        }
        if (is_bool($valor)) {
            return $valor ? 'sí' : 'no';
        }
        if (is_array($valor)) {
            return json_encode($valor, JSON_UNESCAPED_UNICODE);
        }
        if ($valor === null || $valor === '') {
            return 'vacío';
        }

        return (string) $valor;
    }

    private function extraerNombreRol(string $desc, ?int $auditableId): string
    {
        if (preg_match('/para rol\s+(.+)$/i', $desc, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/^Rol\s+(.+?)\s+(?:creado|eliminado|actualizado)/i', $desc, $m)) {
            return trim($m[1]);
        }

        return $auditableId ? "#{$auditableId}" : 'sin nombre';
    }

    private function truncarLista(array $items, int $limite = 5): string
    {
        if (count($items) <= $limite) {
            return implode(', ', $items);
        }

        $visibles = array_slice($items, 0, $limite);
        $restantes = count($items) - $limite;

        return implode(', ', $visibles) . "... ({$restantes} más)";
    }
}
