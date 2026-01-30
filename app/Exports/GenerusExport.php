<?php

namespace App\Exports;

use App\Models\Generus;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GenerusExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $search;
    protected $filterLevel;
    protected $filterVillage;
    protected $filterLocation;
    protected $user; // Tambahan untuk Scoping

    public function __construct($search, $filterLevel, $filterVillage, $filterLocation, $user)
    {
        $this->search = $search;
        $this->filterLevel = $filterLevel;
        $this->filterVillage = $filterVillage;
        $this->filterLocation = $filterLocation;
        $this->user = $user;
    }

    public function query()
    {
        $user = $this->user;

        return Generus::query()
            ->with('location')
            // --- 1. SCOPING LOGIC (PJP vs Admin) ---
            ->where(function ($query) use ($user) {
                // Jika Super Admin/Admin Bidang: Tidak ada scope (lihat semua)
                if ($user->hasRole(['super-admin', 'admin-bidang', 'pembina'])) {
                    return;
                }

                // Jika PJP Desa: Hanya scope desa user
                if ($user->pjp_level === 'desa') {
                    $userVillage = $user->scope_bidang;
                    $query->whereHas('location', function ($q) use ($userVillage) {
                        $q->where('village', $userVillage);
                    });
                }
                // Jika PJP Kelompok: Hanya scope kelompok user
                else {
                    $query->where('location_id', $user->location_id);
                }
            })
            // --- 2. FILTER SEARCH ---
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('parent_name', 'like', '%' . $this->search . '%');
                });
            })
            // --- 3. FILTER JENJANG ---
            ->when($this->filterLevel, function ($query) {
                if (str_contains($this->filterLevel, 'Caberawit:')) {
                    $levelPart = explode(':', $this->filterLevel)[1];
                    $query->where('level', 'Caberawit')->where('caberawit_level', $levelPart);
                } else {
                    $query->where('level', $this->filterLevel);
                }
            })
            // --- 4. FILTER DESA (Khusus Super Admin) ---
            ->when($this->filterVillage, function ($query) {
                $query->whereHas('location', function ($q) {
                    $q->where('village', $this->filterVillage);
                });
            })
            // --- 5. FILTER KELOMPOK (Super Admin & PJP Desa) ---
            ->when($this->filterLocation, function ($query) {
                $query->where('location_id', $this->filterLocation);
            })
            ->orderBy('name', 'asc');
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap', 'Jenis Kelamin', 'Jenjang', 'Detail Jenjang',
            'Tempat Lahir', 'Tanggal Lahir', 'Status GUN', 'Status Tahfidz',
            'Nama Orang Tua', 'No HP Orang Tua', 'No HP Generus',
            'Desa', 'Kelompok',
            'Universitas', 'Jurusan', 'Alamat Domisili'
        ];
    }

    public function map($generus): array
    {
        $detailJenjang = '-';
        if ($generus->level === 'Caberawit') $detailJenjang = 'Kelas ' . $generus->caberawit_level;
        elseif ($generus->level === 'Mahasiswa') $detailJenjang = 'Semester ' . $generus->semester;

        return [
            $generus->name,
            $generus->gender,
            $generus->level,
            $detailJenjang,
            $generus->birth_place,
            $generus->birth_date ? \Carbon\Carbon::parse($generus->birth_date)->format('d-m-Y') : '-',
            $generus->is_gun ? 'Ya' : 'Tidak',
            $generus->is_tahfidz ? 'Ya' : 'Tidak',
            $generus->parent_name,
            $generus->parent_phone,
            $generus->whatsapp,
            $generus->location->village ?? '-',
            $generus->location->name ?? '-',
            $generus->university ?? '-',
            $generus->major ?? '-',
            $generus->current_address ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [ 1 => ['font' => ['bold' => true]] ];
    }
}
