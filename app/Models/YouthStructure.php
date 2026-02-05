<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class YouthStructure extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'photo',
        'birth_place',
        'birth_date',
        'whatsapp',
        'position',
        'location_id',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
