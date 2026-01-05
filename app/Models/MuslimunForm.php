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

    // TAMBAHKAN INI
    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'muslimun_form_user');
    }
}
