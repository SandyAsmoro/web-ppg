<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityVideo extends Model
{
    use HasFactory;

    protected $table = 'activity_videos';

    protected $fillable = [
        'title',
        'url',
        'date',
        'category',
    ];

    // Casting agar kolom date otomatis jadi object Carbon (memudahkan format tanggal di Blade)
    protected $casts = [
        'date' => 'date',
    ];
}
