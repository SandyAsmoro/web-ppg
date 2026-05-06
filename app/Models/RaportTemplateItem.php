<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaportTemplateItem extends Model
{
    protected $fillable = [
        'section_id',
        'nama_materi',
        'tipe_nilai',
        'sort_order'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(RaportTemplateSection::class, 'section_id');
    }

    public function entryValues(): HasMany
    {
        return $this->hasMany(RaportEntryValue::class, 'template_item_id');
    }
}
