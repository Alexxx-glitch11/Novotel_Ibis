<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController as AuthLoginController;
use App\Http\Controllers\Cashier\DashboardController as CashierDashboardController;
use App\Http\Controllers\Cashier\CheckInController as CashierCheckInController;
use App\Http\Controllers\Manager\DashboardController;
use App\Http\Controllers\Manager\ActivityController;
use App\Http\Controllers\Manager\CancellationApprovalController;
use App\Http\Controllers\Manager\FloorPlanController;
use App\Http\Controllers\Manager\MenuController;
use App\Http\Controllers\Manager\OutletController;
use App\Http\Controllers\Manager\OutletContentController;
use App\Http\Controllers\Manager\ReportController;
use App\Http\Controllers\Manager\ReservationController;
use App\Http\Controllers\Manager\TableController;
use App\Http\Controllers\Manager\TaxServiceRateController;
use App\Http\Controllers\FinancePaymentController;
use App\Http\Controllers\TableSelectionController;
use App\Http\Controllers\GuestReservationController;
use App\Http\Controllers\LiveUpdatesController;
use App\Models\Outlet;
use App\Models\OutletContent;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;


Route::get('/', function (\App\Services\ReservationSettings $settings) {
    return view('home', [
        'outlets' => Outlet::ordered()->get(),
        // [kode outlet => aktif?], dipakai untuk menutup kartu outlet yang nonaktif
        'outletOpen' => Outlet::pluck('is_active', 'code'),
        'heroConfig' => $settings->heroConfig(),
        'heroSlides' => $settings->heroSlides(true),
        'activeContents' => OutletContent::query()
            ->with('outlet')
            ->publishedOn()
            ->whereHas('outlet', fn ($query) => $query->where('is_active', true))
            ->orderBy('starts_on')
            ->limit(20)
            ->get(),
    ]);
})->name('home');

Route::get('/media/hero-slide/{slideId}', function (string $slideId, \App\Services\ReservationSettings $settings) {
    $slide = collect($settings->heroSlides())->firstWhere('id', $slideId);
    abort_unless(is_array($slide) && ($slide['source'] ?? '') === 'upload', 404);
    $path = ltrim((string) ($slide['file'] ?? ''), '/');
    abort_unless($path !== '' && Storage::disk('public')->exists($path), 404);

    return response()->file(Storage::disk('public')->path($path), [
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->where('slideId', '[A-Za-z0-9_-]+')->name('hero-slide.image');

Route::get('/media/outlet/{outlet}', function (Outlet $outlet) {
    $path = ltrim((string) $outlet->image_path, '/');
    abort_unless($path !== '' && Storage::disk('public')->exists($path), 404);

    return response()->file(Storage::disk('public')->path($path), ['Cache-Control' => 'public, max-age=86400']);
})->whereNumber('outlet')->name('outlet.image');

Route::get('/media/outlet-content/{outletContent}', function (OutletContent $outletContent) {
    $path = ltrim((string) $outletContent->image_path, '/');
    abort_unless($path !== '' && Storage::disk('public')->exists($path), 404);

    return response()->file(Storage::disk('public')->path($path), [
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->whereNumber('outletContent')->name('outlet-content.image');

// Halaman pelanggan: pilih meja (nama route sama, dipakai tombol di beranda)
Route::get('/reservasi/{outlet}', [TableSelectionController::class, 'show'])->name('reservasi.outlet');
Route::get('/reservasi/{outlet}/meja-tersedia', [TableSelectionController::class, 'availableTables'])->name('reservasi.availability');
Route::post('/reservasi/{outlet}/meja/hold', [TableSelectionController::class, 'holdTable'])->name('reservasi.hold');
Route::post('/reservasi/{outlet}/menu', [TableSelectionController::class, 'saveMenu'])->name('reservasi.menu');
Route::post('/reservasi/{outlet}/konfirmasi', [TableSelectionController::class, 'confirm'])->name('reservasi.confirm');
Route::get('/reservasi/{outlet}/selesai/{code}', [TableSelectionController::class, 'confirmation'])->name('reservasi.confirmation');
Route::get('/reservasi/{outlet}/selesai/{code}/qr', [TableSelectionController::class, 'downloadQr'])->name('reservasi.qr-download');
Route::post('/reservasi/{outlet}/selesai/{code}/bukti-pembayaran', [TableSelectionController::class, 'uploadPaymentProof'])->name('reservasi.payment-proof');

// Riwayat reservasi tanpa akun + pembatalan
Route::prefix('reservasi-saya')->name('guest.')->group(function () {
    Route::get('/', [GuestReservationController::class, 'index'])->name('reservations');
    Route::post('/cari', [GuestReservationController::class, 'lookup'])->middleware('throttle:6,1')->name('lookup');
    Route::post('/kode', [GuestReservationController::class, 'sendOtp'])->middleware('throttle:5,1')->name('otp.send');
    Route::post('/verifikasi', [GuestReservationController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('otp.verify');
    Route::post('/keluar', [GuestReservationController::class, 'forget'])->name('forget');

    Route::get('/{code}/batal', [GuestReservationController::class, 'cancelForm'])->name('cancel.create');
    Route::post('/{code}/batal', [GuestReservationController::class, 'cancelStore'])->middleware('throttle:10,1')->name('cancel.store');
    Route::get('/{code}/pembatalan', [GuestReservationController::class, 'cancelStatus'])->name('cancel.status');
});

Route::get('/login', [AuthLoginController::class, 'create'])->name('login');
Route::post('/login', [AuthLoginController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
Route::post('/logout', [AuthLoginController::class, 'destroy'])->name('logout');

Route::get('/lupa-kata-sandi', [\App\Http\Controllers\Auth\PasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('/lupa-kata-sandi', [\App\Http\Controllers\Auth\PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-kata-sandi/{token}', [\App\Http\Controllers\Auth\PasswordResetController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-kata-sandi', [\App\Http\Controllers\Auth\PasswordResetController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');

Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

Route::get('/finance/login', fn () => redirect()->route('login'))->name('finance.login');
Route::post('/finance/logout', [AuthLoginController::class, 'destroy'])->name('finance.logout');
Route::middleware(['portal:finance,finance|admin'])->prefix('finance')->name('finance.')->group(function () {
    Route::redirect('/', '/finance/ringkasan');
    Route::get('/live-status', [LiveUpdatesController::class, 'status'])->name('live-status');
    Route::get('/ringkasan', [FinancePaymentController::class, 'dashboard'])->name('dashboard');
    Route::get('/pembayaran', [FinancePaymentController::class, 'index'])->name('payments.index');
    Route::get('/pembayaran/{payment}', [FinancePaymentController::class, 'show'])->whereNumber('payment')->name('payments.show');
    Route::get('/pembayaran/{payment}/bukti', [FinancePaymentController::class, 'proof'])->name('payments.proof');
    Route::post('/pembayaran/{payment}/terima', [FinancePaymentController::class, 'approve'])->name('payments.approve');
    Route::post('/pembayaran/{payment}/tolak', [FinancePaymentController::class, 'reject'])->name('payments.reject');
    Route::get('/riwayat', [FinancePaymentController::class, 'history'])->name('history.index');
    Route::get('/riwayat/ekspor', [FinancePaymentController::class, 'exportHistory'])->name('history.export');
    Route::get('/laporan', [FinancePaymentController::class, 'reports'])->name('reports.index');
    Route::get('/laporan/ekspor', [FinancePaymentController::class, 'exportReports'])->name('reports.export');
    Route::get('/profil', [\App\Http\Controllers\PortalProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [\App\Http\Controllers\PortalProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/password', [\App\Http\Controllers\PortalProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::get('/cashier/login', fn () => redirect()->route('login'))->name('cashier.login');
Route::post('/cashier/logout', [AuthLoginController::class, 'destroy'])->name('cashier.logout');
Route::middleware(['portal:cashier,cashier|kasir|admin'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/', [CashierDashboardController::class, 'index'])->name('dashboard');
    Route::get('/live-status', [LiveUpdatesController::class, 'status'])->name('live-status');
    Route::get('/reservasi', [CashierDashboardController::class, 'reservations'])->name('reservations.index');
    Route::get('/reservasi/{reservation}', [CashierDashboardController::class, 'showReservation'])->whereNumber('reservation')->name('reservations.show');
    Route::post('/reservasi/{reservation}/tetapkan-meja', [CashierCheckInController::class, 'assignTables'])->whereNumber('reservation')->name('reservations.assign-tables');
    Route::get('/riwayat', [CashierDashboardController::class, 'history'])->name('history.index');
    Route::get('/riwayat/ekspor', [CashierDashboardController::class, 'exportHistory'])->name('history.export');
    Route::get('/pindai-qr', [CashierDashboardController::class, 'history'])->name('qr.index');
    Route::get('/pembatalan', [CashierDashboardController::class, 'cancellations'])->name('cancellations.index');
    Route::post('/pembatalan', [CashierDashboardController::class, 'storeCancellation'])->name('cancellations.store');
    Route::post('/check-in/scan', [CashierCheckInController::class, 'scan'])->name('checkin.scan');
    Route::post('/check-in/{reservation}', [CashierCheckInController::class, 'record'])->whereNumber('reservation')->name('checkin.record');
    Route::post('/check-in/{reservation}/selesai', [CashierCheckInController::class, 'complete'])->whereNumber('reservation')->name('checkin.complete');
    Route::post('/check-in/{reservation}/no-show', [CashierCheckInController::class, 'markNoShow'])->whereNumber('reservation')->name('checkin.no-show');
    Route::get('/profil', [\App\Http\Controllers\PortalProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [\App\Http\Controllers\PortalProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/password', [\App\Http\Controllers\PortalProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::get('/bahasa/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['id', 'en'], true), 404);
    session(['locale' => $locale]);
    return redirect()->back();
})->name('lang.switch');

Route::get('/manager/login', fn () => redirect()->route('login'))->name('manager.login');
Route::post('/manager/logout', [AuthLoginController::class, 'destroy'])->name('manager.logout');

// Halaman manager.
Route::middleware(['portal:manager,manager|admin'])->prefix('manager')->name('manager.')->group(function () {
    Route::redirect('/', '/manager/ringkasan');
    Route::get('/live-status', [LiveUpdatesController::class, 'status'])->name('live-status');
    Route::get('/ringkasan', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [\App\Http\Controllers\PortalProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [\App\Http\Controllers\PortalProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/password', [\App\Http\Controllers\PortalProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/reservasi/ekspor', [ReservationController::class, 'export'])->name('reservations.export');
    Route::get('/reservasi', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservasi/{reservation}', [ReservationController::class, 'show'])->whereNumber('reservation')->name('reservations.show');
    Route::get('/riwayat-aktivitas/ekspor', [ActivityController::class, 'export'])->name('activities.export');
    Route::get('/riwayat-aktivitas', [ActivityController::class, 'index'])->name('activities.index');

    Route::get('/event-promosi', [OutletContentController::class, 'index'])->name('events.index');
    Route::post('/event-promosi', [OutletContentController::class, 'store'])->name('events.store');
    Route::post('/event-promosi/hapus-massal', [OutletContentController::class, 'bulkDestroy'])->name('events.bulk-destroy');
    Route::put('/event-promosi/hero', [OutletContentController::class, 'updateHero'])->name('events.hero.update');
    Route::post('/event-promosi/hero/slides', [OutletContentController::class, 'storeHeroSlide'])->name('events.hero.slides.store');
    Route::post('/event-promosi/hero/slides/{slideId}/toggle', [OutletContentController::class, 'toggleHeroSlide'])->where('slideId', '[A-Za-z0-9_-]+')->name('events.hero.slides.toggle');
    Route::delete('/event-promosi/hero/slides/{slideId}', [OutletContentController::class, 'destroyHeroSlide'])->where('slideId', '[A-Za-z0-9_-]+')->name('events.hero.slides.destroy');
    Route::post('/event-promosi/hero/reset', [OutletContentController::class, 'resetHero'])->name('events.hero.reset');
    Route::put('/event-promosi/{outletContent}', [OutletContentController::class, 'update'])->whereNumber('outletContent')->name('events.update');
    Route::delete('/event-promosi/{outletContent}', [OutletContentController::class, 'destroy'])->whereNumber('outletContent')->name('events.destroy');
    Route::post('/event-promosi/{outletContent}/meja-custom', [OutletContentController::class, 'storeCustomTable'])->whereNumber('outletContent')->name('events.custom-tables.store');
    Route::delete('/event-promosi/{outletContent}/meja-custom/{table}', [OutletContentController::class, 'destroyCustomTable'])->whereNumber(['outletContent', 'table'])->name('events.custom-tables.destroy');
    Route::delete('/event-promosi/{outletContent}/denah-custom', [OutletContentController::class, 'destroyCustomFloorPlan'])->whereNumber('outletContent')->name('events.custom-floorplan.destroy');

    Route::get('/outlet', [OutletController::class, 'index'])->name('outlets.index');
    Route::post('/outlet/{outlet}/image', [OutletController::class, 'updateImage'])->whereNumber('outlet')->name('outlets.image');
    Route::put('/outlet/{outlet}/status', [OutletController::class, 'toggle'])->name('outlets.toggle');

    Route::get('/meja', [TableController::class, 'index'])->name('tables.index');
    Route::post('/meja', [TableController::class, 'store'])->name('tables.store');
    Route::post('/meja/hapus-massal', [TableController::class, 'bulkDestroy'])->name('tables.bulk-destroy');
    Route::put('/meja/{table}', [TableController::class, 'update'])->name('tables.update');
    Route::delete('/meja/{table}', [TableController::class, 'destroy'])->name('tables.destroy');
    Route::put('/area/{area}/smoking', [TableController::class, 'updateAreaSmoking'])->whereNumber('area')->name('areas.smoking');
    Route::post('/meja/event/{outletContent}/denah', [TableController::class, 'storeEventFloorPlan'])->whereNumber('outletContent')->name('tables.event-floorplan.store');
    Route::delete('/meja/event/{outletContent}/denah', [TableController::class, 'destroyEventFloorPlan'])->whereNumber('outletContent')->name('tables.event-floorplan.destroy');

    Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
    Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
    Route::post('/menu/hapus-massal', [MenuController::class, 'bulkDestroy'])->name('menu.bulk-destroy');
    Route::put('/menu/{menuItem}', [MenuController::class, 'update'])->name('menu.update');
    Route::delete('/menu/{menuItem}', [MenuController::class, 'destroy'])->whereNumber('menuItem')->name('menu.destroy');
    Route::post('/menu/kategori', [MenuController::class, 'storeCategory'])->name('menu-categories.store');
    Route::delete('/menu/kategori/{menuCategory}', [MenuController::class, 'destroyCategory'])->whereNumber('menuCategory')->name('menu-categories.destroy');

    Route::post('/denah/{area}', [FloorPlanController::class, 'store'])->name('floorplan.store');
    Route::delete('/denah/{area}', [FloorPlanController::class, 'destroy'])->name('floorplan.destroy');

    // Persetujuan pembatalan
    Route::get('/persetujuan-batal', [CancellationApprovalController::class, 'index'])->name('cancellations.index');
    Route::post('/persetujuan-batal/{cancellationRequest}/setujui', [CancellationApprovalController::class, 'approve'])->name('cancellations.approve');
    Route::post('/persetujuan-batal/{cancellationRequest}/tolak', [CancellationApprovalController::class, 'reject'])->name('cancellations.reject');

    // Tarif dan layanan
    Route::get('/tarif-layanan', [TaxServiceRateController::class, 'index'])->name('tax-service.index');
    Route::post('/tarif-layanan/{outlet}', [TaxServiceRateController::class, 'update'])->name('tax-service.update');

    // Laporan
    Route::get('/laporan/ekspor', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
});

require __DIR__.'/admin.php';

if (app()->isLocal()) {
    Route::get('/dev/email-preview/{type?}/{code?}', function (string $type = 'created', ?string $code = null) {
        $reservation = $code
            ? \App\Models\Reservation::where('reservation_code', $code)->firstOrFail()
            : \App\Models\Reservation::latest('reservations_id')->firstOrFail();

        $mail = match ($type) {
            'proof' => new \App\Mail\PaymentProofReceivedMail($reservation),
            'confirmed' => new \App\Mail\ReservationConfirmedMail($reservation),
            'expired' => new \App\Mail\ReservationExpiredMail($reservation),
            default => new \App\Mail\ReservationCreatedMail($reservation),
        };

        return $mail->render();
    })->name('dev.email-preview');
}
