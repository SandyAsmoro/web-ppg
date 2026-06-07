<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Cover Raport</title>
    <style>
        /* ── Reset ──────────────────────────────────────────────────────── */
        body, p, h1, h2, h3, h4, h5, h6, table, th, td, div { box-sizing: border-box; margin: 0; padding: 0; }

        @page {
            size: A4 portrait;
            margin: 14mm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            color: #1a1a1a;
            background: #fff;
            text-align: center;
        }

        /* ── Page break ─────────────────────────────────────────────────── */
        .cover-page { page-break-after: always; }
        .cover-page:last-child { page-break-after: auto; }

        /* ════════════════════════════════════════════════════════════════
         * ELEMEN DEKORATIF — semua position:fixed agar muncul tiap halaman
         * dan tidak mempengaruhi flow konten.
         * ════════════════════════════════════════════════════════════════ */

        /* ── Border ganda luar ───────────────────────────────────────────── */
        /* margin @page = 14mm, border outer 8mm dari tepi → offset -6mm     */
        .border-outer {
            position: fixed;
            top: -6mm; left: -6mm; right: -6mm; bottom: -6mm;
            border: 2.5pt solid #1a3a5c;
        }
        .border-inner {
            position: fixed;
            top: -3.5mm; left: -3.5mm; right: -3.5mm; bottom: -3.5mm;
            border: 0.8pt solid #1a3a5c;
        }

        /*
         * ── Band warna atas & bawah ──────────────────────────────────────
         * Dua strip solid di tepi atas dan bawah halaman fisik.
         * Lebar sama dengan lebar kertas A4 = 210mm.
         * Ditempatkan tepat di dalam border outer (8mm dari tepi).
         * offset = -(14mm - 8mm) = -6mm sama dengan border outer.
         */
        .band-top {
            position: fixed;
            top: -6mm; left: -6mm; right: -6mm;
            height: 10mm;
            background-color: #1a3a5c;
        }
        .band-bottom {
            position: fixed;
            bottom: -6mm; left: -6mm; right: -6mm;
            height: 10mm;
            background-color: #1a3a5c;
        }

        /*
         * ── Ornamen sudut — motif "buku terbuka" di 4 pojok ─────────────
         * Setiap sudut dibentuk dari 2 div tipis (horizontal + vertikal)
         * yang membentuk tanda siku, diletakkan tepat di dalam border inner.
         * Ukuran setiap kaki siku = 12mm panjang, 2pt tebal.
         * Offset dari tepi kertas: border inner ada di -3.5mm dari margin,
         * margin 14mm → dari tepi kertas = 14 - 3.5 = 10.5mm.
         * Kita mau siku mulai di 10.5mm dari tepi kertas,
         * → offset dari area konten = -(14mm - 10.5mm) = -3.5mm ✓ (sudah pas).
         */

        /* Sudut kiri atas */
        .corner-tl-h {
            position: fixed;
            top: 1.5mm; left: 1.5mm;
            width: 14mm; height: 2.5pt;
            background-color: #c8a84b;
        }
        .corner-tl-v {
            position: fixed;
            top: 1.5mm; left: 1.5mm;
            width: 2.5pt; height: 14mm;
            background-color: #c8a84b;
        }

        /* Sudut kanan atas */
        .corner-tr-h {
            position: fixed;
            top: 1.5mm; right: 1.5mm;
            width: 14mm; height: 2.5pt;
            background-color: #c8a84b;
        }
        .corner-tr-v {
            position: fixed;
            top: 1.5mm; right: 1.5mm;
            width: 2.5pt; height: 14mm;
            background-color: #c8a84b;
        }

        /* Sudut kiri bawah */
        .corner-bl-h {
            position: fixed;
            bottom: 1.5mm; left: 1.5mm;
            width: 14mm; height: 2.5pt;
            background-color: #c8a84b;
        }
        .corner-bl-v {
            position: fixed;
            bottom: 1.5mm; left: 1.5mm;
            width: 2.5pt; height: 14mm;
            background-color: #c8a84b;
        }

        /* Sudut kanan bawah */
        .corner-br-h {
            position: fixed;
            bottom: 1.5mm; right: 1.5mm;
            width: 14mm; height: 2.5pt;
            background-color: #c8a84b;
        }
        .corner-br-v {
            position: fixed;
            bottom: 1.5mm; right: 1.5mm;
            width: 2.5pt; height: 14mm;
            background-color: #c8a84b;
        }

        /*
         * ── Garis aksen samping kiri & kanan ────────────────────────────
         * Dua garis vertikal tipis di sisi kiri dan kanan,
         * berjarak 5mm dari border inner, memberi kedalaman visual.
         */
        .accent-left {
            position: fixed;
            top: 8mm; bottom: 8mm;
            left: 2.5mm;
            width: 1pt;
            background-color: #c8a84b;
        }
        .accent-right {
            position: fixed;
            top: 8mm; bottom: 8mm;
            right: 2.5mm;
            width: 1pt;
            background-color: #c8a84b;
        }

        /* ════════════════════════════════════════════════════════════════
         * CENTERING VERTIKAL — table/table-cell (satu-satunya yang
         * didukung DomPDF; flexbox/grid tidak bekerja).
         * ════════════════════════════════════════════════════════════════ */
        .v-center-wrapper {
            position: fixed;
            top: -14mm; left: -14mm; right: -14mm; bottom: -14mm;
            width: 210mm; height: 297mm;
            display: table;
        }
        .v-center-cell {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            padding: 20mm 18mm;
        }

        /* ── Main content ────────────────────────────────────────────────── */
        main { width: 100%; }

        /* ── Logo Pancasila ──────────────────────────────────────────────── */
        .logo-row { text-align: center; margin-bottom: 6pt; }
        .logo-pancasila { width: 54pt; height: 54pt; }

        /* ── Blok judul — berlatar warna navy ────────────────────────────── */
        /*
         * Latar warna pada blok judul memberi identitas visual yang kuat
         * dan konsisten dengan warna band atas/bawah.
         * Padding horizontal lebih besar supaya teks tidak terlalu mepet border.
         */
        .judul-block {
            background-color: #1a3a5c;
            padding: 8pt 16pt 8pt 16pt;
            margin: 6pt 0 0 0;
        }
        .judul {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            line-height: 1.3;
            color: #ffffff;
            margin: 0;
        }
        .sub-judul {
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #c8a84b;
            margin-top: 2pt;
        }

        /* ── Garis pemisah ───────────────────────────────────────────────── */
        .divider {
            border: none;
            border-top: 1.5pt solid #1a3a5c;
            margin: 6pt 0;
        }
        .divider-gold {
            border: none;
            border-top: 0.8pt solid #c8a84b;
            margin: 2pt 0;
        }

        /* ── Logo instansi ───────────────────────────────────────────────── */
        .logo-instansi-wrap { text-align: center; margin: 14pt auto; }
        .logo-instansi-img  { width: 96pt; height: 96pt; }
        .logo-instansi-placeholder {
            width: 96pt; height: 96pt;
            border: 1.5pt dashed #9ca3af;
            margin: 0 auto;
        }

        /* ── Nama instansi ───────────────────────────────────────────────── */
        .nama-instansi {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            line-height: 1.3;
            color: #1a3a5c;
            margin-bottom: 2pt;
        }
        .alamat-instansi {
            font-size: 9.5pt;
            color: #444;
            line-height: 1.4;
            margin-bottom: 10pt;
        }

        /* ── Box nama santri ─────────────────────────────────────────────── */
        /*
         * Aksen garis kiri & kanan pada box memberi kesan "cap" / stempel
         * resmi tanpa harus menambah elemen baru.
         * border-left & border-right berwarna emas; border atas/bawah navy.
         */
        .nama-generus-section { margin-top: 10pt; }
        .nama-generus-label {
            font-size: 9pt;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #1a3a5c;
            margin-bottom: 4pt;
            font-weight: bold;
        }
        .nama-generus-box {
            width: 70%;
            margin: 0 auto;
            border-top: 2pt solid #1a3a5c;
            border-bottom: 2pt solid #1a3a5c;
            border-left: 5pt solid #c8a84b;
            border-right: 5pt solid #c8a84b;
            padding: 7pt 12pt;
            font-size: 13.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #1a1a1a;
            background-color: #f8f6f0;
        }

        /* ── Ornamen bawah ───────────────────────────────────────────────── */
        .bottom-ornament {
            margin-top: 14pt;
            text-align: center;
            font-size: 8.5pt;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #1a3a5c;
            font-weight: bold;
        }
        /* titik pemisah kiri-kanan teks ornamen bawah */
        .ornament-line {
            display: inline-block;
            width: 20pt;
            height: 0.8pt;
            background-color: #c8a84b;
            vertical-align: middle;
            margin: 0 5pt;
        }
    </style>
</head>
<body>

{{-- ═══════════════════════════════════════════════════════════════════════
     DEKORATIF — semua position:fixed, dideklarasikan sekali di luar loop.
     ═══════════════════════════════════════════════════════════════════════ --}}

{{-- Border ganda --}}
<div class="border-outer"></div>
<div class="border-inner"></div>

{{-- Band warna solid atas & bawah --}}
<div class="band-top"></div>
<div class="band-bottom"></div>

{{-- Ornamen sudut emas (8 div = 4 pojok × 2 kaki siku) --}}
<div class="corner-tl-h"></div><div class="corner-tl-v"></div>
<div class="corner-tr-h"></div><div class="corner-tr-v"></div>
<div class="corner-bl-h"></div><div class="corner-bl-v"></div>
<div class="corner-br-h"></div><div class="corner-br-v"></div>

{{-- Garis aksen vertikal samping --}}
<div class="accent-left"></div>
<div class="accent-right"></div>

{{-- ═══════════════════════════════════════════════════════════════════════
     CENTERING VERTIKAL — table/table-cell wrapper
     ═══════════════════════════════════════════════════════════════════════ --}}
<div class="v-center-wrapper">
    <div class="v-center-cell">

@foreach ($generuses as $generus)

<div class="cover-page">
    <main>

        {{-- Logo Pancasila --}}
        <div class="logo-row">
            @if ($pancasilaBase64)
                <img class="logo-pancasila" src="{{ $pancasilaBase64 }}" alt="Logo Pancasila" />
            @else
                <div style="width:54pt;height:54pt;border:1pt dashed #aaa;margin:0 auto;"></div>
            @endif
        </div>

        {{-- Blok judul berlatar navy --}}
        <div class="judul-block">
            <div class="judul">Laporan Hasil Belajar Santri</div>
            <div class="sub-judul">Taman Pendidikan Al Qur'an</div>
        </div>

        {{-- Garis pemisah setelah judul --}}
        <hr class="divider-gold" />
        <hr class="divider" />

        {{-- Logo Instansi --}}
        <div class="logo-instansi-wrap">
            @if ($logoBase64)
                <img class="logo-instansi-img" src="{{ $logoBase64 }}" alt="Logo Instansi" />
            @else
                <div class="logo-instansi-placeholder"></div>
            @endif
        </div>

        {{-- Garis pemisah sebelum nama instansi --}}
        <hr class="divider" />
        <hr class="divider-gold" />

        {{-- Nama & Alamat Instansi --}}
        <div class="nama-instansi" style="margin-top:6pt;">{{ $namaInstansi }}</div>
        @if ($alamatInstansi)
            <div class="alamat-instansi">{{ $alamatInstansi }}</div>
        @endif

        {{-- Box Nama Santri --}}
        <div class="nama-generus-section">
            <div class="nama-generus-label">Nama Santri</div>
            <div class="nama-generus-box">{{ $generus->name }}</div>
        </div>

        {{-- Ornamen bawah dengan garis emas kiri-kanan --}}
        <div class="bottom-ornament">
            <span class="ornament-line"></span>
            Penggerak Pembina Generus Kediri Barat
            <span class="ornament-line"></span>
        </div>

    </main>
</div>

@endforeach

    </div>{{-- .v-center-cell --}}
</div>{{-- .v-center-wrapper --}}

</body>
</html>