@props([
    'label' => 'Aksi',
    'align' => 'end',
])

{{--
    Pengganti sekumpulan flux:button icon-only (Lihat/Edit/Hapus) yang berjejer di baris
    tabel/card. Digabung jadi 1 trigger "..." -> panel berisi <x-action-dropdown.item>.

    ============================================================================
    KENAPA position: fixed (bukan absolute)?
    ============================================================================
    Layout `layouts.app.sidebar` membungkus konten dengan
    <main class="overflow-y-auto overflow-x-hidden ...">, dan tabel dibungkus
    <div class="overflow-hidden"><div class="overflow-x-auto">. Panel dengan
    `position: absolute` SELALU ikut terpotong oleh overflow-hidden/auto pada
    ancestor manapun, walau top/left sudah benar — karena clipping CSS itu
    independen dari posisi elemen. `position: fixed` + koordinat piksel dari
    getBoundingClientRect() otomatis lolos dari clipping ancestor manapun
    (selama tidak ada ancestor dengan transform/filter/will-change, dan di
    layout ini tidak ada), TANPA perlu memindahkan node ke <body>.

    ============================================================================
    KENAPA TIDAK x-teleport?
    ============================================================================
    Tabel ini di-render Livewire (pagination/search/filter memicu re-render
    terus-menerus). x-teleport memindahkan node panel secara fisik keluar dari
    subtree yang di-morph Livewire, sehingga live DOM tidak sinkron dengan HTML
    dari server. morphdom bisa salah rekonsiliasi dan men-dump markup Alpine
    mentah sebagai text node di halaman (persis bug "kode x-data kelihatan
    sebagai teks" yang pernah muncul). `position: fixed` tanpa teleport aman
    dari masalah ini karena struktur DOM tetap identik dengan yang dirender
    server.

    ============================================================================
    PENTING — wire:ignore.self
    ============================================================================
    Root <div> di bawah diberi `wire:ignore.self`. ini memberitahu Livewire:
    "jangan sentuh ATRIBUT elemen ini saat morphing, tapi tetap morph isinya
    (children)". Ini krusial karena Alpine memanipulasi atribut `style` pada
    elemen ini secara imperatif (top/left) di luar sepengetahuan Livewire.
    Tanpa ini, ketika Livewire re-render (mis. hasil pencarian berubah),
    morphdom membandingkan atribut `style` versi lama (hasil manipulasi Alpine)
    dengan HTML baru dari server (yang tidak punya style itu), dan pada kasus
    tertentu (terutama tanpa wire:key yang stabil per baris) morphdom salah
    mencocokkan node sehingga sebagian teks x-data "nyasar" jadi text node.

    CATATAN untuk pemanggil komponen: pastikan baris/card pembungkus komponen
    ini (di Blade pemanggil, mis. loop @foreach($items as $item)) diberi
    `wire:key="row-{{ $item->id }}"` yang stabil. Ini WAJIB agar morphdom bisa
    mencocokkan baris dengan benar saat urutan/isi tabel berubah.
--}}
<div
    x-data="actionDropdown({{ $align === 'end' ? 'true' : 'false' }})"
    x-init="init()"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    wire:ignore.self
    class="relative inline-block"
>
    <button
        type="button"
        x-ref="trigger"
        @click="toggle()"
        aria-label="{{ $label }}"
        aria-haspopup="true"
        :aria-expanded="open.toString()"
        class="flex min-h-11 min-w-11 items-center justify-center rounded-full text-zinc-500 hover:bg-zinc-100 hover:text-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-200 transition"
    >
        {{-- icon: ellipsis-vertical --}}
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-5">
            <path d="M12 6.75a1.75 1.75 0 1 0 0-3.5 1.75 1.75 0 0 0 0 3.5ZM12 13.75a1.75 1.75 0 1 0 0-3.5 1.75 1.75 0 0 0 0 3.5ZM13.75 19a1.75 1.75 0 1 1-3.5 0 1.75 1.75 0 0 1 3.5 0Z" />
        </svg>
    </button>

    {{-- Panel TIDAK di-teleport — lihat catatan di atas. `fixed` sudah cukup
         untuk lolos dari overflow-hidden/auto ancestor. --}}
    <div
        x-ref="panel"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @click="open = false"
        :style="`top:${top}px; left:${left}px;`"
        :data-placement-y="placementY"
        :data-placement-x="placementX"
        class="fixed z-50 w-48 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 shadow-lg py-1"
        style="display: none;"
    >
        {{ $slot }}
    </div>
</div>

@once
    <script>
        // Didaftarkan sekali saja per page load (bukan per baris tabel) supaya
        // ringan meski tabel berisi ratusan baris (mis. 956 data pada kasus Anda).
        function actionDropdown(alignEnd) {
            return {
                open: false,
                top: 0,
                left: 0,
                // Diekspos untuk styling tambahan (mis. arrow indicator) & debugging.
                placementY: 'bottom', // 'bottom' | 'top'
                placementX: alignEnd ? 'right' : 'left', // sisi tempat panel "menempel"

                // Padding minimal dari tepi viewport (px), sesuai requirement #3.
                VIEWPORT_PADDING: 8,

                init() {
                    // Bind sekali supaya reference-nya stabil (dibutuhkan agar
                    // removeEventListener bisa menghapus listener yang sama persis
                    // yang ditambahkan addEventListener).
                    this.handleScroll = this._handleScrollImpl.bind(this);

                    // Reposisi otomatis saat scroll pada window ATAU pada ancestor
                    // manapun yang scrollable (mis. <main class="overflow-y-auto">
                    // atau <div class="overflow-x-auto"> pembungkus tabel).
                    //
                    // `scroll` event tidak bubble secara default, tapi listener
                    // dengan `capture: true` di `window` tetap menerima event scroll
                    // dari SEMUA elemen scrollable di bawahnya (capture phase
                    // berjalan dari root ke target, terlepas dari bubbling).
                    // Ini satu-satunya cara menangkap scroll ancestor tanpa harus
                    // tahu ancestor mana yang scroll (layout bisa berubah-ubah).
                    this.$watch('open', (isOpen) => {
                        if (isOpen) {
                            window.addEventListener('scroll', this.handleScroll, true);
                            window.addEventListener('resize', this.handleScroll);
                        } else {
                            window.removeEventListener('scroll', this.handleScroll, true);
                            window.removeEventListener('resize', this.handleScroll);
                        }
                    });
                },

                // Diisi di init() dengan this._handleScrollImpl.bind(this).
                handleScroll: null,

                toggle() {
                    if (this.open) {
                        this.open = false;
                        return;
                    }
                    this.calculatePosition();
                    this.open = true;
                },

                /**
                 * Mengukur ukuran panel tanpa memicu flicker.
                 * Panel masih display:none (x-show belum aktif), jadi diukur
                 * sementara via style langsung (bukan lewat Livewire/Alpine
                 * reactivity) lalu dikembalikan seperti semula. Ini aman dari
                 * konflik morphing karena root wrapper sudah wire:ignore.self.
                 */
                measurePanel() {
                    const panel = this.$refs.panel;
                    panel.style.visibility = 'hidden';
                    panel.style.display = 'block';
                    const rect = panel.getBoundingClientRect();
                    panel.style.removeProperty('display');
                    panel.style.removeProperty('visibility');
                    return rect;
                },

                /**
                 * Utilitas clamp: memastikan `value` selalu berada di antara
                 * [min, max]. Dipakai untuk viewport collision detection (#3)
                 * supaya panel tidak pernah keluar layar sama sekali, bahkan
                 * pada kasus ekstrem (viewport sangat kecil / panel sangat besar).
                 */
                clamp(value, min, max) {
                    return Math.min(Math.max(value, min), max);
                },

                /**
                 * Inti smart positioning. Menghasilkan 4 variabel:
                 *   top, left            -> koordinat fixed final (px)
                 *   placementY           -> 'top' | 'bottom' (sisi vertikal aktif)
                 *   placementX           -> 'left' | 'right' (sisi horizontal aktif)
                 */
                calculatePosition() {
                    const trigger = this.$refs.trigger;
                    const panel = this.$refs.panel;
                    if (!trigger || !panel) return;

                    const panelRect = this.measurePanel();
                    const triggerRect = trigger.getBoundingClientRect();
                    const pad = this.VIEWPORT_PADDING;
                    const vw = window.innerWidth;
                    const vh = window.innerHeight;

                    // ------------------------------------------------------------
                    // 1) AUTO-FLIP VERTIKAL
                    // ------------------------------------------------------------
                    // Default: muncul di BAWAH tombol. Kalau ruang di bawah tidak
                    // cukup untuk menampung tinggi panel, coba di ATAS. Kalau
                    // dua-duanya sama-sama sempit, pilih sisi dengan ruang terbesar
                    // (bukan asal salah satu), lalu clamp supaya tidak overflow.
                    const spaceBelow = vh - triggerRect.bottom;
                    const spaceAbove = triggerRect.top;
                    const fitsBelow = spaceBelow >= (panelRect.height + pad);
                    const fitsAbove = spaceAbove >= (panelRect.height + pad);

                    let placementY;
                    if (fitsBelow) {
                        placementY = 'bottom';
                    } else if (fitsAbove) {
                        placementY = 'top';
                    } else {
                        // Tidak ada yang benar-benar cukup -> pilih ruang terbesar.
                        placementY = spaceBelow >= spaceAbove ? 'bottom' : 'top';
                    }

                    let top = placementY === 'bottom'
                        ? triggerRect.bottom + (pad / 2)
                        : triggerRect.top - panelRect.height - (pad / 2);

                    // Collision detection: paksa top tetap dalam batas viewport,
                    // dikurangi padding minimal di kedua ujung.
                    top = this.clamp(top, pad, vh - panelRect.height - pad);

                    // ------------------------------------------------------------
                    // 2) AUTO-FLIP HORIZONTAL
                    // ------------------------------------------------------------
                    // Default mengikuti prop `align`. align="end" -> rata kanan
                    // (panel menempel di sisi kanan tombol / kiri panel-nya di
                    // sebelah kiri tombol). Kalau posisi default membuat panel
                    // keluar viewport kanan/kiri, flip ke sisi yang muat.
                    const preferRight = alignEnd; // true = align 'end'

                    // Posisi kandidat untuk masing-masing sisi.
                    const leftIfRightAligned = triggerRect.right - panelRect.width; // panel rata kanan ke trigger
                    const leftIfLeftAligned = triggerRect.left; // panel rata kiri ke trigger

                    const rightAlignedFits =
                        leftIfRightAligned >= pad &&
                        (leftIfRightAligned + panelRect.width) <= (vw - pad);
                    const leftAlignedFits =
                        leftIfLeftAligned >= pad &&
                        (leftIfLeftAligned + panelRect.width) <= (vw - pad);

                    let placementX;
                    let left;

                    if (preferRight) {
                        if (rightAlignedFits) {
                            placementX = 'right';
                            left = leftIfRightAligned;
                        } else if (leftAlignedFits) {
                            placementX = 'left';
                            left = leftIfLeftAligned;
                        } else {
                            // Tidak ada yang pas persis -> pakai yang lebih dekat muat, lalu clamp.
                            placementX = 'right';
                            left = leftIfRightAligned;
                        }
                    } else {
                        if (leftAlignedFits) {
                            placementX = 'left';
                            left = leftIfLeftAligned;
                        } else if (rightAlignedFits) {
                            placementX = 'right';
                            left = leftIfRightAligned;
                        } else {
                            placementX = 'left';
                            left = leftIfLeftAligned;
                        }
                    }

                    // Collision detection final: clamp left agar seluruh panel
                    // (lebar penuh) selalu terlihat, minimal `pad` px dari tepi
                    // viewport kiri maupun kanan.
                    left = this.clamp(left, pad, vw - panelRect.width - pad);

                    this.top = top;
                    this.left = left;
                    this.placementY = placementY;
                    this.placementX = placementX;
                },

                // Reposisi (bukan selalu menutup) saat scroll/resize terjadi
                // ketika panel sedang terbuka. Kalau trigger sudah sama sekali
                // keluar viewport (mis. discroll jauh), tutup saja panelnya
                // supaya tidak "melayang" tanpa acuan tombol.
                _handleScrollImpl() {
                    const trigger = this.$refs.trigger;
                    if (!trigger) {
                        this.open = false;
                        return;
                    }
                    const rect = trigger.getBoundingClientRect();
                    const triggerVisible =
                        rect.bottom > 0 &&
                        rect.top < window.innerHeight &&
                        rect.right > 0 &&
                        rect.left < window.innerWidth;

                    if (!triggerVisible) {
                        this.open = false;
                        return;
                    }
                    this.calculatePosition();
                },
            };
        }
    </script>
@endonce
