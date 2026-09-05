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
    protected $filterLevels;
    protected $filterVillages;
    protected $filterLocations;
    protected $user; // Tambahan untuk Scoping
    protected $filterGenders;

    // Urutan parameter WAJIB sama persis dengan pemanggilan di generus-management:
    // new GenerusExport($search, $filterLevels, $filterVillages, $filterLocations, Auth::user(), $filterGenders)
    public function __construct($search, $filterLevels, $filterVillages, $filterLocations, $user, $filterGenders = [])
    {
        $this->search = $search;
        // Cast ke array: filter di generus-management sudah multi-select (array),
        // tapi tetap aman kalau suatu saat dipanggil dengan string tunggal.
        $this->filterLevels = (array) $filterLevels;
        $this->filterVillages = (array) $filterVillages;
        $this->filterLocations = (array) $filterLocations;
        $this->user = $user;
        $this->filterGenders = (array) $filterGenders;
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
                      ->orWhere('father_name', 'like', '%' . $this->search . '%')
                      ->orWhere('mother_name', 'like', '%' . $this->search . '%');
                });
            })
            // --- 3. FILTER JENJANG (multi-select; format "Jenjang:Kelas" untuk kelas spesifik) ---
            // Kolom "kelas" per Jenjang sama seperti levelSubColumn() di generus-management:
            // Caberawit, Pra-Remaja, dan Remaja sama-sama pakai kolom caberawit_level.
            // Kalau nanti ada Jenjang baru dengan kolom kelas sendiri, tambahkan di sini juga
            // DAN di levelSubColumn() supaya export & tabel tetap sinkron.
            ->when(!empty($this->filterLevels), function ($query) {
                $query->where(function ($q) {
                    foreach ($this->filterLevels as $lvl) {
                        if (str_contains($lvl, ':')) {
                            [$level, $sub] = explode(':', $lvl, 2);
                            $column = match ($level) {
                                // Samakan dengan levelSubColumn() di generus-management:
                                // Caberawit, Pra-Remaja, dan Remaja semuanya menyimpan
                                // "kelas" di kolom caberawit_level yang sama.
                                'Caberawit', 'Pra-Remaja', 'Remaja' => 'caberawit_level',
                                default => null,
                            };
                            $q->orWhere(function ($x) use ($level, $column, $sub) {
                                $x->where('level', $level);
                                if ($column) {
                                    $x->where($column, $sub);
                                }
                            });
                        } else {
                            $q->orWhere('level', $lvl);
                        }
                    }
                });
            })
            // --- 4. FILTER GENDER (multi-select) ---
            ->when(!empty($this->filterGenders), function ($query) {
                $query->whereIn('gender', $this->filterGenders);
            })
            // --- 5 & 6. FILTER DESA + KELOMPOK (digabung jadi satu selector, relasinya OR) ---
            //   - Desa dicentang    -> ambil SEMUA generus di desa tsb.
            //   - Kelompok dicentang -> ambil generus kelompok spesifik itu SAJA, terlepas
            //     dari status centang desa induknya. Lihat generus-management untuk contoh.
            ->when(!empty($this->filterVillages) || !empty($this->filterLocations), function ($query) {
                $query->where(function ($q) {
                    if (!empty($this->filterVillages)) {
                        $q->orWhereHas('location', function ($qq) {
                            $qq->whereIn('village', $this->filterVillages);
                        });
                    }
                    if (!empty($this->filterLocations)) {
                        $q->orWhereIn('location_id', $this->filterLocations);
                    }
                });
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
        // Caberawit, Pra-Remaja, Remaja sama-sama simpan "kelas" di kolom caberawit_level
        // (lihat catatan levelSubColumn() di generus-management) -- kalau tidak ikut dicek
        // di sini, kolom Detail Jenjang Pra-Remaja/Remaja akan selalu tampil '-'.
        if (in_array($generus->level, ['Caberawit', 'Pra-Remaja', 'Remaja'])) {
            $detailJenjang = $generus->caberawit_level ?: '-';
        } elseif ($generus->level === 'Mahasiswa') {
            $detailJenjang = 'Semester ' . $generus->semester;
        }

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
