<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horario Laboral</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            color: #333333;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e1e4e8;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .header {
            background-color: #4A6FC1;
            color: #ffffff;
            padding: 20px 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
        }
        .content {
            padding: 30px;
            line-height: 1.6;
        }
        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #4A6FC1;
            padding: 15px 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .footer {
            background-color: #f8f9fa;
            text-align: center;
            padding: 15px;
            font-size: 12px;
            color: #6c757d;
            border-top: 1px solid #e1e4e8;
        }
    </style>
</head>
<body>
    @php
        $persona = $personal->persona;
        $nombre = trim(($persona?->primer_nombre ?? '') . ' ' . ($persona?->primer_apellido ?? ''));
        $nombre = $nombre !== '' ? $nombre : 'Personal';
        $nombrePlantel = $institucion?->nombre_institucion
            ?? $institucion?->nombre
            ?? config('app.name');
        $anioTexto = ($anio && $anio->inicio_anio_escolar && $anio->cierre_anio_escolar)
            ? $anio->inicio_anio_escolar->format('Y') . ' - ' . $anio->cierre_anio_escolar->format('Y')
            : 'vigente';
    @endphp
    <div class="container">
        <div class="header">
            <h1>{{ $nombrePlantel }}</h1>
        </div>
        <div class="content">
            <p>Hola, <strong>{{ $nombre }}</strong>:</p>
            <p>Adjuntamos tu horario laboral para el año escolar <strong>{{ $anioTexto }}</strong>.</p>
            <div class="info-box">
                <p style="margin: 0;">
                    Por favor, revisa el documento PDF adjunto para consultar tus días y bloques de jornada asignados.
                </p>
            </div>
            <p style="margin-bottom: 0;">Saludos cordiales,<br><strong>{{ $nombrePlantel }}</strong></p>
        </div>
        <div class="footer">
            Este es un mensaje automático generado por el Sistema de Inscripción.
        </div>
    </div>
</body>
</html>
