<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Reservation;
use App\Services\ReservationNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireUnpaidReservations extends Command
{
    protected $signature = 'reservations:expire-unpaid';

    protected $description = 'Batalkan otomatis reservasi yang melewati batas penahanan (2 hari) dan lepaskan mejanya.';

    public function handle(ReservationNotifier $notifier): int
    {
        $expired = 0;

        $ids = Reservation::query()
            ->where('reservation_status', 'pending_payment')
            ->whereNotNull('payment_due_at')
            ->where('payment_due_at', '<=', now())
            ->pluck('reservations_id');

        foreach ($ids as $id) {
            $expiredReservation = null;
            DB::transaction(function () use ($id, &$expired, &$expiredReservation): void {
                $reservation = Reservation::whereKey($id)->lockForUpdate()->first();
                // Cek ulang di dalam lock: finance/pelanggan mungkin baru saja memprosesnya.
                if (! $reservation
                    || $reservation->reservation_status !== 'pending_payment'
                    || ! $reservation->payment_due_at
                    || $reservation->payment_due_at->isFuture()) {
                    return;
                }

                $payment = $reservation->payments()->lockForUpdate()->latest('payments_id')->first();
                $hadProof = $payment?->payment_status === 'pending_verification';

                $reservation->update(['reservation_status' => 'expired']);
                $reservation->qrToken()->update(['is_active' => false]);
                $reservation->cancellationRequests()
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'rejected',
                        'decision_note' => 'Ditutup otomatis karena reservasi telah kedaluwarsa melewati batas waktu pembayaran.',
                        'reviewed_at' => now(),
                    ]);

                // Bukti yang tak sempat diverifikasi dipindah ke riwayat finance agar antrean tidak menumpuk.
                if ($hadProof) {
                    $payment->update([
                        'payment_status' => 'rejected',
                        'verified_at' => now(),
                        'rejection_reason' => 'Batas waktu penahanan meja berakhir sebelum pembayaran dikonfirmasi.',
                    ]);
                }

                AuditLog::create([
                    'action' => 'reservation_expired',
                    'entity_type' => 'reservation',
                    'entity_id' => $reservation->reservations_id,
                    'old_values' => ['reservation_status' => 'pending_payment'],
                    'new_values' => [
                        'reservation_code' => $reservation->reservation_code,
                        'reservation_status' => 'expired',
                        'had_payment_proof' => $hadProof,
                    ],
                ]);

                $expired++;
                $expiredReservation = $reservation;
            });

            if ($expiredReservation) {
                $notifier->expired($expiredReservation->refresh());
            }
        }

        $this->info("Reservasi kedaluwarsa dilepas: {$expired}");

        return self::SUCCESS;
    }
}
