<?php

namespace App\Exports;

use App\Models\Pjp;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PjpExport implements FromCollection, WithHeadings, WithMapping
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
        return [
            $pjp->name,
            $pjp->status,
            $pjp->birth_place,
            $pjp->birth_date ? $pjp->birth_date->format('d-m-Y') : '-',
            $pjp->whatsapp,
            $pjp->location->village ?? '-',
            $pjp->location->name ?? '-',
        ];
    }
}
