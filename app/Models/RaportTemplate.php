<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaportTemplate extends Model
{
    protected $fillable = [
        'jenjang',
        'semester',
        'tahun_ajaran',
        'deskripsi',
        'status',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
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

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    // Helper methods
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
}
