@extends('layouts.admin')
@section('title', __('admin.menu_title'))
@section('content')
@php
    $inputCls = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#21265d] focus:ring-2 focus:ring-[#21265d]/10 focus:outline-none';
    $labelCls = 'block text-xs font-semibold text-slate-600';
    $activeCategory = (int) request()->query('category');
    $oldMenuId = old('_form') === 'menu' ? old('menu_item_id') : ($editing?->menu_items_id ?? null);
@endphp

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <header class="admin-page-header min-w-0 flex-1" style="margin-bottom:0;">
        <h1>{{ __('admin.menu_title') }}</h1>
        <p>Kelola nama, foto, kategori, harga, ketersediaan, serta hapus menu/kategori kosong per outlet.</p>
    </header>
    <div class="flex shrink-0 flex-wrap gap-2">
        <button type="button" id="open-category-form" class="admin-button admin-outline" @disabled(!$outlet)>+ Tambah kategori</button>
        <button type="button" id="open-menu-form" class="admin-button admin-primary" @disabled(!$outlet)>+ Tambah menu</button>
    </div>
</div>

{{-- Form Tambah Kategori --}}
<form id="category-form" method="POST" action="{{ route('admin.menu.categories.store') }}"
      @if(old('_form') !== 'category') hidden @endif
      class="mb-6 rounded-2xl border border-[#dfe5fb] bg-[#f8f9ff] p-5">
    @csrf
    <input type="hidden" name="_form" value="category">
    <input type="hidden" name="outlets_id" value="{{ $outlet?->outlets_id }}">
    <div class="flex flex-wrap items-end gap-3">
        <div class="min-w-56 flex-1">
            <label for="category-name" class="{{ $labelCls }}">Nama kategori baru ({{ $outlet?->name ?? 'Outlet' }})</label>
            <input id="category-name" name="name" value="{{ old('_form') === 'category' ? old('name') : '' }}"
                   maxlength="50" required placeholder="Contoh: Makanan Pembuka" class="{{ $inputCls }}">
        </div>
        <button type="submit" class="admin-button admin-primary">Simpan kategori</button>
        <button type="button" id="close-category-form" class="admin-button">Batal</button>
    </div>
</form>

{{-- Panel Daftar Menu --}}
<section class="rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-[#14123f]">Daftar menu · {{ $outlet?->name ?? '—' }}</h2>
            <p class="mt-0.5 text-xs text-[#6e7a8f]">{{ $items->count() }} menu ditampilkan</p>
        </div>
        <form method="GET" action="{{ route('admin.menu.index') }}" class="flex flex-wrap items-center gap-2.5">
            <select name="outlet" aria-label="Outlet" onchange="this.form.submit()"
                    class="min-h-10 min-w-48 rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 text-sm text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                @foreach ($outlets as $choice)
                    <option value="{{ $choice->outlets_id }}" @selected($outlet?->outlets_id === $choice->outlets_id)>{{ $choice->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="category" value="{{ request('category') }}">
            <div class="relative min-w-56">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-[18px] -translate-y-1/2 text-[#64748b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama menu…"
                       class="min-h-10 w-full rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] pl-10 pr-3 text-sm text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
            </div>
            <button type="submit" class="admin-button admin-primary">Cari</button>
        </form>
    </div>

    {{-- Tab Filter Kategori + Tombol Hapus Kategori Kosong --}}
    <nav aria-label="Filter kategori" class="mt-4 flex flex-wrap items-center gap-2 border-t border-[#eef1f7] pt-4">
        <a href="{{ route('admin.menu.index', ['outlet' => $outlet?->outlets_id, 'q' => request('q')]) }}"
           class="rounded-lg border px-3.5 py-2 text-xs font-semibold transition {{ ! $activeCategory ? 'border-[#21265d] bg-[#21265d] text-white' : 'border-[#e0e5f0] bg-[#f6f8fc] text-[#596579] hover:bg-[#e8edff]' }}">
            {{ __('admin.all_menu') }}
        </a>
        @foreach ($categories as $category)
            <div class="inline-flex items-center overflow-hidden rounded-lg border {{ $activeCategory === $category->menu_categories_id ? 'border-[#21265d] bg-[#21265d] text-white' : 'border-[#e0e5f0] bg-[#f6f8fc] text-[#596579]' }}">
                <a href="{{ route('admin.menu.index', ['outlet' => $outlet?->outlets_id, 'category' => $category->menu_categories_id, 'q' => request('q')]) }}"
                   class="px-3.5 py-2 text-xs font-semibold transition hover:opacity-85">
                    {{ $category->name }} <span class="opacity-70">({{ $category->menu_items_count }})</span>
                </a>
                @if ((int) $category->menu_items_count === 0)
                    <form method="POST" action="{{ route('admin.menu.categories.destroy', $category) }}"
                          data-confirm="Hapus kategori kosong '{{ $category->name }}'?" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" title="Hapus kategori kosong"
                                class="border-l px-2 py-2 text-xs font-bold {{ $activeCategory === $category->menu_categories_id ? 'border-white/20 text-white/90 hover:bg-white/15' : 'border-[#e0e5f0] text-[#ab3333] hover:bg-[#fff0ef]' }}">
                            ×
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
        @if ($categories->isEmpty())
            <span class="text-xs text-[#6e7a8f]">{{ __('admin.category_first') }}</span>
        @endif
    </nav>

    @if ($items->isNotEmpty())
        <form id="admin-menu-bulk-form" method="POST" action="{{ route('admin.menu.bulk-destroy') }}" hidden
              onsubmit="return confirm('Hapus ' + this.querySelectorAll('input[name=&quot;menu_ids[]&quot;]').length + ' menu terpilih?');"
              class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-red-200 bg-red-50/80 px-4 py-2.5 text-xs">
            @csrf
            <div id="admin-menu-bulk-inputs"></div>
            <span class="font-semibold text-red-900" id="admin-menu-bulk-count">0 menu dipilih</span>
            <div class="flex items-center gap-2">
                <button type="button" id="admin-menu-bulk-clear" class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700">Hapus Terpilih</button>
            </div>
        </form>
    @endif

    <div class="admin-table-wrap mt-4">
        <table class="admin-table" style="min-width:780px;">
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" id="admin-menu-select-all" aria-label="Pilih semua menu" class="size-4 cursor-pointer accent-[#21265d]"></th>
                    <th>MENU</th>
                    <th>KATEGORI</th>
                    <th>HARGA</th>
                    <th>OUTLET</th>
                    <th>KETERSEDIAAN</th>
                    <th style="text-align:right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    @php
                        $payload = [
                            'menu_items_id' => $item->menu_items_id,
                            'menu_categories_id' => $item->menu_categories_id,
                            'name' => $item->name,
                            'description' => $item->description,
                            'price' => (float) $item->price,
                            'image_path' => $item->image_path,
                            'image_url' => $item->image_path ? asset($item->image_path) : null,
                            'is_available' => $item->is_available,
                        ];
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="js-admin-menu-check size-4 cursor-pointer accent-[#21265d]" value="{{ $item->menu_items_id }}" aria-label="Pilih {{ $item->name }}"></td>
                        <td>
                            <div class="flex items-center gap-3">
                                @if ($item->image_path)
                                    <img src="{{ asset($item->image_path) }}" alt="" class="size-11 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                @else
                                    <div class="grid size-11 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-400" aria-hidden="true">🍽</div>
                                @endif
                                <div class="min-w-0">
                                    <strong>{{ $item->name }}</strong>
                                    @if ($item->description)
                                        <small class="admin-cell-note">{{ \Illuminate\Support\Str::limit($item->description, 75) }}</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>{{ $item->category?->name ?? '—' }}</td>
                        <td><strong>Rp{{ number_format((float) $item->price, 0, ',', '.') }}</strong></td>
                        <td>{{ $outlet?->name }}</td>
                        <td>
                            <span class="admin-badge {{ $item->is_available ? 'is-active' : 'is-attention' }}">
                                {{ $item->is_available ? 'Tersedia' : 'Tidak tersedia' }}
                            </span>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <button type="button" class="js-edit-menu admin-mini-button" data-item='@json($payload)'>Edit</button>
                            <form method="POST" action="{{ route('admin.menu.destroy', $item) }}" class="ml-2 inline"
                                  data-confirm="Hapus menu '{{ $item->name }}'?" >
                                @csrf @method('DELETE')
                                <button type="submit" class="admin-mini-button" style="color:#ab3333;">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="admin-empty">Belum ada menu untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<p class="admin-footnote">Harga pada reservasi yang sudah dibuat tetap memakai snapshot transaksi. Menu lama tidak dihapus dari histori.</p>

{{-- Modal Tambah / Edit Menu (Seragam dengan Manager) --}}
<div id="menu-modal" @if(old('_form') !== 'menu' && ! $editing) hidden @endif
     class="fixed inset-0 z-[70] items-center justify-center overflow-y-auto bg-slate-950/50 p-4 {{ (old('_form') === 'menu' || $editing) ? 'flex' : 'hidden' }}"
     role="dialog" aria-modal="true" aria-labelledby="menu-modal-title">
    <div class="my-auto w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 px-5 py-4 md:px-7">
            <div>
                <h2 id="menu-modal-title" class="text-xl font-bold text-[#14123f]">{{ $editing ? 'Ubah menu' : 'Tambah menu' }}</h2>
                <p class="mt-1 text-xs text-[#6e7a8f]">Lengkapi informasi menu outlet {{ $outlet?->name ?? '' }}.</p>
            </div>
            <button type="button" id="close-menu-form" aria-label="Tutup" class="grid size-9 place-items-center rounded-full text-xl text-slate-500 hover:bg-slate-100">×</button>
        </div>

        <form id="menu-form" method="POST"
              action="{{ $editing ? route('admin.menu.update', $editing) : route('admin.menu.store') }}"
              enctype="multipart/form-data"
              data-store-url="{{ route('admin.menu.store') }}"
              data-update-url="{{ route('admin.menu.update', ['menuItem' => '__ID__']) }}"
              class="p-5 md:p-7">
            @csrf
            <input id="menu-method" type="hidden" name="_method" value="PUT" @disabled(! $editing && ! $oldMenuId)>
            <input id="menu-item-id" type="hidden" name="menu_item_id" value="{{ $oldMenuId }}">
            <input type="hidden" name="_form" value="menu">
            <input type="hidden" name="outlets_id" value="{{ $outlet?->outlets_id }}">

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="menu-image" class="{{ $labelCls }}">Foto menu <span class="font-normal text-slate-400">(JPG, PNG, WebP, maks. 5 MB)</span></label>
                    <label for="menu-image" class="mt-1 flex cursor-pointer items-center gap-4 rounded-xl border border-dashed border-slate-300 p-3 hover:border-[#21265d]">
                        <img id="menu-image-preview" src="{{ $editing?->image_path ? asset($editing->image_path) : '' }}" alt="Pratinjau foto menu"
                             class="{{ $editing?->image_path ? '' : 'hidden' }} size-20 rounded-lg object-cover ring-1 ring-slate-200">
                        <span id="menu-image-placeholder" class="{{ $editing?->image_path ? 'hidden' : '' }} grid size-20 shrink-0 place-items-center rounded-lg bg-slate-100 text-2xl text-slate-400" aria-hidden="true">＋</span>
                        <span>
                            <strong class="block text-sm text-slate-700">Pilih gambar menu</strong>
                            <span class="mt-1 block text-xs text-slate-400">Unggah foto agar tampil di daftar menu pelanggan.</span>
                        </span>
                        <input id="menu-image" type="file" name="image" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    </label>
                </div>

                <div>
                    <label for="menu-name" class="{{ $labelCls }}">Nama menu</label>
                    <input id="menu-name" name="name" value="{{ old('name', $editing?->name) }}" maxlength="100" required placeholder="Contoh: Nasi Goreng Kampung" class="{{ $inputCls }}">
                </div>
                <div>
                    <label for="menu-price" class="{{ $labelCls }}">Harga (Rp)</label>
                    <input id="menu-price" name="price" type="text" inputmode="numeric" autocomplete="off" pattern="[0-9.,]*"
                           value="{{ old('price', $editing ? (int) $editing->price : '') }}" required placeholder="95000" class="{{ $inputCls }}">
                </div>

                <div class="sm:col-span-2">
                    <label for="menu-category" class="{{ $labelCls }}">Kategori <span class="font-normal text-slate-400">(otomatis disarankan dari nama menu)</span></label>
                    <select id="menu-category" name="menu_categories_id" required class="{{ $inputCls }}">
                        <option value="">Pilih kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->menu_categories_id }}" @selected((string) old('menu_categories_id', $editing?->menu_categories_id) === (string) $category->menu_categories_id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    <div id="menu-category-auto-hint" class="mt-1.5 hidden flex flex-wrap items-center gap-2"></div>
                </div>

                <div class="sm:col-span-2">
                    <label for="menu-description" class="{{ $labelCls }}">Deskripsi</label>
                    <textarea id="menu-description" name="description" rows="3" maxlength="5000" placeholder="Jelaskan bahan atau cita rasa menu ini..." class="{{ $inputCls }}">{{ old('description', $editing?->description) }}</textarea>
                </div>

                <label class="sm:col-span-2 flex items-center gap-2 text-sm text-slate-700">
                    <input id="menu-available" type="checkbox" name="is_available" value="1"
                           @checked(old('_form') === 'menu' ? old('is_available') : ($editing?->is_available ?? true))
                           class="size-4 accent-[#21265d]">
                    Menu tersedia untuk dipesan pelanggan
                </label>
            </div>

            <div class="mt-6 flex flex-col-reverse justify-end gap-2 sm:flex-row">
                <button type="button" id="cancel-menu-form" class="admin-button">Batal</button>
                <button id="submit-menu-form" type="submit" @disabled($categories->isEmpty()) class="admin-button admin-primary">
                    {{ $editing ? 'Simpan perubahan' : 'Simpan menu' }}
                </button>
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

    function resetForm() {
        form.reset();
        form.action = form.dataset.storeUrl;
        method.disabled = true;
        document.getElementById('menu-item-id').value = '';
        document.getElementById('menu-modal-title').textContent = 'Tambah menu';
        document.getElementById('submit-menu-form').textContent = 'Simpan menu';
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
            document.getElementById('menu-modal-title').textContent = 'Ubah menu';
            document.getElementById('submit-menu-form').textContent = 'Simpan perubahan';
            form.elements.name.value = item.name;
            form.elements.description.value = item.description || '';
            form.elements.price.value = Math.round(Number(item.price));
            form.elements.menu_categories_id.value = item.menu_categories_id;
            form.elements.is_available.checked = Boolean(item.is_available);
            autoCategory?.pause();
            if (item.image_url) {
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

    function closeModal() {
        modal.hidden = true;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('open-menu-form')?.addEventListener('click', () => openModal());
    document.getElementById('close-menu-form')?.addEventListener('click', closeModal);
    document.getElementById('cancel-menu-form')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', event => { if (event.target === modal) closeModal(); });

    document.querySelectorAll('.js-edit-menu').forEach(btn => {
        btn.addEventListener('click', () => openModal(JSON.parse(btn.dataset.item)));
    });

    imageInput?.addEventListener('change', () => {
        const file = imageInput.files?.[0];
        if (!file) return;
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
        placeholder.classList.add('hidden');
    });

    priceInput?.addEventListener('input', () => {
        const cleaned = priceInput.value.replace(/\D/g, '');
        if (priceInput.value !== cleaned) priceInput.value = cleaned;
    });

    document.getElementById('open-category-form')?.addEventListener('click', () => {
        if (!categoryForm) return;
        categoryForm.hidden = false;
        categoryForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        categoryForm.elements.name.focus();
    });
    document.getElementById('close-category-form')?.addEventListener('click', () => {
        if (categoryForm) categoryForm.hidden = true;
    });

    // Bulk Delete Menu Admin
    const bulkForm = document.getElementById('admin-menu-bulk-form');
    const bulkInputs = document.getElementById('admin-menu-bulk-inputs');
    const bulkCount = document.getElementById('admin-menu-bulk-count');
    const selectAll = document.getElementById('admin-menu-select-all');
    const checks = Array.from(document.querySelectorAll('.js-admin-menu-check'));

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
    document.getElementById('admin-menu-bulk-clear')?.addEventListener('click', () => { checks.forEach(c => { c.checked = false; }); syncMenuBulk(); });
})();
</script>
@endpush
