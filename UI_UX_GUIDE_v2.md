# UI/UX DESIGN GUIDE — web-ppg-main
# Panduan untuk AI Agent dalam memperbaiki dan membangun komponen UI
# Versi 2.0 — Mobile Complete Edition

> **Stack**: Laravel 11 + Livewire Volt + Flux UI + Tailwind CSS v4
> **Font**: Instrument Sans
> **Mode**: Light & Dark (auto via `localStorage`)
> **Breakpoints**: Mobile-first. `sm` = 640px · `md` = 768px · `lg` = 1024px

---

## 0. PRINSIP UTAMA

1. **Mobile-first** — Tulis class dasar untuk layar kecil (≥360px), tambahkan `sm:` / `md:` / `lg:` untuk layar lebih besar.
2. **Dual-mode wajib** — Setiap warna harus punya pasangan `dark:`. Tidak ada class warna tanpa dark variant.
3. **Touch-safe** — Setiap elemen interaktif (tombol, link, input) harus berukuran minimal **44×44px** agar mudah disentuh dengan jari.
4. **No zoom on input** — Semua `<input>` dan `<textarea>` harus ukuran font minimal `text-base` (16px) di mobile agar iOS tidak auto-zoom.
5. **Flux UI first** — Pakai `flux:button`, `flux:badge`, `flux:modal` sebelum custom komponen.
6. **Token zinc = brand** — Zinc sudah di-override ke palet biru brand di `app.css`. Gunakan zinc dengan percaya diri.
7. **No hardcoded color tanpa dark:** — `text-green-600` tanpa `dark:text-green-400` adalah bug.

---

## 1. DESIGN TOKENS (dari `resources/css/app.css`)

### Brand Colors
```
--color-primary:      #1E56A0   → Biru brand (CTA, link, hover)
--color-primary-dark: #163172   → Biru gelap (hover state)
--color-accent:       #1E56A0 (light) / #ffffff (dark)
```

### Zinc Palette — BUKAN abu-abu biasa, sudah di-override ke biru brand
| Token     | Light Mode Value     | Dark Mode Value       | Peran                       |
|-----------|----------------------|-----------------------|-----------------------------|
| zinc-50   | `#F6F6F6`            | —                     | Background halaman utama    |
| zinc-100  | `#D6E4F0`            | —                     | Background card / sidebar   |
| zinc-200  | `#BFD3E6`            | —                     | Border default              |
| zinc-300  | `#94B5D6`            | —                     | Placeholder / disabled      |
| zinc-400  | `#6A96C2`            | —                     | Muted text / icon           |
| zinc-500  | `#4576AB`            | —                     | Secondary text / hint       |
| zinc-600  | `#1E56A0`            | —                     | Body text (= brand!)        |
| zinc-700  | `#163172`            | —                     | Strong text / label         |
| zinc-800  | —                    | `oklch(26.9% 0 0)`    | Card bg (dark)              |
| zinc-900  | —                    | `oklch(20.5% 0 0)`    | Page bg (dark)              |
| zinc-950  | —                    | `oklch(15% 0 0)`      | Deepest dark                |

### Semantic Color Map (selalu pasangkan dark:)
| Tujuan       | Light                   | Dark                        | Penggunaan                        |
|--------------|-------------------------|-----------------------------|-----------------------------------|
| Success      | `text-emerald-600`      | `dark:text-emerald-400`     | Selesai, aktif, WA link           |
| Success BG   | `bg-emerald-50`         | `dark:bg-emerald-900/20`    | Info box sukses, tanggapan        |
| Warning      | `text-amber-600`        | `dark:text-amber-400`       | Pending, menunggu                 |
| Warning BG   | `bg-amber-50`           | `dark:bg-amber-900/20`      | Info box peringatan               |
| Danger       | `text-danger-600`       | `dark:text-danger-400`      | Error, hapus, reject              |
| Danger BG    | `bg-danger-50`          | `dark:bg-danger-900/20`     | Modal hapus, error box            |
| Info         | `text-cyan-600`         | `dark:text-cyan-400`        | Diproses, info netral             |
| Info BG      | `bg-cyan-50`            | `dark:bg-cyan-900/20`       | Info box netral                   |
| Money In     | `text-emerald-600`      | `dark:text-emerald-400`     | Pemasukan dana                    |
| Money Out    | `text-danger-600`       | `dark:text-danger-400`      | Pengeluaran dana                  |
| Special      | `text-purple-600`       | `dark:text-purple-400`      | Kategori khusus, highlight        |

---

## 2. BREAKPOINT & VIEWPORT

### Breakpoint Reference
| Prefix | Min Width | Target Device         |
|--------|-----------|-----------------------|
| (none) | 0px       | Mobile portrait ≥360px|
| `sm:`  | 640px     | Mobile landscape / tablet kecil |
| `md:`  | 768px     | Tablet / desktop kecil |
| `lg:`  | 1024px    | Desktop               |
| `xl:`  | 1280px    | Desktop lebar (jarang dipakai) |

### Mobile Viewport Notes
- Lebar minimum yang didukung: **360px** (HP low-end umum di Indonesia)
- Lebar aman untuk layout 2-kolom: **≥375px** (iPhone SE)
- Sidebar project ini lebar **288px** (`w-72`) — di mobile disembunyikan otomatis via Flux

---

## 3. TOUCH TARGET SIZE (WAJIB)

Semua elemen interaktif harus dapat disentuh dengan nyaman oleh jari.

| Elemen                  | Minimum Size     | Implementasi                                  |
|-------------------------|------------------|-----------------------------------------------|
| Tombol aksi utama       | 44×44px          | `flux:button` default sudah memenuhi          |
| Tombol ghost / icon     | 44×44px          | Tambah `class="min-h-11 min-w-11"` jika perlu |
| Link navigasi sidebar   | 44px tinggi      | Flux navlist item sudah memenuhi              |
| Input / Select          | 44px tinggi      | Flux input default sudah memenuhi             |
| Tombol aksi mobile card | 40px tinggi min  | Gunakan `py-2.5` (40px) minimum               |
| Checkbox / Radio        | 44×44px area klik| Gunakan wrapper `<label>` yang cukup besar    |

```blade
{{-- ✅ Tombol icon yang cukup untuk disentuh --}}
<flux:button size="sm" variant="ghost" icon="eye" class="min-h-11 min-w-11" />

{{-- ✅ Tombol mobile card — py-2.5 = 40px minimum --}}
<button class="flex-1 py-2.5 rounded-lg bg-primary/10 text-primary text-sm font-semibold
    flex items-center justify-center gap-2 transition-colors
    dark:bg-primary/20 dark:hover:bg-primary/30 active:scale-95">
    <flux:icon.eye class="size-4" /> Detail
</button>
```

---

## 4. FONT SIZE & NO-ZOOM RULE

iOS Safari akan auto-zoom halaman jika `font-size` input `< 16px`. Ini merusak UX mobile.

### Rule Ketat untuk Input di Mobile
```blade
{{-- ✅ Flux input sudah handle ini secara internal --}}
<flux:input wire:model="name" placeholder="Nama..." />
<flux:select wire:model="status">...</flux:select>
<flux:textarea wire:model="isi" />

{{-- ✅ Custom input (jika terpaksa tidak pakai Flux) — wajib text-base --}}
<input type="text" wire:model="name"
    class="w-full text-base rounded-lg border border-zinc-200 dark:border-zinc-700
           bg-white dark:bg-zinc-900 dark:text-zinc-100
           px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/50" />

{{-- ❌ JANGAN — text-sm pada custom input akan auto-zoom di iOS --}}
<input type="text" class="text-sm border ..." />
```

### Typography Scale — Mobile vs Desktop
| Level            | Mobile         | Desktop        | Penggunaan                         |
|------------------|----------------|----------------|------------------------------------|
| Page Title       | `text-xl`      | `md:text-2xl`  | `<h1>` setiap halaman              |
| Section Title    | `text-base`    | `md:text-lg`   | Sub-section heading                |
| Card Title       | `text-sm`      | `text-base`    | Modal title, card heading          |
| Body / Data      | `text-sm`      | `text-sm`      | Teks umum (sama di semua ukuran)   |
| Label / Tag      | `text-xs`      | `text-xs`      | Tabel header, label group          |
| Micro            | `text-[10px]`  | `text-[10px]`  | Badge dalam card mobile            |
| Stat Number      | `text-2xl`     | `text-2xl`     | Angka di stat card                 |

```blade
{{-- ✅ Page title yang responsif --}}
<h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
    Judul Halaman
</h1>
```

---

## 5. LAYOUT HALAMAN (Page Wrapper)

```blade
{{-- ✅ WAJIB: Semua halaman mulai dengan ini --}}
<div class="flex flex-col gap-6">
    {{-- Section 1: Header --}}
    {{-- Section 2: Filter / Search --}}
    {{-- Section 3: Konten Utama --}}
</div>
```

**Gap antar section**: selalu `gap-6` (24px).

---

## 6. PAGE HEADER

```blade
{{-- ✅ STANDARD PAGE HEADER — responsif mobile --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
            Judul Halaman
        </h1>
        <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
            Deskripsi singkat halaman.
        </p>
    </div>
    {{-- Di mobile: tombol full-width; di sm+: auto-width --}}
    <flux:button wire:click="openCreate" variant="primary" icon="plus"
        class="w-full sm:w-auto justify-center sm:justify-start">
        Tambah Data
    </flux:button>
</div>
```

**Mobile rules tambahan:**
- `h1` di mobile: `text-xl` (bukan text-2xl agar tidak terpotong di 360px)
- Tombol di mobile: `w-full justify-center` agar full-width dan teks terpusat
- Gap: `gap-3` di mobile, `sm:gap-4` di desktop

---

## 7. FILTER / SEARCH BAR

```blade
{{-- ✅ FILTER BAR — mobile stacked, desktop inline --}}
<div class="flex flex-col sm:flex-row gap-3
    bg-white dark:bg-zinc-900
    p-4 rounded-xl
    border border-zinc-200 dark:border-zinc-700
    shadow-sm">

    {{-- Search: full width di mobile, flex-1 di desktop --}}
    <flux:input
        wire:model.live.debounce.400ms="search"
        placeholder="Cari..."
        icon="magnifying-glass"
        class="w-full sm:flex-1"
    />

    {{-- Filters row: di mobile sejajar dalam row, di desktop tetap inline --}}
    <div class="flex gap-3 sm:contents">
        <flux:select wire:model.live="filterStatus"
            class="flex-1 sm:w-44 sm:flex-none"
            placeholder="Semua Status">
            <flux:select.option value="">Semua</flux:select.option>
        </flux:select>

        <flux:button variant="ghost" icon="arrow-down-tray"
            class="shrink-0 px-3 sm:px-4">
            <span class="hidden sm:inline">Export</span>
        </flux:button>
    </div>
</div>
```

**Mobile-specific rules:**
- Input selalu full-width di mobile (`w-full`)
- Filter select dan tombol bisa disejajarkan dalam satu row di mobile (flex gap-3)
- Label tombol export bisa disembunyikan di mobile (`hidden sm:inline`) — tampilkan hanya icon
- Jangan pasang lebih dari 2 filter select dalam satu baris di mobile (akan terlalu sempit)

---

## 8. STAT CARDS / SUMMARY CARDS

```blade
{{-- ✅ STAT CARDS — 2 kolom di mobile, 4 kolom di desktop --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">

    {{-- Card Total (Neutral) --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl
        border border-zinc-200 dark:border-zinc-700
        p-3 sm:p-4 shadow-sm">
        <p class="text-[10px] sm:text-xs text-zinc-500 dark:text-zinc-400
            font-semibold uppercase tracking-wider truncate">Total</p>
        <p class="text-xl sm:text-2xl font-bold text-zinc-800 dark:text-zinc-100 mt-1">
            {{ $total }}
        </p>
    </div>

    {{-- Card Pending (Amber) --}}
    <div class="bg-amber-50 dark:bg-amber-900/20 rounded-xl
        border border-amber-200 dark:border-amber-800
        p-3 sm:p-4 shadow-sm">
        <p class="text-[10px] sm:text-xs text-amber-600 dark:text-amber-400
            font-semibold uppercase tracking-wider truncate">Menunggu</p>
        <p class="text-xl sm:text-2xl font-bold text-amber-700 dark:text-amber-300 mt-1">
            {{ $pending }}
        </p>
    </div>

    {{-- Card Proses (Cyan) --}}
    <div class="bg-cyan-50 dark:bg-cyan-900/20 rounded-xl
        border border-cyan-200 dark:border-cyan-800
        p-3 sm:p-4 shadow-sm">
        <p class="text-[10px] sm:text-xs text-cyan-600 dark:text-cyan-400
            font-semibold uppercase tracking-wider truncate">Diproses</p>
        <p class="text-xl sm:text-2xl font-bold text-cyan-700 dark:text-cyan-300 mt-1">
            {{ $processing }}
        </p>
    </div>

    {{-- Card Selesai (Emerald) --}}
    <div class="bg-emerald-50 dark:bg-emerald-900/20 rounded-xl
        border border-emerald-200 dark:border-emerald-800
        p-3 sm:p-4 shadow-sm">
        <p class="text-[10px] sm:text-xs text-emerald-600 dark:text-emerald-400
            font-semibold uppercase tracking-wider truncate">Selesai</p>
        <p class="text-xl sm:text-2xl font-bold text-emerald-700 dark:text-emerald-300 mt-1">
            {{ $done }}
        </p>
    </div>
</div>
```

**Mobile-specific rules:**
- Grid: `grid-cols-2` di mobile (jangan 1 kolom — terlalu panjang)
- Padding: `p-3` di mobile, `sm:p-4` di desktop
- Label text: `text-[10px]` di mobile, `sm:text-xs` di desktop
- Angka: `text-xl` di mobile, `sm:text-2xl` di desktop
- Tambah `truncate` pada label agar tidak overflow di 360px

### Warna Stat Card (semua varian)
| Jenis        | BG Light          | BG Dark              | Border Light         | Border Dark          | Text Light        | Text Dark         |
|--------------|-------------------|----------------------|----------------------|----------------------|-------------------|-------------------|
| Neutral      | `bg-white`        | `dark:bg-zinc-900`   | `border-zinc-200`    | `dark:border-zinc-700`| `text-zinc-800`  | `dark:text-zinc-100` |
| Pending      | `bg-amber-50`     | `dark:bg-amber-900/20`| `border-amber-200`  | `dark:border-amber-800`| `text-amber-700` | `dark:text-amber-300` |
| Proses       | `bg-cyan-50`      | `dark:bg-cyan-900/20`| `border-cyan-200`   | `dark:border-cyan-800`| `text-cyan-700`  | `dark:text-cyan-300` |
| Selesai      | `bg-emerald-50`   | `dark:bg-emerald-900/20`| `border-emerald-200`| `dark:border-emerald-800`| `text-emerald-700`| `dark:text-emerald-300` |
| Pemasukan    | `bg-emerald-50`   | `dark:bg-emerald-900/20`| `border-emerald-200`| `dark:border-emerald-900`| `text-emerald-600`| `dark:text-emerald-400` |
| Pengeluaran  | `bg-danger-50`    | `dark:bg-danger-900/20`| `border-danger-200` | `dark:border-danger-900`| `text-danger-600`| `dark:text-danger-400` |
| Info         | `bg-blue-50`      | `dark:bg-blue-900/20`| `border-blue-200`   | `dark:border-blue-900`| `text-blue-600`  | `dark:text-blue-400` |
| Khusus       | `bg-purple-50`    | `dark:bg-purple-900/20`| `border-purple-200`| `dark:border-purple-900`| `text-purple-600`| `dark:text-purple-400` |

---

## 9. DATA TABLE (Desktop Only)

Tabel **hanya** ditampilkan di `md` ke atas. Selalu diikuti Mobile Card di bawahnya.

```blade
{{-- ✅ TABEL — hidden di mobile, tampil di md+ --}}
<div class="hidden md:block overflow-hidden rounded-xl
    border border-zinc-200 dark:border-zinc-700 shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">

            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold
                        text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                        Kolom
                    </th>
                    <th class="px-4 py-3 text-right text-xs font-semibold
                        text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">
                        Aksi
                    </th>
                </tr>
            </thead>

            <tbody class="bg-white dark:bg-zinc-900
                divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($this->items as $item)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50
                        transition-colors duration-150">
                        <td class="px-4 py-3">
                            <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">
                                {{ $item->name }}
                            </p>
                            <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5">
                                {{ $item->sub }}
                            </p>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="xs" variant="ghost" icon="eye"
                                    wire:click="openDetail({{ $item->id }})">
                                    Detail
                                </flux:button>
                                <flux:button size="xs" variant="ghost" icon="pencil-square"
                                    wire:click="edit({{ $item->id }})">
                                    Edit
                                </flux:button>
                                <flux:button size="xs" variant="ghost" icon="trash"
                                    class="text-danger-600 dark:text-danger-400
                                           hover:text-danger-700 dark:hover:text-danger-300"
                                    wire:click="confirmDelete({{ $item->id }})" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="99" class="px-4 py-16">
                            <div class="flex flex-col items-center justify-center gap-3
                                text-zinc-400 dark:text-zinc-600">
                                <flux:icon.inbox class="size-12 opacity-40" />
                                <p class="text-sm">Belum ada data.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($this->items->hasPages())
        <div class="px-4 py-3 border-t border-zinc-200 dark:border-zinc-700
            bg-white dark:bg-zinc-900">
            {{ $this->items->links() }}
        </div>
    @endif
</div>
```

### Table Class Reference
| Element        | Class wajib                                                                                          |
|----------------|------------------------------------------------------------------------------------------------------|
| Outer wrapper  | `hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm`  |
| Scroll wrapper | `overflow-x-auto`                                                                                    |
| `<table>`      | `min-w-full divide-y divide-zinc-200 dark:divide-zinc-700`                                           |
| `<thead>`      | `bg-zinc-50 dark:bg-zinc-800`                                                                        |
| `<th>`         | `px-4 py-3 text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider`         |
| `<tbody>`      | `bg-white dark:bg-zinc-900 divide-y divide-zinc-100 dark:divide-zinc-800`                           |
| `<tr>`         | `hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150`                         |
| `<td>` utama   | `px-4 py-3 text-sm font-medium text-zinc-800 dark:text-zinc-100`                                    |
| `<td>` muted   | `text-xs text-zinc-400 dark:text-zinc-500`                                                           |
| `<td>` aksi    | `px-4 py-3 text-right`                                                                               |

---

## 10. MOBILE CARD (Pengganti Tabel di Mobile)

```blade
{{-- ✅ MOBILE CARD GRID — md:hidden --}}
<div class="md:hidden grid grid-cols-1 gap-4">
    @forelse ($this->items as $item)
        <div class="relative flex flex-col p-4 sm:p-5
            bg-white dark:bg-zinc-900 rounded-xl
            border border-zinc-200 dark:border-zinc-700 shadow-sm">

            {{-- Badge status: pojok kanan atas --}}
            <div class="absolute top-4 right-4">
                <flux:badge size="sm" color="green">Aktif</flux:badge>
            </div>

            {{-- Avatar + nama --}}
            <div class="flex items-center gap-3 mb-3 pr-16">
                {{-- pr-16: beri ruang untuk badge di kanan --}}
                <div class="size-10 shrink-0 rounded-full bg-primary/10
                    flex items-center justify-center
                    text-sm font-bold text-primary">
                    {{ $item->initials() }}
                </div>
                <div class="min-w-0">
                    {{-- min-w-0 penting agar truncate bekerja di flexbox --}}
                    <p class="font-semibold text-sm text-zinc-800 dark:text-zinc-100
                        truncate">
                        {{ $item->name }}
                    </p>
                    <p class="text-xs text-zinc-400 dark:text-zinc-500 truncate">
                        {{ $item->role }}
                    </p>
                </div>
            </div>

            {{-- Data rows --}}
            <div class="space-y-2 text-sm
                border-t border-zinc-100 dark:border-zinc-800 pt-3">
                <div class="flex justify-between items-baseline gap-2">
                    <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">
                        Lokasi
                    </span>
                    <span class="font-medium text-xs text-zinc-700 dark:text-zinc-300
                        text-right truncate">
                        {{ $item->location }}
                    </span>
                </div>
                <div class="flex justify-between items-baseline gap-2">
                    <span class="text-xs text-zinc-400 dark:text-zinc-500 shrink-0">
                        Tanggal
                    </span>
                    <span class="font-medium text-xs text-zinc-700 dark:text-zinc-300
                        text-right">
                        {{ $item->created_at->format('d M Y') }}
                    </span>
                </div>
            </div>

            {{-- Action Buttons: TOUCH-SAFE (min 44px height) --}}
            <div class="flex gap-2 mt-4 pt-3
                border-t border-zinc-100 dark:border-zinc-800">
                <button wire:click="openDetail({{ $item->id }})"
                    class="flex-1 min-h-11 rounded-lg
                        bg-primary/10 hover:bg-primary/20 active:bg-primary/30
                        text-primary text-xs font-semibold
                        flex items-center justify-center gap-1.5
                        transition-colors
                        dark:bg-primary/20 dark:hover:bg-primary/30">
                    <flux:icon.eye class="size-3.5 shrink-0" /> Detail
                </button>
                <button wire:click="edit({{ $item->id }})"
                    class="flex-1 min-h-11 rounded-lg
                        bg-zinc-50 hover:bg-zinc-100 active:bg-zinc-200
                        text-zinc-600 text-xs font-semibold
                        flex items-center justify-center gap-1.5
                        transition-colors
                        dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.pencil-square class="size-3.5 shrink-0" /> Edit
                </button>
                <button wire:click="confirmDelete({{ $item->id }})"
                    class="flex-1 min-h-11 rounded-lg
                        bg-danger-50 hover:bg-danger-100 active:bg-danger-200
                        text-danger-600 text-xs font-semibold
                        flex items-center justify-center gap-1.5
                        transition-colors
                        dark:bg-danger-900/20 dark:hover:bg-danger-900/40
                        dark:text-danger-400">
                    <flux:icon.trash class="size-3.5 shrink-0" /> Hapus
                </button>
            </div>
        </div>
    @empty
        <div class="flex flex-col items-center justify-center gap-3
            py-16 text-zinc-400 dark:text-zinc-600">
            <flux:icon.inbox class="size-12 opacity-40" />
            <p class="text-sm">Belum ada data.</p>
        </div>
    @endforelse

    {{-- Pagination mobile --}}
    @if ($this->items->hasPages())
        <div class="mt-2">{{ $this->items->links() }}</div>
    @endif
</div>
```

### Mobile Card Class Reference
| Element              | Class                                                                                         |
|----------------------|-----------------------------------------------------------------------------------------------|
| Grid wrapper         | `md:hidden grid grid-cols-1 gap-4`                                                            |
| Card container       | `relative flex flex-col p-4 sm:p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm` |
| Badge position       | `absolute top-4 right-4`                                                                      |
| Avatar               | `size-10 shrink-0 rounded-full bg-primary/10 flex items-center justify-center text-sm font-bold text-primary` |
| Nama wrapper         | `min-w-0` ← **wajib** agar `truncate` bekerja di flexbox                                     |
| Nama                 | `font-semibold text-sm text-zinc-800 dark:text-zinc-100 truncate`                            |
| Sub-info             | `text-xs text-zinc-400 dark:text-zinc-500 truncate`                                          |
| Data row label       | `text-xs text-zinc-400 dark:text-zinc-500 shrink-0`                                          |
| Data row value       | `font-medium text-xs text-zinc-700 dark:text-zinc-300 text-right truncate`                   |
| Divider              | `border-t border-zinc-100 dark:border-zinc-800`                                              |
| Action wrapper       | `flex gap-2`                                                                                  |
| Button (all)         | `flex-1 min-h-11 rounded-lg text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors` |
| Button Detail        | `bg-primary/10 hover:bg-primary/20 active:bg-primary/30 text-primary dark:bg-primary/20 dark:hover:bg-primary/30` |
| Button Edit          | `bg-zinc-50 hover:bg-zinc-100 active:bg-zinc-200 text-zinc-600 dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300` |
| Button Hapus         | `bg-danger-50 hover:bg-danger-100 active:bg-danger-200 text-danger-600 dark:bg-danger-900/20 dark:hover:bg-danger-900/40 dark:text-danger-400` |

**Mobile Card Rules Penting:**
- `min-h-11` (44px) wajib pada semua action button — ini touch target minimum
- `active:` state wajib ada untuk feedback sentuhan
- `shrink-0` pada icon dan label agar tidak terpotong di flex container
- `min-w-0` pada teks container agar `truncate` bekerja
- `pr-16` pada nama area jika ada badge absolute di kanan

---

## 11. DUAL VIEW PATTERN (WAJIB untuk semua halaman list)

```blade
{{-- ✅ POLA WAJIB: Table (desktop) + Card (mobile) --}}

{{-- Desktop table --}}
<div class="hidden md:block ...">
    <table>...</table>
</div>

{{-- Mobile card --}}
<div class="md:hidden ...">
    ...card grid...
</div>
```

**Larangan:**
- ❌ Jangan tampilkan `<table>` tanpa `hidden md:block` — overflow di mobile
- ❌ Jangan hanya buat satu view tanpa fallback
- ❌ Jangan gunakan `overflow-x-auto` pada tabel tanpa membungkusnya dengan `hidden md:block` juga

---

## 12. BUTTONS

### Flux Button Variants
```blade
{{-- PRIMARY — aksi utama (Tambah, Simpan) --}}
<flux:button variant="primary" icon="plus"
    class="w-full sm:w-auto justify-center sm:justify-start">
    Tambah Data
</flux:button>

{{-- GHOST — aksi sekunder (Detail, Edit, Export) --}}
<flux:button variant="ghost" icon="eye">Detail</flux:button>

{{-- DANGER — konfirmasi hapus (dalam modal) --}}
<flux:button variant="danger">Ya, Hapus</flux:button>

{{-- OUTLINE — alternatif neutral --}}
<flux:button variant="outline">Batal</flux:button>
```

### Size Guide
| Size      | Height | Penggunaan                              |
|-----------|--------|-----------------------------------------|
| (default) | ~44px  | Modal footer, page header, filter bar   |
| `sm`      | ~36px  | Baris tabel desktop                     |
| `xs`      | ~32px  | Baris tabel yang padat                  |

> **Catatan mobile:** Di mobile card, jangan pakai `size="xs"` — terlalu kecil untuk disentuh. Gunakan tombol custom dengan `min-h-11`.

### Loading State (wajib semua tombol submit)
```blade
<flux:button variant="primary" wire:click="save" wire:loading.attr="disabled">
    <span wire:loading.remove wire:target="save">Simpan</span>
    <span wire:loading wire:target="save">Menyimpan...</span>
</flux:button>
```

### Delete Button Color
```blade
{{-- Dalam tabel desktop --}}
<flux:button size="xs" variant="ghost" icon="trash"
    class="text-danger-600 dark:text-danger-400
           hover:text-danger-700 dark:hover:text-danger-300"
    wire:click="confirmDelete({{ $id }})" />
```

---

## 13. BADGES / STATUS LABELS

Selalu gunakan `flux:badge`. Jangan custom `<span>` warna manual.

```blade
<flux:badge color="green"  size="sm">Selesai</flux:badge>
<flux:badge color="amber"  size="sm">Menunggu</flux:badge>
<flux:badge color="blue"   size="sm">Diproses</flux:badge>
<flux:badge color="red"    size="sm">Nonaktif</flux:badge>
<flux:badge color="zinc"   size="sm">Netral</flux:badge>
<flux:badge color="purple" size="sm">Khusus</flux:badge>
```

### Flux Badge Color → Semantic Map
| Color    | Makna                         |
|----------|-------------------------------|
| `green`  | Selesai, Aktif, Approve       |
| `amber`  | Pending, Menunggu, Draft      |
| `blue`   | Diproses, In Progress         |
| `red`    | Error, Ditolak, Nonaktif      |
| `zinc`   | Netral, Generic label         |
| `purple` | Kategori khusus               |

### Saran Status Color Map (dari `App\Models\Saran`)
```php
'pending'  => 'amber'   // Menunggu
'diproses' => 'blue'    // Diproses
'selesai'  => 'green'   // Selesai
```

### Label inline kecil (non-status)
```blade
<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold
    bg-emerald-100 dark:bg-emerald-900/30
    text-emerald-700 dark:text-emerald-400
    border border-emerald-200 dark:border-emerald-800">
    Tahfidz
</span>
```

---

## 14. MODALS

### Modal Size Guide
| Konten                    | Class                            |
|---------------------------|----------------------------------|
| Konfirmasi / Alert        | `w-full max-w-sm`                |
| Form sederhana            | `w-full max-w-md`                |
| Form lengkap / Detail     | `w-full max-w-lg`                |
| Form dengan grid 2 kolom  | `w-full max-w-xl`                |
| Preview / Galeri          | `w-full max-w-3xl`               |

> **Mobile note:** `w-full` wajib ada — tanpa ini modal bisa overflow keluar layar di mobile. Flux modal secara default sudah responsive, tapi `max-w-*` perlu disesuaikan dengan konten.

### Modal Create / Edit
```blade
<flux:modal wire:model="modalOpen" class="w-full max-w-lg">
    <div class="p-5 sm:p-6 space-y-5">

        {{-- Header --}}
        <div>
            <h3 class="text-base font-semibold text-zinc-800 dark:text-zinc-100">
                {{ $editId ? 'Edit Data' : 'Tambah Data Baru' }}
            </h3>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Isi semua field yang bertanda *.
            </p>
        </div>

        {{-- Fields --}}
        <div class="space-y-4">
            <flux:field>
                <flux:label>
                    Nama <span class="text-danger-600 dark:text-danger-400">*</span>
                </flux:label>
                <flux:input wire:model="name" placeholder="Nama lengkap..." />
                <flux:error name="name" />
            </flux:field>

            {{-- Grid 2 kolom: 1 kolom di mobile, 2 di md+ --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                <flux:textarea wire:model="deskripsi" rows="4"
                    placeholder="Tulis deskripsi..." />
                <flux:error name="deskripsi" />
            </flux:field>
        </div>

        {{-- Footer --}}
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3
            pt-4 border-t border-zinc-200 dark:border-zinc-700">
            <flux:button variant="ghost"
                wire:click="$set('modalOpen', false)"
                class="w-full sm:w-auto justify-center">
                Batal
            </flux:button>
            <flux:button variant="primary" wire:click="save"
                wire:loading.attr="disabled"
                class="w-full sm:w-auto justify-center">
                <span wire:loading.remove wire:target="save">
                    {{ $editId ? 'Perbarui' : 'Simpan' }}
                </span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </flux:button>
        </div>
    </div>
</flux:modal>
```

**Modal mobile rules:**
- Padding: `p-5` di mobile, `sm:p-6` di desktop
- Grid form: `grid-cols-1 sm:grid-cols-2` — 1 kolom di mobile
- Footer buttons: `flex-col-reverse sm:flex-row` — tombol utama tampil di atas di mobile (visual priority)
- Setiap button di footer: `w-full sm:w-auto justify-center` di mobile

### Modal Detail / View
```blade
<flux:modal wire:model="viewModalOpen" class="w-full max-w-lg">
    @if ($this->viewData)
        <div class="p-5 sm:p-6 space-y-5">

            {{-- Header --}}
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <h3 class="text-base font-semibold text-zinc-800 dark:text-zinc-100 truncate">
                        {{ $this->viewData->name }}
                    </h3>
                    <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                        <flux:badge size="sm" color="green">Aktif</flux:badge>
                        <span class="text-xs text-zinc-400 truncate">{{ $this->viewData->role }}</span>
                    </div>
                </div>
                <span class="text-xs text-zinc-400 shrink-0 whitespace-nowrap">
                    {{ $this->viewData->created_at->format('d M Y') }}
                </span>
            </div>

            {{-- Data rows --}}
            <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-4 space-y-3">
                <div class="flex justify-between items-start gap-3">
                    <span class="text-xs text-zinc-500 dark:text-zinc-400 shrink-0">Label</span>
                    <span class="text-xs font-medium text-zinc-800 dark:text-zinc-200
                        text-right break-words">
                        {{ $this->viewData->field }}
                    </span>
                </div>
            </div>

            {{-- Info box (opsional) --}}
            <div class="bg-emerald-50 dark:bg-emerald-900/20
                border border-emerald-200 dark:border-emerald-800 rounded-lg p-4">
                <div class="flex items-start gap-2 mb-2">
                    <flux:icon.check-circle
                        class="size-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                    <p class="text-xs font-bold text-emerald-700 dark:text-emerald-400
                        uppercase tracking-wider">Info</p>
                </div>
                <p class="text-sm text-emerald-800 dark:text-emerald-300 leading-relaxed">
                    Konten info.
                </p>
            </div>

            {{-- Footer --}}
            <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('viewModalOpen', false)"
                    class="w-full sm:w-auto justify-center">
                    Tutup
                </flux:button>
            </div>
        </div>
    @endif
</flux:modal>
```

### Modal Konfirmasi Hapus
```blade
<flux:modal wire:model="deleteModalOpen" class="w-full max-w-sm">
    <div class="p-5 sm:p-6 space-y-4">
        <div class="flex items-center gap-3">
            <div class="size-10 shrink-0 rounded-full
                bg-danger-100 dark:bg-danger-900/30
                flex items-center justify-center">
                <flux:icon.exclamation-triangle
                    class="size-5 text-danger-600 dark:text-danger-400" />
            </div>
            <div>
                <h3 class="font-semibold text-zinc-800 dark:text-zinc-100">Hapus Data?</h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                    Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
        </div>
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3
            pt-4 border-t border-zinc-200 dark:border-zinc-700">
            <flux:button variant="ghost"
                wire:click="$set('deleteModalOpen', false)"
                class="w-full sm:w-auto justify-center">
                Batal
            </flux:button>
            <flux:button variant="danger" wire:click="destroy"
                wire:loading.attr="disabled"
                class="w-full sm:w-auto justify-center">
                <span wire:loading.remove wire:target="destroy">Ya, Hapus</span>
                <span wire:loading wire:target="destroy">Menghapus...</span>
            </flux:button>
        </div>
    </div>
</flux:modal>
```

---

## 15. FORM FIELDS

### Field Wrapper (Flux)
```blade
<flux:field>
    <flux:label>
        Nama <span class="text-danger-600 dark:text-danger-400">*</span>
    </flux:label>
    <flux:input wire:model="name" placeholder="..." />
    <flux:error name="name" />
</flux:field>
```

### Error Message (non-Flux)
```blade
@error('field')
    <span class="text-danger-600 dark:text-danger-400 text-xs">{{ $message }}</span>
@enderror
```

### File Upload
```blade
<input type="file" wire:model="photo"
    class="block w-full text-sm text-zinc-500 dark:text-zinc-400
        file:mr-3 file:py-2 file:px-4
        file:rounded-full file:border-0
        file:text-sm file:font-semibold
        file:bg-primary/10 file:text-primary
        hover:file:bg-primary/20
        cursor-pointer" />
```

### Read-only (Locked Field)
```blade
<div class="flex items-center gap-2 px-3 py-2.5 rounded-lg
    border border-zinc-200 dark:border-zinc-700
    bg-zinc-50 dark:bg-zinc-800
    text-sm text-zinc-700 dark:text-zinc-300">
    <flux:icon.map-pin class="size-4 text-zinc-400 shrink-0" />
    <span class="font-medium truncate">{{ $lockedValue }}</span>
</div>
<p class="text-xs text-zinc-400 dark:text-zinc-500 mt-1">
    Field ini dikunci otomatis.
</p>
```

### Custom Input (jika tidak pakai Flux) — wajib text-base untuk no-zoom iOS
```blade
<input type="text" wire:model="value"
    class="w-full text-base rounded-lg
        border border-zinc-200 dark:border-zinc-700
        bg-white dark:bg-zinc-900
        text-zinc-800 dark:text-zinc-100
        placeholder:text-zinc-400 dark:placeholder:text-zinc-600
        px-3 py-2.5
        focus:outline-none focus:ring-2 focus:ring-primary/40
        focus:border-primary/60 transition-colors" />
```

---

## 16. INFO BOXES

```blade
{{-- SUCCESS (Emerald) --}}
<div class="bg-emerald-50 dark:bg-emerald-900/20
    border border-emerald-200 dark:border-emerald-800 rounded-lg p-4">
    <div class="flex items-start gap-2 mb-2">
        <flux:icon.check-circle
            class="size-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
        <p class="text-xs font-bold text-emerald-700 dark:text-emerald-400
            uppercase tracking-wider">Berhasil</p>
    </div>
    <p class="text-sm text-emerald-800 dark:text-emerald-300 leading-relaxed">
        Pesan sukses.
    </p>
</div>

{{-- WARNING (Amber) --}}
<div class="bg-amber-50 dark:bg-amber-900/20
    border border-amber-200 dark:border-amber-800 rounded-lg p-4">
    <p class="text-sm text-amber-700 dark:text-amber-400 flex items-start gap-2">
        <flux:icon.clock class="size-4 shrink-0 mt-0.5" />
        <span>Menunggu proses lebih lanjut.</span>
    </p>
</div>

{{-- DANGER (Error) --}}
<div class="bg-danger-50 dark:bg-danger-900/20
    border border-danger-200 dark:border-danger-800 rounded-lg p-4">
    <p class="text-sm text-danger-700 dark:text-danger-400 flex items-start gap-2">
        <flux:icon.exclamation-triangle class="size-4 shrink-0 mt-0.5" />
        <span>Terjadi kesalahan.</span>
    </p>
</div>

{{-- INFO (Cyan) --}}
<div class="bg-cyan-50 dark:bg-cyan-900/20
    border border-cyan-200 dark:border-cyan-800 rounded-lg p-4">
    <p class="text-sm text-cyan-700 dark:text-cyan-400 flex items-start gap-2">
        <flux:icon.information-circle class="size-4 shrink-0 mt-0.5" />
        <span>Informasi tambahan.</span>
    </p>
</div>
```

**Mobile note:** Gunakan `items-start` dan `shrink-0 mt-0.5` pada icon — agar icon tetap di atas ketika teks panjang wrap ke baris baru di layar sempit.

---

## 17. TOAST NOTIFICATIONS

```php
// ✅ Dalam Livewire method — selalu pakai Flux::toast
Flux::toast(text: 'Data berhasil disimpan.', variant: 'success');
Flux::toast(text: 'Terjadi kesalahan.', variant: 'danger');
Flux::toast(text: 'Perhatian!', variant: 'warning');

// ❌ Jangan pakai session flash atau custom alert
session()->flash('success', 'Berhasil');
```

---

## 18. EMPTY STATES

```blade
{{-- ✅ Standard Empty State --}}
<div class="flex flex-col items-center justify-center gap-3
    py-12 sm:py-16 text-zinc-400 dark:text-zinc-600">
    <flux:icon.inbox class="size-10 sm:size-12 opacity-40" />
    <div class="text-center px-4">
        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
            Belum ada data
        </p>
        <p class="text-xs text-zinc-400 dark:text-zinc-600 mt-1">
            Mulai dengan menambahkan data baru.
        </p>
    </div>
    <flux:button size="sm" variant="ghost" wire:click="openCreate"
        class="min-h-11">
        Tambah sekarang
    </flux:button>
</div>
```

### Empty State Icon Guide
| Konteks           | Icon                              |
|-------------------|-----------------------------------|
| Data umum         | `flux:icon.inbox`                 |
| Dokumen           | `flux:icon.document-text`         |
| User / Anggota    | `flux:icon.user-group`            |
| Saran / Chat      | `flux:icon.chat-bubble-left-right`|
| Gambar / Foto     | `flux:icon.photo`                 |
| Dana / Keuangan   | `flux:icon.banknotes`             |

---

## 19. AVATAR / INISIAL USER

```blade
{{-- Mobile sizes --}}
{{-- xs: size-7 text-[10px] — untuk chip/badge --}}
{{-- sm: size-8 text-xs    — untuk list compact --}}
{{-- md: size-10 text-sm   — default mobile card --}}
{{-- lg: size-12 text-base — untuk detail modal --}}

{{-- ✅ Default (mobile card) --}}
<div class="size-10 shrink-0 rounded-full
    bg-primary/10 flex items-center justify-center
    text-sm font-bold text-primary">
    {{ $user->initials() }}
</div>

{{-- ✅ Dengan foto --}}
@if ($user->photo)
    <img src="{{ asset('storage/' . $user->photo) }}"
        class="size-10 shrink-0 rounded-full object-cover
               ring-2 ring-zinc-200 dark:ring-zinc-700" />
@else
    <div class="size-10 shrink-0 rounded-full
        bg-primary/10 flex items-center justify-center
        text-sm font-bold text-primary">
        {{ $user->initials() }}
    </div>
@endif
```

**Mobile note:** Selalu tambah `shrink-0` pada avatar dalam flex container — mencegah avatar mengecil saat nama panjang.

---

## 20. LINK EXTERNAL (WhatsApp, URL)

```blade
{{-- ✅ WhatsApp link --}}
<a href="https://wa.me/{{ $item->whatsapp }}" target="_blank"
    class="inline-flex items-center gap-1.5
        text-emerald-600 dark:text-emerald-400
        hover:underline text-sm min-h-11 py-1">
    <flux:icon.phone class="size-4 shrink-0" />
    <span class="truncate">{{ $item->whatsapp }}</span>
</a>

{{-- ✅ Link teks biasa --}}
<a href="{{ $url }}"
    class="text-primary hover:underline hover:text-primary-dark
           dark:hover:text-primary/80 min-h-11 inline-flex items-center">
    Klik di sini
</a>
```

---

## 21. TYPOGRAPHY SCALE

| Level          | Mobile         | Desktop (`md:`) | Class Lengkap                            | Penggunaan              |
|----------------|----------------|-----------------|------------------------------------------|-------------------------|
| Page Title     | `text-xl`      | `md:text-2xl`   | `text-xl md:text-2xl font-bold`          | `<h1>` setiap halaman   |
| Section Title  | `text-base`    | `md:text-lg`    | `text-base md:text-lg font-semibold`     | Sub-section             |
| Card Title     | `text-sm`      | `text-base`     | `text-sm sm:text-base font-semibold`     | Modal, card heading     |
| Body / Data    | `text-sm`      | `text-sm`       | `text-sm`                                | Teks umum               |
| Label          | `text-xs`      | `text-xs`       | `text-xs font-semibold uppercase tracking-wider` | Header tabel   |
| Micro          | `text-[10px]`  | `text-[10px]`   | `text-[10px] font-bold uppercase`        | Card mobile label       |
| Stat Number    | `text-xl`      | `text-2xl`      | `text-xl sm:text-2xl font-bold`          | Angka stat card         |

---

## 22. SPACING SCALE

| Level        | px Value | Mobile Pakai | Desktop Pakai | Penggunaan                                  |
|--------------|----------|--------------|---------------|---------------------------------------------|
| `gap-1`      | 4px      | ✓            | ✓             | Icon + teks rapat                           |
| `gap-1.5`    | 6px      | ✓            | ✓             | Button icon + label di mobile card          |
| `gap-2`      | 8px      | ✓            | ✓             | Elemen dalam satu row                       |
| `gap-3`      | 12px     | ✓            | ✓             | Filter items, modal footer buttons          |
| `gap-4`      | 16px     | ✓            | ✓             | Grid kolom, form fields                     |
| `gap-6`      | 24px     | ✓            | ✓             | **Page-level gap** (antar section)          |
| `p-3`        | 12px     | ✓            | —             | Padding card kecil                          |
| `p-4`        | 16px     | ✓            | ✓             | Stat card mobile, filter bar                |
| `p-5`        | 20px     | —            | ✓             | Mobile card (atau `sm:p-5`)                 |
| `p-5 sm:p-6` | 20→24px  | ✓            | ✓             | Modal content (responsif)                   |
| `px-4 py-3`  | 16/12px  | —            | ✓             | Sel tabel desktop                           |
| `py-2.5`     | 10px     | ✓            | —             | Custom input di mobile (min height 44px)    |

---

## 23. BORDER RADIUS

| Token          | px Value | Penggunaan                                           |
|----------------|----------|------------------------------------------------------|
| `rounded`      | 4px      | Badge inline kecil (`text-[10px]`)                   |
| `rounded-lg`   | 8px      | Input, action button mobile, info box, locked field  |
| `rounded-xl`   | 12px     | Card, tabel wrapper, filter bar, modal               |
| `rounded-full` | 9999px   | Avatar, badge pill, tombol ikon bulat                |

---

## 24. SHADOW

| Token       | Penggunaan                                                |
|-------------|-----------------------------------------------------------|
| `shadow-sm` | Card, tabel, filter bar, stat card — semua page element  |
| `shadow`    | Dropdown, popover                                         |
| `shadow-lg` | Sidebar (auto Flux), modal overlay                       |

---

## 25. ICON SIZE GUIDE

| Context                   | Size Class    |
|---------------------------|---------------|
| Button icon (inline)      | `size-4`      |
| Button icon (standalone)  | `size-5`      |
| Mobile card action icon   | `size-3.5`    |
| Avatar info icon          | `size-4`      |
| Info box icon             | `size-4`      |
| Empty state icon          | `size-10 sm:size-12` |
| Stat card decorative icon | `size-6` + `opacity-20` |
| Delete modal icon         | `size-5`      |

---

## 26. ICON REFERENCE (Heroicons via Flux)

Format: `<flux:icon.{name} />` atau `<flux:icon icon="{name}" />`

| Fungsi             | Icon name                     |
|--------------------|-------------------------------|
| Tambah             | `plus`                        |
| Edit               | `pencil-square`               |
| Hapus              | `trash`                       |
| Detail / Lihat     | `eye`                         |
| Cari               | `magnifying-glass`            |
| Filter             | `funnel`                      |
| Download           | `arrow-down-tray`             |
| Upload             | `arrow-up-tray`               |
| User tunggal       | `user`                        |
| Grup user          | `user-group` / `users`        |
| Lokasi             | `map-pin`                     |
| Kalender           | `calendar-days`               |
| WhatsApp / Telepon | `phone`                       |
| Dokumen            | `document-text`               |
| Berhasil           | `check-circle`                |
| Peringatan         | `exclamation-triangle`        |
| Info               | `information-circle`          |
| Jam / Pending      | `clock`                       |
| Inbox kosong       | `inbox`                       |
| Dana / Uang        | `banknotes`                   |
| Saran / Chat       | `chat-bubble-left-right`      |
| Foto / Kamera      | `photo` / `camera`            |
| Bintang            | `star`                        |
| Akademik           | `academic-cap`                |
| Briefcase          | `briefcase`                   |
| Buku               | `book-open`                   |

---

## 27. LIVEWIRE PATTERNS (WAJIB)

### Polling: DILARANG
```blade
{{-- ❌ JANGAN --}}
<div wire:poll.5s>...</div>
{{-- ✅ Gunakan event --}}
$dispatch('data-updated');
```

### Computed Properties
```php
#[Computed]
public function items() {
    return Model::query()
        ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
        ->paginate(10);
}

public function save(): void {
    // ...
    unset($this->items); // WAJIB reset setelah mutasi
}
```

### Pagination Reset
```php
public function updatedSearch(): void { $this->resetPage(); }
public function updatedFilterStatus(): void { $this->resetPage(); }
```

---

## 28. CHECKLIST REVIEW KOMPONEN

Sebelum selesai menulis/memperbaiki komponen, verifikasi semua ini:

### Color & Dark Mode
- [ ] Setiap class warna punya pasangan `dark:`
- [ ] Error: `text-danger-600 dark:text-danger-400`
- [ ] Required asterisk: `text-danger-600 dark:text-danger-400`
- [ ] Success: `text-emerald-600 dark:text-emerald-400`
- [ ] WA link: `text-emerald-600 dark:text-emerald-400`
- [ ] Pending/Warning: `text-amber-600 dark:text-amber-400`
- [ ] Tombol hapus: `text-danger-*` atau `variant="danger"`
- [ ] Delete modal icon: `bg-danger-100 dark:bg-danger-900/30`

### Mobile Responsiveness
- [ ] Page title: `text-xl md:text-2xl`
- [ ] Tombol CTA: `w-full sm:w-auto justify-center`
- [ ] Modal footer: `flex-col-reverse sm:flex-row`
- [ ] Form grid: `grid-cols-1 sm:grid-cols-2`
- [ ] Tabel: `hidden md:block`
- [ ] Mobile card: `md:hidden`
- [ ] Action button mobile: `min-h-11` (44px touch target)
- [ ] Avatar: `shrink-0` di flex container
- [ ] Teks panjang: `truncate` + `min-w-0` pada container
- [ ] Icon dalam info box: `shrink-0 mt-0.5` agar tidak bergeser saat teks wrap
- [ ] Filter bar: `flex-col sm:flex-row`
- [ ] Stat card label: `text-[10px] sm:text-xs`
- [ ] Stat card number: `text-xl sm:text-2xl`
- [ ] Padding modal: `p-5 sm:p-6`

### Flux & Livewire
- [ ] Badge pakai `flux:badge` dengan color yang sesuai
- [ ] Toast pakai `Flux::toast()`
- [ ] Tidak ada `wire:poll`
- [ ] Tombol submit punya `wire:loading.attr="disabled"` dan teks loading
- [ ] Computed di-`unset` setelah mutasi
- [ ] `resetPage()` di semua `updated*()` filter

### Structure
- [ ] Page wrapper: `flex flex-col gap-6`
- [ ] Filter bar: `bg-white dark:bg-zinc-900 rounded-xl border ... shadow-sm`
- [ ] Card: `bg-white dark:bg-zinc-900 rounded-xl border ... shadow-sm`

---

## 29. ANTI-PATTERNS (JANGAN LAKUKAN)

```blade
{{-- ❌ Warna tanpa dark pair --}}
<p class="text-green-600">Berhasil</p>

{{-- ❌ Custom badge manual --}}
<span class="bg-yellow-100 text-yellow-800 px-2 rounded">Pending</span>

{{-- ❌ Tabel tanpa hidden md:block --}}
<div><table>...</table></div>  {{-- overflow di mobile! --}}

{{-- ❌ Tidak ada mobile card fallback --}}
{{-- ❌ Touch target terlalu kecil di mobile --}}
<flux:button size="xs">Aksi</flux:button>  {{-- di mobile card! --}}

{{-- ❌ Input font terlalu kecil → auto-zoom iOS --}}
<input type="text" class="text-sm ..." />  {{-- gunakan text-base --}}

{{-- ❌ Tombol CTA tidak full-width di mobile --}}
<flux:button variant="primary">Tambah</flux:button>  {{-- tanpa w-full sm:w-auto --}}

{{-- ❌ Modal footer tombol tidak responsif --}}
<div class="flex justify-end gap-3">  {{-- tidak ada flex-col-reverse sm:flex-row --}}

{{-- ❌ Avatar tanpa shrink-0 dalam flex --}}
<div class="flex gap-3">
    <div class="size-10 rounded-full ...">{{ $initials }}</div>  {{-- akan mengecil! --}}
</div>

{{-- ❌ Teks truncate tanpa min-w-0 --}}
<div class="flex gap-3">
    <p class="truncate">{{ $longText }}</p>  {{-- tidak akan berfungsi --}}
</div>

{{-- ❌ Icon dalam info box tanpa shrink-0 mt-0.5 --}}
<flux:icon.check-circle class="size-4" />  {{-- akan bergeser saat teks wrap --}}

{{-- ❌ Polling --}}
<div wire:poll.5s="loadData">...</div>

{{-- ❌ Inline style --}}
<div style="background: #1E56A0">...</div>

{{-- ❌ Magic number spacing --}}
<div class="gap-[18px] p-[13px]">...</div>

{{-- ❌ Tidak reset computed setelah save --}}
public function save() {
    Model::create([...]);
    // LUPA: unset($this->items); ← data tidak refresh!
}
```

---

## 30. COMMON PITFALLS KHUSUS MOBILE

| Pitfall                           | Penyebab                      | Solusi                                      |
|-----------------------------------|-------------------------------|---------------------------------------------|
| Teks overflow keluar card         | Tidak ada `truncate` + `min-w-0` | Tambah `min-w-0` pada container flex, `truncate` pada teks |
| Tombol terlalu kecil untuk disentuh | `size="xs"` di mobile card  | Pakai `min-h-11` pada semua action button mobile |
| Auto-zoom saat tap input (iOS)    | `font-size < 16px`            | Pakai `text-base` atau Flux input           |
| Badge/icon terpotong saat teks wrap | Icon tanpa `shrink-0`       | Tambah `shrink-0` dan `mt-0.5` pada semua icon inline |
| Avatar mengecil di flexbox        | Tidak ada `shrink-0`          | Tambah `shrink-0` pada setiap avatar        |
| Modal terlalu lebar di HP        | Tidak ada `w-full`            | Selalu tambah `w-full max-w-*` pada modal   |
| Filter bar overflow horizontal    | Flex tanpa wrap               | Gunakan `flex-col sm:flex-row`              |
| Tombol utama kecil di mobile      | Tidak ada `w-full sm:w-auto`  | Tambah responsive width pada semua CTA      |
| Footer modal tombol terbalik     | `flex-row` di mobile          | Gunakan `flex-col-reverse sm:flex-row`      |
| Tabel tampil di mobile            | Tidak ada `hidden md:block`   | Wajib pakai dual-view pattern               |

---

*Dokumen ini dibuat berdasarkan audit langsung seluruh komponen di `resources/views/livewire/`.*
*Diperbarui: April 2026 | Versi: 2.0 — Mobile Complete Edition*
