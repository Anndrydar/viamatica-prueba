<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Spec 007: enlace para que un usuario importado cree su contraseña.
 */
class ActivacionCuentaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombre,
        public string $username,
        public string $url,
        public int $horas,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Activa tu cuenta'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.activacion-cuenta'
        );
    }
}
