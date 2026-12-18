@extends('layouts.admin')
@section('title', __('admin.content_title'))

@section('content')
    @include('partials.content-manager-workspace', [
        'portalKey' => 'admin',
        'pageTitle' => __('admin.content_title'),
        'outlets' => $outlets,
        'filters' => $filters,
        'contents' => $contents,
        'selected' => $selected,
        'editing' => $editing,
        'formOpen' => request()->boolean('create') || (bool) $editing,
        'heroConfig' => $heroConfig,
        'heroSlides' => $heroSlides,
        'indexRoute' => 'admin.content.index',
        'storeRoute' => 'admin.content.store',
        'updateRoute' => 'admin.content.update',
        'destroyRoute' => 'admin.content.destroy',
        'bulkDestroyRoute' => 'admin.content.bulk-destroy',
        'heroRoutePrefix' => 'admin.content.hero',
        'customTableStoreRoute' => 'admin.content.custom-tables.store',
        'customTableDestroyRoute' => 'admin.content.custom-tables.destroy',
        'customFloorPlanDestroyRoute' => 'admin.content.custom-floorplan.destroy',
    ])
@endsection
