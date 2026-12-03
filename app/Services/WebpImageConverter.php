<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class WebpImageConverter
{
    /**
     * Simpan file upload sebagai WebP.
     *
     * Jika GD/WebP tidak tersedia, format tidak didukung, atau konversi gagal,
     * file disimpan apa adanya (format asli) agar upload tidak pernah gagal.
     *
     * @param  UploadedFile|\Livewire\Features\SupportFileUploads\TemporaryUploadedFile  $file
     * @return string Path relatif pada disk, contoh: photos/abc123.webp
     */
    public static function store($file, string $directory, string $disk = 'public', int $quality = 82): string
    {
        try {
            $path = self::convertAndStore($file, $directory, $disk, $quality);

            if ($path !== null) {
                return $path;
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $file->store($directory, $disk);
    }

    private static function convertAndStore($file, string $directory, string $disk, int $quality): ?string
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $contents = $file->get();

        if (! is_string($contents) || $contents === '') {
            return null;
        }

        $info = @getimagesizefromstring($contents);

        if ($info === false) {
            return null;
        }

        $directory = trim($directory, '/');
        $filename = Str::random(40) . '.webp';
        $path = $directory === '' ? $filename : $directory . '/' . $filename;

        // Sudah WebP: simpan apa adanya dengan nama berekstensi .webp.
        if ($info[2] === IMAGETYPE_WEBP) {
            Storage::disk($disk)->put($path, $contents);

            return $path;
        }

        $image = @imagecreatefromstring($contents);

        if (! $image) {
            return null;
        }

        // WebP dari GD tidak membawa EXIF; koreksi orientasi JPEG secara manual.
        if ($info[2] === IMAGETYPE_JPEG) {
            $image = self::applyExifOrientation($image, $contents);
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $ok = imagewebp($image, null, $quality);
        $webp = ob_get_clean();
        imagedestroy($image);

        if (! $ok || ! is_string($webp) || $webp === '') {
            return null;
        }

        Storage::disk($disk)->put($path, $webp);

        return $path;
    }

    /**
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private static function applyExifOrientation($image, string $contents)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($contents));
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
}
