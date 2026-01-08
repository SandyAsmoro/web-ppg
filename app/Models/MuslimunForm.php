<?php

// App/Models/MuslimunForm.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MuslimunForm extends Model
{
    protected $guarded = [];

    public function questions()
    {
        return $this->hasMany(MuslimunQuestion::class)->orderBy('order');
    }

    // Relasi ke User yang ditugaskan
    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'muslimun_form_user');
    }

    // Relasi ke MuslimunResponse (semua response untuk form ini)
    public function muslimunResponses()
    {
        return $this->hasMany(MuslimunResponse::class, 'muslimun_form_id');
    }
}
