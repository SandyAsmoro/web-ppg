# Konversi Foto Generus ke Format WebP

> Panduan operasional untuk proyek `web-ppg` (Laravel 12). Jalankan dahulu di lingkungan lokal/staging dan lakukan backup sebelum menyentuh data produksi.

## 1. Hasil analisis struktur proyek

Berdasarkan pemeriksaan repository:

- Proyek menggunakan **Laravel 12** dan mensyaratkan PHP `^8.2` (konfigurasi platform Composer proyek: PHP 8.3).
- Data foto Generus berada pada model `App\Models\Generus`, tabel `generus`, dengan kolom **`photo`**.
- Model `Generus` menggunakan `SoftDeletes`.
- Dependency gambar seperti Intervention Image belum tercantum pada bagian `require` di `composer.json` yang diperiksa.
- Model tidak menentukan disk atau direktori file. Karena itu, lokasi file dan disk penyimpanan **wajib dicocokkan dengan kode upload Generus yang sedang digunakan** sebelum menjalankan konversi massal.

File acuan: `app/Models/Generus.php`, `composer.json`, dan `routes/web.php`.

## 2. Prinsip konversi yang disarankan

Konversi dilakukan sebagai proses satu kali melalui Artisan Command, bukan saat halaman daftar Generus dibuka.

Alur yang aman:

1. Baca nilai path foto dari kolom `generus.photo`.
2. Ambil file dari disk Laravel yang sama dengan disk pada proses upload.
3. Buat file baru berekstensi `.webp` pada direktori yang sama.
4. Pastikan file WebP berhasil dibuat dan ukurannya lebih dari 0 byte.
5. Perbarui kolom `photo` ke path WebP hanya setelah file baru berhasil dibuat.
6. Simpan file asli terlebih dahulu. Jangan langsung menghapus JPG/PNG sumber.
7. Verifikasi tampilan foto, biodata, dan dokumen/rapor sebelum menghapus file lama secara terpisah.

Dengan cara ini, apabila proses gagal di tengah jalan, foto asli tetap tersedia dan database tidak diarahkan ke file hasil konversi yang belum berhasil dibuat.

## 3. Pemeriksaan sebelum mulai

### 3.1. Pastikan disk dan path upload

Cari kode yang mengunggah foto Generus, lalu identifikasi pemanggilan seperti:

- `Storage::disk('public')->put(...)`
- `$request->file('photo')->store(..., 'public')`
- `$request->file('photo')->storePublicly(...)`
- `$request->file('photo')->store(...)`

Catat disk, direktori, dan bentuk nilai yang disimpan ke kolom `photo`. Contoh nilai relatif: `generus/foto-123.jpg`.

**Penting:** contoh command pada panduan ini menggunakan disk `public`. Jika proses upload saat ini memakai disk lain (misalnya disk cloud), sesuaikan disk command agar membaca dan menulis pada disk yang sama. Jangan menganggap file berada di `public/` atau `storage/app/public/` sebelum memeriksa implementasi upload.

### 3.2. Periksa ekstensi GD

Jalankan:

```bash
php -m
```

Pastikan modul `gd` muncul. Periksa juga dukungan WebP:

```bash
php -r "var_dump(function_exists('imagewebp'));"
```

Hasil yang diharapkan adalah `bool(true)`. Jika tidak, aktifkan/instal GD dengan dukungan WebP pada lingkungan PHP yang menjalankan Artisan, termasuk server produksi.

### 3.3. Backup database dan file

1. Backup database melalui mekanisme backup database yang digunakan proyek.
2. Backup direktori foto pada disk yang digunakan aplikasi.
3. Simpan backup di lokasi terpisah dari folder publik aplikasi.
4. Catat jumlah data Generus dan jumlah baris yang memiliki nilai `photo`.

Contoh pemeriksaan jumlah data (sesuaikan koneksi database):

```sql
SELECT
    COUNT(*) AS total_generus,
    SUM(CASE WHEN photo IS NOT NULL AND photo <> '' THEN 1 ELSE 0 END) AS memiliki_foto
FROM generus
WHERE deleted_at IS NULL;
```

## 4. Buat Artisan Command

Buat command:

```bash
php artisan make:command ConvertGenerusPhotosToWebp
```

Buka file `app/Console/Commands/ConvertGenerusPhotosToWebp.php`, lalu gunakan implementasi berikut. Contoh ini menggunakan disk `public`, kolom `photo`, dan GD bawaan PHP.

```php
<?php

namespace App\\Console\\Commands;

use App\\Models\\Generus;
use Illuminate\\Console\\Command;
use Illuminate\\Support\\Facades\\Storage;
use Throwable;

class ConvertGenerusPhotosToWebp extends Command
{
    protected $signature = 'generus:photos-to-webp
                            {--dry-run : Periksa data tanpa mengubah file atau database}
                            {--quality=82 : Kualitas WebP, rentang 0-100}
                            {--limit=0 : Batasi jumlah data untuk pengujian}';

    protected $description = 'Konversi foto Generus ke WebP dan perbarui path foto';

    public function handle(): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('Fungsi imagewebp tidak tersedia. Periksa ekstensi GD dan dukungan WebP.');

            return self::FAILURE;
        }

        $quality = (int) $this->option('quality');

        if ($quality < 0 || $quality > 100) {
            $this->error('Opsi --quality harus berada pada rentang 0 sampai 100.');

            return self::FAILURE;
        }

        // Samakan disk ini dengan disk yang digunakan pada proses upload foto Generus.
        $disk = Storage::disk('public');

        $query = Generus::query()
            ->whereNotNull('photo')
            ->where('photo', '<>', '')
            ->whereRaw("LOWER(photo) NOT LIKE '%.webp'");

        $limit = (int) $this->option('limit');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $total = (clone $query)->count();

        $this->info("Data foto yang akan diperiksa: {$total}");

        $success = 0;
        $failed = 0;
        $skipped = 0;

        $query->chunkById(100, function ($generusList) use (
            $disk, $quality, &$success, &$failed, &$skipped
        ) {
            foreach ($generusList as $generus) {
                $sourcePath = $generus->photo;

                try {
                    if (! $disk->exists($sourcePath)) {
                        $this->warn("Tidak ditemukan: Generus #{$generus->id} ({$sourcePath})");
                        $failed++;
                        continue;
                    }

                    $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
                    $absoluteSource = $disk->path($sourcePath);

                    $image = match ($extension) {
                        'jpg', 'jpeg' => @imagecreatefromjpeg($absoluteSource),
                        'png' => @imagecreatefrompng($absoluteSource),
                        'webp' => @imagecreatefromwebp($absoluteSource),
                        default => false,
                    };

                    if (! $image) {
                        $this->warn("Format tidak didukung atau file rusak: {$sourcePath}");
                        $failed++;
                        continue;
                    }

                    $targetPath = pathinfo($sourcePath, PATHINFO_DIRNAME)
                        . '/'
                        . pathinfo($sourcePath, PATHINFO_FILENAME)
                        . '.webp';

                    $targetPath = ltrim(str_replace('\\\\', '/', $targetPath), './');

                    if ($this->option('dry-run')) {
                        $this->line("[DRY RUN] {$sourcePath} -> {$targetPath}");
                        imagedestroy($image);
                        $skipped++;
                        continue;
                    }

                    // Pertahankan transparansi pada sumber PNG.
                    imagepalettetotruecolor($image);
                    imagealphablending($image, true);
                    imagesavealpha($image, true);

                    $absoluteTarget = $disk->path($targetPath);
                    $targetDirectory = dirname($absoluteTarget);

                    if (! is_dir($targetDirectory)) {
                        mkdir($targetDirectory, 0755, true);
                    }

                    $written = imagewebp($image, $absoluteTarget, $quality);
                    imagedestroy($image);

                    if (! $written || ! $disk->exists($targetPath) || $disk->size($targetPath) === 0) {
                        $this->warn("Gagal membuat WebP: {$targetPath}");
                        $failed++;
                        continue;
                    }

                    // Database diperbarui hanya setelah file WebP tervalidasi.
                    $generus->update(['photo' => $targetPath]);

                    $this->info("Berhasil: Generus #{$generus->id} -> {$targetPath}");
                    $success++;
                } catch (Throwable $exception) {
                    $this->error("Gagal Generus #{$generus->id}: {$exception->getMessage()}");
                    $failed++;
                }
            }
        });

        $this->newLine();
        $this->table(
            ['Status', 'Jumlah'],
            [
                ['Berhasil', $success],
                ['Gagal', $failed],
                ['Dry-run / dilewati', $skipped],
            ]
        );

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
```

> Catatan implementasi: kode di atas menangani JPG/JPEG, PNG, dan WebP yang belum berekstensi WebP. File GIF, BMP, HEIC, SVG, dan format lain tidak dikonversi. Jika aplikasi menerima format tersebut, tambahkan penanganan format secara teruji sebelum menjalankan proses massal. Orientasi EXIF pada sebagian foto JPEG juga perlu diuji; bila foto tampak miring setelah konversi, tambahkan koreksi orientasi sebelum menyimpan WebP.

## 5. Jalankan secara bertahap

### 5.1. Uji satu data terlebih dahulu

```bash
php artisan generus:photos-to-webp --dry-run --limit=1
```

Dry-run hanya menampilkan rencana konversi. Tidak ada file atau database yang diubah.

Kemudian jalankan pada satu data uji:

```bash
php artisan generus:photos-to-webp --limit=1
```

Periksa hasilnya:
- File `.webp` terbentuk pada disk yang benar.
- File dapat dibuka dan kualitasnya layak.
- Nilai `generus.photo` berubah ke path WebP.
- Foto muncul pada halaman manajemen Generus dan halaman lain yang menggunakan foto tersebut.

### 5.2. Konversi seluruh data

Setelah pengujian berhasil dan backup tersedia:

```bash
php artisan generus:photos-to-webp --quality=82
```

Nilai kualitas dapat disesuaikan. Uji beberapa foto dengan detail dan ukuran berbeda sebelum memilih nilai final.

Jika proses terhenti, jalankan kembali command. Baris yang kolom `photo`-nya sudah berakhiran `.webp` akan dilewati. Periksa dahulu file yang gagal sebelum mengulang proses.

## 6. Verifikasi setelah konversi

### 6.1. Periksa data database

```sql
SELECT id, name, photo
FROM generus
WHERE deleted_at IS NULL
ORDER BY id DESC
LIMIT 20;
```

Hitung ekstensi foto:

```sql
SELECT
    SUM(CASE WHEN LOWER(photo) LIKE '%.webp' THEN 1 ELSE 0 END) AS webp,
    SUM(CASE WHEN photo IS NOT NULL AND photo <> ''
              AND LOWER(photo) NOT LIKE '%.webp' THEN 1 ELSE 0 END) AS non_webp
FROM generus
WHERE deleted_at IS NULL;
```

### 6.2. Periksa tampilan aplikasi

Uji setidaknya:
- Daftar dan detail Generus.
- Form edit data Generus.
- Preview biodata/rapor dan hasil PDF yang menampilkan foto.
- Foto dengan latar transparan (PNG).
- Foto portrait dan landscape.
- Hak akses foto sesuai aturan aplikasi.

Jika foto tidak tampil, periksa apakah komponen tampilan mengasumsikan ekstensi lama, membentuk URL secara manual, atau menggunakan disk yang berbeda. Gunakan mekanisme URL dari disk yang benar, bukan mengganti ekstensi pada URL secara membabi buta.

## 7. Hapus file lama (opsional, setelah verifikasi)

**Jangan menghapus file sumber dalam proses konversi yang sama.** Setelah seluruh halaman dan dokumen teruji, buat daftar file lama yang tidak lagi direferensikan oleh kolom `generus.photo`. Pastikan file tersebut tidak dipakai tabel atau fitur lain.

Lakukan penghapusan pada tahap terpisah, setelah backup dipastikan dapat dipulihkan. Untuk tahap awal, menyimpan file asli lebih aman.

## 8. Catatan deployment

- Jalankan command dari release/server yang memiliki akses ke database dan disk foto yang benar.
- Jika foto berada pada object storage/cloud, jangan memakai `Storage::disk('public')->path()`; disk remote tidak menyediakan path lokal. Gunakan alur stream/download ke file sementara, konversi, lalu upload kembali ke disk tersebut.
- Untuk jumlah foto besar, jalankan dalam batch kecil dan pantau ruang disk, waktu proses, serta log.
- Jangan menjalankan konversi serentak dari beberapa proses.
- Simpan backup database dan file sampai hasil produksi benar-benar tervalidasi.

## 9. Checklist pelaksanaan

- [ ] Disk dan direktori upload foto Generus sudah dipastikan dari kode upload.
- [ ] Backup database dan seluruh file foto tersedia.
- [ ] PHP GD dengan dukungan WebP aktif pada CLI dan server web.
- [ ] Dry-run selesai tanpa masalah yang belum dipahami.
- [ ] Uji konversi satu foto berhasil.
- [ ] Foto tampil pada halaman Generus, biodata, dan PDF.
- [ ] Konversi massal selesai dan jumlah berhasil/gagal dicatat.
- [ ] File asli tetap disimpan sampai verifikasi final.
