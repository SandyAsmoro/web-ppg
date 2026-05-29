<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <title>Raport — {{ $generus->name }}</title>
    <style>
        /* ════════════════════════════════════════════════════════════════
           RESET
        ════════════════════════════════════════════════════════════════ */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        /* ════════════════════════════════════════════════════════════════
           @page — A4, margin minimal (kop/footer masuk konten via tabel)
           Tidak pakai @top-center / @bottom-center karena Chromium
           tidak mendukung CSS Paged Media running elements.
           Kop & footer diulang via display:table-header-group /
           display:table-footer-group — didukung penuh oleh Chromium.
        ════════════════════════════════════════════════════════════════ */
        @page {
            size: A4 portrait;
            margin: 0;
            /* Margin nol di sini; margin halaman sebenarnya diatur
               lewat padding sel tabel pembungkus di bawah */
        }

        html,
        body {
            width: 210mm;
            font-family: "Times New Roman", Times, serif;
            font-size: 10.5pt;
            color: #111;
            background: #fff;
        }

        /* ════════════════════════════════════════════════════════════════
           TABEL PEMBUNGKUS HALAMAN
           thead  → kop surat   (repeat tiap halaman)
           tfoot  → footer      (repeat tiap halaman)
           tbody  → konten raport
        ════════════════════════════════════════════════════════════════ */
        table.page-wrap {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        /* Chromium menghormati display:table-header-group &
           display:table-footer-group untuk repeat di setiap halaman */
        table.page-wrap thead {
            display: table-header-group;
        }

        table.page-wrap tfoot {
            display: table-footer-group;
        }

        table.page-wrap tbody {
            display: table-row-group;
        }

        /* Sel kop */
        .cell-kop {
            padding: 10mm 14mm 4mm 18mm;
        }

        /* Sel spacer footer — menahan konten agar tidak menabrak fixed footer */
        .cell-footer-spacer {
            padding: 0 14mm 0 18mm;
            height: 15mm;
            /* Tinggi ruang aman untuk mencegah overlap */
        }

        /* Sel konten — Lepas height kuno agar pembagian halaman fleksibel dan natural */
        .cell-body {
            padding: 4mm 14mm 0 18mm;
            vertical-align: top;
        }

        /* Wrapper dalam cell-body agar padding bawah tetap ada */
        .body-inner {
            padding-bottom: 8mm;
        }

        /* ════════════════════════════════════════════════════════════════
           KOP SURAT
        ════════════════════════════════════════════════════════════════ */
        .kop-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            border-bottom: 3px double #111;
            padding-bottom: 5pt;
            width: 100%;
        }

        .kop-inner img {
            width: 44pt;
            height: 44pt;
            object-fit: contain;
            margin-bottom: 3pt;
        }

        .kop-org-name {
            font-size: 8pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-align: center;
            text-transform: uppercase;
        }

        .kop-title {
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
            margin-top: 2pt;
            letter-spacing: 0.3px;
        }

        /* ════════════════════════════════════════════════════════════════
           FIXED FOOTER
           Akan dicetak mutlak menempel di bagian bawah setiap halaman fisik
        ════════════════════════════════════════════════════════════════ */
        .footer-fixed {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 210mm;
            padding: 3mm 14mm 6mm 18mm;
            background: #ffffff;
            /* Mencegah tembus pandang apabila ada konten overflow */
            z-index: 9999;
        }

        .footer-inner {
            width: 100%;
            display: flex;
            align-items: center;
            border-top: 1px solid #9ca3af;
            padding-top: 3pt;
        }

        .footer-inner .line {
            flex: 1;
            border-top: 0;
            /* garis sudah di .footer-inner */
        }

        .footer-inner .footer-text {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #6b7280;
            padding: 0 12pt;
        }

        /* ════════════════════════════════════════════════════════════════
           INFO SISWA — 2 kolom
        ════════════════════════════════════════════════════════════════ */
        .info-siswa {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 8pt;
            margin-bottom: 7pt;
            font-size: 10.5pt;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 1.5pt 0;
            vertical-align: top;
        }

        .info-table .label {
            font-weight: 600;
            white-space: nowrap;
            width: 36%;
        }

        .info-table .sep {
            width: 5%;
        }

        /* ════════════════════════════════════════════════════════════════
           TABEL NILAI
        ════════════════════════════════════════════════════════════════ */
        .tabel-nilai {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            margin-bottom: 7pt;
            table-layout: fixed;
        }

        /* Header tabel nilai ikut repeat karena berada di <thead> dalam
           tabel nilai sendiri (nested di dalam tbody page-wrap) */
        .tabel-nilai thead {
            display: table-header-group;
        }

        .tabel-nilai th,
        .tabel-nilai td {
            border: 1px solid #4b5563;
            padding: 2.5pt 4pt;
            vertical-align: top;
        }

        .tabel-nilai th {
            background: #e5e7eb;
            font-size: 10pt;
            font-weight: bold;
            text-align: center;
        }

        /* Kolom No */
        .tabel-nilai col.col-no {
            width: 6%;
        }

        /* Kolom Materi */
        .tabel-nilai col.col-mat {
            width: 40%;
        }

        /* Kolom Nilai */
        .tabel-nilai col.col-val {
            width: 10%;
        }

        /* Kolom Capaian otomatis sisa */

        .tabel-nilai td:first-child {
            text-align: center;
        }

        .tabel-nilai td:nth-child(3) {
            text-align: center;
            font-weight: bold;
        }

        .tabel-nilai td:last-child {
            font-style: italic;
        }

        .tabel-nilai .section-row {
            background: #f3f4f6;
            font-weight: bold;
            font-size: 10.5pt;
        }

        /* Override selector td:first-child — section row harus rata kiri */
        .tabel-nilai .section-row td,
        .tabel-nilai .section-row td:first-child,
        .tabel-nilai .section-row td:nth-child(3) {
            text-align: left;
            font-style: normal;
            font-weight: bold;
        }

        .tabel-nilai tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* ════════════════════════════════════════════════════════════════
           BLOK KETERANGAN + CATATAN GURU + TANGGAPAN ORTU
        ════════════════════════════════════════════════════════════════ */
        .blok-ket-catatan {
            display: grid;
            grid-template-columns: 148pt 1fr;
            gap: 6pt;
            /* align-items: start; */
            align-items: stretch;
            margin-top: 6pt;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .box {
            border: 1px solid #4b5563;
            padding: 5pt;
        }

        .box-title {
            font-size: 10pt;
            font-weight: bold;
            border-bottom: 1px solid #9ca3af;
            padding-bottom: 3pt;
            margin-bottom: 5pt;
        }

        .ket-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-bottom: 5pt;
        }

        .ket-table td {
            padding: 1pt 0;
            vertical-align: top;
        }

        .ket-table .ket-label {
            font-weight: bold;
            text-align: center;
            width: 45%;
        }

        .ket-table .ket-sep {
            width: 8%;
        }

        .ket-section-label {
            font-size: 8.5pt;
            font-weight: bold;
            margin-bottom: 3pt;
        }

        .catatan-guru-text {
            font-size: 9.5pt;
            min-height: 38pt;
        }

        .blank-line {
            height: 18pt;
            border-bottom: 1px solid #cbd5e1;
        }

        /* ════════════════════════════════════════════════════════════════
           TANDA TANGAN
        ════════════════════════════════════════════════════════════════ */
        .grid-ttd {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6pt;
            margin-top: 14pt;
            text-align: center;
            font-size: 10pt;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .ttd-date-zone {
            height: 14pt;
            font-size: 9pt;
            margin-bottom: 2pt;
        }

        .ruang-ttd {
            height: 50pt;
        }
    </style>
</head>

<body>

    @php
        $jenjangLabel = match ($template->jenjang) {
            'CB-PAUD' => 'Caberawit PAUD',
            'CB-A' => 'Caberawit A',
            'CB-B' => 'Caberawit B',
            'CB-C' => 'Caberawit C',
            'PRA-RMJ' => 'Pra Remaja',
            'RMJ' => 'Remaja',
            default => $template->jenjang,
        };
        $semesterLabel =
            ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam'][$template->semester] ?? $template->semester;

        $logoBase64 = '';
        if (!empty($logoPath) && file_exists($logoPath)) {
            $mime = mime_content_type($logoPath) ?: 'image/svg+xml';
            $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
        }
    @endphp

    {{-- ════════════════════════════════════════════════════════════════
         TABEL PEMBUNGKUS HALAMAN
    ════════════════════════════════════════════════════════════════ --}}
    <table class="page-wrap">

        {{-- ── KOP SURAT — repeat di setiap halaman ─────────────────── --}}
        <thead>
            <tr>
                <td class="cell-kop">
                    <div class="kop-inner">
                        @if ($logoBase64)
                            <img src="{{ $logoBase64 }}" alt="Logo TPA" />
                        @endif
                        <div class="kop-org-name">Taman Pendidikan Al-Qur'an</div>
                        <div class="kop-title">Laporan Hasil Belajar (Rapor)</div>
                    </div>
                </td>
            </tr>
        </thead>

        {{-- ── FOOTER SPACER — repeat di setiap halaman sebagai bumper penahan konten ── --}}
        <tfoot>
            <tr>
                <td class="cell-footer-spacer"></td>
            </tr>
        </tfoot>

        {{-- ── KONTEN UTAMA ────────────────────────────────────────── --}}
        <tbody>
            <tr>
                <td class="cell-body">
                    <div class="body-inner">

                        {{-- INFO SISWA --}}
                        <div class="info-siswa">
                            <table class="info-table">
                                <tr>
                                    <td class="label">Nama</td>
                                    <td class="sep">:</td>
                                    <td><strong>{{ $generus->name }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="label">Kelas</td>
                                    <td class="sep">:</td>
                                    <td>{{ $jenjangLabel }}</td>
                                </tr>
                            </table>
                            <table class="info-table">
                                <tr>
                                    <td class="label">Semester</td>
                                    <td class="sep">:</td>
                                    <td><strong>{{ $template->semester }} ({{ $semesterLabel }})</strong></td>
                                </tr>
                                <tr>
                                    <td class="label">Tahun Ajaran</td>
                                    <td class="sep">:</td>
                                    <td>{{ $template->tahun_ajaran }}</td>
                                </tr>
                            </table>
                        </div>

                        {{-- TABEL NILAI --}}
                        @php $no = 1; @endphp
                        <table class="tabel-nilai">
                            <colgroup>
                                <col class="col-no" />
                                <col class="col-mat" />
                                <col class="col-val" />
                                <col />
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th style="text-align:left;">Materi</th>
                                    <th>Nilai</th>
                                    <th style="text-align:left;">Capaian Target</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sections as $section)
                                    <tr class="section-row">
                                        <td colspan="4">{{ $section->getSectionName() }}</td>
                                    </tr>
                                    @foreach ($section->items as $item)
                                        @php
                                            $ev = $entry->values->firstWhere('template_item_id', $item->id);
                                            $nilai = $ev?->nilai;
                                            $capaian = $ev?->capaian_target;
                                        @endphp
                                        <tr>
                                            <td>{{ $no++ }}</td>
                                            <td>{{ $item->nama_materi }}</td>
                                            <td>{{ $nilai ?? '-' }}</td>
                                            <td>{{ $capaian ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>

                        {{-- KETERANGAN NILAI + CATATAN GURU + TANGGAPAN ORTU --}}
                        <div class="blok-ket-catatan">

                            {{-- KIRI: Keterangan Nilai --}}
                            <div class="box">
                                <div class="box-title">Keterangan Nilai</div>

                                <div class="ket-section-label">Nilai:</div>
                                <table class="ket-table">
                                    <tr>
                                        <td class="ket-label">91 – 100</td>
                                        <td class="ket-sep">:</td>
                                        <td>Sangat Baik</td>
                                    </tr>
                                    <tr>
                                        <td class="ket-label">81 – 90</td>
                                        <td class="ket-sep">:</td>
                                        <td>Baik</td>
                                    </tr>
                                    <tr>
                                        <td class="ket-label">71 – 80</td>
                                        <td class="ket-sep">:</td>
                                        <td>Cukup</td>
                                    </tr>
                                </table>

                                <div class="ket-section-label">Predikat:</div>
                                <table class="ket-table">
                                    <tr>
                                        <td class="ket-label">A</td>
                                        <td class="ket-sep">:</td>
                                        <td>Sangat Baik</td>
                                    </tr>
                                    <tr>
                                        <td class="ket-label">B</td>
                                        <td class="ket-sep">:</td>
                                        <td>Baik</td>
                                    </tr>
                                    <tr>
                                        <td class="ket-label">C</td>
                                        <td class="ket-sep">:</td>
                                        <td>Cukup</td>
                                    </tr>
                                </table>
                            </div>

                            {{-- KANAN: Catatan Guru + Tanggapan Orang Tua --}}
                            {{-- Tambahkan height: 100% pada container agar mewarisi tinggi stretch dari grid utama --}}
                            <div style="display: flex; flex-direction: column; gap: 5pt; height: 100%;">

                                {{-- Kotak Catatan Guru (Tinggi dinamis sesuai teks/min-height) --}}
                                <div class="box">
                                    <div class="box-title">Catatan Guru</div>
                                    <p class="catatan-guru-text">{{ $entry->catatan_guru ?? '—' }}</p>
                                </div>

                                {{-- Kotak Tanggapan Orang Tua (Diberi flex-grow: 1 agar otomatis melar ke bawah mengisi sisa ruang) --}}
                                <div class="box" style="flex-grow: 1; display: flex; flex-direction: column;">
                                    <div class="box-title">Tanggapan Orang Tua / Wali</div>

                                    {{-- Pembungkus baris kosong --}}
                                    <div>
                                        @for ($i = 0; $i < 3; $i++)
                                            <div class="blank-line"></div>
                                        @endfor
                                    </div>
                                </div>

                            </div>

                        </div>{{-- /blok-ket-catatan --}}

                        {{-- TANDA TANGAN (BAGIAN YANG DIPERBAIKI PRESISI) --}}
                        <div class="teks-ttd grid-ttd mt-4 text-center">

                            {{-- Orang Tua --}}
                            <div>
                                <div class="ttd-date-zone"></div> {{-- Spacer tak terlihat biar sejajar lurus --}}
                                <div class="font-bold mb-1">Orang Tua / Wali</div>
                                <div class="ruang-ttd mx-4"></div>
                                <div class="font-bold mt-1">
                                    ( {{ $entry->nama_orang_tua_wali ?? '.................................' }} )
                                </div>
                            </div>

                            {{-- Kepala TPA --}}
                            <div>
                                <div class="ttd-date-zone"></div> {{-- Spacer tak terlihat biar sejajar lurus --}}
                                <div class="font-bold mb-1">Kepala TPA</div>
                                <div class="ruang-ttd mx-4"></div>
                                <div class="font-bold mt-1">
                                    ( {{ $entry->nama_kepala_tpa ?? '.................................' }} )
                                </div>
                            </div>

                            {{-- Guru Kelas — kota & tanggal di atas nama --}}
                            <div>
                                <div class="ttd-date-zone">
                                    @if ($entry->tempat_tanda_tangan || $entry->tanggal_tanda_tangan)
                                        {{ $entry->tempat_tanda_tangan }},
                                        {{ $entry->tanggal_tanda_tangan?->translatedFormat('d F Y') ?? '.............' }}
                                    @endif
                                </div>
                                <div class="font-bold mb-1">Guru Kelas</div>
                                <div class="ruang-ttd mx-4"></div>
                                <div class="font-bold mt-1">
                                    ( {{ $entry->nama_guru_kelas ?? '.................................' }} )
                                </div>
                            </div>

                        </div>{{-- /grid-ttd --}}

                    </div>{{-- /body-inner --}}
                </td>
            </tr>
        </tbody>

    </table>{{-- /page-wrap --}}

    {{-- ── FIXED FOOTER VISUAL ── --}}
    <div class="footer-fixed">
        <div class="footer-inner">
            <div class="line"></div>
            <span class="footer-text">PPG Kediri Barat</span>
            <div class="line"></div>
        </div>
    </div>

</body>

</html>
