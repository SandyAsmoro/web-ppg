<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Generus extends Model
{
    use HasFactory;

    protected $table = 'generus';

    protected $fillable = [
        'name',
        'photo',          // Baru
        'birth_place',    // Baru
        'birth_date',     // Baru
        'gender',
        'level',
        'parent_name',    // Baru
        'parent_phone',   // Baru
        'location_id'
    ];

    protected $casts = [
        'birth_date' => 'date', // Agar otomatis jadi object Carbon
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
