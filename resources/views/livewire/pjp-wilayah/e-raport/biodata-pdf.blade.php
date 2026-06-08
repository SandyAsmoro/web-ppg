<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Biodata — {{ $generus->name }}</title>
    <style>
        body, p, h1, h2, h3, h4, h5, h6, table, th, td, div { box-sizing: border-box; margin: 0; padding: 0; }
        @page { size: A4 portrait; margin: 42mm 14mm 20mm 18mm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 11pt; color: #111; background: #fff; }

        header { position: fixed; top: -38mm; left: 0; right: 0; height: 35mm; text-align: center; }
        .kop-logo { width: 42pt; height: 42pt; margin-bottom: 4pt; }
        .kop-instansi { font-size: 10pt; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase; }
        .kop-judul { font-size: 13.5pt; font-weight: bold; margin-top: 2pt; text-transform: uppercase; }
        .kop-line-wrap { margin-top: 6pt; border-bottom: 2.5pt double #111; }

        /* footer { position: fixed; bottom: -20mm; left: 0; right: 0; height: 15mm; }
        .footer-table { width: 100%; border-collapse: collapse; margin-top: 4pt; }
        .footer-table td { vertical-align: middle; }
        .footer-line-td { width: 38%; border-top: 1pt solid #9ca3af; margin-top: 1pt; }
        .footer-text-td { width: 24%; text-align: center; padding: 0 5pt; white-space: nowrap; font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; color: #6b7280; } */

        main { width: 100%; padding-top: 10pt; }
        .tabel-data { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 11pt; margin-bottom: 30pt;}
        .tabel-data td { padding: 4pt 0; vertical-align: top; }
        .col-no { width: 5%; } .col-lbl { width: 38%; font-weight: bold; } .col-sep { width: 4%; }
        
        .blok-bawah { width: 100%; border-collapse: collapse; margin-top: 40pt; page-break-inside: avoid; }

        /* FOTO: wrapper div membatasi area, img mengisi penuh tanpa distorsi */
        .foto-wrapper { width: 3cm; height: 4cm; border: 1pt solid #9ca3af; overflow: hidden; }
        .foto-img     { width: 3cm; height: 4cm; }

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
    </style>
</head>
<body>

@php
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

<header>
    @if ($logoBase64) <img class="kop-logo" src="{{ $logoBase64 }}" alt="Logo TPA" /> @endif
    <div class="kop-instansi">Taman Pendidikan Al-Qur'an</div>
    <div class="kop-judul">IDENTITAS SANTRI</div>
    <div class="kop-line-wrap"></div>
</header>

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
</footer>

<main>
    <table class="tabel-data">
        <tr>
            <td class="col-no">1.</td>
            <td class="col-lbl">Nama Lengkap</td>
            <td class="col-sep">:</td>
            <td><strong>{{ $generus->name }}</strong></td>
        </tr>
        <tr>
            <td>2.</td>
            <td class="col-lbl">Tempat dan Tanggal Lahir</td>
            <td class="col-sep">:</td>
            <td>{{ $generus->birth_place ?? '-' }}, {{ $tglLahir }}</td>
        </tr>
        <tr>
            <td>3.</td>
            <td class="col-lbl">Jenis Kelamin</td>
            <td class="col-sep">:</td>
            <td>{{ $generus->gender ?? '-' }}</td>
        </tr>
        <tr>
            <td>4.</td>
            <td class="col-lbl">Alamat</td>
            <td class="col-sep">:</td>
            <td>{{ $generus->current_address ?? '-' }}</td>
        </tr>
        <tr>
            <td>5.</td>
            <td class="col-lbl">Masuk TPA</td>
            <td class="col-sep">:</td>
            <td></td>
        </tr>
        <tr>
            <td></td>
            <td style="padding-left: 12pt;">a. Tanggal</td>
            <td>:</td>
            <td>{{ $tglMasuk ?? '—' }}</td>
        </tr>
        <tr>
            <td></td>
            <td style="padding-left: 12pt;">b. Di Kelas</td>
            <td>:</td>
            <td>{{ $kelas }}</td>
        </tr>
        <tr>
            <td style="padding-top:8pt;">6.</td>
            <td class="col-lbl" style="padding-top:8pt;">Nama Orang Tua</td>
            <td style="padding-top:8pt;">:</td>
            <td style="padding-top:8pt;"></td>
        </tr>
        <tr>
            <td></td>
            <td style="padding-left: 12pt;">a. Ayah</td>
            <td>:</td>
            <td>{{ $namaAyah }}</td>
        </tr>
        <tr>
            <td></td>
            <td style="padding-left: 12pt;">b. Ibu</td>
            <td>:</td>
            <td>{{ $namaIbu }}</td>
        </tr>
        <tr>
            <td style="padding-top:8pt;">7.</td>
            <td class="col-lbl" style="padding-top:8pt;">Telp/HP</td>
            <td style="padding-top:8pt;">:</td>
            <td style="padding-top:8pt;">{{ $generus->parent_phone ?? '-' }}</td>
        </tr>
    </table>

    <table class="blok-bawah">
        <tr>
            {{-- Padding kiri 4% --}}
            <td style="width: 4%;"></td>

            {{-- Kolom Foto 38% --}}
            <td style="width: 38%; vertical-align: bottom;">
                @if ($generus->photo)
                    @php
                        $photoPath   = storage_path('app/public/' . $generus->photo);
                        $photoBase64 = '';
                        if (file_exists($photoPath)) {
                            $mime        = mime_content_type($photoPath);
                            $photoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($photoPath));
                        }
                    @endphp
                    @if ($photoBase64)
                        {{--
                            DomPDF tidak support object-fit maupun background-size:cover.
                            Solusi: wrapper div overflow:hidden ukuran 3x4cm, img di dalamnya
                            juga 3x4cm — gambar akan mengisi kotak penuh tanpa distorsi lebar.
                        --}}
                        <div class="foto-wrapper">
                            <img class="foto-img" src="{{ $photoBase64 }}" alt="Foto Santri" />
                        </div>
                    @else
                        <div style="width:3cm;height:4cm;border:1pt dashed #9ca3af;text-align:center;line-height:4cm;color:#9ca3af;font-size:8pt;">Foto 3x4</div>
                    @endif
                @else
                    <div style="width:3cm;height:4cm;border:1pt dashed #9ca3af;text-align:center;line-height:4cm;color:#9ca3af;font-size:8pt;">Foto 3x4</div>
                @endif
            </td>

            {{-- Gap tengah 16% --}}
            <td style="width: 16%;"></td>

            {{-- Kolom TTD Ketua TPA 38% --}}
            <td style="width: 38%; text-align: left; vertical-align: bottom;">
                <div style="margin-bottom: 4pt;">Kediri, {{ $tglCetak }}</div>
                <div style="font-weight: bold;">Ketua TPA</div>
                <div style="height: 52pt;"></div>
                <div style="font-weight: bold; font-size:11pt;">( {{ $tpaHead?->name ?? '.................................' }} )</div>
            </td>

            {{-- Padding kanan 4% --}}
            <td style="width: 4%;"></td>
        </tr>
    </table>
</main>

</body>
</html>