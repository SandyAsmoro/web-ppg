<?php

namespace App\Exports;

use App\Models\Pjp;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class PjpExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection()
    {
        return Pjp::with('location')->get();
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Status',
            'Tempat Lahir',
            'Tanggal Lahir',
            'No. Whatsapp',
            'Desa',
            'Kelompok',
        ];
    }

    public function map($pjp): array
    {
        // Logika menambahkan tanda kutip (') di depan nomor
        // Jika data kosong, tampilkan '-'
        $whatsapp = $pjp->whatsapp ? "'" . $pjp->whatsapp : '-';

        return [
            $pjp->name,
            $pjp->status,
            $pjp->birth_place,
            $pjp->birth_date ? $pjp->birth_date->format('d-m-Y') : '-',
            $whatsapp, // Kolom E dengan tanda kutip
            $pjp->location->village ?? '-',
            $pjp->location->name ?? '-',
        ];
    }
}
