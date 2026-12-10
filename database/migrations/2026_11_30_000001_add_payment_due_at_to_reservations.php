<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reservations', 'payment_due_at')) {
            Schema::table('reservations', function (Blueprint $table): void {
                // Batas penahanan meja: 3 jam untuk kirim bukti, lalu 2 hari menunggu verifikasi finance.
                $table->dateTime('payment_due_at')->nullable()->after('reservation_status');
                $table->index(['reservation_status', 'payment_due_at'], 'idx_rsv_payment_due');
            });
        }

        // Reservasi lama yang masih menunggu pembayaran diberi masa tenggang baru agar tidak langsung kedaluwarsa.
        $verifying = DB::table('payments')
            ->where('payment_status', 'pending_verification')
            ->pluck('reservations_id');

        DB::table('reservations')
            ->where('reservation_status', 'pending_payment')
            ->whereNull('payment_due_at')
            ->whereIn('reservations_id', $verifying)
            ->update(['payment_due_at' => now()->addHours(48)]);

        DB::table('reservations')
            ->where('reservation_status', 'pending_payment')
            ->whereNull('payment_due_at')
            ->update(['payment_due_at' => now()->addHours(3)]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('reservations', 'payment_due_at')) {
            Schema::table('reservations', function (Blueprint $table): void {
                $table->dropIndex('idx_rsv_payment_due');
                $table->dropColumn('payment_due_at');
            });
        }
    }
};
