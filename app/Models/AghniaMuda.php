<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AghniaMuda extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'photo',
        'birth_place',
        'birth_date',
        'whatsapp',
        'business_type',
        'monthly_turnover',
        'location_id',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'monthly_turnover' => 'decimal:2',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
