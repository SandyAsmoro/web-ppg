<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaportTemplateSection extends Model
{
    protected $fillable = [
        'template_id',
        'section',
        'sort_order'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(RaportTemplate::class, 'template_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RaportTemplateItem::class, 'section_id')->orderBy('sort_order');
    }

    public function getSectionName(): string
    {
        return match($this->section) {
            'alim-faqih' => 'A. Alim - Faqih',
            'akhlaqul-karimah' => 'B. Akhlaqul Karimah',
            'kemandirian' => 'C. Kemandirian',
            default => $this->section
        };
    }
}
