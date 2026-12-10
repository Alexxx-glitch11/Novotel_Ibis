<?php

namespace App\Providers;

use App\Events\DashboardUpdated;
use App\Models\AuditLog;
use App\Models\CancellationRequest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Mail\GmailOAuthSmtpTransport;
use App\Mail\GoogleAccessTokenProvider;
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

        Mail::extend('gmail_oauth_smtp', function (array $config) {
            $transport = new GmailOAuthSmtpTransport(
                $config['host'],
                $config['port'],
                app(GoogleAccessTokenProvider::class),
            );
            $transport->setUsername((string) $config['username']);

            return $transport;
        });

        if (config('mail.demo.enabled')) {
            $recipient = (string) config('mail.demo.recipient');
            if (!in_array(config('mail.default'), ['smtp', 'gmail_oauth_smtp'], true) || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
                throw new \RuntimeException('Demo mail requires an SMTP mailer and a valid MAIL_DEMO_RECIPIENT.');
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
