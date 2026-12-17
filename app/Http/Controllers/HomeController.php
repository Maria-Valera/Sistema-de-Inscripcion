<?php

namespace App\Http\Controllers;


use App\Models\User;
use App\Models\Grado;
use App\Models\Docente;
use App\Models\AnioEscolar;
use App\Models\CalendarioAcademico;
use App\Models\Inscripcion;
use App\Models\AreaFormacion;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();

        // Si no hay ningún año escolar activo en el sistema y es Admin,
        // redirigir de inmediato a la transacción para crear el nuevo año escolar
        if (!$anioActivo && auth()->check() && auth()->user()->hasRole('Admin')) {
            return redirect()->route('admin.asistente.anio');
        }

        if (!session()->has('anio_escolar_id') && $anioActivo) {
            session(['anio_escolar_id' => (int) $anioActivo->id]);
        }

        // Si el usuario autenticado no es Admin, redirigir a su dashboard correspondiente
        if (auth()->check() && !auth()->user()->hasRole('Admin')) {
            return redirect(auth()->user()->rutaDashboard());
        }

        $anioEscolar = $anioActivo;

        $totalGrados = Grado::where('status', true)->count();

        $totalUsuarios = User::count();

        $totalDocentes = Docente::whereHas('persona', function ($query) {
            $query->where('status', true);
        })
            ->where('status', true)
            ->count();

        $totalNuevoIngreso = Inscripcion::whereIn('status', ['Activo', 'Pendiente'])
            ->where('anio_escolar_id', $anioEscolar?->id)
            ->whereHas('nuevoIngreso')
            ->count();

        $totalProsecucion = Inscripcion::whereIn('status', ['Activo', 'Pendiente'])
            ->where('anio_escolar_id', $anioEscolar?->id)
            ->whereHas('prosecucion')
            ->count();


        $anioEscolarActivo = $anioEscolar
            ? $anioEscolar->inicio_anio_escolar->format('Y') . '-' . $anioEscolar->cierre_anio_escolar->format('Y')
            : 'No definido';

        $infoHitos = $this->infoHitosSistema($anioEscolar);
        $faltanHitos = $infoHitos['faltanHitos'];
        $calendarioActivo = $infoHitos['calendarioActivo'];

        $personalSinHorario = $anioEscolar
            ? \App\Models\Personal::where('status', true)
                ->whereDoesntHave('horarioLaboral', fn ($q) => $q->where('anio_escolar_id', $anioEscolar->id))
                ->count()
            : 0;

        return view('home', compact(
            'totalUsuarios',
            'totalGrados',
            'totalDocentes',
            'totalNuevoIngreso',
            'totalProsecucion',
            'anioEscolarActivo',
            'faltanHitos',
            'calendarioActivo',
            'personalSinHorario'
        ));
    }

    public function subdirectora()
    {
        if (!session()->has('anio_escolar_id')) {
            $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
            if ($anioActivo) {
                session(['anio_escolar_id' => (int) $anioActivo->id]);
            }
        }

        $anioEscolar = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();

        $totalGrados = Grado::where('status', true)->count();

        $totalUsuarios = User::count();

        $totalDocentes = Docente::whereHas('persona', function ($query) {
            $query->where('status', true);
        })
            ->where('status', true)
            ->count();

        $totalNuevoIngreso = Inscripcion::whereIn('status', ['Activo', 'Pendiente'])
            ->where('anio_escolar_id', $anioEscolar?->id)
            ->whereHas('nuevoIngreso')
            ->count();

        $totalProsecucion = Inscripcion::whereIn('status', ['Activo', 'Pendiente'])
            ->where('anio_escolar_id', $anioEscolar?->id)
            ->whereHas('prosecucion')
            ->count();

        $anioEscolarActivo = $anioEscolar
            ? $anioEscolar->inicio_anio_escolar->format('Y') . '-' . $anioEscolar->cierre_anio_escolar->format('Y')
            : 'No definido';

        $ventanaDisponibilidad = $this->ventanaDisponibilidad($anioEscolar);
        $ventanasGrupos = $this->ventanasGruposEstables($anioEscolar);
        $infoHitos = $this->infoHitosSistema($anioEscolar);
        $faltanHitos = $infoHitos['faltanHitos'];
        $calendarioActivo = $infoHitos['calendarioActivo'];

        $personalSinHorario = $anioEscolar
            ? \App\Models\Personal::where('status', true)
                ->whereDoesntHave('horarioLaboral', fn ($q) => $q->where('anio_escolar_id', $anioEscolar->id))
                ->count()
            : 0;

        return view('dashboard.subdirectora.index', compact(
            'totalUsuarios',
            'totalGrados',
            'totalDocentes',
            'totalNuevoIngreso',
            'totalProsecucion',
            'anioEscolarActivo',
            'ventanaDisponibilidad',
            'ventanasGrupos',
            'faltanHitos',
            'calendarioActivo',
            'personalSinHorario'
        ));
    }




public function docente()
{
    $anioEscolar = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();

    $totalGrados = Grado::where('status', true)->count();

    $totalAreasFormacion = AreaFormacion::where('status', true)->count();

    $totalEstudiantes = Inscripcion::whereIn('status', ['Activo', 'Pendiente'])
        ->where('anio_escolar_id', $anioEscolar?->id)
        ->count();

    $anioEscolarActivo = $anioEscolar
        ? $anioEscolar->inicio_anio_escolar->format('Y') . '-' . $anioEscolar->cierre_anio_escolar->format('Y')
        : 'No definido';

    $ventanaDisponibilidad = $this->ventanaDisponibilidad($anioEscolar);
    $ventanasGrupos = $this->ventanasGruposEstables($anioEscolar);

    return view('dashboard.docente.index', compact('totalGrados', 'totalAreasFormacion', 'anioEscolarActivo', 'ventanaDisponibilidad', 'ventanasGrupos'));
}

    private function ventanasGruposEstables(?AnioEscolar $anioEscolar): array
    {
        $calendario = $anioEscolar
            ? CalendarioAcademico::where('anio_escolar_id', $anioEscolar->id)->first()
            : null;

        if (! $calendario) {
            return [
                'oferta' => [
                    'estado' => 'sin_configurar',
                    'permite_accion' => false,
                    'mensaje' => 'El período para ofertar grupos estables aún no ha sido configurado.',
                ],
                'inscripcion' => [
                    'estado' => 'sin_configurar',
                    'permite_accion' => false,
                    'mensaje' => 'El período para inscribir en grupos estables aún no ha sido configurado.',
                ],
            ];
        }

        return [
            'oferta' => $calendario->estadoOfertaGrupos(),
            'inscripcion' => $calendario->estadoInscripcionGrupos(),
        ];
    }

    private function ventanaDisponibilidad(?AnioEscolar $anioEscolar): array
    {
        $calendario = $anioEscolar
            ? CalendarioAcademico::where('anio_escolar_id', $anioEscolar->id)->first()
            : null;

        if (! $calendario) {
            return [
                'estado' => 'sin_configurar',
                'permite_solicitudes' => false,
                'mensaje' => 'El período para solicitar disponibilidad aún no ha sido configurado.',
            ];
        }

        return $calendario->estadoVentanaDisponibilidad();
    }

    private function infoHitosSistema(?AnioEscolar $anioEscolar): array
    {
        $calendario = $anioEscolar
            ? CalendarioAcademico::where('anio_escolar_id', $anioEscolar->id)->first()
            : null;

        $faltanHitos = ! $calendario
            || ! $calendario->fecha_apertura_disponibilidad
            || ! $calendario->fecha_cierre_disponibilidad
            || ! $calendario->fecha_apertura_oferta_grupos
            || ! $calendario->fecha_cierre_oferta_grupos
            || ! $calendario->fecha_apertura_inscripcion_grupos
            || ! $calendario->fecha_cierre_inscripcion_grupos;

        return [
            'faltanHitos' => $faltanHitos,
            'calendarioActivo' => $calendario,
        ];
    }
}
