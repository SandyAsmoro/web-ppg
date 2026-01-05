<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MuslimunQuestion extends Model
{
    protected $guarded = [];

    protected $casts = [
        'options' => 'array', // Otomatis convert JSON ke Array
    ];

    public function form()
    {
        return $this->belongsTo(MuslimunForm::class);
    }
}
