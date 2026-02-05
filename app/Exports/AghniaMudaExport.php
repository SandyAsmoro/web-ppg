<?php

namespace App\Exports;

use App\Models\AghniaMuda;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AghniaMudaExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection()
    {
        return AghniaMuda::with('location')->get();
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Jenis Usaha',
            'Omset Perbulan',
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
            $item->business_type,
            $item->monthly_turnover,
            $whatsapp, // Menambahkan tanda kutip
            ($item->birth_place . ', ' . ($item->birth_date ? $item->birth_date->format('d-m-Y') : '')),
            $item->location->village ?? '-',
            $item->location->name ?? '-',
        ];
    }
}
