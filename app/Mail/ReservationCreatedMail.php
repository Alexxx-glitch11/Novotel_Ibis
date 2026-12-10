<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email 1: reservasi dibuat (setelah pelanggan menekan "Lanjutkan konfirmasi"). */
class ReservationCreatedMail extends ReservationMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Segera lakukan pembayaran — reservasi {$this->reservation->reservation_code}");
    }

    public function content(): Content
    {
        $base = $this->data();

        return new Content(view: 'emails.reservation.created', with: array_merge($base, [
            'ctaUrl' => $base['signedUrl'] . '#payment-proof-form',
            'ctaLabel' => 'Bayar & kirim bukti pembayaran',
        ]));
    }
}
