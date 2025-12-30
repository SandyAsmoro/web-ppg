<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'name',
        'schedule',
        'budget',
        'description',
        'status',
    ];

    protected $casts = [
        'schedule' => 'array', // Tambahkan baris ini
    ];

    // Helper untuk format rupiah (Opsional, bisa dipakai di Blade)
    public function getFormattedBudgetAttribute()
    {
        return 'Rp ' . number_format($this->budget, 0, ',', '.');
    }

    // Daftar Kategori Statis untuk Dropdown di Form
    public static function categories()
    {
        return [
            'Kesekretariatan/Umum',
            'Kurikulum',
            'Penggalangan Dana',
            'Sarana Prasarana',
            'Tenaga Pendidik',
            'Muda-Mudi',
            'Olahraga & Seni',
            'Kemandirian',
            'Keputrian',
            'Bimbingan Konseling',
            'Tahfidz Qur\'an'
        ];
    }
}
