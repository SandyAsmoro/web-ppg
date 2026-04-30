# UI/UX DESIGN GUIDE — web-ppg-main
# Panduan untuk AI Agent dalam memperbaiki dan membangun komponen UI

> **Stack**: Laravel 12 + Livewire Volt + Flux UI + Tailwind CSS v4
> **Font**: Instrument Sans
> **Mode**: Light & Dark (auto via `localStorage`)
> **Breakpoints**: Mobile-first. Primary: `md` (768px), secondary: `sm` (640px), `lg` (1024px)

---

## 0. PRINSIP UTAMA

1. **Mobile-first** — Susun layout untuk layar kecil dulu, tambahkan `md:` / `lg:` untuk layar besar.
2. **Dual-mode wajib** — Setiap elemen harus memiliki pasangan `dark:` class. Tidak ada class warna tanpa dark variant.
3. **Flux UI first** — Gunakan `flux:button`, `flux:badge`, `flux:modal`, dll. sebelum membuat custom komponen.
4. **Token zinc = brand** — Zinc dalam proyek ini bukan abu-abu biasa. Ia sudah di-override ke palet biru brand di `app.css`. Gunakan zinc dengan percaya diri.
5. **No hardcoded `text-blue-*` / `text-green-*` / `text-red-*` tanpa dark:** — Semua warna semantik harus disertai dark variant.

---

## 1. DESIGN TOKENS (dari `resources/css/app.css`)

### Brand Colors
```
--color-primary:      #1E56A0   → Biru brand utama (hover, link, CTA)
--color-primary-dark: #163172   → Biru gelap untuk hover state
--color-accent:       #1E56A0 (light) / #ffffff (dark)
```

### Zinc Palette (sudah di-override = BUKAN abu-abu biasa)
| Token        | Light Mode Value    | Peran                              |
|--------------|---------------------|------------------------------------|
| zinc-50      | #F6F6F6             | Background halaman utama           |
| zinc-100     | #D6E4F0             | Background card / sidebar          |
| zinc-200     | #BFD3E6             | Border default                     |
| zinc-300     | #94B5D6             | Placeholder / disabled text        |
| zinc-400     | #6A96C2             | Muted text / icon                  |
| zinc-500     | #4576AB             | Secondary text / hint              |
| zinc-600     | #1E56A0             | Body text (= primary brand!)       |
| zinc-700     | #163172             | Strong text / label                |
| zinc-800     | oklch(26.9% 0 0)    | Card bg (dark mode)                |
| zinc-900     | oklch(20.5% 0 0)    | Page bg (dark mode)                |
| zinc-950     | oklch(15% 0 0)      | Deepest dark                       |

### Semantic Colors (gunakan selalu dengan dark: pair)
| Tujuan    | Light                    | Dark                        |
|-----------|--------------------------|-----------------------------|
| Success   | `text-emerald-600`       | `dark:text-emerald-400`     |
| Success BG| `bg-emerald-50`          | `dark:bg-emerald-900/20`    |
| Warning   | `text-amber-600`         | `dark:text-amber-400`       |
| Warning BG| `bg-amber-50`            | `dark:bg-amber-900/20`      |
| Danger    | `text-danger-600`        | `dark:text-danger-400`      |
| Danger BG | `bg-danger-50`           | `dark:bg-danger-900/20`     |
| Info      | `text-cyan-600`          | `dark:text-cyan-400`        |
| Info BG   | `bg-cyan-50`             | `dark:bg-cyan-900/20`       |
| Pending   | `text-amber-600`         | `dark:text-amber-400`       |
| Done      | `text-emerald-600`       | `dark:text-emerald-400`     |
| Money+    | `text-emerald-600`       | `dark:text-emerald-400`     |
| Money-    | `text-danger-600`        | `dark:text-danger-400`      |

---

## 2. LAYOUT HALAMAN (Page Wrapper)

Setiap halaman Volt menggunakan layout wrapper berikut:

```blade
{{-- ✅ WAJIB: Semua halaman mulai dengan ini --}}
<div class="flex flex-col gap-6">

    {{-- SECTION 1: Header --}}
    ...

    {{-- SECTION 2: Filter/Search Bar --}}
    ...

    {{-- SECTION 3: Konten Utama (Tabel / Card Grid) --}}
    ...

</div>
```

**Gap antar section**: selalu `gap-6` (24px). Jangan gunakan `gap-4` atau `gap-8` untuk page-level gap.

---

## 3. PAGE HEADER

```blade
{{-- ✅ STANDARD PAGE HEADER --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Judul Halaman</h1>
        <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Deskripsi singkat halaman ini.</p>
    </div>
    {{-- Tombol aksi utama (opsional) --}}
    <flux:button wire:click="openCreate" variant="primary" icon="plus">
        Tambah Data
    </flux:button>
</div>
```

**Rules:**
- `h1` selalu `text-2xl font-bold` di semua halaman.
- Deskripsi: `text-sm text-zinc-500 dark:text-zinc-400 mt-1`
- Header flex: `flex-col sm:flex-row sm:items-center justify-between gap-4`
- Tombol utama selalu `variant="primary"` dengan `icon`

---

## 4. FILTER / SEARCH BAR

```blade
{{-- ✅ STANDARD FILTER BAR --}}
<div class="flex flex-col sm:flex-row gap-3 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
    {{-- Search Input: selalu flex-1 --}}
    <flux:input
        wire:model.live.debounce.400ms="search"
        placeholder="Cari..."
        icon="magnifying-glass"
        class="flex-1"
    />
    {{-- Select Filter: lebar tetap --}}
    <flux:select wire:model.live="filterStatus" class="w-full sm:w-48" placeholder="Semua Status">
        <flux:select.option value="">Semua</flux:select.option>
        ...
    </flux:select>
    {{-- Tombol Aksi (Export, dll): --}}
    <flux:button variant="ghost" icon="arrow-down-tray" class="shrink-0">
        Export
    </flux:button>
</div>
```

**Rules:**
- Container: `bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm`
- Debounce input: selalu `.debounce.400ms`
- Filter select width: `w-full sm:w-48` (mobile full, desktop 192px)
- Jika ada banyak filter, gunakan `flex-wrap`

---

## 5. STAT CARDS / SUMMARY CARDS

```blade
{{-- ✅ GRID STAT CARDS --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
    {{-- Card Total (Neutral) --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4 shadow-sm">
        <p class="text-xs text-zinc-500 dark:text-zinc-400 font-semibold uppercase tracking-wider">Total</p>
        <p class="text-2xl font-bold text-zinc-800 dark:text-zinc-100 mt-1">{{ $total }}</p>
    </div>

    {{-- Card Pending (Amber) --}}
    <div class="bg-amber-50 dark:bg-amber-900/20 rounded-xl border border-amber-200 dark:border-amber-800 p-4 shadow-sm">
        <p class="text-xs text-amber-600 dark:text-amber-400 font-semibold uppercase tracking-wider">Menunggu</p>
        <p class="text-2xl font-bold text-amber-700 dark:text-amber-300 mt-1">{{ $pending }}</p>
    </div>

    {{-- Card Proses (Cyan) --}}
    <div class="bg-cyan-50 dark:bg-cyan-900/20 rounded-xl border border-cyan-200 dark:border-cyan-800 p-4 shadow-sm">
        <p class="text-xs text-cyan-600 dark:text-cyan-400 font-semibold uppercase tracking-wider">Diproses</p>
        <p class="text-2xl font-bold text-cyan-700 dark:text-cyan-300 mt-1">{{ $processing }}</p>
    </div>

    {{-- Card Selesai (Emerald) --}}
    <div class="bg-emerald-50 dark:bg-emerald-900/20 rounded-xl border border-emerald-200 dark:border-emerald-800 p-4 shadow-sm">
        <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold uppercase tracking-wider">Selesai</p>
        <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300 mt-1">{{ $done }}</p>
    </div>
</div>
```

**Palet warna stat card:**
| Jenis    | Border Light       | Border Dark        | Text Light         | Text Dark          |
|----------|--------------------|--------------------|--------------------|--------------------|
| Neutral  | `border-zinc-200`  | `border-zinc-700`  | `text-zinc-800`    | `text-zinc-100`    |
| Pending  | `border-amber-200` | `border-amber-800` | `text-amber-700`   | `text-amber-300`   |
| Proses   | `border-cyan-200`  | `border-cyan-800`  | `text-cyan-700`    | `text-cyan-300`    |
| Selesai  | `border-emerald-200`| `border-emerald-800`| `text-emerald-700`| `text-emerald-300` |
| Pemasukan| `border-emerald-200`| `border-emerald-900`| `text-emerald-600`| `text-emerald-400` |
| Pengeluaran| `border-danger-200`| `border-danger-900`| `text-danger-600` | `text-danger-400`  |
| Info     | `border-blue-200`  | `border-blue-900`  | `text-blue-600`    | `text-blue-400`    |
| Khusus   | `border-purple-200`| `border-purple-900`| `text-purple-600`  | `text-purple-400`  |

**Rules:**
- Mobile 2 kolom: `grid-cols-2`
- Desktop 4 kolom: `sm:grid-cols-4` atau `md:grid-cols-4`
- Angka utama: `text-2xl font-bold`
- Label: `text-xs font-semibold uppercase tracking-wider`
- Icon dekoratif (opsional): `opacity-20` di pojok kanan

---

## 6. DATA TABLE (Desktop)

```blade
{{-- ✅ STANDARD TABLE — hidden di mobile, tampil di md+ --}}
<div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">

            {{-- THEAD --}}
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                        Kolom 1
                    </th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                        Aksi
                    </th>
                </tr>
            </thead>

            {{-- TBODY --}}
            <tbody class="bg-white dark:bg-zinc-900 divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($this->items as $item)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150">
                        {{-- Kolom teks utama --}}
                        <td class="px-4 py-3">
                            <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ $item->name }}</p>
                            <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5">{{ $item->sub }}</p>
                        </td>

                        {{-- Kolom badge --}}
                        <td class="px-4 py-3">
                            <flux:badge size="sm" color="{{ $colorMap[$item->status] }}">
                                {{ $item->status }}
                            </flux:badge>
                        </td>

                        {{-- Kolom aksi --}}
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="xs" variant="ghost" icon="eye"
                                    wire:click="openDetail({{ $item->id }})">Detail</flux:button>
                                <flux:button size="xs" variant="ghost" icon="pencil-square"
                                    wire:click="edit({{ $item->id }})">Edit</flux:button>
                                <flux:button size="xs" variant="ghost" icon="trash"
                                    class="text-danger-600 dark:text-danger-400 hover:text-danger-700 dark:hover:text-danger-300"
                                    wire:click="confirmDelete({{ $item->id }})"/>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="99" class="px-4 py-12">
                            {{-- EMPTY STATE --}}
                            <div class="flex flex-col items-center justify-center gap-2 text-zinc-400 dark:text-zinc-600">
                                <flux:icon.inbox class="size-10 opacity-40" />
                                <p class="text-sm">Belum ada data.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- PAGINATION --}}
    @if ($this->items->hasPages())
        <div class="px-4 py-3 border-t border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900">
            {{ $this->items->links() }}
        </div>
    @endif
</div>
```

**Table Rules:**
| Element       | Class wajib                                                                                         |
|---------------|-----------------------------------------------------------------------------------------------------|
| Wrapper outer | `hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm` |
| Wrapper inner | `overflow-x-auto`                                                                                   |
| `<table>`     | `min-w-full divide-y divide-zinc-200 dark:divide-zinc-700`                                          |
| `<thead>`     | `bg-zinc-50 dark:bg-zinc-800`                                                                       |
| `<th>`        | `px-4 py-3 text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider`        |
| `<tbody>`     | `bg-white dark:bg-zinc-900 divide-y divide-zinc-100 dark:divide-zinc-800`                          |
| `<tr>`        | `hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150`                        |
| `<td>` text   | `px-4 py-3 text-sm text-zinc-800 dark:text-zinc-200`                                               |
| `<td>` muted  | `text-xs text-zinc-400 dark:text-zinc-500`                                                          |
| `<td>` aksi   | `px-4 py-3 text-right`                                                                              |

---

## 7. MOBILE CARD (untuk menggantikan tabel di layar kecil)

```blade
{{-- ✅ MOBILE CARD GRID — tampil di mobile, hidden di md+ --}}
<div class="md:hidden grid grid-cols-1 gap-4">
    @forelse ($this->items as $item)
        <div class="relative flex flex-col p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

            {{-- Badge status di pojok kanan atas --}}
            <div class="absolute top-4 right-4">
                <flux:badge size="sm" color="green">Aktif</flux:badge>
            </div>

            {{-- Avatar + nama --}}
            <div class="flex items-center gap-3 mb-3">
                <div class="size-10 rounded-full bg-primary/10 flex items-center justify-center text-sm font-bold text-primary">
                    {{ $item->initials() }}
                </div>
                <div>
                    <p class="font-semibold text-zinc-800 dark:text-zinc-100">{{ $item->name }}</p>
                    <p class="text-xs text-zinc-400 dark:text-zinc-500">{{ $item->role }}</p>
                </div>
            </div>

            {{-- Data rows --}}
            <div class="space-y-2 text-sm text-zinc-600 dark:text-zinc-400 border-t border-zinc-100 dark:border-zinc-800 pt-3">
                <div class="flex justify-between">
                    <span class="text-zinc-400 dark:text-zinc-500">Lokasi</span>
                    <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $item->location }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-zinc-400 dark:text-zinc-500">Tanggal</span>
                    <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $item->date }}</span>
                </div>
            </div>

            {{-- Tombol aksi (mobile) --}}
            <div class="flex gap-2 mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                <button wire:click="openDetail({{ $item->id }})"
                    class="flex-1 py-2 rounded-lg bg-primary/10 hover:bg-primary/20 text-primary text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-primary/20 dark:hover:bg-primary/30">
                    <flux:icon.eye class="size-4" /> Detail
                </button>
                <button wire:click="edit({{ $item->id }})"
                    class="flex-1 py-2 rounded-lg bg-zinc-50 hover:bg-zinc-100 text-zinc-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.pencil-square class="size-4" /> Edit
                </button>
                <button wire:click="confirmDelete({{ $item->id }})"
                    class="flex-1 py-2 rounded-lg bg-danger-50 hover:bg-danger-100 text-danger-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors dark:bg-danger-900/20 dark:hover:bg-danger-900/40 dark:text-danger-400">
                    <flux:icon.trash class="size-4" /> Hapus
                </button>
            </div>
        </div>
    @empty
        <div class="flex flex-col items-center justify-center gap-2 py-12 text-zinc-400 dark:text-zinc-600">
            <flux:icon.inbox class="size-10 opacity-40" />
            <p class="text-sm">Belum ada data.</p>
        </div>
    @endforelse
</div>
```

**Mobile Card Rules:**
| Element             | Class                                                                                       |
|---------------------|---------------------------------------------------------------------------------------------|
| Grid wrapper        | `md:hidden grid grid-cols-1 gap-4`                                                          |
| Card container      | `relative flex flex-col p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm` |
| Avatar              | `size-10 rounded-full bg-primary/10 flex items-center justify-center text-sm font-bold text-primary` |
| Nama                | `font-semibold text-zinc-800 dark:text-zinc-100`                                            |
| Sub-info            | `text-xs text-zinc-400 dark:text-zinc-500`                                                  |
| Data row label      | `text-zinc-400 dark:text-zinc-500`                                                          |
| Data row value      | `font-medium text-zinc-700 dark:text-zinc-300`                                              |
| Divider             | `border-t border-zinc-100 dark:border-zinc-800`                                             |
| Button Detail       | `bg-primary/10 hover:bg-primary/20 text-primary ... dark:bg-primary/20 dark:hover:bg-primary/30` |
| Button Edit         | `bg-zinc-50 hover:bg-zinc-100 text-zinc-600 ... dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300` |
| Button Hapus        | `bg-danger-50 hover:bg-danger-100 text-danger-600 ... dark:bg-danger-900/20 dark:text-danger-400` |

---

## 8. BUTTONS

### Flux Button Variants
```blade
{{-- PRIMARY — aksi utama halaman (Tambah, Simpan, Submit) --}}
<flux:button variant="primary" icon="plus">Tambah Data</flux:button>

{{-- GHOST — aksi sekunder (Detail, Edit, Export) --}}
<flux:button variant="ghost" icon="eye">Detail</flux:button>
<flux:button variant="ghost" icon="pencil-square">Edit</flux:button>
<flux:button variant="ghost" icon="arrow-down-tray">Export</flux:button>

{{-- DANGER — aksi destruktif (konfirmasi di dalam modal) --}}
<flux:button variant="danger">Ya, Hapus</flux:button>

{{-- OUTLINE — alternatif neutral --}}
<flux:button variant="outline">Batal</flux:button>
```

### Sizes
```blade
{{-- Default: untuk modal footer, filter bar --}}
<flux:button variant="primary">Simpan</flux:button>

{{-- sm: untuk baris tabel desktop --}}
<flux:button size="sm" variant="ghost" icon="eye">Detail</flux:button>

{{-- xs: untuk baris tabel yang padat --}}
<flux:button size="xs" variant="ghost" icon="trash"/>
```

### Loading State (Wajib di semua tombol submit)
```blade
<flux:button wire:click="save" variant="primary" wire:loading.attr="disabled">
    <span wire:loading.remove wire:target="save">Simpan</span>
    <span wire:loading wire:target="save">Menyimpan...</span>
</flux:button>
```

### Tombol Delete (Hover color khusus)
```blade
{{-- Gunakan class tambahan untuk warna danger --}}
<flux:button size="xs" variant="ghost" icon="trash"
    class="text-danger-600 dark:text-danger-400 hover:text-danger-700 dark:hover:text-danger-300"
    wire:click="confirmDelete({{ $id }})"/>
```

---

## 9. BADGES / STATUS LABELS

Selalu gunakan `flux:badge`. Jangan custom `<span>` dengan class warna manual.

```blade
{{-- Flux Badge Colors Map --}}
<flux:badge color="green" size="sm">Aktif</flux:badge>      {{-- Selesai, Aktif, Approve --}}
<flux:badge color="amber" size="sm">Menunggu</flux:badge>   {{-- Pending, Draft --}}
<flux:badge color="blue" size="sm">Diproses</flux:badge>    {{-- In Progress --}}
<flux:badge color="red" size="sm">Nonaktif</flux:badge>     {{-- Error, Rejected --}}
<flux:badge color="zinc" size="sm">Label</flux:badge>       {{-- Neutral/Generic --}}
<flux:badge color="purple" size="sm">Khusus</flux:badge>    {{-- Special category --}}
```

### Status Color Map untuk Saran
```php
// Dari App\Models\Saran::statusColor()
'pending'  => 'amber'   // Menunggu
'diproses' => 'blue'    // Diproses
'selesai'  => 'green'   // Selesai
```

### Tahfidz / Label khusus inline (bukan status)
```blade
{{-- Untuk label inline di dalam teks/card --}}
<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold
    bg-emerald-100 dark:bg-emerald-900/30
    text-emerald-700 dark:text-emerald-400
    border border-emerald-200 dark:border-emerald-800">
    Tahfidz
</span>
```

---

## 10. MODALS

### Modal Create / Edit
```blade
<flux:modal wire:model="modalOpen" class="w-full max-w-lg">
    <div class="p-6 space-y-5">

        {{-- Header Modal --}}
        <div>
            <h3 class="text-base font-semibold text-zinc-800 dark:text-zinc-100">
                {{ $editId ? 'Edit Data' : 'Tambah Data Baru' }}
            </h3>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Isi form berikut dengan lengkap.</p>
        </div>

        {{-- Form Fields --}}
        <div class="space-y-4">
            <flux:field>
                <flux:label>Nama <span class="text-danger-600 dark:text-danger-400">*</span></flux:label>
                <flux:input wire:model="name" placeholder="Nama lengkap..." />
                <flux:error name="name" />
            </flux:field>

            {{-- Grid 2 kolom di desktop --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:field>
                    <flux:label>Tempat Lahir</flux:label>
                    <flux:input wire:model="birth_place" />
                    <flux:error name="birth_place" />
                </flux:field>
                <flux:field>
                    <flux:label>Tanggal Lahir</flux:label>
                    <flux:input type="date" wire:model="birth_date" />
                    <flux:error name="birth_date" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Bidang</flux:label>
                <flux:select wire:model="bidang" placeholder="Pilih bidang...">
                    <flux:select.option value="a">Pilihan A</flux:select.option>
                </flux:select>
                <flux:error name="bidang" />
            </flux:field>

            <flux:field>
                <flux:label>Deskripsi</flux:label>
                <flux:textarea wire:model="deskripsi" rows="4" placeholder="Tulis deskripsi..." />
                <flux:error name="deskripsi" />
            </flux:field>
        </div>

        {{-- Footer Tombol --}}
        <div class="flex justify-end gap-3 pt-4 border-t border-zinc-200 dark:border-zinc-700">
            <flux:button variant="ghost" wire:click="$set('modalOpen', false)">Batal</flux:button>
            <flux:button variant="primary" wire:click="save" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">{{ $editId ? 'Perbarui' : 'Simpan' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </flux:button>
        </div>
    </div>
</flux:modal>
```

### Modal Detail / View (Read-only)
```blade
<flux:modal wire:model="viewModalOpen" class="w-full max-w-lg">
    @if ($this->viewData)
        <div class="p-6 space-y-5">
            {{-- Header --}}
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-base font-semibold text-zinc-800 dark:text-zinc-100">{{ $this->viewData->name }}</h3>
                    <div class="flex items-center gap-2 mt-1.5">
                        <flux:badge size="sm" color="green">Aktif</flux:badge>
                        <span class="text-xs text-zinc-400">{{ $this->viewData->role }}</span>
                    </div>
                </div>
                <span class="text-xs text-zinc-400 shrink-0">{{ $this->viewData->created_at->format('d M Y') }}</span>
            </div>

            {{-- Data rows --}}
            <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-4 space-y-3">
                <div class="grid grid-cols-3 gap-2 text-sm">
                    <span class="text-zinc-500 dark:text-zinc-400">Label</span>
                    <span class="col-span-2 font-medium text-zinc-800 dark:text-zinc-200">: {{ $this->viewData->field }}</span>
                </div>
            </div>

            {{-- Info box (jika ada tanggapan / alert) --}}
            <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-lg p-4">
                <div class="flex items-center gap-2 mb-2">
                    <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" />
                    <p class="text-xs font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Info</p>
                </div>
                <p class="text-sm text-emerald-800 dark:text-emerald-300 leading-relaxed">Konten info</p>
            </div>

            {{-- Footer --}}
            <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('viewModalOpen', false)">Tutup</flux:button>
            </div>
        </div>
    @endif
</flux:modal>
```

### Modal Konfirmasi Hapus
```blade
<flux:modal wire:model="deleteModalOpen" class="w-full max-w-sm">
    <div class="p-6 space-y-4">
        <div class="flex items-center gap-3">
            <div class="size-10 rounded-full bg-danger-100 dark:bg-danger-900/30 flex items-center justify-center shrink-0">
                <flux:icon.exclamation-triangle class="size-5 text-danger-600 dark:text-danger-400" />
            </div>
            <div>
                <h3 class="font-semibold text-zinc-800 dark:text-zinc-100">Hapus Data?</h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">Tindakan ini tidak dapat dibatalkan.</p>
            </div>
        </div>
        <div class="flex justify-end gap-3 pt-4 border-t border-zinc-200 dark:border-zinc-700">
            <flux:button variant="ghost" wire:click="$set('deleteModalOpen', false)">Batal</flux:button>
            <flux:button variant="danger" wire:click="destroy" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="destroy">Ya, Hapus</span>
                <span wire:loading wire:target="destroy">Menghapus...</span>
            </flux:button>
        </div>
    </div>
</flux:modal>
```

**Modal Size Guide:**
| Konten                | Class max-width   |
|-----------------------|-------------------|
| Konfirmasi / Alert    | `max-w-sm`        |
| Form sederhana        | `max-w-md`        |
| Form lengkap / Detail | `max-w-lg`        |
| Form dengan grid 2 kol| `max-w-xl`        |
| Galeri / Preview      | `max-w-3xl`       |

---

## 11. FORM FIELDS

### Required Label
```blade
{{-- ✅ Asterisk dengan warna danger --}}
<flux:label>Nama <span class="text-danger-600 dark:text-danger-400">*</span></flux:label>
```

### Error Message (non-Flux error)
```blade
{{-- Untuk @error blade directive --}}
@error('field_name')
    <span class="text-danger-600 dark:text-danger-400 text-xs">{{ $message }}</span>
@enderror
```

### File Upload
```blade
<input type="file" wire:model="photo"
    class="block w-full text-sm text-zinc-500 dark:text-zinc-400
        file:mr-4 file:py-2 file:px-4
        file:rounded-full file:border-0
        file:text-sm file:font-semibold
        file:bg-primary/10 file:text-primary
        hover:file:bg-primary/20
        cursor-pointer" />
```

### Read-only Field (locked value)
```blade
{{-- Untuk field yang dikunci (misal: lokasi PJP kelompok) --}}
<div class="flex items-center gap-2 px-3 py-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-sm text-zinc-700 dark:text-zinc-300">
    <flux:icon.map-pin class="size-4 text-zinc-400 shrink-0" />
    <span class="font-medium">{{ $lockedValue }}</span>
</div>
<p class="text-xs text-zinc-400 dark:text-zinc-500 mt-1">Field ini dikunci secara otomatis.</p>
```

---

## 12. INFO BOXES / ALERT BOXES

```blade
{{-- ✅ Success / Tanggapan (Emerald) --}}
<div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-lg p-4">
    <div class="flex items-center gap-2 mb-2">
        <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" />
        <p class="text-xs font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Berhasil</p>
    </div>
    <p class="text-sm text-emerald-800 dark:text-emerald-300 leading-relaxed">Pesan berhasil.</p>
</div>

{{-- ✅ Warning / Menunggu (Amber) --}}
<div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4">
    <p class="text-sm text-amber-700 dark:text-amber-400 flex items-center gap-2">
        <flux:icon.clock class="size-4 shrink-0" /> Menunggu proses lebih lanjut.
    </p>
</div>

{{-- ✅ Danger / Error (Danger) --}}
<div class="bg-danger-50 dark:bg-danger-900/20 border border-danger-200 dark:border-danger-800 rounded-lg p-4">
    <p class="text-sm text-danger-700 dark:text-danger-400 flex items-center gap-2">
        <flux:icon.exclamation-triangle class="size-4 shrink-0" /> Terjadi kesalahan.
    </p>
</div>

{{-- ✅ Info / Netral (Cyan / Blue) --}}
<div class="bg-cyan-50 dark:bg-cyan-900/20 border border-cyan-200 dark:border-cyan-800 rounded-lg p-4">
    <p class="text-sm text-cyan-700 dark:text-cyan-400 flex items-center gap-2">
        <flux:icon.information-circle class="size-4 shrink-0" /> Informasi tambahan.
    </p>
</div>
```

---

## 13. TOAST NOTIFICATIONS

```php
// Dari dalam Livewire method — JANGAN gunakan alert() atau custom flash

// ✅ Success
Flux::toast(text: 'Data berhasil disimpan.', variant: 'success');

// ✅ Error / Danger
Flux::toast(text: 'Terjadi kesalahan.', variant: 'danger');

// ✅ Warning
Flux::toast(text: 'Perhatian!', variant: 'warning');

// Contoh lengkap di save():
public function save(): void {
    $this->validate([...]);
    Model::create([...]);
    $this->modalOpen = false;
    Flux::toast(text: 'Data berhasil ditambahkan.', variant: 'success');
}
```

---

## 14. EMPTY STATES

```blade
{{-- ✅ Standard Empty State --}}
<div class="flex flex-col items-center justify-center gap-3 py-12 text-zinc-400 dark:text-zinc-600">
    <flux:icon.inbox class="size-12 opacity-40" />
    <div class="text-center">
        <p class="text-sm font-medium">Belum ada data</p>
        <p class="text-xs text-zinc-400 dark:text-zinc-600 mt-1">Mulai dengan menambahkan data baru.</p>
    </div>
    {{-- Opsional: CTA --}}
    <flux:button size="sm" variant="ghost" wire:click="openCreate">Tambah sekarang</flux:button>
</div>
```

**Pilihan Icon untuk Empty State:**
- Data umum: `flux:icon.inbox`
- Dokumen: `flux:icon.document-text`
- User: `flux:icon.user-group`
- Chat/Saran: `flux:icon.chat-bubble-left-right`
- Gambar: `flux:icon.photo`
- Dana: `flux:icon.banknotes`

---

## 15. AVATAR / INISIAL USER

```blade
{{-- ✅ Avatar bulat dengan inisial --}}
<div class="size-9 rounded-full bg-primary/10 flex items-center justify-center text-sm font-bold text-primary">
    {{ $user->initials() }}
</div>

{{-- Variant ukuran: --}}
{{-- sm: size-7 text-xs --}}
{{-- md: size-9 text-sm (default) --}}
{{-- lg: size-12 text-base --}}
{{-- xl: size-16 text-lg --}}

{{-- Foto profil (jika ada): --}}
@if ($user->photo)
    <img src="{{ asset('storage/' . $user->photo) }}"
        class="size-9 rounded-full object-cover ring-2 ring-zinc-200 dark:ring-zinc-700" />
@else
    <div class="size-9 rounded-full bg-primary/10 flex items-center justify-center text-sm font-bold text-primary">
        {{ $user->initials() }}
    </div>
@endif
```

---

## 16. LINK / WHATSAPP / EXTERNAL

```blade
{{-- ✅ Link Whatsapp --}}
<a href="https://wa.me/{{ $item->whatsapp }}" target="_blank"
    class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 hover:underline text-sm">
    <flux:icon.phone class="size-3.5" /> {{ $item->whatsapp }}
</a>

{{-- ✅ Link teks biasa --}}
<a href="{{ $url }}" class="text-primary hover:underline hover:text-primary-dark dark:hover:text-primary/80">
    Klik di sini
</a>
```

---

## 17. TYPOGRAPHY SCALE

| Level            | Class                                  | Penggunaan                         |
|------------------|----------------------------------------|------------------------------------|
| Page Title       | `text-2xl font-bold`                   | `<h1>` setiap halaman              |
| Section Title    | `text-lg font-semibold`                | Sub-section heading                |
| Card Title       | `text-base font-semibold`              | Modal title, card heading          |
| Body / Field     | `text-sm`                              | Default teks                       |
| Label / Tag      | `text-xs font-semibold uppercase`      | Tabel header, label group          |
| Micro            | `text-[10px] font-bold uppercase`      | Badge dalam card mobile, sub-label |
| Stat Number      | `text-2xl font-bold` atau `text-3xl`   | Angka di stat card                 |

---

## 18. SPACING SCALE

| Level        | Value   | Penggunaan                                      |
|--------------|---------|-------------------------------------------------|
| `gap-1`      | 4px     | Antar icon+teks, antar badge                    |
| `gap-2`      | 8px     | Antar elemen dalam satu baris                   |
| `gap-3`      | 12px    | Filter bar items                                |
| `gap-4`      | 16px    | Grid kolom, form fields                         |
| `gap-6`      | 24px    | Antar section dalam halaman (**page-level gap**)|
| `p-3`        | 12px    | Padding card kecil / info box inline            |
| `p-4`        | 16px    | Padding filter bar, info box                    |
| `p-5`        | 20px    | Padding mobile card                             |
| `p-6`        | 24px    | Padding modal content                           |
| `px-4 py-3`  | -       | Padding sel tabel                               |
| `px-3 py-2`  | -       | Padding input kecil                             |

---

## 19. BORDER RADIUS SCALE

| Token         | Penggunaan                                         |
|---------------|----------------------------------------------------|
| `rounded`     | Badge inline (`text-[10px]`)                       |
| `rounded-lg`  | Input, tombol mobile, info box, read-only field    |
| `rounded-xl`  | Card, tabel wrapper, modal (default), filter bar   |
| `rounded-full`| Avatar, tombol ikon bulat, badge pill              |

---

## 20. SHADOW

Semua card, tabel, dan filter bar menggunakan `shadow-sm`. Jangan gunakan `shadow-md` atau lebih besar kecuali untuk modal/dropdown system.

---

## 21. PATTERN: DUAL VIEW (Table + Card)

Pola ini **wajib** digunakan untuk semua halaman dengan data list:

```blade
{{-- ✅ Table: hidden di mobile, tampil di md+ --}}
<div class="hidden md:block ...">
    <table>...</table>
</div>

{{-- ✅ Card Grid: tampil di mobile, hidden di md+ --}}
<div class="md:hidden grid grid-cols-1 gap-4">
    ...
</div>
```

Jangan menampilkan tabel horizontal di layar kecil — akan overflow. Selalu gunakan card grid untuk mobile.

---

## 22. POLA LIVEWIRE YANG WAJIB DIIKUTI

### Polling: DILARANG
```blade
{{-- ❌ JANGAN --}}
<div wire:poll.5s>...</div>

{{-- ✅ Gunakan event dispatch sebagai gantinya --}}
$dispatch('data-updated');
```

### Computed Properties: Wajib untuk data query
```php
#[Computed]
public function items()
{
    return Model::query()
        ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
        ->paginate(10);
}
```

### Reset computed setelah mutasi
```php
public function save(): void {
    // ... simpan data
    unset($this->items); // wajib reset computed setelah create/update/delete
}
```

### Pagination reset saat filter berubah
```php
public function updatedSearch(): void { $this->resetPage(); }
public function updatedFilterStatus(): void { $this->resetPage(); }
```

---

## 23. ICON REFERENCE (Heroicons via Flux)

Gunakan format `flux:icon.{name}` atau `<flux:icon icon="{name}" />`.

| Fungsi           | Icon name                    |
|------------------|------------------------------|
| Tambah / Plus    | `plus`                       |
| Edit             | `pencil-square`              |
| Hapus            | `trash`                      |
| Detail / Lihat   | `eye`                        |
| Cari             | `magnifying-glass`           |
| Filter           | `funnel`                     |
| Download         | `arrow-down-tray`            |
| Upload           | `arrow-up-tray`              |
| User tunggal     | `user`                       |
| Group user       | `user-group` atau `users`    |
| Lokasi           | `map-pin`                    |
| Kalender         | `calendar-days`              |
| Telepon/WA       | `phone`                      |
| Dokumen          | `document-text`              |
| Berhasil         | `check-circle`               |
| Peringatan       | `exclamation-triangle`       |
| Info             | `information-circle`         |
| Jam / Pending    | `clock`                      |
| Inbox kosong     | `inbox`                      |
| Dana / Uang      | `banknotes`                  |
| Saran / Chat     | `chat-bubble-left-right`     |
| Foto             | `photo` atau `camera`        |
| Bintang          | `star`                       |
| Akademik         | `academic-cap`               |
| Briefcase        | `briefcase`                  |
| Buku             | `book-open`                  |

---

## 24. CHECKLIST REVIEW KOMPONEN

Sebelum menyelesaikan penulisan/perbaikan komponen, pastikan:

- [ ] Setiap class warna memiliki pasangan `dark:` (kecuali zinc dan primary yang sudah contextual)
- [ ] Tabel menggunakan pola `hidden md:block` + card mobile `md:hidden`
- [ ] Tidak ada `wire:poll` di komponen manapun
- [ ] Tombol submit menggunakan `wire:loading.attr="disabled"` dan teks loading
- [ ] Error messages menggunakan `text-danger-600 dark:text-danger-400`
- [ ] Label required menggunakan `<span class="text-danger-600 dark:text-danger-400">*</span>`
- [ ] Tombol hapus menggunakan `variant="danger"` (dalam modal konfirmasi) atau class `text-danger-*`
- [ ] Modal delete menggunakan icon `exclamation-triangle` dalam circle `bg-danger-100 dark:bg-danger-900/30`
- [ ] Toast menggunakan `Flux::toast(text: '...', variant: 'success/danger/warning')`
- [ ] Avatar menggunakan pattern `bg-primary/10 text-primary` dengan `initials()`
- [ ] WA link menggunakan `text-emerald-600 dark:text-emerald-400`
- [ ] Filter bar dalam `bg-white dark:bg-zinc-900 rounded-xl border ... shadow-sm`
- [ ] Page wrapper dimulai dengan `<div class="flex flex-col gap-6">`
- [ ] Computed property di-`unset` setelah mutasi
- [ ] `resetPage()` dipanggil di semua `updated*()` filter methods

---

## 25. ANTI-PATTERNS (JANGAN LAKUKAN)

```blade
{{-- ❌ Warna tanpa dark pair --}}
<p class="text-green-600">Berhasil</p>

{{-- ❌ Custom badge/label --}}
<span class="bg-yellow-100 text-yellow-800 px-2 rounded">Pending</span>

{{-- ❌ Alert box tanpa dark --}}
<div class="bg-red-50 border border-red-200 text-red-700">Error!</div>

{{-- ❌ Tombol hapus tanpa warna danger --}}
<flux:button wire:click="delete">Hapus</flux:button>

{{-- ❌ Tabel tanpa mobile fallback --}}
<div><table>...</table></div>  {{-- overflow di mobile! --}}

{{-- ❌ Polling --}}
<div wire:poll.5s="loadData">...</div>

{{-- ❌ wire:poll.5s di global layout --}}
{{-- Sudah ada bug ini di download-badge.blade.php — jangan diulangi --}}

{{-- ❌ Inline style --}}
<div style="background: #1E56A0">...</div>

{{-- ❌ Tidak reset computed setelah save --}}
public function save() {
    Model::create([...]);
    // LUPA: unset($this->items);  ← data tidak refresh!
}

{{-- ❌ Magic number spacing --}}
<div class="gap-[18px] p-[13px]">...</div>  {{-- Gunakan scale resmi --}}
```

---

*Dokumen ini dibuat berdasarkan audit langsung seluruh komponen di `resources/views/livewire/`.*
*Diperbarui: April 2026 | Versi: 1.0*
