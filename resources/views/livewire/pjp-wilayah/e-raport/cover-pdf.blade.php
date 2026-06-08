<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Cover Raport</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        @page { size: A4 portrait; margin: 0; }

        body {
            font-family: "Times New Roman", Times, serif;
            color: #1a1a1a;
            background: #fff;
            width: 210mm;
            height: 297mm;
            overflow: hidden;
        }

        .page-break { page-break-after: always; }

        .cover {
            width: 210mm;
            height: 297mm;
            position: relative;
            overflow: hidden;
            background: #fff;
        }

        /* frame.png — background layer penuh */
        .cover-frame {
            position: absolute;
            top: 0; left: 0;
            width: 210mm;
            height: 297mm;
            z-index: 1;
        }

        /* Konten di atas frame */
        .cover-content {
            position: absolute;
            top: 0; left: 0;
            width: 210mm;
            height: 297mm;
            z-index: 2;
            text-align: center;
        }

        /* Layout tabel utama */
        .layout-table {
            width: 210mm;
            height: 297mm;
            border-collapse: collapse;
        }
        .layout-table > tr > td { padding: 0; vertical-align: top; }

        /* Margin sisi: hindari ornamen pojok frame.png */
        .col-side { width: 22mm; }

        /* Spacer atas: hindari garis hias atas frame.png */
        .spacer-top { height: 26mm; }

        /* Spacer bawah: hindari garis hias bawah frame.png */
        .spacer-bottom { height: 22mm; }

        /*
         * cover-elements.png — SATU gambar, tampil SEKALI.
         *
         * height:110mm mengunci tinggi render. DomPDF akan scale
         * width secara proporsional (width:auto).
         * Gambar ditampilkan center via text-align:center pada wrapper.
         *
         * TUNING jika masih ada ruang kosong berlebih di bawah gambar:
         *   → Naikkan height (misal 150mm atau 155mm)
         * TUNING jika gambar terpotong bawah / overflow:
         *   → Turunkan height (misal 140mm atau 135mm)
         */
        .cover-elements-img {
            height: 110mm;
            width: auto;
            display: block;
            margin: 0 auto;
        }

        /* Garis SVG pemisah */
        .mid-line-wrap { text-align: center; padding: 2mm 0; }

        /* Logo instansi custom */
        .logo-instansi-wrap { text-align: center; padding: 2mm 0; }
        .logo-instansi-img  { width: 45mm; height: 45mm; }
        .logo-instansi-placeholder {
            width: 45mm; height: 45mm;
            border: 2pt dashed #9ca3af;
            margin: 0 auto; display: block;
        }

        /* Nama instansi */
        .nama-instansi {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #1a5c4a;
            line-height: 1.3;
            text-align: center;
            padding-bottom: 1.5mm;
        }

        /* Alamat instansi */
        .alamat-instansi {
            font-size: 11pt;
            color: #444;
            line-height: 1.5;
            text-align: center;
            padding-bottom: 2mm;
        }

        /* Kotak nama santri */
        .kotak-nama-wrap { text-align: center; padding: 3mm 0 1.5mm 0; }
        .kotak-nama-table {
            margin: 0 auto;
            border-collapse: collapse;
            border: 2pt solid #1a5c4a;
            background-color: #f0faf5;
            width: 70%;
        }
        .kotak-nama-table td { padding: 3.5mm 8mm; text-align: center; }
        .kotak-nama-text {
            font-size: 15pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #1a1a1a;
            line-height: 1.3;
        }

        /* Tagline — lebar sejajar dengan kotak-nama-table (70%) */
        .tagline-wrap { width: 70%; margin: 0 auto; padding: 1.5mm 0 0 0; text-align: center; }
        .tagline-text {
            font-size: 12pt;
            font-weight: bold;
            font-style: italic;
            color: #1a5c4a;
            line-height: 1.5;
            text-align: center;
        }
    </style>
</head>
<body>

@php
$midLineSvg = static function(): string {
    $w = 500; $h = 20; $mid = $w / 2;
    return '<svg xmlns="http://www.w3.org/2000/svg" width="100%" height="6mm"'
         . ' viewBox="0 0 ' . $w . ' ' . $h . '">'
         . '<circle cx="12"         cy="10" r="3"  fill="#1a5c4a"/>'
         . '<circle cx="26"         cy="10" r="2"  fill="#1a5c4a"/>'
         . '<circle cx="' . ($w-12) . '" cy="10" r="3"  fill="#1a5c4a"/>'
         . '<circle cx="' . ($w-26) . '" cy="10" r="2"  fill="#1a5c4a"/>'
         . '<line x1="36" y1="10" x2="' . ($mid-28) . '" y2="10"'
         .     ' stroke="#1a5c4a" stroke-width="1.2"/>'
         . '<line x1="' . ($mid+28) . '" y1="10" x2="' . ($w-36) . '" y2="10"'
         .     ' stroke="#1a5c4a" stroke-width="1.2"/>'
         . '<polygon points="' . $mid . ',2 ' . ($mid+10) . ',10 '
         .     $mid . ',18 ' . ($mid-10) . ',10" fill="#1a5c4a"/>'
         . '<circle cx="' . ($mid-20) . '" cy="10" r="3"'
         .     ' fill="none" stroke="#1a5c4a" stroke-width="1"/>'
         . '<circle cx="' . ($mid+20) . '" cy="10" r="3"'
         .     ' fill="none" stroke="#1a5c4a" stroke-width="1"/>'
         . '</svg>';
};
@endphp

@foreach ($generuses as $generus)

<div class="cover">

    {{-- Layer 1: frame.png — ornamen pojok + border + garis hias ─────── --}}
    @if ($frameBase64)
        <img class="cover-frame" src="{{ $frameBase64 }}" alt="" />
    @endif

    {{-- Layer 2: Konten ──────────────────────────────────────────────── --}}
    <div class="cover-content">
        <table class="layout-table">
            <tr>
                <td class="col-side"></td>
                <td style="vertical-align:top;">
                    <table style="width:100%; border-collapse:collapse;">

                        {{-- Spacer atas --}}
                        <tr><td class="spacer-top"></td></tr>

                        {{-- ══ cover-elements.png — SATU gambar, SEKALI tampil ══ --}}
                        @if ($coverElementsBase64)
                            <tr><td style="text-align:center;">
                                <img class="cover-elements-img"
                                     src="{{ $coverElementsBase64 }}" alt="" />
                            </td></tr>
                        @endif

                        {{-- ══ BLOK DINAMIS ════════════════════════════════════ --}}

                        {{-- Garis SVG pemisah --}}
                        <tr><td>
                            <div class="mid-line-wrap">{!! $midLineSvg() !!}</div>
                        </td></tr>

                        {{-- Logo instansi custom --}}
                        <tr><td>
                            <div class="logo-instansi-wrap">
                                @if ($logoBase64)
                                    <img class="logo-instansi-img"
                                         src="{{ $logoBase64 }}" alt="" />
                                @else
                                    <div class="logo-instansi-placeholder"></div>
                                @endif
                            </div>
                        </td></tr>

                        {{-- Nama instansi --}}
                        <tr><td>
                            <div class="nama-instansi">{{ $namaInstansi }}</div>
                        </td></tr>

                        {{-- Alamat --}}
                        @if ($alamatInstansi)
                            <tr><td>
                                <div class="alamat-instansi">{{ $alamatInstansi }}</div>
                            </td></tr>
                        @endif

                        {{-- Kotak nama santri --}}
                        <tr><td>
                            <div class="kotak-nama-wrap">
                                <table class="kotak-nama-table">
                                    <tr>
                                        <td>
                                            <div style="font-size:8pt; text-transform:uppercase;
                                                letter-spacing:2px; color:#1a5c4a;
                                                text-align:center; margin-bottom:1.5mm;">
                                                Nama Santri
                                            </div>
                                            <span class="kotak-nama-text">
                                                {{ $generus->name }}
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </td></tr>

                        {{-- Tagline --}}
                        @if (!empty($tagline))
                            <tr><td>
                                <div class="tagline-wrap">
                                    <div class="tagline-text">{{ $tagline }}</div>
                                </div>
                            </td></tr>
                        @endif

                        {{-- Spacer bawah --}}
                        <tr><td class="spacer-bottom"></td></tr>

                    </table>
                </td>
                <td class="col-side"></td>
            </tr>
        </table>
    </div>

</div>

@if (! $loop->last)
    <div class="page-break"></div>
@endif

@endforeach

</body>
</html>