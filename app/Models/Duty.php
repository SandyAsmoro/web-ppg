<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Duty extends Model
{
    use HasFactory;

    protected $fillable = ['role', 'icon', 'description', 'tasks', 'order'];

    protected $casts = [
        'tasks' => 'array', // Otomatis convert JSON <-> Array
    ];
}
