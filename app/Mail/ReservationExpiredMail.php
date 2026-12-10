<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email kedaluwarsa: batas waktu pembayaran habis dan meja telah dilepas. */
class ReservationExpiredMail extends ReservationMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Reservasi kedaluwarsa — {$this->reservation->reservation_code}");
    }

    public function content(): Content
    {
        $base = $this->data();

        return new Content(view: 'emails.reservation.expired', with: array_merge($base, [
            'ctaUrl' => $base['signedUrl'],
            'ctaLabel' => 'Lihat halaman reservasi',
            'ctaFootnote' => 'Mohon jangan melakukan transfer untuk kode reservasi yang sudah kedaluwarsa.',
        ]));
    }
}
