<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $title ?? config('app.name') }}</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/calendarWidget.js', 'resources/js/app.js'])

{{-- @fluxStyles --}}

{{-- <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<style type="text/tailwindcss">
    @theme {
        --font-sans: 'Instrument Sans',
            ui-sans-serif,
            system-ui,
            sans-serif,
            'Apple Color Emoji',
            'Segoe UI Emoji',
            'Segoe UI Symbol',
            'Noto Color Emoji';

        /* === PRIMARY BRAND COLORS === */
        /* Warna Utama: #1E56A0 */
        --color-primary: #1E56A0;

        /* Warna Hover / Secondary / Teks Tebal: #163172 */
        --color-primary-dark: #163172;

        /* === COLOR PALETTE (Overriding Zinc) === */

        /* -- LIGHT MODE BACKGROUNDS -- */
        /* Primary Background (Halaman Utama) */
        --color-zinc-50: #F6F6F6;

        /* Secondary Background (Card/Sidebar) */
        --color-zinc-100: #D6E4F0;

        /* -- BORDER & UI ELEMENTS (Interpolasi agar harmonis) -- */
        /* Warna Border (Sedikit lebih gelap dari secondary bg) */
        --color-zinc-200: #BFD3E6;

        /* Placeholder / Disabled Text */
        --color-zinc-300: #94B5D6;
        --color-zinc-400: #6A96C2;
        --color-zinc-500: #4576AB;

        /* -- LIGHT MODE TEXT -- */
        /* Menggunakan nuansa biru brand untuk teks di light mode */
        --color-zinc-600: #1E56A0;
        /* Primary sebagai teks biasa */
        --color-zinc-700: #163172;
        /* Secondary sebagai teks tebal/penting */

        /* -- DARK MODE PALETTE -- */
        /* Surface / Card di Dark Mode (Sedikit lebih terang dari BG) */
        --color-zinc-800: oklch(26.9% 0 0);

        /* Primary Background di Dark Mode */
        --color-zinc-900: oklch(20.5% 0 0);

        /* Deepest Dark (Untuk border/shadow di dark mode) */
        --color-zinc-950: oklch(15% 0 0);

        /* White untuk teks di Dark Mode / Kontras Tinggi */
        --color-white: #ffffff;

        /* -- FLUX ACCENT CONFIG -- */
        --color-accent: var(--color-primary);
        --color-accent-content: var(--color-white);
        --color-accent-foreground: var(--color-white);
    }

    @layer theme {
        .dark {
            /* Di dark mode, accent menggunakan putih atau warna terang agar kontras */
            --color-accent: var(--color-white);
            --color-accent-content: var(--color-primary);
            --color-accent-foreground: var(--color-zinc-900);
        }
    }

    @layer base {
        /* === GLOBAL HIDE SCROLLBAR === */

        /* 1. Untuk HTML & Body (Halaman Utama) */
        html,
        body {
            /* Firefox */
            scrollbar-width: none;
            /* IE dan Edge lama */
            -ms-overflow-style: none;
            /* Memastikan scroll tetap jalan lancar */
            scroll-behavior: smooth;
        }

        /* Chrome, Safari, Edge, dan Opera */
        html::-webkit-scrollbar,
        body::-webkit-scrollbar {
            display: none;
        }

        /* 2. Utility Class (Opsional) */
        /* Gunakan class 'no-scrollbar' jika ingin menyembunyikan scrollbar pada elemen tertentu saja (misal: sidebar/modal) */
        .no-scrollbar {
            -ms-overflow-style: none;
            /* IE and Edge */
            scrollbar-width: none;
            /* Firefox */
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
    }
</style> --}}

<style>
    html {
        /* biar ruang scrollbar selalu “pesen tempat”, jadi layout gak goyang */
        scrollbar-gutter: stable;
    }

    /* beberapa UI lib suka nambah padding waktu scroll lock */
    body,
    [data-scroll-locked] {
        padding-right: 0 !important;
    }
</style>

{{-- Script untuk Inisialisasi Dark/Light Mode dari Flux UI --}}
<script>
    (function() {
        // Ambil settingan dari Flux (biasanya disimpan dengan key 'flux-appearance')
        let appearance = localStorage.getItem('flux-appearance');

        // Jika tidak ada settingan, default ke 'system'
        if (!appearance) {
            appearance = 'system';
        }

        // Cek apakah harus mengaktifkan dark mode
        const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

        if (appearance === 'dark' || (appearance === 'system' && systemDark)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    })();
</script>

{{-- @fluxAppearance --}}
