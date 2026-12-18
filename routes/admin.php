<?php

use App\Http\Controllers\Auth\LoginController as AuthLoginController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ConfigurationController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\LiveUpdatesController;
use App\Http\Controllers\PortalProfileController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/admin/login', fn () => redirect()->route('login'))->name('admin.login');
Route::post('/admin/logout', [AuthLoginController::class, 'destroy'])->name('admin.logout');

Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/live-status', [LiveUpdatesController::class, 'status'])->name('live-status');
    Route::get('/profil', [PortalProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [PortalProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/password', [PortalProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/export', [ReservationController::class, 'export'])->name('reservations.export');
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->whereNumber('reservation')->name('reservations.show');
    Route::post('/cancellations/{cancellationRequest}/approve', [\App\Http\Controllers\Manager\CancellationApprovalController::class, 'approve'])->whereNumber('cancellationRequest')->name('cancellations.approve');
    Route::post('/cancellations/{cancellationRequest}/reject', [\App\Http\Controllers\Manager\CancellationApprovalController::class, 'reject'])->whereNumber('cancellationRequest')->name('cancellations.reject');

    Route::get('/tarif-layanan', [\App\Http\Controllers\Manager\TaxServiceRateController::class, 'index'])->name('tax-service.index');
    Route::post('/tarif-layanan/{outlet}', [\App\Http\Controllers\Manager\TaxServiceRateController::class, 'update'])->whereNumber('outlet')->name('tax-service.update');

    Route::get('/reports', [\App\Http\Controllers\Manager\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [\App\Http\Controllers\Manager\ReportController::class, 'export'])->name('reports.export');

    Route::get('/outlets', [MasterDataController::class, 'index'])->name('outlets.index');
    Route::post('/outlets', [MasterDataController::class, 'storeOutlet'])->name('outlets.store');
    Route::put('/outlets/{outlet}', [MasterDataController::class, 'updateOutlet'])->whereNumber('outlet')->name('outlets.update');
    Route::put('/outlets/{outlet}/toggle', [MasterDataController::class, 'toggleOutlet'])->whereNumber('outlet')->name('outlets.toggle');
    Route::post('/areas', [MasterDataController::class, 'storeArea'])->name('areas.store');
    Route::put('/areas/{area}', [MasterDataController::class, 'updateArea'])->whereNumber('area')->name('areas.update');
    Route::put('/areas/{area}/smoking', [TableController::class, 'updateAreaSmoking'])->whereNumber('area')->name('areas.smoking');
    Route::delete('/areas/{area}', [MasterDataController::class, 'destroyArea'])->whereNumber('area')->name('areas.destroy');

    Route::get('/tables', [TableController::class, 'index'])->name('tables.index');
    Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
    Route::post('/tables/bulk-delete', [TableController::class, 'bulkDestroy'])->name('tables.bulk-destroy');
    Route::put('/tables/{table}', [TableController::class, 'update'])->whereNumber('table')->name('tables.update');
    Route::delete('/tables/{table}', [TableController::class, 'destroy'])->whereNumber('table')->name('tables.destroy');
    Route::post('/floorplan/{area}', [TableController::class, 'storeFloorPlan'])->whereNumber('area')->name('floorplan.store');
    Route::delete('/floorplan/{area}', [TableController::class, 'destroyFloorPlan'])->whereNumber('area')->name('floorplan.destroy');
    Route::post('/tables/event/{outletContent}/floor-plan', [TableController::class, 'storeEventFloorPlan'])->whereNumber('outletContent')->name('tables.event-floorplan.store');
    Route::delete('/tables/event/{outletContent}/floor-plan', [TableController::class, 'destroyEventFloorPlan'])->whereNumber('outletContent')->name('tables.event-floorplan.destroy');

    Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
    Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
    Route::post('/menu/bulk-delete', [MenuController::class, 'bulkDestroy'])->name('menu.bulk-destroy');
    Route::put('/menu/{menuItem}', [MenuController::class, 'update'])->whereNumber('menuItem')->name('menu.update');
    Route::delete('/menu/{menuItem}', [MenuController::class, 'destroy'])->whereNumber('menuItem')->name('menu.destroy');
    Route::post('/menu/categories', [MenuController::class, 'storeCategory'])->name('menu.categories.store');
    Route::delete('/menu/categories/{menuCategory}', [MenuController::class, 'destroyCategory'])->whereNumber('menuCategory')->name('menu.categories.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::put('/users/{user}/outlet', [UserController::class, 'updateOutlet'])->whereNumber('user')->name('users.outlet');
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->whereNumber('user')->name('users.toggle');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');

    Route::get('/content', [ContentController::class, 'index'])->name('content.index');
    Route::post('/content', [ContentController::class, 'store'])->name('content.store');
    Route::post('/content/bulk-delete', [ContentController::class, 'bulkDestroy'])->name('content.bulk-destroy');
    Route::put('/content/hero', [ContentController::class, 'updateHero'])->name('content.hero.update');
    Route::post('/content/hero/slides', [ContentController::class, 'storeHeroSlide'])->name('content.hero.slides.store');
    Route::post('/content/hero/slides/{slideId}/toggle', [ContentController::class, 'toggleHeroSlide'])->where('slideId', '[A-Za-z0-9_-]+')->name('content.hero.slides.toggle');
    Route::delete('/content/hero/slides/{slideId}', [ContentController::class, 'destroyHeroSlide'])->where('slideId', '[A-Za-z0-9_-]+')->name('content.hero.slides.destroy');
    Route::post('/content/hero/reset', [ContentController::class, 'resetHero'])->name('content.hero.reset');
    Route::put('/content/{outletContent}', [ContentController::class, 'update'])->whereNumber('outletContent')->name('content.update');
    Route::delete('/content/{outletContent}', [ContentController::class, 'destroy'])->whereNumber('outletContent')->name('content.destroy');
    Route::post('/content/{outletContent}/meja-custom', [ContentController::class, 'storeCustomTable'])->whereNumber('outletContent')->name('content.custom-tables.store');
    Route::delete('/content/{outletContent}/meja-custom/{table}', [ContentController::class, 'destroyCustomTable'])->whereNumber(['outletContent', 'table'])->name('content.custom-tables.destroy');
    Route::delete('/content/{outletContent}/denah-custom', [ContentController::class, 'destroyCustomFloorPlan'])->whereNumber('outletContent')->name('content.custom-floorplan.destroy');

    Route::get('/configuration', [ConfigurationController::class, 'index'])->name('configuration.index');
    Route::post('/configuration', [ConfigurationController::class, 'store'])->name('configuration.store');
    Route::post('/configuration/prune-photos', [ConfigurationController::class, 'prunePhotos'])->name('configuration.prune-photos');
    Route::post('/configuration/banks', [ConfigurationController::class, 'storeBank'])->name('configuration.banks.store');
    Route::post('/configuration/banks/{bankId}/toggle', [ConfigurationController::class, 'toggleBank'])->name('configuration.banks.toggle');
    Route::delete('/configuration/banks/{bankId}', [ConfigurationController::class, 'destroyBank'])->name('configuration.banks.destroy');

    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/audit/export', [AuditLogController::class, 'export'])->name('audit.export');
});
