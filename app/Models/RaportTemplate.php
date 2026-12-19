<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RaportTemplate extends Model
{
    /**
     * Daftar jenjang/kelas yang didukung untuk template raport.
     * Nilainya sama persis dengan kolom `caberawit_level` pada tabel `generus`.
     */
    public const JENJANG_GROUPS = [
        'Caberawit' => [
            'PAUD 1',
            'PAUD 2',
            'SD Kelas 1',
            'SD Kelas 2',
            'SD Kelas 3',
            'SD Kelas 4',
            'SD Kelas 5',
            'SD Kelas 6',
        ],
        'Pra-Remaja' => [
            'SMP Kelas 7',
            'SMP Kelas 8',
            'SMP Kelas 9',
        ],
        'Remaja' => [
            'SMA Kelas 10',
            'SMA Kelas 11',
            'SMA Kelas 12',
        ],
    ];

    /**
     * Kode template lama (kolom `jenjang` masih enum) → nilai `caberawit_level`
     * yang dicakupnya: format lama + kelas skema baru.
     */
    public const LEGACY_CLASSES = [
        'CB-PAUD' => ['PAUD', 'PAUD 1', 'PAUD 2'],
        'CB-A'    => ['A', 'SD Kelas 1', 'SD Kelas 2'],
        'CB-B'    => ['B', 'SD Kelas 3', 'SD Kelas 4'],
        'CB-C'    => ['C', 'SD Kelas 5', 'SD Kelas 6'],
    ];

    protected $fillable = [
        'jenjang',
        'semester',
        'tahun_ajaran',
        'deskripsi',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    // JENJANG HELPERS (Single Source of Truth)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Mengembalikan array datar berisi seluruh nilai jenjang/kelas yang valid
     * (untuk aturan validasi Rule::in(...)).
     */
    public static function allJenjangValues(): array
    {
        return array_merge(...array_values(self::JENJANG_GROUPS));
    }

    /**
     * Mengembalikan nama grup jenjang besar ('Caberawit', 'Pra-Remaja', 'Remaja')
     * berdasarkan nilai jenjang/kelas template.
     */
    public static function groupForJenjang(?string $jenjang): ?string
    {
        if (! $jenjang) {
            return null;
        }

        foreach (self::JENJANG_GROUPS as $group => $classes) {
            if (in_array($jenjang, $classes, true)) {
                return $group;
            }
        }

        // Kompatibilitas kode template lama (historis)
        return match ($jenjang) {
            'CB-PAUD', 'CB-A', 'CB-B', 'CB-C' => 'Caberawit',
            'PRA-RMJ'                         => 'Pra-Remaja',
            'RMJ'                             => 'Remaja',
            default                           => null,
        };
    }

    /**
     * Label tampilan lengkap untuk header/preview/PDF raport.
     * Contoh: "Caberawit - SD Kelas 1", "Pra-Remaja - SMP Kelas 7".
     */
    public static function jenjangWithGroupLabel(?string $jenjang): string
    {
        if (! $jenjang) {
            return '-';
        }

        // Kompatibilitas kode template lama (historis)
        $legacy = match ($jenjang) {
            'CB-PAUD' => 'Caberawit PAUD',
            'CB-A'    => 'Caberawit A',
            'CB-B'    => 'Caberawit B',
            'CB-C'    => 'Caberawit C',
            'PRA-RMJ' => 'Pra-Remaja',
            'RMJ'     => 'Remaja',
            default   => null,
        };

        if ($legacy !== null) {
            return $legacy;
        }

        $group = self::groupForJenjang($jenjang);

        return $group ? "{$group} - {$jenjang}" : $jenjang;
    }

    /**
     * Accessor: $template->jenjang_label
     */
    public function getJenjangLabelAttribute(): string
    {
        return self::jenjangWithGroupLabel($this->jenjang);
    }

    /**
     * Filter query Generus agar cocok dengan jenjang template ini.
     * Mendukung skema baru (berbasis kolom `caberawit_level`) sekaligus kode lama.
     */
    public static function filterGenerusByJenjang(Builder $query, string $jenjang): Builder
    {
        // Kode lama mencakup nilai `caberawit_level` lama DAN kelas skema baru
        // (mis. CB-PAUD = 'PAUD' lama + 'PAUD 1' + 'PAUD 2').
        if (isset(self::LEGACY_CLASSES[$jenjang])) {
            return $query->where('level', 'Caberawit')
                ->whereIn('caberawit_level', self::LEGACY_CLASSES[$jenjang]);
        }

        return match ($jenjang) {
            'PRA-RMJ' => $query->where('level', 'Pra-Remaja'),
            'RMJ'     => $query->where('level', 'Remaja'),
            default   => $query->where('caberawit_level', $jenjang),
        };
    }

    /**
     * Nilai `jenjang` template yang cocok untuk seorang generus: kelasnya
     * (skema baru) ditambah kode template lama yang mencakup kelas itu.
     *
     * @return string[]
     */
    public static function jenjangCodesFromGenerus(Generus $generus): array
    {
        $codes = [self::jenjangFromGenerus($generus)];

        foreach (self::LEGACY_CLASSES as $code => $classes) {
            if ($generus->level === 'Caberawit' && in_array($generus->caberawit_level, $classes, true)) {
                $codes[] = $code;
            }
        }

        if ($generus->level === 'Pra-Remaja') {
            $codes[] = 'PRA-RMJ';
        } elseif ($generus->level === 'Remaja') {
            $codes[] = 'RMJ';
        }

        return array_values(array_unique($codes));
    }

    /**
     * Semua nilai `jenjang` template (baru dan kode lama) milik satu grup
     * ('Caberawit', 'Pra-Remaja', 'Remaja').
     *
     * @return string[]
     */
    public static function jenjangValuesForGroup(string $group): array
    {
        $legacy = match ($group) {
            'Caberawit'  => array_keys(self::LEGACY_CLASSES),
            'Pra-Remaja' => ['PRA-RMJ'],
            'Remaja'     => ['RMJ'],
            default      => [],
        };

        return array_merge(self::JENJANG_GROUPS[$group] ?? [], $legacy);
    }

    /**
     * Ambil nilai jenjang template dari data model Generus.
     */
    public static function jenjangFromGenerus(Generus $generus): string
    {
        return $generus->caberawit_level ?: (string) $generus->level;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // RELATIONSHIPS
    // ─────────────────────────────────────────────────────────────────────────

    public function sections(): HasMany
    {
        return $this->hasMany(RaportTemplateSection::class, 'template_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(RaportEntry::class, 'template_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function assignedLocations(): BelongsToMany
    {
        return $this->belongsToMany(
            Location::class,
            'raport_template_locations',
            'template_id',
            'location_id'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SCOPES
    // ─────────────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // OTHER HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    public function getAllItems()
    {
        return RaportTemplateItem::whereIn('section_id', $this->sections()->pluck('id'))
            ->orderBy('sort_order')
            ->get();
    }

    public function hasItemsWithValueType(string $type): bool
    {
        return RaportTemplateItem::whereIn('section_id', $this->sections()->pluck('id'))
            ->where('tipe_nilai', $type)
            ->exists();
    }

    /**
     * Cek apakah template ini boleh diakses oleh lokasi tertentu.
     * Jika tidak ada assignment sama sekali → template berlaku universal.
     */
    public function isAccessibleByLocation(int $locationId): bool
    {
        $assignedCount = $this->assignedLocations()->count();

        if ($assignedCount === 0) {
            return true; // template universal, semua bisa akses
        }

        return $this->assignedLocations()
            ->where('location_id', $locationId)
            ->exists();
    }
}