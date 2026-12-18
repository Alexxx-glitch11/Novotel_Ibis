@extends('layouts.manager')

@section('title', __('manager.menu_page_title'))

@section('content')
@php
    $input = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#24215f] focus:outline-none focus:ring-2 focus:ring-[#24215f]/10';
    $label = 'block text-xs font-semibold text-slate-600';
    $activeCategory = (int) request()->query('category');
    $oldMenuId = old('_form') === 'menu' ? old('menu_item_id') : null;
@endphp

<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0 flex-1">
        <h1 class="text-3xl font-bold tracking-tight text-[#252942]">{{ __('manager.menu_page_heading') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('manager.menu_page_sub') }}</p>
    </div>
    <div class="flex shrink-0 flex-wrap gap-2">
        <button type="button" id="open-category-form" class="min-h-11 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-[#24215f] hover:bg-slate-50">+ {{ __('manager.menu_add_category') }}</button>
        <button type="button" id="open-menu-form" class="min-h-11 rounded-lg bg-[#24215f] px-5 text-sm font-semibold text-white transition hover:bg-[#191744]">+ {{ __('manager.menu_add_item') }}</button>
    </div>
</div>

@if (session('success'))<div class="mt-5 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200" role="status">{{ session('success') }}</div>@endif
@if (session('error'))<div class="mt-5 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200" role="alert">{{ session('error') }}</div>@endif
@if ($errors->any())
    <div class="mt-5 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200" role="alert">
        <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form id="category-form" method="POST" action="{{ route('manager.menu-categories.store') }}" @if(old('_form') !== 'category') hidden @endif class="mt-5 rounded-xl bg-white p-5 ring-1 ring-slate-200">
    @csrf
    <input type="hidden" name="_form" value="category">
    <input type="hidden" name="outlets_id" value="{{ $outlet->outlets_id }}">
    <div class="flex flex-wrap items-end gap-3">
        <div class="min-w-56 flex-1"><label for="category-name" class="{{ $label }}">{{ __('manager.menu_category_name') }}</label><input id="category-name" name="name" value="{{ old('_form') === 'category' ? old('name') : '' }}" maxlength="50" required placeholder="{{ __('manager.menu_category_example') }}" class="{{ $input }}"></div>
        <button type="submit" class="min-h-11 rounded-lg bg-[#24215f] px-5 text-sm font-semibold text-white">{{ __('manager.menu_save_category') }}</button>
        <button type="button" id="close-category-form" class="min-h-11 rounded-lg px-4 text-sm font-semibold text-slate-600 hover:bg-slate-100">{{ __('manager.menu_cancel') }}</button>
    </div>
</form>

<section class="mt-6 rounded-2xl bg-white p-5 ring-1 ring-slate-200 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-lg font-bold text-[#252942]">{{ __('manager.menu_list') }}</h2>
        <form method="GET" action="{{ route('manager.menu.index') }}" class="flex flex-wrap gap-2">
            <select name="outlet" aria-label="{{ __('manager.menu_outlet') }}" class="min-h-10 min-w-48 rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm" onchange="this.form.submit()">
                @foreach ($outlets as $choice)<option value="{{ $choice->outlets_id }}" @selected($choice->outlets_id === $outlet->outlets_id)>{{ $choice->name }}</option>@endforeach
            </select>
            <input type="hidden" name="category" value="{{ $activeCategory ?: '' }}">
            <div class="relative min-w-56 flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-[18px] -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('manager.menu_search_placeholder') }}"
                       class="min-h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pl-10 pr-3 text-sm outline-none focus:border-[#24215f] focus:bg-white">
            </div>
            <button type="submit" class="min-h-10 rounded-lg bg-[#24215f] px-4 text-sm font-semibold text-white transition hover:bg-[#191744]">{{ __('manager.menu_search') }}</button>
        </form>
    </div>

    <nav aria-label="Filter kategori menu" class="mt-4 flex flex-wrap gap-2">
        <a href="{{ route('manager.menu.index', ['outlet' => $outlet->outlets_id, 'q' => request('q')]) }}" class="rounded-lg border px-4 py-2 text-xs font-semibold {{ ! $activeCategory ? 'border-[#24215f] bg-[#24215f] text-white' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100' }}">{{ __('manager.menu_filter_all') }}</a>
        @foreach ($categories as $category)
            <div class="inline-flex items-center overflow-hidden rounded-lg border {{ $activeCategory === $category->menu_categories_id ? 'border-[#24215f] bg-[#24215f] text-white' : 'border-slate-200 bg-slate-50 text-slate-600' }}">
                <a href="{{ route('manager.menu.index', ['outlet' => $outlet->outlets_id, 'category' => $category->menu_categories_id, 'q' => request('q')]) }}"
                   class="px-3.5 py-2 text-xs font-semibold transition hover:opacity-85">
                    {{ $category->name }} <span class="opacity-70">({{ $category->menu_items_count ?? 0 }})</span>
                </a>
                @if ((int) ($category->menu_items_count ?? 0) === 0)
                    <form method="POST" action="{{ route('manager.menu-categories.destroy', $category) }}"
                          data-confirm="Hapus kategori kosong '{{ $category->name }}'?" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" title="Hapus kategori kosong"
                                class="border-l px-2 py-2 text-xs font-bold {{ $activeCategory === $category->menu_categories_id ? 'border-white/20 text-white/90 hover:bg-white/15' : 'border-slate-200 text-rose-600 hover:bg-rose-50' }}">
                            ×
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
        @if ($categories->isEmpty())<span class="self-center text-xs text-slate-400">{{ __('manager.menu_category_empty') }}</span>@endif
    </nav>

    @if ($menuItems->isNotEmpty())
        <form id="manager-menu-bulk-form" method="POST" action="{{ route('manager.menu.bulk-destroy') }}" hidden
              onsubmit="return confirm('Hapus ' + this.querySelectorAll('input[name=&quot;menu_ids[]&quot;]').length + ' menu terpilih?');"
              class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-red-200 bg-red-50/80 px-4 py-2.5 text-xs">
            @csrf
            <div id="manager-menu-bulk-inputs"></div>
            <span class="font-semibold text-red-900" id="manager-menu-bulk-count">0 menu dipilih</span>
            <div class="flex items-center gap-2">
                <button type="button" id="manager-menu-bulk-clear" class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700">Hapus Terpilih</button>
            </div>
        </form>
    @endif

    <div class="mt-5 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500"><th class="w-9 py-3 pr-2"><input type="checkbox" id="manager-menu-select-all" aria-label="Pilih semua menu" class="size-4 cursor-pointer accent-[#24215f]"></th><th class="py-3 pr-4">{{ __('manager.menu_col_name') }}</th><th class="px-3 py-3">{{ __('manager.menu_col_category') }}</th><th class="px-3 py-3">{{ __('manager.menu_col_price') }}</th><th class="px-3 py-3">{{ __('manager.menu_col_outlet') }}</th><th class="px-3 py-3">{{ __('manager.menu_col_availability') }}</th><th class="py-3 pl-3 text-right">{{ __('manager.menu_col_action') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($menuItems as $item)
                    @php $payload = ['menu_items_id' => $item->menu_items_id, 'menu_categories_id' => $item->menu_categories_id, 'name' => $item->name, 'description' => $item->description, 'price' => (float) $item->price, 'image_path' => $item->image_path, 'image_url' => $item->image_path ? asset($item->image_path) : null, 'is_available' => $item->is_available]; @endphp
                    <tr>
                        <td class="py-3 pr-2"><input type="checkbox" class="js-manager-menu-check size-4 cursor-pointer accent-[#24215f]" value="{{ $item->menu_items_id }}" aria-label="Pilih {{ $item->name }}"></td>
                        <td class="py-3 pr-4"><div class="flex items-center gap-3">
                            @if ($item->image_path)<img src="{{ asset($item->image_path) }}" alt="" class="size-11 rounded-lg object-cover ring-1 ring-slate-200">@else<div class="grid size-11 place-items-center rounded-lg bg-slate-100 text-slate-400" aria-hidden="true">🍽</div>@endif
                            <div class="min-w-0"><p class="font-semibold text-slate-800">{{ $item->name }}</p>@if($item->description)<p class="mt-0.5 max-w-sm truncate text-xs text-slate-400">{{ $item->description }}</p>@endif</div>
                        </div></td>
                        <td class="px-3 py-3 text-slate-500">{{ $item->category?->name ?? '—' }}</td>
                        <td class="px-3 py-3 font-semibold text-slate-800">Rp{{ number_format((float) $item->price, 0, ',', '.') }}</td>
                        <td class="px-3 py-3 text-slate-500">{{ $outlet->name }}</td>
                        <td class="px-3 py-3"><span class="text-xs font-semibold {{ $item->is_available ? 'text-emerald-700' : 'text-amber-700' }}">{{ $item->is_available ? __('manager.menu_available') : __('manager.menu_unavailable') }}</span></td>
                        <td class="py-3 pl-3 text-right whitespace-nowrap">
                            <button type="button" class="js-edit-menu font-semibold text-[#24215f] hover:underline" data-item="{{ json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT) }}">{{ __('manager.menu_edit') }}</button>
                            <form method="POST" action="{{ route('manager.menu.destroy', $item) }}" class="ml-3 inline" data-confirm="Hapus menu '{{ $item->name }}'?">
                                @csrf @method('DELETE')
                                <button type="submit" class="font-semibold text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-12 text-center text-sm text-slate-400">{{ __('manager.menu_empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<p class="mt-5 text-xs leading-5 text-slate-500">{{ __('manager.menu_snapshot_note') }}</p>

<div id="menu-modal" @if(old('_form') !== 'menu') hidden @endif class="fixed inset-0 z-[70] items-center justify-center overflow-y-auto bg-slate-950/50 p-4 {{ old('_form') === 'menu' ? 'flex' : 'hidden' }}" role="dialog" aria-modal="true" aria-labelledby="menu-modal-title">
    <div class="my-auto w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 px-5 py-4 md:px-7">
            <div><h2 id="menu-modal-title" class="text-xl font-bold text-[#252942]">{{ $oldMenuId ? __('manager.menu_edit_item') : __('manager.menu_add_item') }}</h2><p class="mt-1 text-xs text-slate-500">{{ __('manager.menu_item_details') }}</p></div>
            <button type="button" id="close-menu-form" aria-label="{{ __('manager.menu_close') }}" class="grid size-9 place-items-center rounded-full text-xl text-slate-500 hover:bg-slate-100">×</button>
        </div>
        <form id="menu-form" method="POST" action="{{ $oldMenuId ? route('manager.menu.update', $oldMenuId) : route('manager.menu.store') }}" enctype="multipart/form-data" data-store-url="{{ route('manager.menu.store') }}" data-update-url="{{ route('manager.menu.update', ['menuItem' => '__ID__']) }}" class="p-5 md:p-7">
            @csrf
            <input id="menu-method" type="hidden" name="_method" value="PUT" @disabled(! $oldMenuId)>
            <input id="menu-item-id" type="hidden" name="menu_item_id" value="{{ $oldMenuId }}">
            <input type="hidden" name="_form" value="menu">
            <input type="hidden" name="outlets_id" value="{{ $outlet->outlets_id }}">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="menu-image" class="{{ $label }}">{{ __('manager.menu_photo') }} <span class="font-normal text-slate-400">(JPG, PNG, WebP, maks. 5 MB)</span></label>
                    <label for="menu-image" class="mt-1 flex cursor-pointer items-center gap-4 rounded-xl border border-dashed border-slate-300 p-3 hover:border-[#24215f]">
                        <img id="menu-image-preview" src="" alt="{{ __('manager.menu_image_preview') }}" class="hidden size-20 rounded-lg object-cover ring-1 ring-slate-200">
                        <span id="menu-image-placeholder" class="grid size-20 shrink-0 place-items-center rounded-lg bg-slate-100 text-2xl text-slate-400" aria-hidden="true">＋</span>
                        <span><strong class="block text-sm text-slate-700">{{ __('manager.menu_choose_image') }}</strong><span class="mt-1 block text-xs text-slate-400">{{ __('manager.menu_image_help') }}</span></span>
                        <input id="menu-image" type="file" name="image" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    </label>
                </div>
                <div><label for="menu-name" class="{{ $label }}">{{ __('manager.menu_name') }}</label><input id="menu-name" name="name" value="{{ old('_form') === 'menu' ? old('name') : '' }}" maxlength="100" required placeholder="{{ __('manager.menu_name_example') }}" class="{{ $input }}"></div>
                <div><label for="menu-price" class="{{ $label }}">{{ __('manager.menu_price') }}</label><input id="menu-price" name="price" type="text" inputmode="numeric" autocomplete="off" pattern="[0-9.,]*" value="{{ old('_form') === 'menu' ? old('price') : '' }}" required placeholder="95000" aria-describedby="menu-price-help" class="{{ $input }}"><p id="menu-price-help" class="mt-1 text-[11px] text-slate-400">{{ __('manager.menu_price_help') }}</p></div>
                <div class="sm:col-span-2"><label for="menu-category" class="{{ $label }}">{{ __('manager.menu_col_category') }} <span class="font-normal text-slate-400">(otomatis disarankan dari nama menu)</span></label><select id="menu-category" name="menu_categories_id" required class="{{ $input }}"><option value="">{{ __('manager.menu_choose_category') }}</option>@foreach($categories as $category)<option value="{{ $category->menu_categories_id }}" @selected((string) old('menu_categories_id', '') === (string) $category->menu_categories_id)>{{ $category->name }}</option>@endforeach</select>
                    <div id="menu-category-auto-hint" class="mt-1.5 hidden flex flex-wrap items-center gap-2"></div>
                    @if ($categories->isEmpty())<p class="mt-1 text-xs text-amber-700">{{ __('manager.menu_category_first') }}</p>@endif
                </div>
                <div class="sm:col-span-2"><label for="menu-description" class="{{ $label }}">{{ __('manager.menu_description') }}</label><textarea id="menu-description" name="description" rows="3" maxlength="5000" placeholder="{{ __('manager.menu_description_help') }}" class="{{ $input }}">{{ old('_form') === 'menu' ? old('description') : '' }}</textarea></div>
                <label class="sm:col-span-2 flex items-center gap-2 text-sm text-slate-700"><input id="menu-available" type="checkbox" name="is_available" value="1" @checked(old('_form') === 'menu' ? old('is_available') : true) class="size-4 accent-[#24215f]">{{ __('manager.menu_customer_available') }}</label>
            </div>
            <div class="mt-6 flex flex-col-reverse justify-end gap-2 sm:flex-row">
                <button type="button" id="cancel-menu-form" class="min-h-11 rounded-lg px-5 text-sm font-semibold text-slate-600 hover:bg-slate-100">{{ __('manager.menu_cancel') }}</button>
                <button id="submit-menu-form" type="submit" @disabled($categories->isEmpty()) class="min-h-11 rounded-lg bg-[#24215f] px-5 text-sm font-semibold text-white hover:bg-[#191744] disabled:cursor-not-allowed disabled:bg-slate-300">{{ $oldMenuId ? __('manager.menu_save_changes') : __('manager.menu_add_item') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/menu-auto-category.js') }}?v={{ filemtime(public_path('js/menu-auto-category.js')) }}"></script>
<script>
(() => {
    const modal = document.getElementById('menu-modal');
    const form = document.getElementById('menu-form');
    const method = document.getElementById('menu-method');
    const preview = document.getElementById('menu-image-preview');
    const placeholder = document.getElementById('menu-image-placeholder');
    const imageInput = document.getElementById('menu-image');
    const priceInput = document.getElementById('menu-price');
    const categoryForm = document.getElementById('category-form');
    const autoCategory = window.initMenuAutoCategory?.({
        rules: @json(\App\Services\MenuCategoryClassifier::rules()),
    });
    const defaults = {
        name: @json(old('_form') === 'menu' ? old('name') : ''),
        description: @json(old('_form') === 'menu' ? old('description') : ''),
        price: @json(old('_form') === 'menu' ? old('price') : ''),
        category: @json(old('_form') === 'menu' ? old('menu_categories_id') : ''),
        available: @json(old('_form') === 'menu' ? (bool) old('is_available') : true),
        id: @json($oldMenuId),
    };

    function resetForm() {
        form.reset();
        form.action = form.dataset.storeUrl;
        method.disabled = true;
        document.getElementById('menu-item-id').value = '';
        document.getElementById('menu-modal-title').textContent = @json(__('manager.menu_add_item'));
        document.getElementById('submit-menu-form').textContent = @json(__('manager.menu_add_item'));
        preview.removeAttribute('src');
        preview.classList.add('hidden');
        placeholder.classList.remove('hidden');
        autoCategory?.reset();
    }
    function openModal(item = null) {
        resetForm();
        if (item) {
            form.action = form.dataset.updateUrl.replace('__ID__', item.menu_items_id);
            method.disabled = false;
            document.getElementById('menu-item-id').value = item.menu_items_id;
            document.getElementById('menu-modal-title').textContent = @json(__('manager.menu_edit_item'));
            document.getElementById('submit-menu-form').textContent = @json(__('manager.menu_save_changes'));
            form.elements.name.value = item.name;
            form.elements.description.value = item.description || '';
        form.elements.price.value = Math.round(Number(item.price));
            form.elements.menu_categories_id.value = item.menu_categories_id;
            form.elements.is_available.checked = item.is_available;
            autoCategory?.pause();
            if (item.image_path) {
                preview.src = item.image_url;
                preview.classList.remove('hidden');
                placeholder.classList.add('hidden');
            }
        }
        modal.hidden = false;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        form.elements.name.focus();
    }
    function closeModal() { modal.hidden = true; modal.classList.add('hidden'); modal.classList.remove('flex'); }

    document.getElementById('open-menu-form')?.addEventListener('click', () => openModal());
    document.getElementById('close-menu-form')?.addEventListener('click', closeModal);
    document.getElementById('cancel-menu-form')?.addEventListener('click', closeModal);
    modal.addEventListener('click', event => { if (event.target === modal) closeModal(); });
    document.querySelectorAll('.js-edit-menu').forEach(button => button.addEventListener('click', () => openModal(JSON.parse(button.dataset.item))));
    imageInput.addEventListener('change', () => {
        const file = imageInput.files?.[0];
        if (!file) return;
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
        placeholder.classList.add('hidden');
    });
    priceInput.addEventListener('input', () => {
        const cleaned = priceInput.value.replace(/\D/g, '');
        if (priceInput.value !== cleaned) priceInput.value = cleaned;
    });
    document.getElementById('open-category-form')?.addEventListener('click', () => { categoryForm.hidden = false; categoryForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); categoryForm.elements.name.focus(); });
    document.getElementById('close-category-form')?.addEventListener('click', () => { categoryForm.hidden = true; });

    if (defaults.id) {
        form.elements.name.value = defaults.name;
        form.elements.description.value = defaults.description || '';
        form.elements.price.value = defaults.price.replace(/\D/g, '');
        form.elements.menu_categories_id.value = defaults.category;
        form.elements.is_available.checked = defaults.available;
        document.getElementById('menu-item-id').value = defaults.id;
        method.disabled = false;
        modal.hidden = false;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    // Bulk Delete Menu Manager
    const bulkForm = document.getElementById('manager-menu-bulk-form');
    const bulkInputs = document.getElementById('manager-menu-bulk-inputs');
    const bulkCount = document.getElementById('manager-menu-bulk-count');
    const selectAll = document.getElementById('manager-menu-select-all');
    const checks = Array.from(document.querySelectorAll('.js-manager-menu-check'));

    function syncMenuBulk() {
        const picked = checks.filter(c => c.checked).map(c => c.value);
        if (bulkForm) bulkForm.hidden = picked.length === 0;
        if (bulkCount) bulkCount.textContent = `${picked.length} menu dipilih`;
        if (bulkInputs) {
            bulkInputs.innerHTML = '';
            picked.forEach(id => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'menu_ids[]';
                inp.value = id;
                bulkInputs.appendChild(inp);
            });
        }
        if (selectAll) {
            selectAll.checked = checks.length > 0 && picked.length === checks.length;
            selectAll.indeterminate = picked.length > 0 && picked.length < checks.length;
        }
    }
    selectAll?.addEventListener('change', () => { checks.forEach(c => { c.checked = selectAll.checked; }); syncMenuBulk(); });
    checks.forEach(c => c.addEventListener('change', syncMenuBulk));
    document.getElementById('manager-menu-bulk-clear')?.addEventListener('click', () => { checks.forEach(c => { c.checked = false; }); syncMenuBulk(); });
})();
</script>
@endpush
