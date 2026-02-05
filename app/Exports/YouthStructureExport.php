<?php

namespace App\Exports;

use App\Models\YouthStructure;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class YouthStructureExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return YouthStructure::with('location')->orderBy('position')->get();
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Jabatan',
            'No. Whatsapp',
            'TTL',
            'Desa',
            'Kelompok',
        ];
    }

    public function map($item): array
    {
        return [
            $item->name,
            $item->position,
            $item->whatsapp,
            ($item->birth_place . ', ' . ($item->birth_date ? $item->birth_date->format('d-m-Y') : '')),
            $item->location->village ?? '-',
            $item->location->name ?? '-',
        ];
    }
}
