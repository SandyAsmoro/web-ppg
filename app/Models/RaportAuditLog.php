<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Catatan audit E-Raport. Append-only: tidak dapat diubah atau dihapus
 * melalui model. created_at diisi oleh database.
 */
class RaportAuditLog extends Model
{
    public const ACTION_REOPENED = 'reopened';
    public const ACTION_COMPLETED = 'completed';
    public const ACTION_PERIOD_FORCE_CLOSED = 'period_force_closed';

    public $timestamps = false;

    protected $fillable = [
        'raport_entry_id',
        'user_id',
        'action',
        'reason',
        'old_status',
        'new_status',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Riwayat audit raport tidak dapat diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Riwayat audit raport tidak dapat dihapus.');
        });
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(RaportEntry::class, 'raport_entry_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
