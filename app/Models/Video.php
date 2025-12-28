<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'url',
        'description',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'date',
    ];
}
