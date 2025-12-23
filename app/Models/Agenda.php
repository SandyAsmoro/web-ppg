<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Agenda extends Model
{
    protected $fillable = [
        'title',
        'date',
        'time',
        'type',
        'description',
    ];

    protected $casts = [
        'date' => 'date', // Penting agar bisa diformat $item->date->format() di blade
    ];
}
