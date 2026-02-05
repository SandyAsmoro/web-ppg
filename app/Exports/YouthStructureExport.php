<?php

namespace App\Exports;

use App\Models\YouthStructure;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class YouthStructureExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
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
        $whatsapp = $item->whatsapp ? "'" . $item->whatsapp : '-';

        return [
            $item->name,
            $item->position,
            $whatsapp, // Menambahkan tanda kutip
            ($item->birth_place . ', ' . ($item->birth_date ? $item->birth_date->format('d-m-Y') : '')),
            $item->location->village ?? '-',
            $item->location->name ?? '-',
        ];
    }
}
