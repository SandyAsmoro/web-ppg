<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaportEntryValue extends Model
{
    protected $fillable = [
        'entry_id',
        'template_item_id',
        'nilai',
        'capaian_target'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(RaportEntry::class, 'entry_id');
    }

    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(RaportTemplateItem::class, 'template_item_id');
    }

    public function getNilaiDescription(): string
    {
        if (!$this->nilai) {
            return '-';
        }

        $type = $this->templateItem->tipe_nilai;

        if ($type === 'angka') {
            $nilai = (int) $this->nilai;
            return match(true) {
                $nilai >= 91 => 'Sangat Baik',
                $nilai >= 81 => 'Baik',
                $nilai >= 71 => 'Cukup',
                default => 'Kurang'
            };
        }

        if ($type === 'huruf') {
            return match($this->nilai) {
                'A' => 'Sangat Baik',
                'B' => 'Baik',
                'C' => 'Cukup',
                'D' => 'Kurang',
                default => '-'
            };
        }

        return '-';
    }
}
