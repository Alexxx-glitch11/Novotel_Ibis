<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Models\Table;
use App\Services\ReservationSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\URL;

/** Dasar email reservasi: menyiapkan data, tampilan batas pemicu 3 jam, dan signed direct link. */
abstract class ReservationMail extends Mailable
{
    public function __construct(public Reservation $reservation)
    {
        $this->reservation->loadMissing(['outlet', 'eventContent', 'tables.area', 'items', 'latestPayment', 'qrToken']);
    }

    /** @return array<string, mixed> */
    protected function data(): array
    {
        $r = $this->reservation;
        $tz = config('reservation.timezone');
        $settings = app(ReservationSettings::class);
        $isSeatBooking = $r->tables->contains(fn ($t) => (int) ($t->pivot->booked_seats ?? 0) > 0);
        $area = $r->tables->first()?->area?->name;

        // Batas pemicu yang tampil ke pelanggan (default 3 jam sejak dibuat), tidak melebihi batas asli di DB.
        $baseCreated = ($r->created_at ?? now())->copy();
        $displayDue = $baseCreated->addMinutes($settings->paymentWindowMinutes());
        if ($r->payment_due_at && $displayDue->gt($r->payment_due_at)) {
            $displayDue = $r->payment_due_at->copy();
        }

        $signedUrl = URL::signedRoute('reservasi.confirmation', [
            'outlet' => $r->outlet->code,
            'code' => $r->reservation_code,
        ]);

        return [
            'reservation' => $r,
            'outlet' => $r->outlet,
            'tableText' => $r->tables->isNotEmpty()
                ? Table::formatSelectionDetail($r->tables, $isSeatBooking) . ($area ? ' · ' . $area : '')
                : ($r->eventContent && ! $r->eventContent->requires_table ? 'Tanpa pilih kursi (mengikuti event)' : 'Diatur oleh Kasir'),
            'dateText' => $r->reservation_date->locale('id')->translatedFormat('l, d F Y'),
            'timeText' => substr((string) $r->start_time, 0, 5) . ' WIB',
            'displayDueText' => $displayDue->timezone($tz)->locale('id')->translatedFormat('l, d F Y H:i') . ' WIB',
            'dueText' => $r->payment_due_at?->copy()->timezone($tz)->locale('id')->translatedFormat('l, d F Y H:i') . ' WIB',
            'banks' => $settings->bankAccounts(true),
            'money' => fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.'),
            'signedUrl' => $signedUrl,
            'manageUrl' => route('guest.reservations'),
            'ctaUrl' => $signedUrl,
            'ctaLabel' => 'Lihat Detail Reservasi',
            'ctaFootnote' => 'Tautan di atas dapat langsung digunakan untuk membuka halaman reservasi Anda tanpa perlu masuk kembali. Bapak/Ibu juga dapat memantau reservasi kapan saja melalui menu Reservasi Saya dengan memasukkan kode reservasi.',
        ];
    }
}
