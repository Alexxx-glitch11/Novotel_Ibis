<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Outlet;
use App\Models\TaxServiceRate;
use App\Services\OutletAccess;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaxServiceRateController extends Controller
{
    public function index(Request $request): View
    {
        $outletQuery = $request->routeIs('admin.*')
            ? Outlet::ordered()
            : Outlet::where('is_active', true)->ordered();
        app(OutletAccess::class)->scope($outletQuery, $request->user());
        $outlets = $outletQuery->get();
        $outletFilter = $request->query('outlet', 'all');

        $displayOutlets = $outlets;
        if ($outletFilter !== 'all' && is_numeric($outletFilter)) {
            $displayOutlets = $outlets->where('outlets_id', (int) $outletFilter);
        }

        // Ambil rate aktif hari ini (dan jadwal terbaru bila ada tarif masa depan) per outlet
        $outletRates = [];
        $outletScheduledRates = [];
        foreach ($outlets as $outlet) {
            $active = TaxServiceRate::activeFor((int) $outlet->outlets_id);
            $latest = TaxServiceRate::latestFor((int) $outlet->outlets_id);
            $outletRates[$outlet->outlets_id] = $active ?? $latest;
            if ($latest && (! $active || $latest->tax_service_rates_id !== $active->tax_service_rates_id)) {
                $outletScheduledRates[$outlet->outlets_id] = $latest;
            }
        }

        // Ambil riwayat audit log perubahan tarif
        $historyQuery = AuditLog::with('user')
            ->whereIn('action', ['tax_updated', 'service_updated', 'rates_updated'])
            ->latest('created_at');
        app(OutletAccess::class)->scopeAudit($historyQuery, $request->user());

        $history = $historyQuery->take(15)->get();

        return view('manager.tax-service.index', compact(
            'outlets',
            'displayOutlets',
            'outletRates',
            'outletScheduledRates',
            'history',
            'outletFilter'
        ));
    }

    public function update(Request $request, Outlet $outlet): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $outlet->outlets_id);
        $validated = $request->validate([
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'effective_from' => ['required', 'date'],
        ], [
            'tax_rate.required' => 'Tarif pajak wajib diisi.',
            'tax_rate.numeric' => 'Tarif pajak harus berupa angka.',
            'service_rate.required' => 'Biaya layanan wajib diisi.',
            'service_rate.numeric' => 'Biaya layanan harus berupa angka.',
            'effective_from.required' => 'Tanggal berlaku mulai wajib dipilih.',
            'effective_from.date' => 'Format tanggal tidak valid.',
        ]);

        $tz = config('reservation.timezone', 'Asia/Jakarta');
        $today = Carbon::now($tz)->toDateString();
        $effectiveDate = Carbon::parse($validated['effective_from'], $tz)->toDateString();

        DB::transaction(function () use ($request, $outlet, $validated, $effectiveDate, $today): void {
            // Kunci semua baris tarif outlet ini agar tidak terjadi race condition
            $allRates = TaxServiceRate::where('outlets_id', $outlet->outlets_id)
                ->orderByDesc('effective_from')
                ->orderByDesc('tax_service_rates_id')
                ->lockForUpdate()
                ->get();

            $activeNow = $allRates->first(fn (TaxServiceRate $r) => $r->effective_from->toDateString() <= $today);
            if ($activeNow && $effectiveDate < $activeNow->effective_from->toDateString()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'effective_from' => 'Tanggal berlaku tidak boleh lebih awal dari tarif aktif saat ini ('
                        . $activeNow->effective_from->format('d/m/Y') . ').',
                ]);
            }

            // Hapus jadwal masa depan yang belum mulai apabila ada tarif baru dengan tanggal berlaku <= jadwal tersebut
            $allRates
                ->filter(fn (TaxServiceRate $r) => $r->effective_from->toDateString() > $today && $r->effective_from->toDateString() > $effectiveDate)
                ->each(fn (TaxServiceRate $r) => $r->delete());

            $oldRate = TaxServiceRate::where('outlets_id', $outlet->outlets_id)
                ->orderByDesc('effective_from')
                ->orderByDesc('tax_service_rates_id')
                ->first();

            $oldTax = $oldRate ? (float) $oldRate->tax_rate : null;
            $oldService = $oldRate ? (float) $oldRate->service_rate : null;

            $newTax = (float) $validated['tax_rate'];
            $newService = (float) $validated['service_rate'];

            if ($oldRate && $effectiveDate === $oldRate->effective_from->toDateString()) {
                // Tanggal berlaku sama: perbarui baris terbaru dan tutup baris lama lain agar tidak ada tarif ganda
                $oldRate->update([
                    'tax_rate' => $newTax,
                    'service_rate' => $newService,
                    'effective_until' => null,
                    'users_id_updated_by' => $request->user()?->users_id,
                ]);
                TaxServiceRate::where('outlets_id', $outlet->outlets_id)
                    ->where('tax_service_rates_id', '<>', $oldRate->tax_service_rates_id)
                    ->whereNull('effective_until')
                    ->update([
                        'effective_until' => Carbon::parse($effectiveDate)->subDay()->toDateString(),
                    ]);
                $newRateRecord = $oldRate;
            } else {
                // Tanggal berlaku lebih baru: tutup semua tarif terbuka sebelumnya, lalu simpan tarif baru
                TaxServiceRate::where('outlets_id', $outlet->outlets_id)
                    ->whereNull('effective_until')
                    ->whereDate('effective_from', '<', $effectiveDate)
                    ->update([
                        'effective_until' => Carbon::parse($effectiveDate)->subDay()->toDateString(),
                    ]);

                $newRateRecord = TaxServiceRate::create([
                    'outlets_id' => $outlet->outlets_id,
                    'tax_rate' => $newTax,
                    'service_rate' => $newService,
                    'effective_from' => $effectiveDate,
                    'effective_until' => null,
                    'users_id_updated_by' => $request->user()?->users_id,
                ]);
            }

            $userName = $request->user()?->email ?? ($request->user()?->name ?? 'manager@' . strtolower($outlet->code ?? 'hotel'));

            // Catat ke Audit Log jika tarif pajak berubah
            if ($oldTax === null || $oldTax !== $newTax) {
                AuditLog::create([
                    'users_id' => $request->user()?->users_id,
                    'action' => 'tax_updated',
                    'entity_type' => 'tax_service_rate',
                    'entity_id' => $newRateRecord->tax_service_rates_id,
                    'old_values' => [
                        'outlet_name' => $outlet->name,
                        'field' => 'Pajak',
                        'tax_rate' => $oldTax !== null ? $oldTax . '%' : '—',
                    ],
                    'new_values' => [
                        'outlet_name' => $outlet->name,
                        'field' => 'Pajak',
                        'tax_rate' => $newTax . '%',
                        'operator' => $userName,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            // Catat ke Audit Log jika biaya layanan berubah
            if ($oldService === null || $oldService !== $newService) {
                AuditLog::create([
                    'users_id' => $request->user()?->users_id,
                    'action' => 'service_updated',
                    'entity_type' => 'tax_service_rate',
                    'entity_id' => $newRateRecord->tax_service_rates_id,
                    'old_values' => [
                        'outlet_name' => $outlet->name,
                        'field' => 'Biaya layanan',
                        'service_rate' => $oldService !== null ? $oldService . '%' : '—',
                    ],
                    'new_values' => [
                        'outlet_name' => $outlet->name,
                        'field' => 'Biaya layanan',
                        'service_rate' => $newService . '%',
                        'operator' => $userName,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }
        });

        return back()->with('success', "Tarif pajak dan biaya layanan untuk {$outlet->name} berhasil diperbarui.");
    }
}
