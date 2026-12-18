<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredQuery($filters);
        $logs = $query->paginate(10)->withQueryString();
        $this->decorate($logs->getCollection());

        return view('admin.audit', [
            'filters' => $filters,
            'logs' => $logs,
            'roles' => User::query()->whereHas('roles')->with('roles')->get()->pluck('roles')->flatten()->unique('name')->sortBy('name')->values(),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'actionLabels' => AuditLog::query()->distinct()->pluck('action')->mapWithKeys(fn (string $action) => [$action => $this->actionLabel($action)]),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $rows = $this->filteredQuery($filters)->lazy(500);
        $filename = 'audit-log-admin-' . now('Asia/Jakarta')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Waktu',
                'Pengguna',
                'Role',
                'Tindakan',
                'Objek',
                'ID Objek',
                'Ringkasan Perubahan',
            ], ';');

            $safe = fn (string $v): string => preg_match('/^\s*[=+\-@]/u', $v) ? "'" . $v : $v;
            foreach ($rows as $log) {
                $this->decorate(collect([$log]));

                fputcsv($stream, array_map($safe, [
                    $log->created_at?->format('Y-m-d H:i:s') ?? '—',
                    (string) ($log->user?->name ?? 'Sistem'),
                    (string) ($log->user?->roles->pluck('name')->join(', ') ?: '—'),
                    (string) $log->action_label,
                    (string) $log->entity_label,
                    (string) $log->entity_id,
                    (string) $log->change_summary,
                ]), ';');
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'role' => ['nullable', 'string', 'max:50'],
            'action' => ['nullable', 'string', 'max:50'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $periodService = app(\App\Services\PeriodStatisticsService::class);
        $activePeriod = $periodService->optionalPeriod($request);
        if ($activePeriod !== '' && empty($validated['from']) && empty($validated['to'])) {
            $pr = $periodService->dateRangeForPeriod($activePeriod);
            $validated['from'] = $pr['from'];
            $validated['to'] = $pr['to'];
        }
        $validated['period'] = $activePeriod;

        return $validated;
    }

    private function filteredQuery(array $filters): Builder
    {
        $query = AuditLog::query()->with('user.roles')->orderByDesc('created_at')->orderByDesc('audit_logs_id');
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        if (! empty($filters['role'])) {
            $query->whereHas('user.roles', fn (Builder $q) => $q->where('name', $filters['role'])->where('guard_name', 'web'));
        }
        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }
        if (! empty($filters['q'])) {
            $term = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('entity_type', 'like', $term)
                    ->orWhere('entity_id', 'like', $term)
                    ->orWhere('action', 'like', $term)
                    ->orWhere('old_values', 'like', $term)
                    ->orWhere('new_values', 'like', $term)
                    ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }

        return $query;
    }

    private function decorate($logs): void
    {
        foreach ($logs as $log) {
            $actionLabel = $this->actionLabel((string) $log->action);
            $entityKey = 'admin.audit_entity_' . Str::snake((string) $log->entity_type);
            $log->setAttribute('action_label', $actionLabel);
            $log->setAttribute('entity_label', Lang::has($entityKey) ? __($entityKey) : Str::headline((string) $log->entity_type));

            $old = $log->old_values ?? [];
            $new = $log->new_values ?? [];
            $changes = collect($new)
                ->reject(fn ($value, $key) => preg_match('/password|token|secret|credential/i', (string) $key)
                    || (array_key_exists($key, $old) && $old[$key] === $value))
                ->take(3)
                ->map(function ($value, $key) use ($old): string {
                    $fieldKey = 'manager.activity_field_' . Str::snake((string) $key);
                    $label = Lang::has($fieldKey) ? __($fieldKey) : Str::headline((string) $key);
                    $before = array_key_exists($key, $old) ? $this->displayValue($key, $old[$key]) : '—';
                    $after = $this->displayValue($key, $value);

                    return $label . ': ' . $before . ' → ' . $after;
                })
                ->implode('; ');
            $log->setAttribute('change_summary', $changes !== '' ? Str::limit($changes, 220) : __('admin.audit_recorded'));
        }
    }

    private function actionLabel(string $action): string
    {
        $managerKey = 'manager.activity_action_' . Str::snake($action);
        $adminKey = 'admin.audit_action_' . Str::snake($action);
        $groupKey = match ($action) {
            'admin_configuration_updated' => 'admin.audit_action_configuration_updated',
            'admin_bank_account_saved', 'admin_bank_account_toggled', 'admin_bank_account_deleted' => 'admin.audit_action_bank_updated',
            'admin_user_created', 'admin_user_updated', 'admin_user_deleted', 'admin_user_status_changed', 'admin_user_outlet_changed' => 'admin.audit_action_user_updated',
            'admin_outlet_created', 'admin_outlet_updated', 'admin_outlet_activated', 'admin_outlet_deactivated' => 'admin.audit_action_outlet_updated',
            'admin_area_created', 'admin_area_updated', 'admin_area_deleted', 'admin_table_created', 'admin_table_updated', 'admin_table_deleted' => 'admin.audit_action_seating_updated',
            'reservation_completed' => 'admin.audit_action_visit_completed',
            'reservation_marked_no_show' => 'admin.audit_action_no_show',
            'reservation_checkin_recorded' => 'admin.audit_action_check_in',
            default => null,
        };

        if ($groupKey && Lang::has($groupKey)) return __($groupKey);
        if (Lang::has($adminKey)) return __($adminKey);
        if (Lang::has($managerKey)) return __($managerKey);

        return Str::headline((string) preg_replace('/^(admin|manager)_/', '', $action));
    }

    private function displayValue(string $key, mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? __('admin.audit_yes') : __('admin.audit_no');
        }
        if (! is_scalar($value)) {
            return '—';
        }

        $translationKey = match ($key) {
            'reservation_status' => 'manager.res_status_' . $value,
            'payment_status' => 'manager.pay_status_' . $value,
            'content_type' => 'manager.content_type_' . $value,
            default => null,
        };

        return $translationKey && Lang::has($translationKey) ? __($translationKey) : Str::limit((string) $value, 80);
    }
}
