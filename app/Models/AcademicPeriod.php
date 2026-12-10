<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicPeriod extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'academic_year_id', 'semester', 'name', 'start_date', 'end_date',
        'status', 'active_slot', 'activation_sequence', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'semester' => 'integer',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $period) {
            $period->active_slot = $period->status === self::STATUS_ACTIVE ? 1 : null;
        });
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(RaportEntry::class, 'academic_period_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** Contoh: "Semester 1 — 2026/2027". */
    public function getLabelAttribute(): string
    {
        return $this->name.' — '.($this->academicYear?->name ?? '?');
    }
}
