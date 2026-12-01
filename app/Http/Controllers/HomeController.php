<?php

namespace App\Http\Controllers;


use App\Models\User;
use App\Models\Grado;
use App\Models\Docente;
use App\Models\AnioEscolar;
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



        return view('home', compact('totalUsuarios', 'totalGrados', 'totalDocentes', 'totalNuevoIngreso', 'totalProsecucion', 'anioEscolarActivo'));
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

        return view('dashboard.subdirectora.index', compact('totalUsuarios', 'totalGrados', 'totalDocentes', 'totalNuevoIngreso', 'totalProsecucion', 'anioEscolarActivo'));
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

    return view('dashboard.docente.index', compact('totalGrados', 'totalAreasFormacion', 'anioEscolarActivo'));
}
}
