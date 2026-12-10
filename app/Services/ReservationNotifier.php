<?php

namespace App\Services;

use App\Mail\PaymentProofReceivedMail;
use App\Mail\ReservationConfirmedMail;
use App\Mail\ReservationCreatedMail;
use App\Mail\ReservationExpiredMail;
use App\Models\Reservation;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Email pelanggan: (1) reservasi dibuat, (2) bukti diterima, (3) dikonfirmasi finance,
 * serta pemberitahuan bila reservasi kedaluwarsa. Kegagalan kirim hanya dicatat.
 */
class ReservationNotifier
{
    public function created(Reservation $reservation): void
    {
        $this->send($reservation, new ReservationCreatedMail($reservation));
    }

    public function proofReceived(Reservation $reservation): void
    {
        $this->send($reservation, new PaymentProofReceivedMail($reservation));
    }

    public function confirmed(Reservation $reservation): void
    {
        $this->send($reservation, new ReservationConfirmedMail($reservation));
    }

    public function expired(Reservation $reservation): void
    {
        $this->send($reservation, new ReservationExpiredMail($reservation));
    }

    private function send(Reservation $reservation, Mailable $mail): void
    {
        try {
            Mail::to($reservation->customer_email)->send($mail);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
