<?php

namespace App\Livewire\Users;

use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Manajemen User')]
class UserManagement extends Component
{
    use WithPagination;

    public $modalOpen = false;

    public $search = '';

    // Form Properties
    public $name;

    public $email;

    public $role = '';

    public $password;

    public $password_confirmation;

    public $scope_bidang = '';

    public $location_id = '';

    public $pjp_level = null;

    public $desaOptions = ['Bandar', 'Karangsono', 'Mrican', 'Bagol', 'Pojok'];

    // State
    public $userId;

    public $isEdit = false;

    // --- [BARU] STATE UNTUK MODAL KONFIRMASI ---
    public $deleteModalOpen = false;

    public $deleteId = null;

    public $resetConfirmModalOpen = false;

    public $resetResultModalOpen = false;

    public $resetId = null;

    public $resetName = '';

    public $newGeneratedPassword = ''; // Untuk menyimpan password baru sementara
    // -------------------------------------------

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedModalOpen($value)
    {
        if (! $value) {
            $this->resetForm();
        }
    }

    public function updatedRole($value)
    {
        if (! in_array($value, ['admin-bidang', 'pjp-wilayah'])) {
            $this->scope_bidang = '';
        }

        if ($value !== 'pjp-wilayah') {
            $this->location_id = '';
            $this->pjp_level = null;
        }
    }

    public function updatedPjpLevel()
    {
        $this->location_id = '';
        if ($this->pjp_level === 'kelompok') {
            $this->scope_bidang = '';
        }
    }

    public function mount()
    {
        // Kosong
    }

    public function resetForm()
    {
        $this->reset([
            'name', 'email', 'role', 'password', 'password_confirmation',
            'userId', 'isEdit', 'scope_bidang', 'location_id', 'pjp_level',
            'deleteId', 'deleteModalOpen',
            'resetId', 'resetName', 'newGeneratedPassword', 'resetConfirmModalOpen', 'resetResultModalOpen',
        ]);

        $this->role = '';
        $this->scope_bidang = '';
        $this->location_id = '';

        $this->resetErrorBag();
    }

    public function create()
    {
        $this->resetForm();
        $this->isEdit = false;
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $this->resetForm();
        $this->isEdit = true;
        $this->userId = $id;

        $user = User::find($id);

        if (! $user) {
            $this->dispatch('notify', type: 'error', title: 'Error', message: 'User tidak ditemukan.');

            return;
        }

        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->getRoleNames()->first();
        $this->scope_bidang = $user->scope_bidang ?? '';
        $this->location_id = $user->location_id ?? '';
        $this->pjp_level = $user->pjp_level;

        $this->modalOpen = true;
    }

    public function store()
    {
        // ... (Kode store Anda tetap sama) ...
        $rules = [
            'name' => 'required|min:3',
            'email' => 'required|email|unique:users,email',
            'role' => 'required',
            'password' => 'required|min:8|confirmed',
        ];

        if (in_array($this->role, ['admin-bidang'])) {
            $rules['scope_bidang'] = 'required';
        }

        if ($this->role === 'pjp-wilayah') {
            $rules['pjp_level'] = 'required|in:desa,kelompok';
            if ($this->pjp_level === 'kelompok') {
                $rules['location_id'] = 'required';
            } else {
                $rules['scope_bidang'] = 'required';
            }
        }

        $this->validate($rules);

        $scopeBidangValue = null;
        $locationIdValue = null;

        if (in_array($this->role, ['admin-bidang'])) {
            $scopeBidangValue = $this->scope_bidang;
        } elseif ($this->role === 'pjp-wilayah') {
            if ($this->pjp_level === 'desa') {
                $scopeBidangValue = $this->scope_bidang;
            } else {
                $locationIdValue = $this->location_id;
            }
        }

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'scope_bidang' => $scopeBidangValue,
            'location_id' => $locationIdValue,
            'pjp_level' => ($this->role === 'pjp-wilayah') ? $this->pjp_level : null,
        ]);

        $user->assignRole($this->role);
        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: "User <b>{$this->name}</b> berhasil ditambahkan.");
        $this->modalOpen = false;
    }

    public function update()
    {
        // ... (Kode update Anda tetap sama) ...
        $rules = [
            'name' => 'required|min:3',
            'email' => ['required', 'email', Rule::unique('users')->ignore($this->userId)],
            'role' => 'required',
            'password' => 'nullable|min:8|confirmed',
        ];

        if (in_array($this->role, ['admin-bidang'])) {
            $rules['scope_bidang'] = 'required';
        }

        if ($this->role === 'pjp-wilayah') {
            $rules['pjp_level'] = 'required|in:desa,kelompok';
            if ($this->pjp_level === 'kelompok') {
                $rules['location_id'] = 'required';
            } else {
                $rules['scope_bidang'] = 'required';
            }
        }

        $this->validate($rules);
        $user = User::find($this->userId);

        $scopeBidangValue = null;
        $locationIdValue = null;

        if (in_array($this->role, ['admin-bidang'])) {
            $scopeBidangValue = $this->scope_bidang;
        } elseif ($this->role === 'pjp-wilayah') {
            if ($this->pjp_level === 'desa') {
                $scopeBidangValue = $this->scope_bidang;
            } else {
                $locationIdValue = $this->location_id;
            }
        }

        $dataToUpdate = [
            'name' => $this->name,
            'email' => $this->email,
            'scope_bidang' => $scopeBidangValue,
            'location_id' => $locationIdValue,
            'pjp_level' => ($this->role === 'pjp-wilayah') ? $this->pjp_level : null,
        ];

        if (! empty($this->password)) {
            $dataToUpdate['password'] = Hash::make($this->password);
        }

        $user->update($dataToUpdate);
        $user->syncRoles($this->role);
        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: "Data user <b>{$this->name}</b> diperbarui.");
        $this->modalOpen = false;
    }

    public function cancel()
    {
        $this->modalOpen = false;
    }

    // --- [PERBAIKAN FITUR DELETE] ---

    // 1. Buka Modal Konfirmasi Hapus
    public function confirmDelete($id)
    {
        if ($id === auth()->id()) {
            $this->dispatch('notify', type: 'error', title: 'Ditolak', message: 'Anda tidak bisa menghapus akun sendiri!');

            return;
        }
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    // 2. Eksekusi Hapus
    public function destroy()
    {
        $user = User::find($this->deleteId);
        if ($user) {
            $userName = $user->name;
            $user->delete();
            $this->dispatch('notify', type: 'success', title: 'Terhapus', message: "User <b>{$userName}</b> berhasil dihapus.");
        }
        $this->deleteModalOpen = false;
    }

    // --- [PERBAIKAN FITUR RESET PASSWORD] ---

    // 1. Buka Modal Konfirmasi Reset
    public function confirmResetPassword($id)
    {
        $user = User::find($id);
        if ($user) {
            $this->resetId = $id;
            $this->resetName = $user->name;
            $this->resetConfirmModalOpen = true;
        }
    }

    // 2. Proses Reset & Buka Modal Hasil
    public function processResetPassword()
    {
        $user = User::find($this->resetId);
        if (! $user) {
            $this->resetConfirmModalOpen = false;

            return;
        }

        // Generate Password
        $this->newGeneratedPassword = strtolower(Str::random(8));
        $user->update(['password' => Hash::make($this->newGeneratedPassword)]);

        // Tutup modal konfirmasi, Buka modal hasil
        $this->resetConfirmModalOpen = false;
        $this->resetResultModalOpen = true;
    }

    public function messages()
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',

            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid (contoh: user@domain.com).',
            'email.unique' => 'Email ini sudah terdaftar, gunakan email lain.',

            'role.required' => 'Role/Jabatan wajib dipilih.',

            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',

            'scope_bidang.required' => 'Bidang tugas wajib dipilih untuk role ini.',
            'location_id.required' => 'Lokasi bertugas wajib dipilih.',
            'pjp_level.required' => 'Tingkatan PJP wajib dipilih.',
        ];
    }

    public function render()
    {
        // ... (Query render tetap sama) ...
        $urutanBidang = [
            'Pengurus Harian', 'Kurikulum', 'Tenaga Pendidik', 'Penggalang Dana', 'Sarana Prasarana',
            'KMM', 'Olahraga dan Seni', 'Kemandirian', 'Keputrian',
            'Bimbingan Konseling', 'Tahfidz',
        ];

        $urutanDesa = ['Pondok Pesantren', 'Bandar', 'Karangsono', 'Mrican', 'Bagol', 'Pojok'];

        $urutanKelompok = [
            'Pondok Pesantren Nurul Hakim Al-Fatah', "Pondok Pesantren Ummul Qur'an",
            'Brojoguno', 'Bandar Anyar', 'Bandar Lor', 'Wakhid Hasyim', 'Ploso', 'Maesan',
            'Muning', 'Pulosari', 'Campurejo Barat', 'Campurejo Timur', 'Bujel',
            'Mrican', 'Templek', 'Banyakan', 'Bagol 1', 'Bagol 2', 'Combre',
            'Pojok Timur', 'Pojok Barat', 'Pojok Utara', 'Pojok Raya',
            'Bedrek', 'Pilangbango', 'Sarasehan', 'Gambyok', 'Sagi',
        ];

        $sanitize = function ($items) {
            return array_map(function ($item) {
                return str_replace("'", "''", $item);
            }, $items);
        };

        $sqlBidang = "'".implode("','", $sanitize($urutanBidang))."'";
        $sqlDesa = "'".implode("','", $sanitize($urutanDesa))."'";
        $sqlKelompok = "'".implode("','", $sanitize($urutanKelompok))."'";

        $query = User::query()->with('roles', 'location');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('users.name', 'like', '%'.$this->search.'%')
                    ->orWhere('users.email', 'like', '%'.$this->search.'%');
            });
        }

        $query->leftJoin('model_has_roles', function ($join) {
            $join->on('users.id', '=', 'model_has_roles.model_id')
                ->where('model_has_roles.model_type', '=', User::class);
        })
            ->leftJoin('roles', 'model_has_roles.role_id', '=', 'roles.id')
            ->leftJoin('locations', 'users.location_id', '=', 'locations.id')
            ->select('users.*');

        $query->orderByRaw("FIELD(roles.name, 'super-admin', 'pembina', 'admin-bidang', 'pjp-wilayah')");
        $query->orderByRaw("FIELD(users.scope_bidang, $sqlBidang)");
        $query->orderByRaw("FIELD(locations.village, $sqlDesa)");
        $query->orderByRaw("FIELD(locations.name, $sqlKelompok)");
        $query->orderBy('users.name');

        $users = $query->paginate(10);

        return view('livewire.super-admin.users.user-management', [
            'users' => $users,
            'locations' => Location::all(),
        ]);
    }
}
