<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MuslimunResponse extends Model
{
    protected $guarded = [];

    public function form() {
        return $this->belongsTo(MuslimunForm::class, 'muslimun_form_id');
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function answers() {
        return $this->hasMany(MuslimunAnswer::class);
    }
}
