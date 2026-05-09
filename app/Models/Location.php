<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'village', 'address', 'map_link'];

    public function tpaHead()
    {
        return $this->hasOne(TpaHead::class, 'location_id');
    }
}
