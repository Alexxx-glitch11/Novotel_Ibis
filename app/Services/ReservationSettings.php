<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReservationSettings
{
    public const CACHE_KEY = 'rrms.app_settings';

    public const DEFAULT_BANK_CATEGORIES = [
        'Transfer Bank',
        'Virtual Account',
        'E-Wallet / QRIS',
        'Bank Lainnya',
    ];

    /** @return array<string, string|null> */
    public function all(): array
    {
        if (! Schema::hasTable('app_settings')) {
            return [];
        }

        return Cache::remember(self::CACHE_KEY, 300, function (): array {
            return AppSetting::query()
                ->pluck('value', 'key')
                ->map(fn ($v) => $v === null ? null : (string) $v)
                ->all();
        });
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $all = $this->all();
        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        return $default;
    }

    /** @param array<string, scalar|null> $values */
    public function setMany(array $values, ?int $userId = null): void
    {
        foreach ($values as $key => $value) {
            AppSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value === null ? null : (string) $value,
                    'users_id_updated_by' => $userId,
                ],
            );
        }

        $this->clearCache();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** Batas tidak aktif sebelum pengguna otomatis logout (15–30 menit, default 20 menit). */
    public function idleTimeoutMinutes(): int
    {
        $val = (int) $this->get('idle_timeout_minutes', (string) config('session.idle_timeout_minutes', 20));

        return min(30, max(15, $val));
    }

    public function holdMinutes(): int
    {
        $val = (int) $this->get('hold_minutes', (string) config('reservation.hold_minutes', 10));

        return max(1, $val);
    }

    /** Batas kirim bukti pembayaran sejak reservasi dibuat (menit). */
    public function paymentWindowMinutes(): int
    {
        $val = (int) $this->get('payment_window_minutes', (string) config('reservation.payment_window_minutes', 180));

        return max(5, $val);
    }

    /** Lama meja ditahan sampai finance konfirmasi, setelah bukti terkirim (jam). */
    public function verificationHoldHours(): int
    {
        $val = (int) $this->get('verification_hold_hours', (string) config('reservation.verification_hold_hours', 48));

        return max(1, $val);
    }

    public function durationMinutes(): int
    {
        $val = (int) $this->get('duration_minutes', (string) config('reservation.duration_minutes', 120));

        return max(15, $val);
    }

    public function maxGuests(): int
    {
        $val = (int) $this->get('max_guests', '50');

        return max(1, $val);
    }

    public function photoRetentionDays(): int
    {
        $val = (int) $this->get('photo_retention_days', '30');

        return min(3650, max(1, $val));
    }

    /** @return array{total_records: int, active_files: int, expired_files: int, total_bytes: int} */
    public function storedProofPhotoStats(?int $days = null): array
    {
        if (! Schema::hasTable('payments')) {
            return ['total_records' => 0, 'active_files' => 0, 'expired_files' => 0, 'total_bytes' => 0];
        }

        $cutoff = Carbon::now(config('reservation.timezone', 'Asia/Jakarta'))
            ->subDays($days ?? $this->photoRetentionDays());

        $totalRecords = 0;
        $activeFiles = 0;
        $expiredFiles = 0;
        $totalBytes = 0;

        Payment::query()
            ->whereNotNull('proof_file_path')
            ->where('proof_file_path', '!=', '')
            ->select(['payments_id', 'payment_status', 'proof_file_path', 'proof_uploaded_at', 'verified_at', 'updated_at', 'created_at'])
            ->chunkById(100, function ($rows) use ($cutoff, &$totalRecords, &$activeFiles, &$expiredFiles, &$totalBytes): void {
                foreach ($rows as $row) {
                    $totalRecords++;
                    $path = (string) $row->proof_file_path;
                    $exists = $path !== '' && Storage::disk('local')->exists($path);
                    if ($exists) {
                        $activeFiles++;
                        $totalBytes += (int) Storage::disk('local')->size($path);
                    }
                    $refDate = $row->proof_uploaded_at ?? $row->verified_at ?? $row->updated_at ?? $row->created_at;
                    if (in_array($row->payment_status, ['paid', 'rejected'], true) && $refDate && $refDate->lt($cutoff)) {
                        $expiredFiles++;
                    }
                }
            }, 'payments_id');

        return [
            'total_records' => $totalRecords,
            'active_files' => $activeFiles,
            'expired_files' => $expiredFiles,
            'total_bytes' => $totalBytes,
        ];
    }

    public function pruneExpiredPaymentPhotos(?int $days = null): int
    {
        if (! Schema::hasTable('payments')) {
            return 0;
        }

        $cutoff = Carbon::now(config('reservation.timezone', 'Asia/Jakarta'))
            ->subDays($days ?? $this->photoRetentionDays());

        $pruned = 0;

        Payment::query()
            ->whereNotNull('proof_file_path')
            ->where('proof_file_path', '!=', '')
            ->whereIn('payment_status', ['paid', 'rejected'])
            ->chunkById(100, function ($rows) use ($cutoff, &$pruned): void {
                foreach ($rows as $payment) {
                    $refDate = $payment->proof_uploaded_at ?? $payment->verified_at ?? $payment->updated_at ?? $payment->created_at;
                    if (! $refDate || ! $refDate->lt($cutoff)) {
                        continue;
                    }
                    $path = (string) $payment->proof_file_path;
                    if ($path !== '' && Storage::disk('local')->exists($path)) {
                        Storage::disk('local')->delete($path);
                    }
                    $dir = "payment-proofs/{$payment->reservations_id}";
                    if (Storage::disk('local')->exists($dir) && Storage::disk('local')->files($dir) === []) {
                        Storage::disk('local')->deleteDirectory($dir);
                    }
                    $payment->update(['proof_file_path' => null]);
                    $pruned++;
                }
            }, 'payments_id');

        return $pruned;
    }

    /** @return list<string> */
    public function bankCategories(): array
    {
        $configured = collect($this->bankAccounts())
            ->pluck('category')
            ->filter(fn ($c) => is_string($c) && trim($c) !== '')
            ->all();

        return array_values(array_unique([...self::DEFAULT_BANK_CATEGORIES, ...$configured]));
    }

    /** @return list<array{id: string, category: string, bank_name: string, account_number: string, account_holder: string, is_active: bool}> */
    public function bankAccounts(bool $onlyActive = false): array
    {
        $rawJson = $this->get('bank_accounts_json');
        $decoded = is_string($rawJson) && $rawJson !== '' ? json_decode($rawJson, true) : null;

        $list = [];
        if (is_array($decoded) && $decoded !== []) {
            foreach ($decoded as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $bankName = trim((string) ($item['bank_name'] ?? ''));
                $accountNumber = trim((string) ($item['account_number'] ?? ''));
                $accountHolder = trim((string) ($item['account_holder'] ?? ''));
                if ($bankName === '' && $accountNumber === '') {
                    continue;
                }
                $id = trim((string) ($item['id'] ?? '')) ?: ('bank_' . Str::lower(Str::random(8)));
                $list[] = [
                    'id' => $id,
                    'category' => trim((string) ($item['category'] ?? '')) ?: 'Transfer Bank',
                    'bank_name' => $bankName,
                    'account_number' => $accountNumber,
                    'account_holder' => $accountHolder,
                    'is_active' => array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true,
                ];
            }
        }

        if ($list === []) {
            $name = $this->bankName();
            $number = $this->bankAccountNumber();
            $holder = $this->bankAccountHolder();
            if ($name !== '' || $number !== '' || $holder !== '') {
                $list[] = [
                    'id' => 'bank_default',
                    'category' => 'Transfer Bank',
                    'bank_name' => $name,
                    'account_number' => $number,
                    'account_holder' => $holder,
                    'is_active' => true,
                ];
            }
        }

        if ($onlyActive) {
            return array_values(array_filter($list, fn (array $b): bool => $b['is_active']));
        }

        return $list;
    }

    /** @param list<array{id?: string, category?: string, bank_name: string, account_number: string, account_holder: string, is_active?: bool}> $accounts */
    public function saveBankAccounts(array $accounts, ?int $userId = null): void
    {
        $normalized = [];
        foreach ($accounts as $item) {
            $bankName = trim((string) ($item['bank_name'] ?? ''));
            $accountNumber = trim((string) ($item['account_number'] ?? ''));
            $accountHolder = trim((string) ($item['account_holder'] ?? ''));
            if ($bankName === '' && $accountNumber === '') {
                continue;
            }
            $normalized[] = [
                'id' => trim((string) ($item['id'] ?? '')) ?: ('bank_' . Str::lower(Str::random(8))),
                'category' => trim((string) ($item['category'] ?? '')) ?: 'Transfer Bank',
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'account_holder' => $accountHolder,
                'is_active' => array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true,
            ];
        }

        $primary = collect($normalized)->firstWhere('is_active', true) ?? ($normalized[0] ?? null);

        $this->setMany([
            'bank_accounts_json' => json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'bank_name' => $primary['bank_name'] ?? '',
            'bank_account_number' => $primary['account_number'] ?? '',
            'bank_account_holder' => $primary['account_holder'] ?? '',
        ], $userId);
    }

    public function bankName(): string
    {
        return (string) ($this->get('bank_name') ?: config('reservation.bank.name') ?: '');
    }

    public function bankAccountNumber(): string
    {
        return (string) ($this->get('bank_account_number') ?: config('reservation.bank.account_number') ?: '');
    }

    public function bankAccountHolder(): string
    {
        return (string) ($this->get('bank_account_holder') ?: config('reservation.bank.account_holder') ?: '');
    }

    /** @return array{name: string, account_number: string, account_holder: string} */
    public function bankInfo(): array
    {
        return [
            'name' => $this->bankName(),
            'account_number' => $this->bankAccountNumber(),
            'account_holder' => $this->bankAccountHolder(),
        ];
    }

    /**
     * @return array{
     *     title_line_1: string,
     *     title_line_2: string,
     *     subtitle_id: string,
     *     subtitle_en: string,
     *     cta_id: string,
     *     cta_en: string,
     *     interval_seconds: int
     * }
     */
    public function heroConfig(): array
    {
        $all = $this->all();

        return [
            'title_line_1' => (string) ($this->get('hero_title_line_1', 'Good Food') ?? 'Good Food'),
            'title_line_2' => array_key_exists('hero_title_line_2', $all)
                ? (string) ($all['hero_title_line_2'] ?? '')
                : 'Great Moments',
            'subtitle_id' => (string) ($this->get(
                'hero_subtitle_id',
                "Pilih restoran favorit Anda di Novotel atau Ibis dan lakukan reservasi\ndengan mudah dalam satu lingkungan yang sama.",
            ) ?? ''),
            'subtitle_en' => (string) ($this->get(
                'hero_subtitle_en',
                "Choose your favorite restaurant at Novotel or Ibis and make a reservation\neasily, all in one place.",
            ) ?? ''),
            'cta_id' => (string) ($this->get('hero_cta_id', 'Reservasi Sekarang') ?? 'Reservasi Sekarang'),
            'cta_en' => (string) ($this->get('hero_cta_en', 'Reserve Now') ?? 'Reserve Now'),
            'interval_seconds' => min(30, max(2, (int) ($this->get('hero_interval_seconds', '5') ?? 5))),
        ];
    }

    /** @param array<string, mixed> $data */
    public function saveHeroConfig(array $data, ?int $userId = null): void
    {
        $subtitleId = trim(str_replace(["\r\n", "\r"], "\n", (string) ($data['subtitle_id'] ?? '')));
        $subtitleEn = trim(str_replace(["\r\n", "\r"], "\n", (string) ($data['subtitle_en'] ?? '')));
        $ctaId = trim((string) ($data['cta_id'] ?? ''));
        $ctaEn = trim((string) ($data['cta_en'] ?? ''));

        $this->setMany([
            'hero_title_line_1' => trim((string) ($data['title_line_1'] ?? '')) ?: 'Good Food',
            'hero_title_line_2' => trim((string) ($data['title_line_2'] ?? '')),
            'hero_subtitle_id' => $subtitleId,
            'hero_subtitle_en' => $subtitleEn !== '' ? $subtitleEn : $subtitleId,
            'hero_cta_id' => $ctaId ?: 'Reservasi Sekarang',
            'hero_cta_en' => $ctaEn !== '' ? $ctaEn : ($ctaId ?: 'Reserve Now'),
            'hero_interval_seconds' => (string) min(30, max(2, (int) ($data['interval_seconds'] ?? 5))),
        ], $userId);
    }

    private function isVideoFile(string $filenameOrPath, ?string $mime = null): bool
    {
        if (is_string($mime) && str_starts_with(strtolower($mime), 'video/')) {
            return true;
        }

        $ext = strtolower(pathinfo($filenameOrPath, PATHINFO_EXTENSION));

        return in_array($ext, ['mp4', 'webm', 'mov', 'm4v', 'ogv'], true);
    }

    /**
     * @return list<array{
     *     id: string,
     *     label: string,
     *     source: string,
     *     media_type: string,
     *     file: string,
     *     is_active: bool,
     *     url: string
     * }>
     */
    public function heroSlides(bool $onlyActive = false): array
    {
        $rawJson = $this->get('hero_slides_json');
        $decoded = is_string($rawJson) && $rawJson !== '' ? json_decode($rawJson, true) : null;

        $list = [];
        if (is_array($decoded) && $decoded !== []) {
            foreach ($decoded as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $source = ($item['source'] ?? 'upload') === 'upload' ? 'upload' : 'builtin';
                $file = trim((string) ($item['file'] ?? ''));
                if ($file === '' || $source !== 'upload') {
                    continue;
                }
                if (! Storage::disk('public')->exists($file)) {
                    continue;
                }
                $id = trim((string) ($item['id'] ?? '')) ?: ('hero_' . Str::lower(Str::random(10)));
                $mediaType = ($item['media_type'] ?? ($this->isVideoFile($file) ? 'video' : 'image')) === 'video' ? 'video' : 'image';
                $url = route('hero-slide.image', ['slideId' => $id]);

                $list[] = [
                    'id' => $id,
                    'label' => trim((string) ($item['label'] ?? '')) ?: basename($file),
                    'source' => $source,
                    'media_type' => $mediaType,
                    'file' => $file,
                    'is_active' => array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true,
                    'url' => $url,
                ];
            }
        }

        if ($onlyActive) {
            return array_values(array_filter($list, fn (array $s): bool => $s['is_active']));
        }

        return $list;
    }

    /** @param list<array{id: string, label: string, source: string, media_type?: string, file: string, is_active: bool}> $slides */
    public function saveHeroSlides(array $slides, ?int $userId = null): void
    {
        $normalized = [];
        foreach ($slides as $item) {
            $source = ($item['source'] ?? 'upload') === 'upload' ? 'upload' : 'builtin';
            $file = trim((string) ($item['file'] ?? ''));
            $id = trim((string) ($item['id'] ?? ''));
            if ($file === '' || $id === '' || $source !== 'upload') {
                continue;
            }
            $mediaType = ($item['media_type'] ?? ($this->isVideoFile($file) ? 'video' : 'image')) === 'video' ? 'video' : 'image';
            $normalized[] = [
                'id' => $id,
                'label' => trim((string) ($item['label'] ?? '')) ?: basename($file),
                'source' => $source,
                'media_type' => $mediaType,
                'file' => $file,
                'is_active' => array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true,
            ];
        }

        $this->setMany([
            'hero_slides_json' => json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ], $userId);
    }

    /** @param array<int, \Illuminate\Http\UploadedFile> $files */
    public function addHeroUploadedSlides(array $files, ?int $userId = null, ?WebpImageStorage $imageStorage = null): int
    {
        $slides = $this->heroSlides();
        $added = 0;

        foreach ($files as $file) {
            if (! $file instanceof \Illuminate\Http\UploadedFile || ! $file->isValid()) {
                continue;
            }
            $original = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
            $label = trim($original) !== '' ? Str::limit(trim($original), 60, '') : ('Slide ' . (count($slides) + 1));
            $isVideo = $this->isVideoFile((string) $file->getClientOriginalName(), $file->getMimeType());
            $storedPath = $isVideo
                ? $file->store('hero-slides', 'public')
                : ($imageStorage ?? app(WebpImageStorage::class))->store($file, 'hero-slides');

            $slides[] = [
                'id' => 'hero_' . Str::lower(Str::random(10)),
                'label' => $label,
                'source' => 'upload',
                'media_type' => $isVideo ? 'video' : 'image',
                'file' => $storedPath,
                'is_active' => true,
            ];
            $added++;
        }

        if ($added > 0) {
            $this->saveHeroSlides($slides, $userId);
        }

        return $added;
    }

    /** @return array{ok: bool, message: string, is_active?: bool, slide_label?: string} */
    public function toggleHeroSlideById(string $slideId, ?int $userId = null): array
    {
        $slides = $this->heroSlides();
        $targetIndex = null;

        foreach ($slides as $idx => $slide) {
            if ($slide['id'] === $slideId) {
                $targetIndex = $idx;
                break;
            }
        }

        if ($targetIndex === null) {
            return ['ok' => false, 'message' => 'Slide hero tidak ditemukan.'];
        }

        $nextState = ! $slides[$targetIndex]['is_active'];
        $activeCount = count(array_filter($slides, fn (array $s): bool => $s['is_active']));
        if (! $nextState && $activeCount <= 1) {
            return ['ok' => false, 'message' => 'Minimal satu slide hero harus tetap aktif.'];
        }

        $slides[$targetIndex]['is_active'] = $nextState;
        $this->saveHeroSlides($slides, $userId);

        return [
            'ok' => true,
            'is_active' => $nextState,
            'slide_label' => $slides[$targetIndex]['label'],
            'message' => $nextState
                ? "Slide '{$slides[$targetIndex]['label']}' diaktifkan pada hero pelanggan."
                : "Slide '{$slides[$targetIndex]['label']}' disembunyikan dari hero pelanggan.",
        ];
    }

    /** @return array{ok: bool, message: string, slide_label?: string} */
    public function deleteUploadedHeroSlide(string $slideId, ?int $userId = null): array
    {
        $slides = $this->heroSlides();
        $remaining = [];
        $deletedSlide = null;

        foreach ($slides as $slide) {
            if ($slide['id'] === $slideId) {
                if ($slide['source'] !== 'upload') continue;
                $deletedSlide = $slide;
                continue;
            }
            $remaining[] = $slide;
        }

        if ($deletedSlide === null) {
            return ['ok' => false, 'message' => 'Slide unggahan tidak ditemukan.'];
        }

        $activeLeft = count(array_filter($remaining, fn (array $s): bool => $s['is_active']));
        if ($activeLeft === 0 && isset($remaining[0])) {
            $remaining[0]['is_active'] = true;
        }

        if (! empty($deletedSlide['file']) && Storage::disk('public')->exists($deletedSlide['file'])) {
            Storage::disk('public')->delete($deletedSlide['file']);
        }

        $this->saveHeroSlides($remaining, $userId);

        return [
            'ok' => true,
            'slide_label' => $deletedSlide['label'],
            'message' => "Slide '{$deletedSlide['label']}' berhasil dihapus.",
        ];
    }

    public function resetHero(?int $userId = null): void
    {
        foreach ($this->heroSlides() as $slide) {
            if (($slide['source'] ?? '') === 'upload' && ! empty($slide['file']) && Storage::disk('public')->exists($slide['file'])) {
                Storage::disk('public')->delete($slide['file']);
            }
        }
        if (Storage::disk('public')->exists('hero-slides') && Storage::disk('public')->files('hero-slides') === []) {
            Storage::disk('public')->deleteDirectory('hero-slides');
        }

        if (Schema::hasTable('app_settings')) AppSetting::query()->where('key', 'hero_slides_json')->delete();

        $this->clearCache();
    }
}
