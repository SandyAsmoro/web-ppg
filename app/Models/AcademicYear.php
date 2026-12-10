<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class AcademicYear extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'name', 'start_date', 'end_date', 'status', 'active_slot', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];

    protected static function booted(): void
    {
        // active_slot menjamin di level database bahwa paling banyak satu baris aktif.
        static::saving(function (self $year) {
            $year->active_slot = $year->status === self::STATUS_ACTIVE ? 1 : null;
        });
    }

    public function periods(): HasMany
    {
        return $this->hasMany(AcademicPeriod::class)->orderBy('semester');
    }

    public function entries(): HasManyThrough
    {
        return $this->hasManyThrough(RaportEntry::class, AcademicPeriod::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
