<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoverSetting extends Model
{
    protected $fillable = [
        'location_id',
        'logo_path',
        'nama_instansi',
        'alamat_instansi',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    // RELATIONSHIPS
    // ─────────────────────────────────────────────────────────────────────────

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * URL logo yang akan dipakai di halaman preview (bukan PDF).
     * Untuk PDF, gunakan logoBase64() agar DomPDF bisa render.
     */
    public function logoUrl(): ?string
    {
        if ($this->logo_path) {
            return asset('storage/' . $this->logo_path);
        }
        return null;
    }

    /**
     * Konversi logo ke base64 untuk DomPDF.
     * Selalu cek logo custom dulu, fallback ke logo default sistem.
     */
    public function logoBase64(): string
    {
        // Logo custom dari storage
        if ($this->logo_path) {
            $fullPath = storage_path('app/public/' . $this->logo_path);
            if (file_exists($fullPath)) {
                $mime = mime_content_type($fullPath);
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
            }
        }

        // Fallback: logo default sistem
        $defaultPath = public_path('images/logo.png');
        if (file_exists($defaultPath)) {
            return 'data:image/png;base64,' . base64_encode(file_get_contents($defaultPath));
        }

        return '';
    }

    /**
     * Cari CoverSetting berdasarkan location_id.
     * Return null jika belum diatur (belum pernah setup).
     */
    public static function findByLocation(int $locationId): ?static
    {
        return static::where('location_id', $locationId)->first();
    }
}