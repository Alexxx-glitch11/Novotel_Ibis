<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email kedaluwarsa: batas waktu pembayaran habis dan meja telah dilepas. */
class ReservationExpiredMail extends ReservationMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pemberitahuan Kedaluwarsa Reservasi — {$this->reservation->reservation_code}");
    }

    public function content(): Content
    {
        $base = $this->data();

        return new Content(view: 'emails.reservation.expired', with: array_merge($base, [
            'ctaUrl' => $base['signedUrl'],
            'ctaLabel' => 'Lihat Halaman Reservasi',
            'ctaFootnote' => 'Mohon untuk tidak melakukan transfer atas kode reservasi yang telah kedaluwarsa.',
        ]));
    }
}
