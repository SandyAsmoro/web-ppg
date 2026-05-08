<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TpaHead extends Model
{
    use HasFactory;

    protected $table = 'tpa_heads';

    protected $fillable = [
        'name',
        'photo',
        'whatsapp',
        'location_id',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
