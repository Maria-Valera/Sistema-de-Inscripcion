<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha del Estudiante</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1E293B;
            margin: 20px;
        }
        .header {
            border-bottom: 2px solid #4A6FC1;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
            color: #1E293B;
        }
        .header p {
            margin: 2px 0 0 0;
            font-size: 10px;
            color: #64748B;
        }
        .section-title {
            background-color: #EFF6FF;
            color: #1E3A8A;
            font-weight: bold;
            padding: 6px 10px;
            border-left: 4px solid #4A6FC1;
            margin: 14px 0 8px 0;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        td {
            padding: 6px 8px;
            border: 1px solid #E2E8F0;
        }
        td.label {
            width: 24%;
            background-color: #F8FAFC;
            color: #475569;
            font-weight: bold;
        }
        td.val {
            width: 26%;
            color: #1E293B;
        }
        .footer {
            margin-top: 24px;
            text-align: center;
            font-size: 9px;
            color: #64748B;
            border-top: 1px solid #E2E8F0;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    @php
        $persona = $alumno->persona;
        $tipoDoc = $persona?->tipoDocumento?->nombre ?? 'V';
        $cedula = $persona?->numero_documento ? "{$tipoDoc}-{$persona->numero_documento}" : 'No registrada';
        $nombre = trim(implode(' ', array_filter([
            $persona->primer_nombre ?? '',
            $persona->segundo_nombre ?? '',
            $persona->primer_apellido ?? '',
            $persona->segundo_apellido ?? '',
        ])));
        $telefono = $persona?->telefono ? trim(($persona->prefijoTelefono?->prefijo ?? '') . ' ' . $persona->telefono) : 'No registrado';
        $rep = auth()->user()?->representante?->loadMissing(['persona.prefijoTelefono'])?->persona;
        $repNombre = $rep ? trim(($rep->primer_nombre ?? '') . ' ' . ($rep->primer_apellido ?? '')) : 'No registrado';
        $repTel = $rep?->telefono ? trim(($rep->prefijoTelefono?->prefijo ?? '') . ' ' . $rep->telefono) : 'No registrado';
        $guia = $inscripcion?->seccion?->docenteGuia?->docente?->persona;
        $guiaNombre = $guia ? trim(($guia->primer_nombre ?? '') . ' ' . ($guia->primer_apellido ?? '')) : 'Sin asignar';
    @endphp

    <div class="header">
        <h1>{{ $institucion->nombre_institucion ?? 'Institución Educativa' }}</h1>
        <p>Ficha Oficial de Datos del Estudiante &bull; Año Escolar {{ $anioActivo ? ($anioActivo->inicio_anio_escolar->format('Y') . ' - ' . $anioActivo->cierre_anio_escolar->format('Y')) : 'N/A' }}</p>
    </div>

    <div class="section-title">1. Datos Personales del Estudiante</div>
    <table>
        <tr>
            <td class="label">Apellidos y Nombres</td>
            <td class="val">{{ $nombre }}</td>
            <td class="label">Cédula</td>
            <td class="val">{{ $cedula }}</td>
        </tr>
        <tr>
            <td class="label">Fecha de Nacimiento</td>
            <td class="val">{{ $persona?->fecha_nacimiento ? $persona->fecha_nacimiento->format('d/m/Y') : 'No registrada' }}</td>
            <td class="label">Género</td>
            <td class="val">{{ $persona?->genero?->genero ?? 'No especificado' }}</td>
        </tr>
        <tr>
            <td class="label">Correo Electrónico</td>
            <td class="val">{{ $persona?->email ?? 'No registrado' }}</td>
            <td class="label">Teléfono</td>
            <td class="val">{{ $telefono }}</td>
        </tr>
        <tr>
            <td class="label">Lateralidad</td>
            <td class="val">{{ $alumno->lateralidad?->lateralidad ?? 'No registrada' }}</td>
            <td class="label">Etnia Indígena</td>
            <td class="val">{{ $alumno->etniaIndigena?->etnia ?? 'No aplica' }}</td>
        </tr>
        <tr>
            <td class="label">Dirección</td>
            <td colspan="3" class="val">{{ $persona?->direccion ?? 'No registrada' }}</td>
        </tr>
    </table>

    <div class="section-title">2. Datos Académicos</div>
    <table>
        <tr>
            <td class="label">Nivel / Grado</td>
            <td class="val">{{ $inscripcion?->grado ? $inscripcion->grado->numero_grado . '° Año' : 'Sin inscripción activa' }}</td>
            <td class="label">Sección</td>
            <td class="val">{{ $inscripcion?->seccion ? 'Sección ' . $inscripcion->seccion->nombre : 'Sin sección' }}</td>
        </tr>
        <tr>
            <td class="label">N° de Lista</td>
            <td class="val">{{ $inscripcion?->numero_lista ?? 'Sin asignar' }}</td>
            <td class="label">Docente Guía</td>
            <td class="val">{{ $guiaNombre }}</td>
        </tr>
        <tr>
            <td class="label">Grupo Estable</td>
            <td class="val">{{ $inscripcion?->asignacionNotaMiembro?->cargaAcademica?->grupoEstable?->nombre ?? 'Sin grupo asignado' }}</td>
            <td class="label">Estado</td>
            <td class="val">{{ $inscripcion ? ($inscripcion->status ?? 'Activo') : 'Sin inscripción activa' }}</td>
        </tr>
    </table>

    <div class="section-title">3. Datos del Representante</div>
    <table>
        <tr>
            <td class="label">Representante</td>
            <td class="val">{{ $repNombre }}</td>
            <td class="label">Teléfono</td>
            <td class="val">{{ $repTel }}</td>
        </tr>
        <tr>
            <td class="label">Correo</td>
            <td colspan="3" class="val">{{ $rep?->email ?? 'No registrado' }}</td>
        </tr>
    </table>

    <div class="footer">
        Documento generado desde el Portal del Representante el {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
