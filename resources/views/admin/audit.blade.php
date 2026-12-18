@extends('layouts.admin')
@section('title', __('admin.audit_title'))
@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <header class="admin-page-header min-w-0 flex-1" style="margin-bottom:0;">
        <h1>{{ __('admin.audit_title') }}</h1>
        <p>{{ __('admin.audit_subtitle') }}</p>
    </header>
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        @include('partials.period-quick-filter', ['activePeriod' => $filters['period'] ?? ''])
        <a href="{{ route('admin.audit.export', request()->query()) }}" class="admin-button admin-outline shrink-0">
            {{ __('admin.export_csv') }}
        </a>
    </div>
</div>

<section class="mb-6 rounded-2xl border border-[#e0e5f0] bg-white p-4">
    <form class="flex flex-wrap items-end gap-3" method="get" action="{{ route('admin.audit.index') }}">
        <label class="block text-xs font-semibold text-[#596579]">
            {{ __('admin.from_date') }}
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                   class="mt-1 block rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
        </label>
        <label class="block text-xs font-semibold text-[#596579]">
            {{ __('admin.to_date') }}
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                   class="mt-1 block rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
        </label>
        <label class="block text-xs font-semibold text-[#596579]">
            {{ __('admin.filter_role') }}
            <select name="role" class="mt-1 block min-w-36 rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                <option value="">{{ __('admin.all_roles') }}</option>
                @foreach($roles as $role)
                    <option value="{{ $role->name }}" @selected(($filters['role'] ?? '') === $role->name)>{{ __('admin.role_' . $role->name) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-xs font-semibold text-[#596579]">
            {{ __('admin.action_type') }}
            <select name="action" class="mt-1 block min-w-44 rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                <option value="">{{ __('admin.all_actions') }}</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $actionLabels[$action] ?? str($action)->replace(['admin_', 'manager_', '_'], ['', '', ' '])->headline() }}</option>
                @endforeach
            </select>
        </label>
        <label class="block min-w-[210px] flex-1 text-xs font-semibold text-[#596579]">
            {{ __('admin.search_user_object') }}
            <div class="relative mt-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-[18px] -translate-y-1/2 text-[#64748b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('admin.audit_search_placeholder') }}"
                       class="w-full rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] py-2 pl-10 pr-3 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
            </div>
        </label>
        <div class="flex gap-2">
            <button type="submit" class="admin-button admin-primary">{{ __('admin.apply') }}</button>
            @if (!empty($filters['from']) || !empty($filters['to']) || !empty($filters['role']) || !empty($filters['action']) || !empty($filters['q']))
                <a href="{{ route('admin.audit.index') }}" class="admin-button">{{ __('admin.reset') }}</a>
            @endif
        </div>
    </form>
</section>

<section class="rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#eef1f7]">
        <div>
            <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.latest_activity') }}</h2>
            <p class="mt-0.5 text-xs text-[#6e7a8f]">{{ __('admin.sorted_latest') }}</p>
        </div>
        <span class="rounded-full bg-[#f6f8fc] px-3 py-1 text-xs font-semibold text-[#596579]">{{ __('admin.records_count', ['count' => number_format($logs->total())]) }}</span>
    </div>

    <div class="admin-table-wrap mt-3">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>{{ __('admin.time') }}</th>
                    <th>{{ __('admin.user_role') }}</th>
                    <th>{{ __('admin.action') }}</th>
                    <th>{{ __('admin.object') }}</th>
                    <th>{{ __('admin.change_summary') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="admin-nowrap">
                            <strong>{{ $log->created_at?->format('H.i') }}</strong>
                            <small class="admin-cell-note">{{ $log->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}</small>
                        </td>
                        <td>
                            <strong translate="no">{{ $log->user?->name ?? 'Sistem' }}</strong>
                            <small class="admin-cell-note">{{ $log->user?->roles->pluck('name')->map(fn($role) => __('admin.role_' . $role))->join(', ') ?: '—' }}</small>
                        </td>
                        <td><strong>{{ $log->action_label }}</strong></td>
                        <td>{{ $log->entity_label }} • {{ $log->entity_id }}</td>
                        <td class="admin-change-summary">{{ $log->change_summary }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="admin-empty">{{ __('admin.audit_empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="admin-pagination mt-4">{{ $logs->links() }}</div>
</section>

<p class="admin-footnote">{{ __('admin.audit_footnote') }}</p>
@endsection
