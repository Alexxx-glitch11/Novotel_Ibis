<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AdminAuditLogger;
use App\Services\ReservationSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConfigurationController extends Controller
{
    public function index(ReservationSettings $settings): View
    {
        $available = Schema::hasTable('app_settings');
        $history = AuditLog::with('user')
            ->where('action', 'admin_configuration_updated')
            ->latest('created_at')
            ->latest('audit_logs_id')
            ->limit(12)
            ->get();

        $photoRetentionDays = $settings->photoRetentionDays();

        return view('admin.configuration', [
            'available' => $available,
            'holdMinutes' => $settings->holdMinutes(),
            'durationMinutes' => $settings->durationMinutes(),
            'maxGuests' => $settings->maxGuests(),
            'photoRetentionDays' => $photoRetentionDays,
            'photoStats' => $settings->storedProofPhotoStats($photoRetentionDays),
            'bankAccounts' => $settings->bankAccounts(),
            'bankCategories' => $settings->bankCategories(),
            'history' => $history,
        ]);
    }

    public function store(Request $request, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        if (! Schema::hasTable('app_settings')) {
            return back()->with('error', 'Tabel app_settings belum tersedia. Jalankan migration terlebih dahulu.');
        }

        $data = $request->validate([
            'hold_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:720'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:100'],
            'photo_retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
        ]);

        $newValues = [
            'hold_minutes' => (string) (int) $data['hold_minutes'],
            'duration_minutes' => (string) (int) $data['duration_minutes'],
            'max_guests' => (string) (int) $data['max_guests'],
            'photo_retention_days' => (string) (int) $data['photo_retention_days'],
        ];

        $oldValues = [
            'hold_minutes' => (string) $settings->holdMinutes(),
            'duration_minutes' => (string) $settings->durationMinutes(),
            'max_guests' => (string) $settings->maxGuests(),
            'photo_retention_days' => (string) $settings->photoRetentionDays(),
        ];

        $diffOld = [];
        $diffNew = [];
        foreach ($newValues as $key => $val) {
            if (($oldValues[$key] ?? '') !== $val) {
                $diffOld[$key] = $oldValues[$key] ?? '';
                $diffNew[$key] = $val;
            }
        }

        $pruned = 0;
        DB::transaction(function () use ($settings, $newValues, $request, $audit, $diffOld, $diffNew, &$pruned): void {
            $settings->setMany($newValues, $request->user()?->users_id);
            $pruned = $settings->pruneExpiredPaymentPhotos((int) $newValues['photo_retention_days']);
            if ($diffNew !== []) {
                $audit->record(
                    $request,
                    'admin_configuration_updated',
                    'app_setting',
                    0,
                    $diffOld,
                    $diffNew,
                );
            }
        });

        if ($diffNew === [] && $pruned === 0) {
            return back()->with('success', 'Konfigurasi tidak berubah.');
        }

        $msg = 'Aturan operasional dan retensi foto berhasil disimpan.';
        if ($pruned > 0) {
            $msg .= " {$pruned} foto bukti pembayaran melewati masa simpan telah dibersihkan.";
        }

        return back()->with('success', $msg);
    }

    public function prunePhotos(Request $request, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        $days = $settings->photoRetentionDays();
        $pruned = $settings->pruneExpiredPaymentPhotos($days);

        if ($pruned > 0) {
            $audit->record(
                $request,
                'admin_configuration_updated',
                'app_setting',
                0,
                ['expired_photos_cleaned' => 0],
                ['expired_photos_cleaned' => $pruned, 'photo_retention_days' => $days],
            );

            return back()->with('success', "{$pruned} foto bukti pembayaran yang melewati {$days} hari berhasil dihapus dari sistem.");
        }

        return back()->with('success', "Tidak ada foto bukti pembayaran yang melewati batas simpan {$days} hari.");
    }

    public function storeBank(Request $request, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        if (! Schema::hasTable('app_settings')) {
            return back()->with('error', 'Tabel app_settings belum tersedia.');
        }

        $data = $request->validate([
            'bank_id' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'category' => ['required', 'string', 'max:50'],
            'custom_category' => ['nullable', 'string', 'max:50'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_holder' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category = trim((string) ($data['category'] === '__custom__' ? ($data['custom_category'] ?? '') : $data['category']));
        if ($category === '') {
            return back()->withErrors(['custom_category' => __('admin.bank_category_required')])->withInput();
        }

        $accounts = $settings->bankAccounts();
        $bankId = trim((string) ($data['bank_id'] ?? ''));
        $isActive = $request->boolean('is_active');
        $entry = [
            'id' => $bankId !== '' ? $bankId : ('bank_' . Str::lower(Str::random(8))),
            'category' => $category,
            'bank_name' => trim($data['bank_name']),
            'account_number' => trim($data['account_number']),
            'account_holder' => trim($data['account_holder']),
            'is_active' => $isActive,
        ];

        $updated = false;
        $oldEntry = null;
        foreach ($accounts as $i => $existing) {
            if ($existing['id'] === $entry['id']) {
                $oldEntry = $existing;
                $accounts[$i] = $entry;
                $updated = true;
                break;
            }
        }
        if (! $updated) {
            $accounts[] = $entry;
        }

        $activeCount = collect($accounts)->where('is_active', true)->count();
        if ($activeCount === 0) {
            return back()->withErrors(['is_active' => __('admin.active_bank_required')])->withInput();
        }

        DB::transaction(function () use ($settings, $accounts, $request, $audit, $entry, $oldEntry, $updated): void {
            $settings->saveBankAccounts($accounts, $request->user()?->users_id);
            $audit->record(
                $request,
                'admin_configuration_updated',
                'app_setting',
                0,
                $oldEntry ? [
                    'bank_category' => $oldEntry['category'] ?? null,
                    'bank_name' => $oldEntry['bank_name'] ?? null,
                    'bank_account_number' => $oldEntry['account_number'] ?? null,
                    'bank_account_holder' => $oldEntry['account_holder'] ?? null,
                ] : null,
                [
                    'bank_account_action' => $updated ? 'Diperbarui' : 'Ditambahkan',
                    'bank_category' => $entry['category'],
                    'bank_name' => $entry['bank_name'],
                    'bank_account_number' => $entry['account_number'],
                    'bank_account_holder' => $entry['account_holder'],
                ],
            );
        });

        return back()->with('success', $updated ? 'Rekening bank berhasil diperbarui.' : 'Kategori & rekening bank berhasil ditambahkan.');
    }

    public function toggleBank(Request $request, string $bankId, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        $accounts = $settings->bankAccounts();
        $foundIndex = null;
        foreach ($accounts as $i => $acc) {
            if ($acc['id'] === $bankId) {
                $foundIndex = $i;
                break;
            }
        }
        abort_if($foundIndex === null, 404);

        $nextState = ! $accounts[$foundIndex]['is_active'];
        $accounts[$foundIndex]['is_active'] = $nextState;

        if (collect($accounts)->where('is_active', true)->count() === 0) {
            return back()->with('error', 'Minimal harus ada satu rekening bank yang aktif.');
        }

        DB::transaction(function () use ($settings, $accounts, $request, $audit, $foundIndex, $nextState): void {
            $settings->saveBankAccounts($accounts, $request->user()?->users_id);
            $audit->record(
                $request,
                'admin_configuration_updated',
                'app_setting',
                0,
                ['bank_status' => $accounts[$foundIndex]['bank_name'] . ': ' . ($nextState ? 'Nonaktif' : 'Aktif')],
                ['bank_status' => $accounts[$foundIndex]['bank_name'] . ': ' . ($nextState ? 'Aktif' : 'Nonaktif')],
            );
        });

        return back()->with('success', 'Status rekening ' . $accounts[$foundIndex]['bank_name'] . ' berhasil diperbarui.');
    }

    public function destroyBank(Request $request, string $bankId, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        $accounts = $settings->bankAccounts();
        $removed = collect($accounts)->firstWhere('id', $bankId);
        abort_if(! $removed, 404);

        if (count($accounts) <= 1) {
            return back()->with('error', 'Minimal satu rekening bank harus tetap tersimpan.');
        }

        $remaining = array_values(array_filter($accounts, fn (array $a): bool => $a['id'] !== $bankId));
        if (collect($remaining)->where('is_active', true)->count() === 0) {
            $remaining[0]['is_active'] = true;
        }

        DB::transaction(function () use ($settings, $remaining, $request, $audit, $removed): void {
            $settings->saveBankAccounts($remaining, $request->user()?->users_id);
            $audit->record(
                $request,
                'admin_configuration_updated',
                'app_setting',
                0,
                ['bank_removed' => $removed['category'] . ' • ' . $removed['bank_name'] . ' (' . $removed['account_number'] . ')'],
                ['bank_removed' => 'Dihapus'],
            );
        });

        return back()->with('success', 'Rekening ' . $removed['bank_name'] . ' berhasil dihapus.');
    }
}
