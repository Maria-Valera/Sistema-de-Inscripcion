<?php

namespace App\Support;

use App\Models\AnioEscolar;

class AnioEscolarSeleccionado
{
    /**
     * Caché en memoria acotada al objeto Request actual para evitar
     * consultas repetidas dentro de la misma petición sin afectar tests ni workers.
     */
    private static ?int $requestObjectId = null;
    private static array $cacheModelos = [];
    private static ?bool $cacheHayActivo = null;

    /**
     * Limpia la caché en memoria si el request actual cambió o se solicita explícitamente.
     */
    public static function limpiarCache(): void
    {
        self::$cacheModelos = [];
        self::$cacheHayActivo = null;
    }

    private static function sincronizarScopeRequest(): void
    {
        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$requestObjectId !== $reqId) {
            self::$requestObjectId = $reqId;
            self::limpiarCache();
        }
    }

    /**
     * Retorna el ID del año escolar en sesión, o el ID del año escolar activo por defecto.
     */
    public static function id(): ?int
    {
        self::sincronizarScopeRequest();

        $sessionId = session('anio_escolar_id');
        if ($sessionId !== null && $sessionId !== '') {
            return (int) $sessionId;
        }

        $activo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        if ($activo) {
            $id = (int) $activo->id;
            session(['anio_escolar_id' => $id]);
            self::$cacheModelos[$id] = $activo;
            self::$cacheHayActivo = true;
            return $id;
        }

        self::$cacheHayActivo = false;
        return null;
    }

    /**
     * Retorna el modelo AnioEscolar usando el ID de id().
     */
    public static function modelo(): ?AnioEscolar
    {
        $id = self::id();
        if (!$id) {
            return null;
        }

        if (!array_key_exists($id, self::$cacheModelos)) {
            self::$cacheModelos[$id] = AnioEscolar::find($id);
        }

        return self::$cacheModelos[$id];
    }

    /**
     * Retorna true si el año seleccionado (o el activo por defecto) está actualmente
     * activo o extendido en el sistema, y false si es un año anterior/inactivo.
     * Si no existe ningún año activo o extendido en la BD, retorna true para no bloquear el sistema.
     */
    public static function esActual(): bool
    {
        $modelo = self::modelo();
        if (!$modelo) {
            if (self::$cacheHayActivo === null) {
                self::$cacheHayActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->exists();
            }
            return ! self::$cacheHayActivo;
        }

        return in_array($modelo->status, ['Activo', 'Extendido']);
    }
}

