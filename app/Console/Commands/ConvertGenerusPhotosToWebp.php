<?php

namespace App\Console\Commands;

use App\Models\Generus;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ConvertGenerusPhotosToWebp extends Command
{
    protected $signature = 'generus:photos-to-webp
                            {--dry-run : Periksa data tanpa mengubah file atau database}
                            {--quality=82 : Kualitas WebP, rentang 0-100}
                            {--limit=0 : Batasi jumlah data/file untuk pengujian}
                            {--with-trashed : Sertakan data Generus yang sudah di-soft-delete}
                            {--folder= : Konversi SEMUA file JPG/PNG di folder disk public ini (termasuk subfolder), contoh: photos}';

    protected $description = 'Konversi foto Generus ke WebP dan perbarui path foto (file asli tidak dihapus)';

    private int $success = 0;
    private int $failed = 0;
    private int $skipped = 0;
    private int $linkedUpdated = 0;
    private int $bytesBefore = 0;
    private int $bytesAfter = 0;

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

        // Disk sama dengan proses upload foto Generus:
        // WebpImageConverter::store($this->photo, 'photos') -> disk 'public'
        $disk = Storage::disk('public');

        $folder = trim((string) $this->option('folder'), "/\\ ");

        if ($folder !== '') {
            $this->convertFolder($disk, $folder, $quality);
        } else {
            $this->convertFromDatabase($disk, $quality);
        }

        $this->newLine();

        $rows = [
            ['Berhasil', $this->success],
            ['Gagal', $this->failed],
            ['Dry-run / dilewati', $this->skipped],
        ];

        if ($folder !== '') {
            $rows[] = ['Baris Generus diperbarui', $this->linkedUpdated];
        }

        $this->table(['Status', 'Jumlah'], $rows);

        if ($this->success > 0 && $this->bytesBefore > 0) {
            $saved = $this->bytesBefore - $this->bytesAfter;
            $percent = round($saved / $this->bytesBefore * 100, 1);

            $this->info(sprintf(
                'Ukuran total: %s -> %s (hemat %s, %s%%)',
                $this->formatBytes($this->bytesBefore),
                $this->formatBytes($this->bytesAfter),
                $this->formatBytes(max($saved, 0)),
                $percent
            ));
        }

        return $this->failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Mode default: konversi foto yang tercatat di kolom generus.photo.
     */
    private function convertFromDatabase(Filesystem $disk, int $quality): void
    {
        $query = Generus::query()
            ->whereNotNull('photo')
            ->where('photo', '<>', '')
            ->whereRaw("LOWER(photo) NOT LIKE '%.webp'")
            ->orderBy('id');

        if ($this->option('with-trashed')) {
            $query->withTrashed();
        }

        $limit = (int) $this->option('limit');
        $total = (clone $query)->count();

        if ($limit > 0) {
            $total = min($total, $limit);
        }

        $this->info("Data foto yang akan diperiksa: {$total}");

        $process = function (Generus $generus) use ($disk, $quality) {
            $result = $this->convertFile($generus->photo, $disk, $quality, "Generus #{$generus->id}");

            if (is_string($result)) {
                // Database diperbarui hanya setelah file WebP tervalidasi.
                $generus->photo = $result;
                $generus->saveQuietly();
                $this->success++;
            } elseif ($result === null) {
                $this->skipped++;
            } else {
                $this->failed++;
            }
        };

        if ($limit > 0) {
            // chunkById() mengabaikan limit(), jadi untuk --limit ambil langsung.
            foreach ((clone $query)->limit($limit)->get() as $generus) {
                $process($generus);
            }

            return;
        }

        $query->chunkById(100, function ($generusList) use ($process) {
            foreach ($generusList as $generus) {
                $process($generus);
            }
        });
    }

    /**
     * Mode --folder: konversi semua JPG/PNG di folder, lalu arahkan baris
     * Generus yang memakai file tersebut ke versi WebP.
     */
    private function convertFolder(Filesystem $disk, string $folder, int $quality): void
    {
        if (! $disk->exists($folder)) {
            $this->error("Folder tidak ditemukan pada disk public: {$folder}");
            $this->failed++;

            return;
        }

        $files = collect($disk->allFiles($folder))
            ->map(fn ($path) => str_replace('\\', '/', $path))
            ->filter(fn ($path) => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true))
            ->values();

        $limit = (int) $this->option('limit');

        if ($limit > 0) {
            $files = $files->take($limit);
        }

        $this->info("File di folder '{$folder}' yang akan diperiksa: {$files->count()}");

        foreach ($files as $sourcePath) {
            $targetPath = $this->webpPath($sourcePath);

            // File WebP hasil konversi sebelumnya tidak perlu dibuat ulang.
            if ($disk->exists($targetPath) && $disk->size($targetPath) > 0) {
                $result = $targetPath;
            } else {
                $result = $this->convertFile($sourcePath, $disk, $quality, $sourcePath);
            }

            if (is_string($result)) {
                $this->success++;

                // Arahkan baris Generus yang masih memakai file lama.
                $rows = Generus::withTrashed()->where('photo', $sourcePath)->get();

                foreach ($rows as $generus) {
                    $generus->photo = $result;
                    $generus->saveQuietly();
                    $this->linkedUpdated++;
                }
            } elseif ($result === null) {
                $this->skipped++;
            } else {
                $this->failed++;
            }
        }
    }

    /**
     * Konversi satu file.
     *
     * @return string|false|null path WebP jika berhasil, null jika dry-run, false jika gagal
     */
    private function convertFile(string $sourcePath, Filesystem $disk, int $quality, string $label): string|false|null
    {
        try {
            if (! $disk->exists($sourcePath)) {
                $this->warn("Tidak ditemukan: {$label} ({$sourcePath})");

                return false;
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
                $this->warn("Format tidak didukung atau file rusak: {$label} ({$sourcePath})");

                return false;
            }

            $targetPath = $this->webpPath($sourcePath);

            if ($this->option('dry-run')) {
                $this->line("[DRY RUN] {$label}: {$sourcePath} -> {$targetPath}");
                imagedestroy($image);

                return null;
            }

            // WebP dari GD tidak membawa EXIF, jadi orientasi JPEG harus dikoreksi manual.
            if (in_array($extension, ['jpg', 'jpeg'], true)) {
                $image = $this->applyExifOrientation($image, $absoluteSource);
            }

            // Pertahankan transparansi pada sumber PNG.
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);

            $absoluteTarget = $disk->path($targetPath);
            $targetDirectory = dirname($absoluteTarget);

            if (! is_dir($targetDirectory)) {
                mkdir($targetDirectory, 0755, true);
            }

            // Tulis ke file sementara dulu agar tidak meninggalkan file WebP setengah jadi.
            $temporaryTarget = $absoluteTarget . '.tmp';
            $written = imagewebp($image, $temporaryTarget, $quality);
            imagedestroy($image);

            if (! $written || ! is_file($temporaryTarget) || filesize($temporaryTarget) === 0) {
                @unlink($temporaryTarget);
                $this->warn("Gagal membuat WebP: {$label} ({$targetPath})");

                return false;
            }

            rename($temporaryTarget, $absoluteTarget);

            $this->bytesBefore += (int) $disk->size($sourcePath);
            $this->bytesAfter += (int) $disk->size($targetPath);

            $this->info("Berhasil: {$label} -> {$targetPath}");

            return $targetPath;
        } catch (Throwable $exception) {
            $this->error("Gagal {$label}: {$exception->getMessage()}");

            return false;
        }
    }

    /**
     * Ganti ekstensi menjadi .webp pada direktori yang sama.
     */
    private function webpPath(string $sourcePath): string
    {
        return preg_replace('/\.[^.\/\\\\]+$/', '', $sourcePath) . '.webp';
    }

    /**
     * Putar gambar JPEG sesuai tag EXIF Orientation agar tampilan setelah
     * konversi sama dengan tampilan JPEG asli di browser.
     *
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private function applyExifOrientation($image, string $absoluteSource)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($absoluteSource);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }

        return round($bytes / 1024, 1) . ' KB';
    }
}
