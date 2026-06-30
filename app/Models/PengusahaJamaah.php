<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengusahaJamaah extends Model
{
    use HasFactory;

    protected $fillable = [
        'photo',
        'name',
        'address',
        'whatsapp',
        'location_id',
        'business_photo',
        'business_type',
        'business_name',
        'business_founded_year',
        'business_scale',
        'employee_count',
        'monthly_revenue',
    ];

    protected $casts = [
        'business_founded_year' => 'integer',
        'employee_count' => 'integer',
        'monthly_revenue' => 'decimal:2',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
