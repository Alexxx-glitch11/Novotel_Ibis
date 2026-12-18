@extends('layouts.manager')

@section('title', __('manager.event_title'))
@section('active-outlet', $filters['outlet'] !== 'all' ? $outlets->firstWhere('outlets_id', (int) $filters['outlet'])?->name : __('manager.all_outlets'))

@section('content')
    @if (session('success'))
        <div class="mb-4 w-full rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 w-full rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 w-full rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @include('partials.content-manager-workspace', [
        'portalKey' => 'manager',
        'pageTitle' => __('manager.event_title'),
        'outlets' => $outlets,
        'filters' => $filters,
        'contents' => $contents,
        'selected' => $editingContent ?? $selectedContent,
        'editing' => $editingContent,
        'formOpen' => $formOpen,
        'heroConfig' => $heroConfig,
        'heroSlides' => $heroSlides,
        'indexRoute' => 'manager.events.index',
        'storeRoute' => 'manager.events.store',
        'updateRoute' => 'manager.events.update',
        'destroyRoute' => 'manager.events.destroy',
        'bulkDestroyRoute' => 'manager.events.bulk-destroy',
        'heroRoutePrefix' => 'manager.events.hero',
        'customTableStoreRoute' => 'manager.events.custom-tables.store',
        'customTableDestroyRoute' => 'manager.events.custom-tables.destroy',
        'customFloorPlanDestroyRoute' => 'manager.events.custom-floorplan.destroy',
    ])
@endsection
