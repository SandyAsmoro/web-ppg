<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Raport — {{ $generus->name }}</title>
    <style>
        body, p, h1, h2, h3, h4, h5, h6, table, th, td, div {
            box-sizing: border-box;
            margin: 0; 
            padding: 0;
        }

        @page {
            size: A4 portrait;
            margin: 42mm 14mm 20mm 18mm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 10.5pt;
            color: #111;
            background: #fff;
        }

        /* ── KOP (HEADER) ────────────────────────────────── */
        header {
            position: fixed;
            top: -38mm;
            left: 0;
            right: 0;
            height: 35mm;
            text-align: center;
        }

        .kop-logo {
            width: 42pt;
            height: 42pt;
            margin-bottom: 4pt;
        }

        .kop-instansi {
            font-size: 10pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .kop-judul {
            font-size: 13.5pt;
            font-weight: bold;
            margin-top: 2pt;
            text-transform: uppercase;
        }

        .kop-line-wrap {
            margin-top: 6pt;
            border-bottom: 2.5pt double #111;
        }

        /* ── FOOTER & PAGE NUMBER ────────────────────────── */
        footer {
            position: fixed;
            bottom: -20mm;
            left: 0;
            right: 0;
            height: 15mm;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4pt;
        }
        
        /* Tambahan: Tarik semua isi kolom footer ke tengah vertikal */
        .footer-table td {
            vertical-align: middle; 
        }
        
        .footer-line-td {
            width: 38%;
        }
        
        /* Tambahan: Garis dipindah ke div, diberi sedikit margin agar pas di tengah font Arial */
        .footer-line {
            border-top: 1pt solid #9ca3af;
            margin-top: 1pt; 
        }

        .footer-text-td {
            width: 24%;
            text-align: center;
            padding: 0 5pt;
            white-space: nowrap;
        }
        .footer-text {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #6b7280;
        }

        .page-number {
            position: absolute;
            right: 0;
            bottom: 5mm;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt; 
            color: #9ca3af;
        }
        
        .pagenum:before {
            content: counter(page);
        }

        /* ── KONTEN UTAMA (MAIN) ─────────────────────────── */
        main {
            width: 100%;
        }

        /* ── INFO SISWA ─────────────────────── */
        .info-wrap {
            width: 100%; border-collapse: collapse;
            margin-bottom: 10pt; font-size: 10.5pt;
        }
        .info-wrap > tbody > tr > td { vertical-align: top; }
        
        /* Class khusus untuk Info Kiri (Nama & Kelas) */
        .info-kiri { width: 100%; border-collapse: collapse; }
        .info-kiri td { padding: 1.5pt 0; vertical-align: top; }
        .info-kiri .lbl { font-weight: bold; white-space: nowrap; width: 1%; }
        .info-kiri .sep { width: 1%; text-align: center; padding: 0 6pt; }

        /* Class khusus untuk Info Kanan (Semester & Tahun Ajaran) */
        .info-kanan { width: 100%; border-collapse: collapse; }
        .info-kanan td { padding: 1.5pt 0; vertical-align: top; }
        .info-kanan .lbl { font-weight: bold; white-space: nowrap; width: 1%; }
        .info-kanan .sep { width: 1%; text-align: center; padding: 0 6pt; }

        /* ── TABEL NILAI ─────────────────────────────────── */
        .tabel-nilai {
            width: 100%; border-collapse: collapse;
            font-size: 10pt; margin-bottom: 12pt;
            table-layout: fixed;
        }
        .tabel-nilai th,
        .tabel-nilai td {
            border: 1pt solid #4b5563;
            padding: 3pt 4pt;
            vertical-align: top;
        }
        .tabel-nilai thead th {
            background-color: #e5e7eb;
            font-weight: bold; text-align: center;
        }
        .tabel-nilai .col-no  { width: 6%;  text-align: center; }
        .tabel-nilai .col-mat { width: 40%; }
        .tabel-nilai .col-val { width: 10%; text-align: center; font-weight: bold; }
        .tabel-nilai .col-cap { width: 44%; font-style: italic; }
        .tabel-nilai .section-row td {
            background-color: #f3f4f6;
            font-weight: bold; font-style: normal; font-size: 10.5pt;
        }
        .tabel-nilai tr { page-break-inside: avoid; }

        /* ── BLOK KETERANGAN BAWAH ───────────────────────── */
        .blok-bawah { page-break-inside: avoid; }
        .blok-ket-wrap { width: 100%; border-collapse: collapse; margin-top: 5pt; }
        
        .td-kiri-dinamis {
            border: 1pt solid #4b5563;
            padding: 6pt 8pt; 
            vertical-align: top; 
            background-color: #fff;
        }

        .box-kanan {
            border: 1pt solid #4b5563;
            padding: 6pt 8pt; 
            background-color: #fff;
        }

        .box-title {
            font-size: 10pt; font-weight: bold;
            border-bottom: 1pt solid #9ca3af;
            padding-bottom: 2.5pt; margin-bottom: 4pt;
        }
        .ket-section-label {
            font-size: 9.5pt; font-weight: bold;
            margin-top: 4pt; margin-bottom: 2pt;
        }
        .ket-table {
            width: 100%; border-collapse: collapse;
            font-size: 9.5pt; margin-bottom: 4pt;
        }
        .ket-table td { padding: 1pt 0; vertical-align: top; }
        .ket-label { width: 50%; text-align: center; font-weight: bold; }
        .ket-sep   { width: 8%; text-align: center; }

        p.catatan-text { margin: 0; font-size: 10pt; line-height: 1.4; min-height: 22pt; }
        .blank-line { height: 16pt; border-bottom: 1pt solid #cbd5e1; }

        /* ── TANDA TANGAN ────────────────────────────────── */
        .blok-ttd {
            width: 100%; border-collapse: collapse;
            margin-top: 12pt; page-break-inside: avoid;
        }
        .blok-ttd td {
            text-align: center; vertical-align: top;
            font-size: 10pt; width: 33.33%; padding: 0 5pt;
        }
        .ttd-label { font-weight: bold; margin-bottom: 2pt; }
        .ttd-space { display: block; height: 46pt; }
        .ttd-name  { font-weight: bold; font-size: 10pt; }
        .ttd-date  { font-size: 10pt; }
    </style>
</head>
<body>

@php
    $jenjangLabel = match($template->jenjang) {
        'CB-PAUD' => 'Caberawit PAUD',
        'CB-A'    => 'Caberawit A',
        'CB-B'    => 'Caberawit B',
        'CB-C'    => 'Caberawit C',
        'PRA-RMJ' => 'Pra Remaja',
        'RMJ'     => 'Remaja',
        default   => $template->jenjang,
    };
    $semesterLabel = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam'][$template->semester] ?? $template->semester;

    $logoBase64 = '';
    if (!empty($logoPath) && file_exists($logoPath)) {
        $ext  = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        $mime = match($ext) {
            'svg'        => 'image/svg+xml',
            'png'        => 'image/png',
            'jpg','jpeg' => 'image/jpeg',
            default      => mime_content_type($logoPath) ?: 'image/png',
        };
        $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
    }
@endphp

{{-- HEADER --}}
<header>
    @if ($logoBase64)
        <img class="kop-logo" src="{{ $logoBase64 }}" alt="Logo TPA" />
    @endif
    <div class="kop-instansi">Taman Pendidikan Al-Qur'an</div>
    <div class="kop-judul">Laporan Hasil Belajar (Rapor)</div>
    <div class="kop-line-wrap"></div>
</header>

{{-- FOOTER (Diperbarui dengan div .footer-line) --}}
<footer>
    <table class="footer-table">
        <tr>
            <td class="footer-line-td"><div class="footer-line"></div></td>
            <td class="footer-text-td">
                <span class="footer-text">PPG Kediri Barat</span>
            </td>
            <td class="footer-line-td"><div class="footer-line"></div></td>
        </tr>
    </table>
    <div class="page-number">Hal. <span class="pagenum"></span></div>
</footer>

{{-- MAIN CONTENT --}}
<main>
    <table class="info-wrap">
        <tbody>
            <tr>
                <td style="width: 56%; padding-right: 8pt;">
                    <table class="info-kiri">
                        <tr>
                            <td class="lbl">Nama</td>
                            <td class="sep">:</td>
                            <td><strong>{{ $generus->name }}</strong></td>
                        </tr>
                        <tr>
                            <td class="lbl">Kelas</td>
                            <td class="sep">:</td>
                            <td>{{ $jenjangLabel }}</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 44%; padding-left: 4pt;">
                    <table class="info-kanan">
                        <tr>
                            <td class="lbl">Semester</td>
                            <td class="sep">:</td>
                            <td><strong>{{ $template->semester }} ({{ $semesterLabel }})</strong></td>
                        </tr>
                        <tr>
                            <td class="lbl">Tahun Ajaran</td>
                            <td class="sep">:</td>
                            <td>{{ $template->tahun_ajaran }}</td>
                        </tr>
                        @if ($entry->academicPeriod)
                        <tr>
                            <td class="lbl">Periode Akademik</td>
                            <td class="sep">:</td>
                            <td>{{ $entry->academicPeriod->name }} ({{ $entry->academicPeriod->academicYear->name }})</td>
                        </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    @php $no = 1; @endphp
    <table class="tabel-nilai">
        <colgroup>
            <col style="width: 6%;" />
            <col style="width: 40%;" />
            <col style="width: 10%;" />
            <col style="width: 44%;" />
        </colgroup>
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th style="text-align:center;">Materi</th>
                <th class="col-val">Nilai</th>
                <th style="text-align:center;">Capaian Target</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sections as $section)
                <tr class="section-row">
                    <td colspan="4">{{ $section->getSectionName() }}</td>
                </tr>
                @foreach ($section->items as $item)
                    @php
                        $ev      = $entry->values->firstWhere('template_item_id', $item->id);
                        $nilai   = $ev?->nilai;
                        $capaian = $ev?->capaian_target;
                    @endphp
                    <tr>
                        <td class="col-no">{{ $no++ }}</td>
                        <td class="col-mat">{{ $item->nama_materi }}</td>
                        <td class="col-val">{{ $nilai ?? '-' }}</td>
                        <td class="col-cap">{{ $capaian ?? '-' }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <div class="blok-bawah">
        {{-- BLOK KETERANGAN --}}
        <table class="blok-ket-wrap">
            <tbody>
                <tr>
                    {{-- KIRI: Keterangan Nilai --}}
                    <td class="td-kiri-dinamis" style="width: 38%;">
                        <div class="box-title">Keterangan Nilai</div>
                        <div class="ket-section-label">Nilai:</div>
                        <table class="ket-table">
                            <tr><td class="ket-label">91 – 100</td><td class="ket-sep">:</td><td>Sangat Baik</td></tr>
                            <tr><td class="ket-label">81 – 90</td><td class="ket-sep">:</td><td>Baik</td></tr>
                            <tr><td class="ket-label">71 – 80</td><td class="ket-sep">:</td><td>Cukup</td></tr>
                        </table>
                        <div class="ket-section-label">Predikat:</div>
                        <table class="ket-table">
                            <tr><td class="ket-label">A</td><td class="ket-sep">:</td><td>Sangat Baik</td></tr>
                            <tr><td class="ket-label">B</td><td class="ket-sep">:</td><td>Baik</td></tr>
                            <tr><td class="ket-label">C</td><td class="ket-sep">:</td><td>Cukup</td></tr>
                        </table>
                    </td>

                    {{-- GAP TENGAH --}}
                    <td style="width: 2%; border: none; padding: 0;"></td>

                    {{-- KANAN: Catatan & Tanggapan --}}
                    <td style="width: 60%; padding: 0; border: none; vertical-align: top;">
                        <div class="box-kanan">
                            <div class="box-title">Catatan Guru</div>
                            <p class="catatan-text">{{ $entry->catatan_guru ?? '—' }}</p>
                        </div>
                        <div style="height: 6pt;"></div>
                        <div class="box-kanan">
                            <div class="box-title">Tanggapan Orang Tua / Wali</div>
                            <div class="blank-line"></div>
                            <div class="blank-line"></div>
                            <div class="blank-line"></div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        {{-- TANDA TANGAN --}}
        <table class="blok-ttd">
            <tbody>
                {{-- BARIS 1: Tempat & Tanggal Tanda Tangan --}}
                <tr>
                    <td></td>
                    <td></td>
                    <td style="text-align: center; padding-bottom: 6pt;">
                        @if ($entry->tempat_tanda_tangan || $entry->tanggal_tanda_tangan)
                            <div class="ttd-date">
                                {{ $entry->tempat_tanda_tangan ?? 'Kediri' }},
                                {{ $entry->tanggal_tanda_tangan?->translatedFormat('d F Y') ?? '.............' }}
                            </div>
                        @else
                            <div class="ttd-date" style="visibility: hidden;">&nbsp;</div>
                        @endif
                    </td>
                </tr>
                {{-- BARIS 2: Label Jabatan, Ruang TTD, dan Nama Terang --}}
                <tr>
                    <td>
                        <div class="ttd-label">Orang Tua / Wali</div>
                        <span class="ttd-space"></span>
                        <div class="ttd-name">( {{ $entry->nama_orang_tua_wali ?? '.................................' }} )</div>
                    </td>
                    <td>
                        <div class="ttd-label">Kepala TPA</div>
                        <span class="ttd-space"></span>
                        <div class="ttd-name">( {{ $entry->nama_kepala_tpa ?? '.................................' }} )</div>
                    </td>
                    <td>
                        <div class="ttd-label">Guru Kelas</div>
                        <span class="ttd-space"></span>
                        <div class="ttd-name">( {{ $entry->nama_guru_kelas ?? '.................................' }} )</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>