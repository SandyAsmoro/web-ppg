<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaportEntry extends Model
{
    protected $fillable = [
        'template_id',
        'academic_period_id',
        'generus_id',
        'location_id',
        'status',
        'tempat_tanda_tangan',
        'tanggal_tanda_tangan',
        'nama_guru_kelas',
        'nama_kepala_tpa',
        'nama_orang_tua_wali',
        'catatan_guru',
        'pjp_id'
    ];

    protected $casts = [
        'tanggal_tanda_tangan' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(RaportTemplate::class, 'template_id');
    }

    public function generus(): BelongsTo
    {
        return $this->belongsTo(Generus::class, 'generus_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function pjp(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pjp_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(RaportEntryValue::class, 'entry_id');
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(RaportAuditLog::class, 'raport_entry_id');
    }

    public function scopeSelesai($query)
    {
        return $query->where('status', 'selesai');
    }

    public function scopeSedangDiisi($query)
    {
        return $query->where('status', 'sedang-diisi');
    }

    public function scopeBelumDiisi($query)
    {
        return $query->where('status', 'belum-diisi');
    }
}
