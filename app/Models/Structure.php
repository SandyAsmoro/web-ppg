<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Structure extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     * (Opsional jika nama tabel jamak dari nama model, tapi baik untuk kejelasan)
     */
    protected $table = 'structures';

    /**
     * The attributes that are mass assignable.
     * Field ini harus sesuai dengan yang ada di migration agar bisa di-input via Eloquent.
     */
    protected $fillable = [
        'name',
        'whatsapp',
        'category',
        'group',
        'role',
        'photo',
    ];

    /**
     * Accessor untuk mendapatkan URL foto secara otomatis.
     * Penggunaan: $structure->photo_url
     */
    public function getPhotoUrlAttribute()
    {
        if ($this->photo) {
            return Storage::url($this->photo);
        }

        // Return UI Avatars (Inisial) jika foto kosong
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=7F9CF5&background=EBF4FF';
    }
}
