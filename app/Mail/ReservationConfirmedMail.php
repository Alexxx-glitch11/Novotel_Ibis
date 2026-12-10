<?php

namespace App\Mail;

use App\Services\ReservationQrCode;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email 3: pembayaran dikonfirmasi finance, reservasi resmi terkonfirmasi & QR terbuka. */
class ReservationConfirmedMail extends ReservationMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Reservasi terkonfirmasi & QR Code siap — {$this->reservation->reservation_code}");
    }

    public function content(): Content
    {
        $base = $this->data();

        return new Content(view: 'emails.reservation.confirmed', with: array_merge($base, [
            'ctaUrl' => $base['signedUrl'],
            'ctaLabel' => 'Buka tiket & unduh QR Code',
        ]));
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $token = $this->reservation->qrToken?->token;
        if (! $token) {
            return [];
        }

        try {
            $png = app(ReservationQrCode::class)->png($token);

            return [
                Attachment::fromData(fn () => $png, $this->reservation->reservation_code . '-qr.png')
                    ->withMime('image/png'),
            ];
        } catch (\Throwable) {
            return [];
        }
    }
}
