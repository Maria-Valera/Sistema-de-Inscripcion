<?php

namespace App\Http\Controllers;

use App\Http\Requests\PensumRequest;
use App\Models\Pensum;
use App\Services\Academico\PensumMallaService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PensumController extends Controller
{
    public function __construct(
        private PensumMallaService $pensumMallaService
    ) {}

    /**
     * Muestra el listado de planes de estudio (pensums).
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->input('buscar'));
        $estado = $request->input('estado');

        $query = Pensum::withCount(['mallas', 'secciones']);

        if (!empty($busqueda)) {
            $query->buscar($busqueda);
        }

        if ($estado === 'vigentes') {
            $query->vigentes();
        } elseif ($estado === 'inactivos') {
            $query->where('status', false);
        } elseif ($estado === 'caducados') {
            $query->whereNotNull('anio_fin')->where('status', true);
        }

        $pensums = $query->orderBy('codigo', 'asc')->paginate(10)->withQueryString();

        return view('admin.maestros.jose.pensums.index', compact('pensums', 'busqueda', 'estado'));
    }

    /**
     * Almacena un nuevo plan de estudio (si queda activo, desactiva los demás).
     */
    public function store(PensumRequest $request): RedirectResponse
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            return redirect()->route('admin.pensums.index')
                ->with('error', 'No se permiten cambios de pensum en un año escolar de solo lectura.');
        }

        $datos = $request->validated();
        $activar = $request->boolean('status', true);
        $datos['status'] = false;

        $pensum = Pensum::create($datos);

        if ($activar) {
            try {
                $this->pensumMallaService->activarPensum($pensum, PensumMallaService::MOMENTO_NUEVO_ANIO);
            } catch (DomainException $e) {
                return redirect()->route('admin.pensums.index')->with('error', $e->getMessage());
            }
        }

        return redirect()->route('admin.pensums.index')
            ->with('success', 'Plan de estudio registrado exitosamente.');
    }

    /**
     * Actualiza el plan de estudio existente (dentro de los 5 días hábiles y garantizando un solo activo).
     */
    public function update(PensumRequest $request, Pensum $pensum): RedirectResponse
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            return redirect()->route('admin.pensums.index')
                ->with('error', 'No se permiten cambios de pensum en un año escolar de solo lectura.');
        }

        if (!$pensum->puedeEditarse()) {
            return redirect()->route('admin.pensums.index')
                ->with('error', 'El plazo de 5 días hábiles para editar este plan de estudio ha vencido. Solo se pueden consultar sus datos.');
        }

        $datos = $request->validated();
        $activar = $request->boolean('status', true);
        $datos['status'] = $activar ? $pensum->status : false;

        $pensum->update($datos);

        if ($activar) {
            try {
                $this->pensumMallaService->activarPensum($pensum, PensumMallaService::MOMENTO_NUEVO_ANIO);
            } catch (DomainException $e) {
                return redirect()->route('admin.pensums.index')->with('error', $e->getMessage());
            }
        }

        return redirect()->route('admin.pensums.index')
            ->with('success', 'Plan de estudio actualizado exitosamente.');
    }

    /**
     * Activa un pensum como el único plan activo (inicio de año o mitad de año con reglas de conversión).
     */
    public function activar(Request $request, Pensum $pensum): RedirectResponse
    {
        $momento = $request->input('momento_cambio', PensumMallaService::MOMENTO_NUEVO_ANIO);

        try {
            $resultado = $this->pensumMallaService->activarPensum($pensum, $momento);
        } catch (DomainException $e) {
            return redirect()->route('admin.pensums.index')->with('error', $e->getMessage());
        }

        $mensaje = $momento === PensumMallaService::MOMENTO_MITAD_ANIO
            ? "Plan {$pensum->codigo} activado a mitad de año escolar (protegiendo {$resultado['cargas_protegidas']} cargas y {$resultado['inscripciones_protegidas']} inscripciones activas)."
            : "Plan {$pensum->codigo} activado como único pensum vigente.";

        return redirect()->route('admin.pensums.index')->with('success', $mensaje);
    }

    /**
     * Elimina o desactiva el plan de estudio según si tiene registros asociados.
     * Regla de negocio: No borrar si otra tabla lo usa (desactivar).
     */
    public function destroy(Pensum $pensum): RedirectResponse
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            return redirect()->route('admin.pensums.index')
                ->with('error', 'No se permiten cambios de pensum en un año escolar de solo lectura.');
        }

        if (!$pensum->puedeEditarse()) {
            return redirect()->route('admin.pensums.index')
                ->with('error', 'El plazo de 5 días hábiles para modificar este plan de estudio ha vencido. Solo se pueden consultar sus datos.');
        }

        $tieneMallas = $pensum->mallas()->exists();
        $tieneSecciones = $pensum->secciones()->exists();
        $tieneConversiones = $pensum->conversionesOrigen()->exists() || $pensum->conversionesDestino()->exists();

        if ($tieneMallas || $tieneSecciones || $tieneConversiones) {
            $pensum->update(['status' => false]);

            return redirect()->route('admin.pensums.index')
                ->with('warning', 'El plan de estudio tiene dependencias asociadas (malla, secciones o conversiones). Ha sido desactivado para proteger la integridad de los datos.');
        }

        $pensum->delete();

        return redirect()->route('admin.pensums.index')
            ->with('success', 'Plan de estudio eliminado exitosamente.');
    }
}
