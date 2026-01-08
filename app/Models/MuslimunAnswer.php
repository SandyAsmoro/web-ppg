<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MuslimunAnswer extends Model
{
    protected $guarded = [];

    public function question() {
        return $this->belongsTo(MuslimunQuestion::class, 'muslimun_question_id');
    }
}
