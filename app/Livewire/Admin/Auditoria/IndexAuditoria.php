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

    public function formatearDescripcion(Auditoria $auditoria, Collection $usuariosAfectados): string
    {
        $desc = trim((string) ($auditoria->descripcion ?? ''));
        if (preg_match('/\[Ruta:\s*[^\]]+\]/i', $desc, $m)) {
            $desc = trim(str_replace($m[0], '', $desc));
        }

        $accion = strtolower(trim((string) ($auditoria->accion ?? '')));
        $esGenerica = $desc === ''
            || str_starts_with($desc, 'Se creó ')
            || str_starts_with($desc, 'Se actualizó ')
            || str_starts_with($desc, 'Se eliminó ')
            || str_starts_with($desc, 'Ruta:');

        if (!$esGenerica) {
            return $desc;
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

                if (count($nuevos) === 1) {
                    $campo = array_key_first($nuevos);
                    $valor = $nuevos[$campo];
                    $campoLabel = $traducciones[$campo] ?? str_replace('_', ' ', $campo);

                    if ($campo === 'activo') {
                        $valorTexto = $valor ? 'activo' : 'inactivo';
                    } elseif (is_bool($valor)) {
                        $valorTexto = $valor ? 'sí' : 'no';
                    } elseif (is_array($valor)) {
                        $valorTexto = json_encode($valor, JSON_UNESCAPED_UNICODE);
                    } elseif ($valor === null || $valor === '') {
                        $valorTexto = 'vacío';
                    } else {
                        $valorTexto = (string) $valor;
                    }

                    return "Se cambió {$campoLabel} de {$objetivo} a {$valorTexto}";
                }

                $camposLabels = array_map(
                    fn ($c) => $traducciones[$c] ?? str_replace('_', ' ', $c),
                    array_keys($nuevos)
                );

                return 'Se actualizaron ' . count($camposLabels) . " campos de {$objetivo}: " . implode(', ', $camposLabels);
            }
        }

        return match ($accion) {
            'crear'    => "Se creó {$objetivo}",
            'eliminar' => "Se eliminó {$objetivo}",
            default    => $desc !== '' ? $desc : "Acción en {$objetivo}",
        };
    }
}
