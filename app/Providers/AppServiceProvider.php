<?php

namespace App\Providers;

use App\Events\DashboardUpdated;
use App\Models\AuditLog;
use App\Models\CancellationRequest;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');

        if (config('mail.demo.enabled')) {
            $recipient = (string) config('mail.demo.recipient');
            if (config('mail.default') !== 'smtp' || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
                throw new \RuntimeException('Demo mail requires MAIL_MAILER=smtp and a valid MAIL_DEMO_RECIPIENT.');
            }

            Mail::alwaysTo($recipient);
        }

        $notify = function () {
            // Kirim setelah transaksi database selesai, supaya dashboard tidak membaca data setengah jadi.
            DB::afterCommit(function () {
                try {
                    event(new DashboardUpdated());
                } catch (\Throwable $e) {
                    // Reverb mati tidak boleh mengganggu pelanggan yang sedang reservasi.
                    report($e);
                }
            });
        };

        foreach ([Reservation::class, Payment::class, CancellationRequest::class, AuditLog::class] as $model) {
            $model::created($notify);
            $model::updated($notify);
            $model::deleted($notify);
        }
    }
}
