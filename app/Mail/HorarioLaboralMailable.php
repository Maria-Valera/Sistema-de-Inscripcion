<?php

namespace App\Mail;

use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Personal;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HorarioLaboralMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Personal $personal,
        public string $pdfBinary,
        public string $filename,
        public ?AnioEscolar $anio = null
    ) {}

    public function envelope(): Envelope
    {
        $institucion = Institucion::first();
        $nombrePlantel = $institucion?->nombre_institucion
            ?? $institucion?->nombre
            ?? config('app.name');

        return new Envelope(
            subject: 'Tu horario laboral — ' . $nombrePlantel,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.horario_laboral',
            with: [
                'personal'    => $this->personal,
                'institucion' => Institucion::first(),
                'anio'        => $this->anio,
            ],
        );
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfBinary, $this->filename)
                ->withMime('application/pdf'),
        ];
    }
}
