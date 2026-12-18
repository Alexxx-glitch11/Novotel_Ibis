<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email 2: bukti pembayaran diterima dan sedang diverifikasi finance. */
class PaymentProofReceivedMail extends ReservationMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Konfirmasi Penerimaan Bukti Pembayaran — {$this->reservation->reservation_code}");
    }

    public function content(): Content
    {
        $base = $this->data();

        return new Content(view: 'emails.reservation.proof-received', with: array_merge($base, [
            'ctaUrl' => $base['signedUrl'],
            'ctaLabel' => 'Pantau Status Verifikasi',
        ]));
    }
}
