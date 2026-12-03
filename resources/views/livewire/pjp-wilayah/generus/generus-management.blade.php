<?php

use Livewire\Attributes\On;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Generus;
use App\Models\Location;
use App\Services\WebpImageConverter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GenerusExport;
use App\Events\GenerusCreated;
use App\Events\GenerusUpdated;
use App\Events\GenerusDeleted;

new #[Layout('components.layouts.app')] #[Title('Manajemen Data Generus')] class extends Component {
    use WithPagination, WithFileUploads;

    // Form State - Common Fields
    public $name = '';
    public $photo;
    public $existingPhoto;
    public $birth_place = '';
    public $birth_date = '';
    public $gender = '';
    public $level = '';
    public $caberawit_level = '';
    public $jenjang = ''; // Selector Jenjang gabungan (lihat jenjangFieldOptions())
    public $location_id = '';
    public $selectedVillage = '';

    // Status Khusus (Added)
    public $is_gun = false;
    public $is_tahfidz = false;

    // Kontak
    public $whatsapp = '';
    public $father_name = ''; // Menggantikan parent_name
    public $mother_name = '';
    public $parent_phone = '';

    // Data Mahasiswa
    public $university = '';
    public $major = '';
    public $semester = '';
    public $origin_group = '';
    public $current_address = '';
    public $living_with = '';
    public $boarding_owner_whatsapp = '';

    // UI State
    public $editId = null;
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $deleteId = null;
    public $deleteName = '';
    public $viewModalOpen = false;
    public $viewData = null;

    // Filter Table (multi-select, semua array)
    public $search = '';
    public $filterLevels = [];
    public $filterGenders = [];
    public $filterVillages = [];
    public $filterLocations = [];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    // Sumber tunggal (single source of truth) untuk pembatasan wilayah kerja role pjp-wilayah.
    // Dipakai oleh query listing (generus()), dropdown Desa/Kelompok di form (villages(),
    // filteredLocations()), filter tree (filterLocationsOption()), dan pengecekan otorisasi
    // di edit()/showDetail()/confirmDelete()/destroy().
    //
    // ASUMSI SKEMA — TOLONG DIKONFIRMASI/DISESUAIKAN ke kolom User yang sebenarnya:
    // - pjp-wilayah level KELOMPOK (satu kelompok spesifik) -> kolom `users.location_id` terisi.
    // - pjp-wilayah level DESA (semua kelompok dalam satu desa) -> kolom `users.scope_bidang`
    //   berisi nama desa, mengikuti pola yang sudah dipakai admin-bidang di controller lain
    //   (CoverSettingController, FullRaportController).
    // Kalau nama kolom di project berbeda, cukup sesuaikan di method ini saja — seluruh
    // pembatasan lain di komponen ini otomatis ikut mengikuti.
    //
    // Return null       -> bukan pjp-wilayah, TIDAK ada pembatasan tambahan.
    // Return array       -> pjp-wilayah, dengan salah satu dari 'location_id' atau 'village' terisi.
    //   'village' === null berarti scope tidak bisa ditentukan sama sekali -> semua query
    //   pemanggil WAJIB memperlakukan ini sebagai fail-closed (tidak tampilkan data apa pun),
    //   bukan diam-diam menampilkan semua data.
    #[Computed]
    public function pjpWilayahScope()
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole('pjp-wilayah')) {
            return null;
        }

        $locationId = $user->location_id ?? null;

        if ($locationId) {
            $village = Location::find($locationId)?->village;
            return ['location_id' => $locationId, 'village' => $village];
        }

        $village = $user->scope_bidang ?? null;

        return ['location_id' => null, 'village' => $village];
    }

    // True kalau user yang login adalah pjp-wilayah level KELOMPOK (dibatasi ke satu kelompok
    // spesifik lewat `location_id`, lihat pjpWilayahScope()) -- BUKAN level desa. Dipakai untuk
    // menyembunyikan filter "Desa & Kelompok" di panel filter, karena bagi pjp-wilayah kelompok
    // filter itu tidak berguna: datanya memang sudah otomatis 1 kelompok saja, tidak ada lagi
    // desa/kelompok lain yang bisa dipilih.
    #[Computed]
    public function isPjpWilayahKelompok()
    {
        return (bool) ($this->pjpWilayahScope['location_id'] ?? false);
    }

    public function updatedFilterLevels()
    {
        $this->resetPage();
    }

    public function updatedFilterGenders()
    {
        $this->resetPage();
    }

    public function updatedFilterVillages()
    {
        $this->resetPage();
    }

    public function updatedFilterLocations()
    {
        $this->resetPage();
    }

    // Dipanggil sekali saat dropdown filter ditutup / tombol "Terapkan Filter" diklik.
    // Semua wire:model checkbox di dalam dropdown bersifat deferred (tanpa .live),
    // jadi tidak ada request per-klik — baru dikirim & di-apply dalam 1 request di sini.
    public function applyFilters()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['search', 'filterLevels', 'filterGenders', 'filterVillages', 'filterLocations']);
        $this->resetPage();
    }

    public function updatedSelectedVillage()
    {
        if (!$this->editId) {
            $this->location_id = '';
        }
    }

    public function export()
    {
        $timestamp = date('Y-m-d_H-i');

        return Excel::download(
            new GenerusExport(
                $this->search,
                $this->filterLevels,
                $this->filterVillages,
                $this->filterLocations,
                Auth::user(), // <--- TAMBAHKAN INI (Parameter ke-5)
                $this->filterGenders, // <--- Parameter ke-6, sesuaikan constructor GenerusExport
            ),
            "data_generus_{$timestamp}.xlsx",
        );
    }

    public function create()
    {
        $this->resetForm();

        // pjp-wilayah otomatis diarahkan ke wilayah kerjanya sendiri, tidak perlu (dan tidak
        // bisa) memilih desa/kelompok lain -- lihat pjpWilayahScope().
        if ($scope = $this->pjpWilayahScope) {
            $this->selectedVillage = $scope['village'] ?? '';
            if ($scope['location_id']) {
                $this->location_id = $scope['location_id'];
            }
        }

        $this->modalOpen = true;
    }

    // Otorisasi tambahan: pastikan generus yang diakses (lihat/edit/hapus) memang berada di
    // wilayah kerja user saat ini. Dipanggil terpisah dari query listing generus(), karena
    // showDetail()/edit()/confirmDelete()/destroy() menerima $id langsung dari client dan bisa
    // dipanggil dengan ID sembarang (bukan cuma lewat tombol yang tampil di UI) -- jadi
    // pembatasan di query listing saja TIDAK CUKUP untuk mencegah akses ke data di luar scope.
    protected function ensureGenerusInScope(Generus $generus): void
    {
        $scope = $this->pjpWilayahScope;

        if (!$scope) {
            return; // bukan pjp-wilayah, tidak ada pembatasan tambahan
        }

        $inScope = $scope['location_id']
            ? $generus->location_id === $scope['location_id']
            : ($scope['village'] && $generus->location?->village === $scope['village']);

        abort_unless($inScope, 403, 'Anda tidak berwenang mengakses data generus ini.');
    }

    // METHOD VIEW DETAIL
    public function showDetail($id)
    {
        $generus = Generus::with('location')->findOrFail($id);
        $this->ensureGenerusInScope($generus);

        $this->viewData = $generus;
        $this->viewModalOpen = true;
    }

    // 🌟 Tumpuk ketiga sinyalnya di sini
    #[On('echo:generus-channel,.generus.created')]
    #[On('echo:generus-channel,.generus.updated')]
    #[On('echo:generus-channel,.generus.deleted')]
    public function refreshDataOnGenerusMutation() // Aku ganti namanya biar lebih pas
    {
        // Opsional: Alat pelacak untuk tahu event mana yang masuk
        // $this->js('console.log("⚡ Ping! Ada perubahan data (Create/Update/Delete)!");');

        // Memaksa Livewire untuk merender ulang halaman
        unset($this->generuses);
        $this->resetPage();
    }

    #[Computed]
    public function hasActiveFilters()
    {
        return filled($this->search) || !empty($this->filterLevels) || !empty($this->filterGenders) || !empty($this->filterVillages) || !empty($this->filterLocations);
    }

    #[Computed]
    public function activeFilterCount()
    {
        return count($this->filterLevels) + count($this->filterGenders) + count($this->filterVillages) + count($this->filterLocations);
    }

    #[Computed]
    public function jenjangOptions()
    {
        // Dibangun dari jenjangFieldOptions() (satu sumber kebenaran yang sama dipakai form
        // create/edit) supaya daftar kelas di filter TIDAK PERNAH bisa berbeda/basi dibanding
        // nilai yang sebenarnya tersimpan di database. Sebelumnya kelas Caberawit di-hardcode
        // terpisah di sini pakai skema lama (PAUD/A/B/C) yang sudah tidak dipakai lagi -- itu
        // sebabnya filternya tidak nyambung ke data yang sekarang. Berlaku sama untuk semua
        // role (termasuk pjp-wilayah) karena computed ini tidak di-scope per role -- pembatasan
        // wilayah kerja pjp-wilayah sudah ditangani terpisah lewat pjpWilayahScope() di query
        // generus(), bukan di sini.
        $grouped = [];
        foreach ($this->jenjangFieldOptions() as $option) {
            $grouped[$option['level']] ??= [];
            if ($option['caberawit_level']) {
                $grouped[$option['level']][$option['caberawit_level']] = $option['caberawit_level'];
            }
        }

        // Urutan tampil di filter: Caberawit -> Pra-Remaja -> Remaja -> Pra-Nikah -> Mahasiswa.
        return [
            'Caberawit' => $grouped['Caberawit'] ?? [],
            'Pra-Remaja' => $grouped['Pra-Remaja'] ?? [],
            'Remaja' => $grouped['Remaja'] ?? [],
            'Pra-Nikah' => $grouped['Pra-Nikah'] ?? [],
            'Mahasiswa' => $grouped['Mahasiswa'] ?? [],
        ];
    }

    // Kolom DB tempat "kelas" tiap Jenjang disimpan. Dipakai saat filterLevels berisi value
    // berformat "Jenjang:Kelas" (mis. "Caberawit:SD Kelas 3"). Caberawit, Pra-Remaja, dan Remaja
    // semuanya memakai kolom caberawit_level yang sama (lihat jenjangFieldOptions()) -- kolom
    // ini cuma "kelas per jenjang", namanya saja masih caberawit_level dari skema lama.
    protected function levelSubColumn(string $level): ?string
    {
        return match ($level) {
            'Caberawit', 'Pra-Remaja', 'Remaja' => 'caberawit_level',
            default => null,
        };
    }

    // Sumber tunggal (single source of truth) untuk field "Jenjang" pada form create/edit.
    // Satu pilihan di sini akan mengisi DUA kolom DB sekaligus: `level` dan `caberawit_level`.
    // Kunci array (slug) dipakai sebagai value <option>, lalu di-resolve ke level+caberawit_level
    // lewat updatedJenjang() saat form diisi, dan di-reverse-resolve lewat resolveJenjangSlug()
    // saat form dibuka untuk edit data lama.
    public function jenjangFieldOptions(): array
    {
        return [
            'caberawit_paud_1' => ['group' => 'Caberawit', 'level' => 'Caberawit', 'caberawit_level' => 'PAUD 1', 'label' => 'PAUD 1'],
            'caberawit_paud_2' => ['group' => 'Caberawit', 'level' => 'Caberawit', 'caberawit_level' => 'PAUD 2', 'label' => 'PAUD 2'],
            'caberawit_sd_1' => ['group' => 'Caberawit', 'level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 1', 'label' => 'SD Kelas 1'],
            'caberawit_sd_2' => ['group' => 'Caberawit', 'level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 2', 'label' => 'SD Kelas 2'],
            'caberawit_sd_3' => ['group' => 'Caberawit', 'level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 3', 'label' => 'SD Kelas 3'],
            'caberawit_sd_4' => ['group' => 'Caberawit', 'level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 4', 'label' => 'SD Kelas 4'],
            'caberawit_sd_5' => ['group' => 'Caberawit', 'level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 5', 'label' => 'SD Kelas 5'],
            'caberawit_sd_6' => ['group' => 'Caberawit', 'level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 6', 'label' => 'SD Kelas 6'],
            'pra_remaja_smp_7' => ['group' => 'Pra-Remaja', 'level' => 'Pra-Remaja', 'caberawit_level' => 'SMP Kelas 7', 'label' => 'SMP Kelas 7'],
            'pra_remaja_smp_8' => ['group' => 'Pra-Remaja', 'level' => 'Pra-Remaja', 'caberawit_level' => 'SMP Kelas 8', 'label' => 'SMP Kelas 8'],
            'pra_remaja_smp_9' => ['group' => 'Pra-Remaja', 'level' => 'Pra-Remaja', 'caberawit_level' => 'SMP Kelas 9', 'label' => 'SMP Kelas 9'],
            'remaja_sma_10' => ['group' => 'Remaja', 'level' => 'Remaja', 'caberawit_level' => 'SMA Kelas 10', 'label' => 'SMA Kelas 10'],
            'remaja_sma_11' => ['group' => 'Remaja', 'level' => 'Remaja', 'caberawit_level' => 'SMA Kelas 11', 'label' => 'SMA Kelas 11'],
            'remaja_sma_12' => ['group' => 'Remaja', 'level' => 'Remaja', 'caberawit_level' => 'SMA Kelas 12', 'label' => 'SMA Kelas 12'],
            'pra_nikah' => ['group' => null, 'level' => 'Pra-Nikah', 'caberawit_level' => null, 'label' => 'Pra-Nikah'],
            'mahasiswa' => ['group' => null, 'level' => 'Mahasiswa', 'caberawit_level' => null, 'label' => 'Mahasiswa'],
        ];
    }

    // Dipanggil otomatis oleh Livewire tiap kali <select wire:model.live="jenjang"> berubah.
    // Memecah slug terpilih menjadi $level + $caberawit_level, supaya semua logika lama yang
    // bergantung pada $level (blok kondisional Mahasiswa, dsb.) tetap jalan tanpa diubah.
    public function updatedJenjang($value)
    {
        $option = $this->jenjangFieldOptions()[$value] ?? null;
        $this->level = $option['level'] ?? '';
        $this->caberawit_level = $option['caberawit_level'] ?? null;
    }

    // Kebalikan dari updatedJenjang(): dipakai saat edit() membuka data lama, untuk menentukan
    // slug jenjang mana yang cocok dengan kombinasi level+caberawit_level yang tersimpan di DB.
    // Catatan: data lama yang caberawit_level-nya masih format lama (mis. 'A', 'B', 'C', 'PAUD')
    // tidak akan match apa pun di sini -> $jenjang dikembalikan '' (kosong) dan admin perlu
    // memilih ulang jenjangnya saat mengedit data tersebut.
    protected function resolveJenjangSlug(?string $level, ?string $caberawitLevel): string
    {
        foreach ($this->jenjangFieldOptions() as $slug => $option) {
            if ($option['level'] === $level && $option['caberawit_level'] === $caberawitLevel) {
                return $slug;
            }
        }
        return '';
    }

    #[Computed]
    public function villages()
    {
        $query = Location::select('village')
            ->distinct()
            ->where('village', '!=', 'Pondok Pesantren'); // <--- TAMBAHKAN INI

        // Batasi pilihan Desa hanya ke wilayah kerja pjp-wilayah (lihat pjpWilayahScope()).
        if ($scope = $this->pjpWilayahScope) {
            if ($scope['village']) {
                $query->where('village', $scope['village']);
            } else {
                // Scope tidak bisa ditentukan sama sekali -> jangan tampilkan desa apa pun
                // (fail-closed), daripada diam-diam menampilkan semua desa.
                $query->whereRaw('1 = 0');
            }
        }

        return $query->orderBy('village')->pluck('village');
    }

    #[Computed]
    public function filteredLocations()
    {
        if (empty($this->selectedVillage)) {
            return [];
        }

        $query = Location::where('village', $this->selectedVillage);

        // pjp-wilayah level kelompok (location_id spesifik) hanya boleh melihat/memilih
        // kelompoknya sendiri, walau desanya punya kelompok lain.
        if ($scope = $this->pjpWilayahScope) {
            if ($scope['location_id']) {
                $query->where('id', $scope['location_id']);
            }
        }

        return $query->orderBy('name')->get();
    }

    #[Computed]
    public function filterLocationsOption()
    {
        // Selalu muat SEMUA kelompok DI DALAM wilayah kerja user (kalau pjp-wilayah). Di UI,
        // tiap kelompok ditampilkan mengelompok di bawah desanya masing-masing (bukan lagi
        // bergantung/ter-cascade dari centang Desa) -- karena sekarang Desa & Kelompok adalah
        // dua selector yang independen (lihat generus()). Catatan: ini TIDAK bertentangan
        // dengan aturan §7.8.1 (opsi anak tidak boleh di-scope ke parent yang sedang dicentang
        // di UI) -- pembatasan di sini murni soal wilayah kerja/role, bukan soal state checkbox.
        $query = Location::where('name', '!=', 'Pondok Pesantren'); // <--- TAMBAHKAN INI

        if ($scope = $this->pjpWilayahScope) {
            if ($scope['location_id']) {
                $query->where('id', $scope['location_id']);
            } elseif ($scope['village']) {
                $query->where('village', $scope['village']);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query->orderBy('village')->orderBy('name')->get();
    }

    #[Computed]
    public function generus()
    {
        return Generus::query()
            ->with('location')
            // 1. Filter Search
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('father_name', 'like', '%' . $this->search . '%')
                      ->orWhere('mother_name', 'like', '%' . $this->search . '%');
                });
            })
            // 2. Filter Jenjang (multi-select; format "Jenjang:Kelas" untuk kelas spesifik,
            //    sama pola OR-nya dengan Desa & Kelompok -- lihat levelSubColumn() di atas)
            ->when(!empty($this->filterLevels), function ($query) {
                $query->where(function ($q) {
                    foreach ($this->filterLevels as $lvl) {
                        if (str_contains($lvl, ':')) {
                            [$level, $sub] = explode(':', $lvl, 2);
                            $column = $this->levelSubColumn($level);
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
            // 3. Filter Gender (multi-select)
            ->when(!empty($this->filterGenders), function ($query) {
                $query->whereIn('gender', $this->filterGenders);
            })
            // 4 & 5. Filter Desa + Kelompok (digabung jadi satu selector, relasinya OR):
            //   - Desa dicentang  -> ambil SEMUA generus di desa tsb (semua kelompoknya).
            //   - Kelompok dicentang -> ambil generus kelompok spesifik itu SAJA, terlepas
            //     dari apakah desa induknya ikut dicentang atau tidak.
            // Contoh: Desa Bandar ✓, Desa Pojok ✓, Desa Karangsono ✓, dan "Kelompok Mrican" ✓
            // (Desa Mrican sendiri TIDAK dicentang) -> hasil = semua generus Bandar + Pojok +
            // Karangsono, ditambah generus dari kelompok "Kelompok Mrican" saja.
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
            // 6. Pembatasan wajib wilayah kerja pjp-wilayah (lihat pjpWilayahScope()). Selalu
            //    diterapkan sebagai AND terpisah dari filter di atas -- bukan bagian dari OR
            //    filter Desa/Kelompok manapun -- supaya pjp-wilayah TIDAK BISA melihat data di
            //    luar wilayahnya walau memanipulasi filterVillages/filterLocations dari client.
            ->when($this->pjpWilayahScope, function ($query) {
                $scope = $this->pjpWilayahScope;
                if ($scope['location_id']) {
                    $query->where('location_id', $scope['location_id']);
                } elseif ($scope['village']) {
                    $query->whereHas('location', fn ($q) => $q->where('village', $scope['village']));
                } else {
                    // Scope tidak bisa ditentukan -> fail-closed, jangan tampilkan data apa pun.
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }

    public function save()
    {
        // 1. Validasi Dasar (Wajib untuk semua)
        $rules = [
            'name' => 'required',
            'birth_place' => 'required',
            'birth_date' => 'required|date',
            'gender' => 'required',
            'jenjang' => ['required', \Illuminate\Validation\Rule::in(array_keys($this->jenjangFieldOptions()))],
            'location_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    // Pertahanan berlapis: walau dropdown Kelompok di form sudah dibatasi
                    // (lihat filteredLocations()), properti Livewire tetap bisa dimanipulasi
                    // langsung dari client -- jadi wilayah kerja pjp-wilayah divalidasi ulang
                    // di sini sebelum data benar-benar disimpan.
                    $scope = $this->pjpWilayahScope;
                    if (!$scope) {
                        return;
                    }

                    $allowed = Location::query()
                        ->when($scope['location_id'], fn ($q) => $q->where('id', $scope['location_id']))
                        ->when(!$scope['location_id'] && $scope['village'], fn ($q) => $q->where('village', $scope['village']))
                        ->when(!$scope['location_id'] && !$scope['village'], fn ($q) => $q->whereRaw('1 = 0'))
                        ->pluck('id');

                    if (!$allowed->contains((int) $value)) {
                        $fail('Kelompok yang dipilih berada di luar wilayah kerja Anda.');
                    }
                },
            ],
            'father_name' => 'required', // Ganti parent_name jadi father_name (Wajib isi minimal Ayah)
            'mother_name' => 'required', // Wajib isi minimal Ibu
            'parent_phone' => 'required',
            'current_address' => 'required', // Wajib untuk semua level
            'photo' => 'nullable|image|max:2048',
        ];

        // 2. Validasi Khusus Mahasiswa
        if ($this->level === 'Mahasiswa') {
            $rules['university'] = 'required';
            $rules['major'] = 'required';
            $rules['semester'] = 'required';
            $rules['origin_group'] = 'required';
            $rules['living_with'] = 'required';

            // 3. Validasi Khusus Anak Kost
            if ($this->living_with === 'Kost') {
                $rules['boarding_owner_whatsapp'] = 'required';
            }
        }

        $this->validate($rules);

        $data = [
            'name' => Str::title($this->name),
            'birth_place' => Str::title($this->birth_place),
            'birth_date' => $this->birth_date ? $this->birth_date : null,
            'gender' => $this->gender,
            'level' => $this->level,
            'caberawit_level' => $this->caberawit_level,
            'whatsapp' => $this->whatsapp,
            'father_name' => Str::title($this->father_name), // Simpan nama ayah
            'mother_name' => Str::title($this->mother_name),
            'parent_phone' => $this->parent_phone,
            'location_id' => $this->location_id,
            'is_gun' => $this->is_gun, // Added
            'is_tahfidz' => $this->is_tahfidz, // Added
            'current_address' => Str::title($this->current_address), // Untuk semua level
        ];

        if ($this->level === 'Mahasiswa') {
            $data['university'] = Str::title($this->university);
            $data['major'] = Str::title($this->major);
            $data['semester'] = $this->semester;
            $data['origin_group'] = Str::title($this->origin_group);
            $data['living_with'] = in_array($this->living_with, ['Ortu', 'Kost']) ? $this->living_with : null;
            $data['boarding_owner_whatsapp'] = $this->living_with === 'Kost' ? $this->boarding_owner_whatsapp : null;
        } else {
            $data['university'] = null;
            $data['major'] = null;
            $data['semester'] = null;
            $data['origin_group'] = null;
            $data['living_with'] = null;
            $data['boarding_owner_whatsapp'] = null;
        }

        if ($this->photo) {
            $path = WebpImageConverter::store($this->photo, 'photos');
            $data['photo'] = $path;
        }

        if ($this->editId) {
            $generus = Generus::find($this->editId);
            if ($this->photo && $generus->photo) {
                Storage::disk('public')->delete($generus->photo);
            }
            $generus->update($data);

            // 🌟 Panggil Event UPDATE di sini
            broadcast(new GenerusUpdated());

            $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data generus diperbarui.');
        } else {
            Generus::create($data);

            // 🌟 Panggil Event CREATE di sini
            broadcast(new GenerusCreated());

            $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data generus ditambahkan.');
        }

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function edit($id)
    {
        $this->resetForm();
        $this->viewModalOpen = false;
        $generus = Generus::findOrFail($id);
        $this->ensureGenerusInScope($generus);
        $this->editId = $id;

        $this->name = $generus->name;
        $this->existingPhoto = $generus->photo;
        $this->birth_place = $generus->birth_place;
        $this->birth_date = $generus->birth_date ? $generus->birth_date->format('Y-m-d') : '';
        $this->gender = $generus->gender;
        $this->level = $generus->level;
        $this->caberawit_level = $generus->caberawit_level;
        $this->jenjang = $this->resolveJenjangSlug($generus->level, $generus->caberawit_level);
        $this->whatsapp = $generus->whatsapp;
        $this->father_name = $generus->father_name;
        $this->mother_name = $generus->mother_name;
        $this->parent_phone = $generus->parent_phone;

        $this->is_gun = (bool) $generus->is_gun; // Added
        $this->is_tahfidz = (bool) $generus->is_tahfidz; // Added

        if ($generus->location) {
            $this->selectedVillage = $generus->location->village;
            $this->location_id = $generus->location_id;
        }

        $this->university = $generus->university;
        $this->major = $generus->major;
        $this->semester = $generus->semester;
        $this->origin_group = $generus->origin_group;
        $this->current_address = $generus->current_address;
        $this->living_with = $generus->living_with;
        $this->boarding_owner_whatsapp = $generus->boarding_owner_whatsapp;

        $this->modalOpen = true;
    }

    public function confirmDelete($id)
    {
        $generus = Generus::findOrFail($id);
        $this->ensureGenerusInScope($generus);

        $this->deleteId = $id;
        $this->deleteName = $generus->name ?? '';
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        $generus = Generus::findOrFail($this->deleteId);
        $this->ensureGenerusInScope($generus);

        if ($generus->photo) {
            Storage::disk('public')->delete($generus->photo);
        }
        $generus->delete();

        broadcast(new GenerusDeleted());

        $this->deleteModalOpen = false;
        $this->deleteId = null;
        $this->deleteName = '';
        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data dihapus.');
    }

    public function resetForm()
    {
        $this->editId = null;
        $this->name = '';
        $this->photo = null;
        $this->existingPhoto = null;
        $this->birth_place = '';
        $this->birth_date = '';
        $this->gender = '';
        $this->level = '';
        $this->caberawit_level = '';
        $this->jenjang = '';
        $this->whatsapp = '';
        $this->father_name = '';
        $this->mother_name = '';
        $this->parent_phone = '';
        $this->location_id = '';
        $this->selectedVillage = '';
        $this->is_gun = false; // Added
        $this->is_tahfidz = false; // Added

        $this->university = '';
        $this->major = '';
        $this->semester = '';
        $this->origin_group = '';
        $this->current_address = '';
        $this->living_with = '';
        $this->boarding_owner_whatsapp = '';
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 md:gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-700 dark:text-zinc-100">Manajemen Data Generus</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Kelola data generus Kediri Barat.</p>
        </div>

        {{-- BUTTON GROUP --}}
        <div class="flex gap-2 w-full sm:w-auto">
            <flux:button wire:click="export" variant="outline" icon="arrow-down-tray"
                class="flex-1 sm:flex-none justify-center" wire:loading.attr="disabled" wire:target="export">
                <span wire:loading.remove wire:target="export">Export</span>
                <span wire:loading wire:target="export">Mengekspor...</span>
            </flux:button>
            <flux:button wire:click="create" variant="primary" icon="plus"
                class="flex-1 sm:flex-none justify-center">
                Tambah Data
            </flux:button>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="flex flex-col sm:flex-row gap-3 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

        <div class="relative w-full sm:flex-1">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z" />
            </svg>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, orang tua..."
                class="w-full rounded-lg border border-zinc-200 bg-white pl-9 pr-3 py-2 text-base text-zinc-900 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
        </div>

        <x-filter-dropdown
            label="Filter"
            :active="$this->hasActiveFilters"
            :count="$this->activeFilterCount"
            apply-action="applyFilters"
            reset-action="resetFilters"
            panel-class="w-full sm:w-80"
        >
            <x-filter-dropdown.group heading="Jenjang">
                <div x-data="{ openLevel: null }" class="space-y-0.5">
                    @foreach ($this->jenjangOptions as $level => $kelasList)
                        <div>
                            <div class="flex items-center">
                                <x-filter-dropdown.checkbox value="{{ $level }}" wire:model="filterLevels" class="flex-1 font-medium">
                                    {{ $level }}
                                </x-filter-dropdown.checkbox>

                                @if (count($kelasList))
                                    <button
                                        type="button"
                                        @click="openLevel = (openLevel === @js($level)) ? null : @js($level)"
                                        class="flex size-9 shrink-0 items-center justify-center text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200"
                                        aria-label="Lihat kelas di {{ $level }}"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            class="size-4 transition-transform" :class="openLevel === @js($level) ? 'rotate-180' : ''">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                @endif
                            </div>

                            @if (count($kelasList))
                                <div x-show="openLevel === @js($level)" x-cloak
                                    class="ml-5 space-y-0.5 border-l border-zinc-100 dark:border-zinc-800 pl-2">
                                    @foreach ($kelasList as $kelasValue => $kelasLabel)
                                        <x-filter-dropdown.checkbox
                                            value="{{ $level }}:{{ $kelasValue }}"
                                            wire:model="filterLevels"
                                            x-bind:class="$wire.filterLevels.includes(@js($level)) ? 'opacity-40' : ''"
                                        >
                                            {{ $kelasLabel }}
                                        </x-filter-dropdown.checkbox>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 px-1 text-xs text-zinc-400 dark:text-zinc-500">
                    Centang <span class="font-medium">Jenjang</span> untuk ambil semua kelasnya, atau buka
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="inline size-3 align-[-1px]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                    untuk pilih kelas tertentu saja.
                </p>
            </x-filter-dropdown.group>

            <x-filter-dropdown.group heading="Jenis Kelamin">
                <x-filter-dropdown.checkbox value="Laki-laki" wire:model="filterGenders">Laki-laki</x-filter-dropdown.checkbox>
                <x-filter-dropdown.checkbox value="Perempuan" wire:model="filterGenders">Perempuan</x-filter-dropdown.checkbox>
            </x-filter-dropdown.group>

            {{-- Disembunyikan untuk pjp-wilayah level kelompok: datanya memang sudah otomatis
                 1 kelompok saja, jadi filter Desa & Kelompok tidak relevan (lihat
                 isPjpWilayahKelompok()). pjp-wilayah level desa & role lain tetap melihat ini. --}}
            @unless ($this->isPjpWilayahKelompok)
                <x-filter-dropdown.group heading="Desa &amp; Kelompok">
                    <div x-data="{ openVillage: null }" class="space-y-0.5">
                        @foreach ($this->villages as $village)
                            @php $locsInVillage = $this->filterLocationsOption->where('village', $village); @endphp

                            <div>
                                <div class="flex items-center">
                                    <x-filter-dropdown.checkbox value="{{ $village }}" wire:model="filterVillages" class="flex-1 font-medium">
                                        {{ $village }}
                                    </x-filter-dropdown.checkbox>

                                    @if ($locsInVillage->count())
                                        <button
                                            type="button"
                                            @click="openVillage = (openVillage === @js($village)) ? null : @js($village)"
                                            class="flex size-9 shrink-0 items-center justify-center text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200"
                                            aria-label="Lihat kelompok di Desa {{ $village }}"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                class="size-4 transition-transform" :class="openVillage === @js($village) ? 'rotate-180' : ''">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>

                                @if ($locsInVillage->count())
                                    <div x-show="openVillage === @js($village)" x-cloak
                                        class="ml-5 space-y-0.5 border-l border-zinc-100 dark:border-zinc-800 pl-2">
                                        @foreach ($locsInVillage as $loc)
                                            <x-filter-dropdown.checkbox
                                                value="{{ $loc->id }}"
                                                wire:model="filterLocations"
                                                x-bind:class="$wire.filterVillages.includes(@js($village)) ? 'opacity-40' : ''"
                                            >
                                                {{ $loc->name }}
                                            </x-filter-dropdown.checkbox>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-2 px-1 text-xs text-zinc-400 dark:text-zinc-500">
                        Centang <span class="font-medium">Desa</span> untuk ambil semua kelompoknya, atau buka
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="inline size-3 align-[-1px]">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                        untuk pilih kelompok tertentu saja.
                    </p>
                </x-filter-dropdown.group>
            @endunless
        </x-filter-dropdown>
    </div>



    {{-- RINGKASAN HASIL --}}
    <p class="text-xs text-zinc-500 dark:text-zinc-400 -mt-2 md:-mt-4">
        @if ($this->generus->total() > 0)
            Menampilkan {{ $this->generus->firstItem() }}–{{ $this->generus->lastItem() }} dari
            {{ $this->generus->total() }} data
            @if ($this->hasActiveFilters)
                <span class="text-primary font-medium">(hasil filter)</span>
            @endif
        @endif
    </p>

    {{-- TABLE DESKTOP --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        {{-- max-h + overflow-auto: satu container yang sama menangani scroll vertikal
             (untuk sticky header §7.1.2) DAN horizontal (untuk sticky column §7.1.3) --}}
        <div class="max-h-[70vh] overflow-auto">
            <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
                <colgroup>
                    <col style="width: 6%">   {{-- No --}}
                    <col style="width: 32%">  {{-- Nama Lengkap: kolom utama --}}
                    <col style="width: 24%">  {{-- Jenjang & Gender --}}
                    <col style="width: 24%">  {{-- Lokasi --}}
                    <col style="width: 14%">  {{-- Aksi --}}
                </colgroup>
                {{-- sticky top-0: header tetap terlihat saat body discroll vertikal (§7.1.2) --}}
                <thead class="sticky top-0 z-20 bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        {{-- Kolom "No" & "Nama Lengkap" sekaligus sticky ke kiri (§7.1.3) --
                             offset left kolom kedua (6%) mengikuti lebar kolom "No" di colgroup
                             di atas supaya keduanya menempel berurutan tanpa tumpang tindih. --}}
                        <th class="sticky left-0 z-30 bg-zinc-50 dark:bg-zinc-900 px-6 py-4 font-medium">No</th>
                        <th class="sticky left-[6%] z-30 bg-zinc-50 dark:bg-zinc-900 px-6 py-4 font-medium">Nama Lengkap</th>
                        <th class="px-6 py-4 font-medium">Jenjang & Gender</th>
                        <th class="px-6 py-4 font-medium">Lokasi</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($this->generus as $item)
                        <tr wire:key="generus-row-{{ $item->id }}" class="group hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            {{-- sticky left-0: menempel sejajar dengan <th> "No" (§7.1.3).
                                 bg eksplisit wajib supaya kolom lain tidak "tembus" saat scroll
                                 horizontal. group-hover ditambahkan supaya highlight hover baris
                                 tetap tampak menyala di kolom sticky ini juga. --}}
                            <td class="sticky left-0 z-10 bg-white dark:bg-zinc-900 group-hover:bg-zinc-50 dark:group-hover:bg-zinc-800/50 px-6 py-4 font-medium text-zinc-500 transition-colors">
                                {{ $this->generus->firstItem() + $loop->index }}
                            </td>

                            <td class="sticky left-[6%] z-10 bg-white dark:bg-zinc-900 group-hover:bg-zinc-50 dark:group-hover:bg-zinc-800/50 px-6 py-4 transition-colors">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                        @if ($item->photo)
                                            <img class="h-full w-full object-cover"
                                                src="{{ Storage::url($item->photo) }}" alt="{{ $item->name }}">
                                        @else
                                            <div
                                                class="flex h-full w-full items-center justify-center bg-zinc-200 dark:bg-zinc-700 text-zinc-400 dark:text-zinc-500">
                                                <flux:icon.user class="size-5" />
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span
                                            class="text-sm font-bold text-zinc-900 dark:text-zinc-100 truncate" title="{{ $item->name }}">{{ $item->name }}</span>
                                        @if ($item->level === 'Mahasiswa' && $item->university)
                                            <span class="text-[10px] text-zinc-500 truncate" title="{{ $item->university }}">{{ $item->university }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <flux:badge size="sm" color="zinc">{{ $item->level }}</flux:badge>
                                        @if ($item->caberawit_level)
                                            <span
                                                class="text-xs text-zinc-500">({{ $item->caberawit_level }})</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                                        @if ($item->is_gun)
                                            <flux:badge size="xs" color="amber">GUN</flux:badge>
                                        @endif
                                        @if ($item->is_tahfidz)
                                            <flux:badge size="xs" color="green">Tahfidz</flux:badge>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="text-sm text-zinc-600 dark:text-zinc-400 truncate block" title="{{ Str::title($item->location->name ?? '-') }}">{{ Str::title($item->location->name ?? '-') }}</span>
                            </td>
                            <td class="px-6 py-4 text-end whitespace-nowrap">
                                <div class="flex justify-end">
                                    <x-action-dropdown label="Aksi untuk {{ $item->name }}">
                                        <x-action-dropdown.item wire:click="showDetail({{ $item->id }})" icon="eye">
                                            Lihat Detail
                                        </x-action-dropdown.item>
                                        <x-action-dropdown.item wire:click="edit({{ $item->id }})" icon="pencil">
                                            Edit
                                        </x-action-dropdown.item>
                                        <x-action-dropdown.item wire:click="confirmDelete({{ $item->id }})" icon="trash" variant="danger">
                                            Hapus
                                        </x-action-dropdown.item>
                                    </x-action-dropdown>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-12 text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.users class="size-8 text-zinc-300 dark:text-zinc-700" />
                                    @if ($this->hasActiveFilters)
                                        <p>Tidak ada generus yang cocok dengan pencarian/filter ini.</p>
                                        <flux:button wire:click="resetFilters" size="sm" variant="ghost">
                                            Reset Filter
                                        </flux:button>
                                    @else
                                        <p>Belum ada data generus.</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- CARD MOBILE --}}
    <div class="md:hidden grid grid-cols-1 gap-3">
        @forelse ($this->generus as $item)
            <div
                wire:key="generus-card-{{ $item->id }}"
                class="relative flex flex-col rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800 p-4">
                {{-- Header: Identity --}}
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="shrink-0 size-10 rounded-full overflow-hidden bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                            @if ($item->photo)
                                <img src="{{ Storage::url($item->photo) }}" class="object-cover size-full">
                            @else
                                <div class="flex items-center justify-center size-full text-zinc-300">
                                    <flux:icon.user class="size-5" />
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="font-bold text-zinc-900 line-clamp-1 dark:text-zinc-100">{{ $item->name }}
                            </div>
                            <div class="flex items-center gap-2 mt-1">
                                <span
                                    class="px-2 py-0.5 text-[10px] font-medium rounded-full bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700">
                                    {{ $item->level }}
                                    @if ($item->caberawit_level)
                                        <span class="ml-1">({{ $item->caberawit_level }})</span>
                                    @endif
                                </span>
                                <span class="text-xs text-zinc-500">{{ $item->gender }}</span>
                            </div>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-zinc-300 dark:text-zinc-600">
                        #{{ $this->generus->firstItem() + $loop->index }}
                    </span>
                </div>
                {{-- Badges --}}
                @if ($item->is_gun || $item->is_tahfidz)
                    <div class="flex flex-wrap gap-2 mt-3">
                        @if ($item->is_gun)
                            <flux:badge size="xs" color="amber" icon="star" variant="solid">GUN
                            </flux:badge>
                        @endif
                        @if ($item->is_tahfidz)
                            <flux:badge size="xs" color="green" icon="book-open" variant="solid">Tahfidz
                            </flux:badge>
                        @endif
                    </div>
                @endif
                <hr class="border-dashed border-zinc-200 dark:border-zinc-700 my-4">
                {{-- Info Details --}}
                <div class="grid grid-cols-2 gap-y-4 gap-x-2 text-sm mb-3">
                    <div>
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Lahir</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs">
                            {{ $item->birth_place }}
                        </div>
                        <div class="text-[10px] text-zinc-500">
                            {{ $item->birth_date ? \Carbon\Carbon::parse($item->birth_date)->format('d M Y') : '-' }}
                        </div>
                    </div>
                    <div>
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Lokasi</div>
                        <div class="font-medium text-zinc-700 dark:text-zinc-300 truncate text-xs" title="{{ Str::title($item->location->name ?? '-') }}">
                            {{ Str::title($item->location->name ?? '-') }}
                        </div>
                        <div class="text-[10px] text-zinc-500 truncate" title="{{ Str::title($item->location->village ?? '') }}">
                            {{ Str::title($item->location->village ?? '') }}
                        </div>
                    </div>
                    <div class="col-span-2">
                        <div class="mb-1 text-[10px] text-zinc-400 uppercase tracking-wide font-semibold">Orang Tua &
                            Kontak</div>
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="font-medium text-zinc-700 dark:text-zinc-300 text-xs">
                                    {{ collect([$item->father_name, $item->mother_name])->filter()->join(' & ') ?: '-' }}</div>
                                <div class="text-[10px] text-zinc-500 flex items-center gap-1">
                                    <flux:icon.phone class="size-3" /> {{ $item->parent_phone ?? '-' }}
                                </div>
                            </div>
                            @if ($item->whatsapp)
                                <div class="text-right">
                                    <div class="text-[10px] text-zinc-400">Generus</div>
                                    <div
                                        class="text-xs font-medium text-green-600 dark:text-green-400 flex items-center gap-1 justify-end">
                                        {{ $item->whatsapp }} <flux:icon.chat-bubble-left-ellipsis class="size-3" />
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                {{-- Footer Aksi Bar (pola standar §7.2.1) --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-700/50 bg-zinc-50/50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-xs text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <x-action-dropdown label="Aksi untuk {{ $item->name }}">
                        <x-action-dropdown.item wire:click="showDetail({{ $item->id }})" icon="eye">
                            Lihat Detail
                        </x-action-dropdown.item>
                        <x-action-dropdown.item wire:click="edit({{ $item->id }})" icon="pencil">
                            Edit
                        </x-action-dropdown.item>
                        <x-action-dropdown.item wire:click="confirmDelete({{ $item->id }})" icon="trash" variant="danger">
                            Hapus
                        </x-action-dropdown.item>
                    </x-action-dropdown>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center gap-2 py-12 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700">
                <flux:icon.users class="size-8 text-zinc-300 dark:text-zinc-700" />
                @if ($this->hasActiveFilters)
                    <p class="text-sm text-zinc-500 text-center px-4">Tidak ada generus yang cocok dengan pencarian/filter ini.</p>
                    <flux:button wire:click="resetFilters" size="sm" variant="ghost">
                        Reset Filter
                    </flux:button>
                @else
                    <p class="text-sm text-zinc-500">Belum ada data generus.</p>
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-2">
        {{ $this->generus->links() }}
    </div>

    {{-- MODAL VIEW DETAIL --}}
    <x-app-modal variant="detail" show="viewModalOpen">
        @if ($viewData)
            <x-slot:header>
                {{-- Foto, Nama, Jenjang Utama --}}
                <div class="flex items-start gap-5">
                    <div
                        class="relative w-20 h-20 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden shrink-0 border border-zinc-200 dark:border-zinc-700 shadow-sm">
                        @if ($viewData->photo)
                            <img src="{{ Storage::url($viewData->photo) }}" class="w-full h-full object-cover">
                        @else
                            <div class="flex w-full h-full items-center justify-center text-zinc-300">
                                <flux:icon.user class="size-10" />
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 space-y-1">
                        <h3 class="text-xl font-bold text-zinc-900 dark:text-white leading-tight">
                            {{ $viewData->name }}
                        </h3>

                        <div class="flex flex-wrap items-center gap-2">
                            {{-- Badge Gender --}}
                            <span
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ $viewData->gender }}
                            </span>

                            {{-- Badge Level --}}
                            <flux:badge size="sm" color="zinc">{{ $viewData->level }}</flux:badge>

                            {{-- Badge Kelas (Jika Ada) --}}
                            @if ($viewData->caberawit_level)
                                <flux:badge size="sm" color="sky">Kelas: {{ $viewData->caberawit_level }}</flux:badge>
                            @endif
                        </div>

                        {{-- Status Khusus --}}
                        <div class="flex gap-2 mt-1">
                            @if ($viewData->is_gun)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800">
                                    <flux:icon.star class="size-3 mr-1" variant="solid" /> GUN
                                </span>
                            @endif
                            @if ($viewData->is_tahfidz)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 border border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800">
                                    <flux:icon.book-open class="size-3 mr-1" variant="solid" /> Tahfidz
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </x-slot:header>

            <div class="space-y-8">

                    {{-- Section A: Informasi Dasar & Lokasi --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                        <div>
                            <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                Tempat & Tanggal Lahir
                            </span>
                            <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                {{ $viewData->birth_place ?? '-' }},
                                {{ $viewData->birth_date ? \Carbon\Carbon::parse($viewData->birth_date)->format('d F Y') : '-' }}
                            </p>
                        </div>

                        <div>
                            <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                Lokasi Sambung
                            </span>
                            <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                {{ Str::title($viewData->location->name ?? '-') }}
                            </p>
                            <p class="text-xs text-zinc-500">
                                Desa {{ Str::title($viewData->location->village ?? '-') }}
                            </p>
                        </div>
                    </div>

                    {{-- Section B: Kontak & Keluarga --}}
                    <div>
                        <h4
                            class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-zinc-100 mb-4 pb-2 border-b border-zinc-100 dark:border-zinc-800">
                            <flux:icon.users class="size-4 text-zinc-400" /> Kontak & Keluarga
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    Nama Orang Tua / Wali
                                </span>
                                <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                    {{ collect([$viewData->father_name, $viewData->mother_name])->filter()->join(' & ') ?: '-' }}
                                </p>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    WhatsApp Orang Tua
                                </span>
                                <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 font-medium">
                                    <flux:icon.phone class="size-3 text-zinc-400" />
                                    {{ $viewData->parent_phone ?? '-' }}
                                </div>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    WhatsApp Pribadi (Generus)
                                </span>
                                <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 font-medium">
                                    <flux:icon.chat-bubble-left-ellipsis class="size-3 text-primary" />
                                    {{ $viewData->whatsapp ?? '-' }}
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                    Alamat Tempat Tinggal
                                </span>
                                <p class="text-zinc-800 dark:text-zinc-200 font-medium">
                                    {{ $viewData->current_address ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Section C: Data Akademik (Khusus Mahasiswa) --}}
                    @if ($viewData->level === 'Mahasiswa')
                        <div
                            class="bg-zinc-50 dark:bg-zinc-800/50 rounded-xl p-4 border border-zinc-100 dark:border-zinc-700">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-primary mb-4">
                                <flux:icon.academic-cap class="size-4" /> Data Akademik & Domisili
                            </h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">
                                {{-- Kolom Kiri --}}
                                <div class="space-y-4">
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Universitas
                                        </span>
                                        <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                                            {{ $viewData->university }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Jurusan & Semester
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200">
                                            {{ $viewData->major }} <span class="text-zinc-400">•</span> Semester
                                            {{ $viewData->semester }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Kelompok Asal
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200">
                                            {{ $viewData->origin_group }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Kolom Kanan --}}
                                <div class="space-y-4">
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Alamat Domisili Sekarang
                                        </span>
                                        <p class="text-sm text-zinc-800 dark:text-zinc-200 leading-relaxed">
                                            {{ $viewData->current_address }}
                                        </p>
                                    </div>
                                    <div>
                                        <span
                                            class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">
                                            Status Tempat Tinggal
                                        </span>
                                        <div class="flex flex-col gap-1">
                                            <flux:badge size="sm" color="zinc">
                                                Tinggal bersama: {{ $viewData->living_with }}
                                            </flux:badge>

                                            @if ($viewData->living_with === 'Kost' && $viewData->boarding_owner_whatsapp)
                                                <span class="text-xs text-zinc-500 flex items-center gap-1 mt-1">
                                                    <flux:icon.phone class="size-3" /> WA Pemilik:
                                                    {{ $viewData->boarding_owner_whatsapp }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

            </div>

            <x-slot:footer>
                <flux:button wire:click="$set('viewModalOpen', false)" variant="ghost">Tutup</flux:button>
                <flux:button wire:click="edit({{ $viewData->id }})" variant="primary" icon="pencil-square">
                    Edit Data
                </flux:button>
            </x-slot:footer>
        @endif
    </x-app-modal>

    {{-- MODAL CREATE / EDIT --}}
    {{-- Ukuran modal stabil (§7.6.1): x-app-modal (variant="form") sudah menjaga
         header & footer tetap di luar area scroll, hanya body yang membesar/
         mengecil kontennya via scroll vertikal internal saat blok kondisional
         Caberawit/Mahasiswa muncul-hilang. Lebar & tinggi kotak modal itu
         sendiri tidak pernah berubah (max-h body mengikuti variant="form" -> 65vh). --}}
    {{-- Modal Form Tambah/Edit --}}
    <x-app-modal
        variant="form"
        show="modalOpen"
        as-form="true"
        submit-action="save"
        :title="$editId ? 'Edit Data Generus' : 'Tambah Data Generus'"
        description="Lengkapi data diri peserta didik."
    >
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            {{-- Foto Profile --}}
            <div class="md:col-span-2 flex items-center gap-4">
                <div class="relative w-20 h-20 rounded-full bg-zinc-100 overflow-hidden shrink-0 border border-zinc-200">
                    @if ($photo)
                        <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                    @elseif($existingPhoto)
                        <img src="{{ Storage::url($existingPhoto) }}" class="w-full h-full object-cover">
                    @else
                        <div class="flex w-full h-full items-center justify-center text-zinc-300">
                            <flux:icon.photo class="size-8" />
                        </div>
                    @endif
                </div>
                <div class="flex-1">
                    <flux:input type="file" wire:model="photo" label="Foto Profil" accept="image/*" />
                    <span class="text-xs text-zinc-400">Max 2MB. (JPG, PNG)</span>
                    <flux:error name="photo" />
                </div>
            </div>

            {{-- Data Diri Dasar --}}
            <div class="md:col-span-2">
                <flux:input wire:model="name" label="Nama Lengkap" placeholder="Contoh: Ahmad Fulan" required />
            </div>

            <flux:input wire:model="birth_place" label="Tempat Lahir" placeholder="Kota lahir" required />
            <flux:input type="date" wire:model="birth_date" label="Tanggal Lahir" required />

            <flux:select wire:model="gender" label="Jenis Kelamin" placeholder="Pilih..." required>
                <flux:select.option value="Laki-laki">Laki-laki</flux:select.option>
                <flux:select.option value="Perempuan">Perempuan</flux:select.option>
            </flux:select>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Jenjang</label>
                <select wire:model.live="jenjang" required
                    class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                    <option value="">-- Pilih Jenjang --</option>
                    <optgroup label="Caberawit">
                        <option value="caberawit_paud_1">Caberawit - PAUD 1</option>
                        <option value="caberawit_paud_2">Caberawit - PAUD 2</option>
                        <option value="caberawit_sd_1">Caberawit - SD Kelas 1</option>
                        <option value="caberawit_sd_2">Caberawit - SD Kelas 2</option>
                        <option value="caberawit_sd_3">Caberawit - SD Kelas 3</option>
                        <option value="caberawit_sd_4">Caberawit - SD Kelas 4</option>
                        <option value="caberawit_sd_5">Caberawit - SD Kelas 5</option>
                        <option value="caberawit_sd_6">Caberawit - SD Kelas 6</option>
                    </optgroup>
                    <optgroup label="Pra-Remaja">
                        <option value="pra_remaja_smp_7">Pra-Remaja - SMP Kelas 7</option>
                        <option value="pra_remaja_smp_8">Pra-Remaja - SMP Kelas 8</option>
                        <option value="pra_remaja_smp_9">Pra-Remaja - SMP Kelas 9</option>
                    </optgroup>
                    <optgroup label="Remaja">
                        <option value="remaja_sma_10">Remaja - SMA Kelas 10</option>
                        <option value="remaja_sma_11">Remaja - SMA Kelas 11</option>
                        <option value="remaja_sma_12">Remaja - SMA Kelas 12</option>
                    </optgroup>
                    <option value="pra_nikah">Pra-Nikah</option>
                    <option value="mahasiswa">Mahasiswa</option>
                </select>
                @error('jenjang')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                @enderror
            </div>

            {{-- Status Khusus --}}
            <div class="md:col-span-2 flex flex-col gap-3 mt-2 bg-zinc-50 dark:bg-zinc-800 p-3 rounded-lg border border-zinc-200 dark:border-zinc-700">
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Status Khusus</label>
                <div class="flex gap-4">
                    <flux:checkbox wire:model="is_gun" label="GUN" />
                    <flux:checkbox wire:model="is_tahfidz" label="Tahfidz" />
                </div>
            </div>

            {{-- Kontak --}}
            <div class="md:col-span-2 space-y-4 pt-2 border-t border-zinc-100 dark:border-zinc-800">
                <h4 class="text-sm font-bold text-zinc-700 dark:text-zinc-300">Kontak & Orang Tua</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="father_name" label="Nama Ayah" placeholder="Nama Ayah" required />
                    <flux:input wire:model="mother_name" label="Nama Ibu" placeholder="Nama Ibu" required />
                    <flux:input wire:model="parent_phone" label="No. WA Orang Tua" placeholder="Contoh: 0812XXXXXXXX" required />
                    <flux:input wire:model="whatsapp" label="No. WA Generus (Jika ada)" placeholder="Contoh: 0857XXXXXXXX" />
                </div>
            </div>

            {{-- Alamat --}}
            <div class="md:col-span-2">
                <flux:input wire:model="current_address" label="Alamat Tempat Tinggal" placeholder="Alamat lengkap tempat tinggal saat ini" required />
            </div>

            {{-- ======================================================== --}}
            {{-- TRIK LIVEWIRE: Wadah Permanen untuk Mahasiswa (Pakai @if)--}}
            {{-- ======================================================== --}}
            <div class="md:col-span-2" wire:key="container-mahasiswa">
                @if ($level === 'Mahasiswa')
                    <div class="p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 space-y-4 animate-in fade-in slide-in-from-top-2 duration-300">
                        <div class="flex items-center gap-2 mb-2 pb-2 border-b border-zinc-200 dark:border-zinc-700">
                            <flux:icon.academic-cap class="size-4 text-primary" />
                            <h4 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Data Akademik & Tempat Tinggal</h4>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <flux:input wire:model="university" label="Kampus / Universitas" placeholder="Nama Kampus" required />
                            </div>
                            <flux:input wire:model="major" label="Jurusan" placeholder="Jurusan" required />
                            <flux:input wire:model="semester" label="Semester" placeholder="Angka (1-14)" type="number" required />

                            <div class="md:col-span-2 border-t border-zinc-200 dark:border-zinc-700 pt-2 mt-2"></div>

                            <flux:select wire:model.live="living_with" label="Tinggal Bersama" placeholder="Pilih..." required>
                                <flux:select.option value="Ortu">Orang Tua (Ortu)</flux:select.option>
                                <flux:select.option value="Kost">Kost</flux:select.option>
                            </flux:select>

                            <flux:input wire:model="origin_group" label="Kelompok Asal (Sambung)" placeholder="Asal kelompok & Desa" required />

                            {{-- Wadah permanen untuk input Kost --}}
                            <div class="md:col-span-2" wire:key="container-kost">
                                @if ($living_with === 'Kost')
                                    <flux:input wire:model="boarding_owner_whatsapp" label="No. WA Pemilik Kost" placeholder="08..." type="tel" required />
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Lokasi / Kelompok --}}
            <div class="md:col-span-2 space-y-3 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700">
                <h4 class="text-sm font-bold text-zinc-700 dark:text-zinc-300">Penempatan Kelompok (Dalam Daerah)</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Pilih Desa</label>
                        <select wire:model.live="selectedVillage" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                            <option value="">-- Pilih Desa --</option>
                            @foreach ($this->villages as $village)
                                <option value="{{ $village }}">{{ $village }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Pilih Kelompok</label>
                        <select wire:model="location_id" class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-base focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm" @if (empty($selectedVillage)) disabled @endif required>
                            <option value="">-- Pilih Kelompok --</option>
                            @foreach ($this->filteredLocations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @error('location_id')
                    <span class="text-red-500 text-xs">Kelompok wajib dipilih.</span>
                @enderror
            </div>
        </div>
    </x-app-modal>

    {{-- Modal Delete --}}
    <x-app-modal variant="confirm" show="deleteModalOpen" icon="exclamation-triangle" icon-variant="red">
        <x-slot:header>
            <flux:heading size="lg">Hapus Data?</flux:heading>
            <flux:subheading>
                Data <strong class="text-zinc-700 dark:text-zinc-300">{{ $deleteName }}</strong> akan dihapus permanen dan tidak dapat dikembalikan.
            </flux:subheading>
        </x-slot:header>

        <x-slot:footer>
            <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost"
                wire:loading.attr="disabled" wire:target="destroy">Batal</flux:button>
            <flux:button wire:click="destroy" variant="danger"
                wire:loading.attr="disabled" wire:target="destroy">
                <span wire:loading.remove wire:target="destroy">Hapus</span>
                <span wire:loading wire:target="destroy">Menghapus...</span>
            </flux:button>
        </x-slot:footer>
    </x-app-modal>
</div>
