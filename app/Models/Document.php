<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'category', 'file_path',
        'file_type', 'file_size', 'status', 'user_id', // Ubah is_published jadi status
    ];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
