<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Generus extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'generus';

    protected $fillable = [
        'name',
        'photo',
        'birth_place',
        'birth_date',
        'gender',
        'level',
        'caberawit_level',
        'is_gun',
        'is_tahfidz',
        'parent_name',
        'parent_phone',
        'father_name',
        'mother_name',
        'location_id',
        'whatsapp',
        'university',
        'major',
        'semester',
        'origin_group',
        'current_address',
        'living_with',
        'boarding_owner_whatsapp',
        'joined_tpa_at',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_gun' => 'boolean',
        'is_tahfidz' => 'boolean',
        'joined_tpa_at' => 'date',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
