<?php

namespace App\Exports;

use App\Models\Teacher;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TeacherExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return Teacher::with('location')->get();
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Tempat Lahir',
            'Tanggal Lahir',
            'No. Whatsapp',
            'Desa',
            'Kelompok',
        ];
    }

    public function map($teacher): array
    {
        return [
            $teacher->name,
            $teacher->birth_place,
            $teacher->birth_date ? $teacher->birth_date->format('d-m-Y') : '-',
            $teacher->whatsapp,
            $teacher->location->village ?? '-',
            $teacher->location->name ?? '-',
        ];
    }
}
