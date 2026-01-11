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
use Livewire\WithPagination; // 1. Import Trait Pagination

#[Layout('components.layouts.app')]
#[Title('Manajemen User')]
class UserManagement extends Component
{
    use WithPagination; // 2. Gunakan Trait Pagination

    public $modalOpen = false;

    // Search Property
    public $search = ''; // 3. Tambahkan property ini untuk fix error

    // Form Properties
    public $name;

    public $email;

    public $role;

    public $password;

    public $password_confirmation;

    // Scope Properties
    public $scope_bidang = null;

    public $location_id = null;

    public $pjp_level = null;

    // State
    // public $users;  <-- HAPUS INI (Konflik dengan render pagination)
    public $userId;

    public $isEdit = false;

    // 4. Reset pagination saat search berubah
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
        if (! in_array($value, ['admin-bidang', 'anggota-bidang'])) {
            $this->scope_bidang = null;
        }
        if ($value !== 'pjp-wilayah') {
            $this->location_id = null;
            $this->pjp_level = null;
        }
    }

    public function mount()
    {
        // $this->loadData(); <-- HAPUS INI (Data di-load otomatis via render)
    }

    // public function loadData() <-- HAPUS METHOD INI (Redundan)

    public function resetForm()
    {
        $this->reset([
            'name', 'email', 'role', 'password', 'password_confirmation',
            'userId', 'isEdit', 'scope_bidang', 'location_id', 'pjp_level',
        ]);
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
        $this->scope_bidang = $user->scope_bidang;
        $this->location_id = $user->location_id;
        $this->pjp_level = $user->pjp_level;

        $this->modalOpen = true;
    }

    public function store()
    {
        $rules = [
            'name' => 'required|min:3',
            'email' => 'required|email|unique:users,email',
            'role' => 'required',
            'password' => 'required|confirmed|min:8',
        ];

        if (in_array($this->role, ['admin-bidang', 'anggota-bidang'])) {
            $rules['scope_bidang'] = 'required';
        }
        if ($this->role === 'pjp-wilayah') {
            $rules['location_id'] = 'required';
            $rules['pjp_level'] = 'required|in:desa,kelompok';
        }

        $this->validate($rules);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'scope_bidang' => in_array($this->role, ['admin-bidang', 'anggota-bidang']) ? $this->scope_bidang : null,
            'location_id' => ($this->role === 'pjp-wilayah') ? $this->location_id : null,
            'pjp_level' => ($this->role === 'pjp-wilayah') ? $this->pjp_level : null,
        ]);

        $user->assignRole($this->role);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: "User <b>{$this->name}</b> berhasil ditambahkan.");

        // $this->loadData(); <-- HAPUS (Livewire otomatis re-render)
        $this->modalOpen = false;
    }

    public function update()
    {
        $rules = [
            'name' => 'required|min:3',
            'email' => ['required', 'email', Rule::unique('users')->ignore($this->userId)],
            'role' => 'required',
            'password' => 'nullable|confirmed|min:8',
        ];

        if (in_array($this->role, ['admin-bidang', 'anggota-bidang'])) {
            $rules['scope_bidang'] = 'required';
        }
        if ($this->role === 'pjp-wilayah') {
            $rules['location_id'] = 'required';
            $rules['pjp_level'] = 'required|in:desa,kelompok';
        }

        $this->validate($rules);

        $user = User::find($this->userId);

        $dataToUpdate = [
            'name' => $this->name,
            'email' => $this->email,
            'scope_bidang' => in_array($this->role, ['admin-bidang', 'anggota-bidang']) ? $this->scope_bidang : null,
            'location_id' => ($this->role === 'pjp-wilayah') ? $this->location_id : null,
            'pjp_level' => ($this->role === 'pjp-wilayah') ? $this->pjp_level : null,
        ];

        if (! empty($this->password)) {
            $dataToUpdate['password'] = Hash::make($this->password);
        }

        $user->update($dataToUpdate);
        $user->syncRoles($this->role);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: "Data user <b>{$this->name}</b> diperbarui.");

        // $this->loadData(); <-- HAPUS
        $this->modalOpen = false;
    }

    public function cancel()
    {
        $this->modalOpen = false;
    }

    public function delete($id)
    {
        if ($id === auth()->id()) {
            $this->dispatch('notify', type: 'error', title: 'Ditolak', message: 'Anda tidak bisa menghapus akun sendiri!');

            return;
        }

        $user = User::find($id);
        if ($user) {
            $userName = $user->name;
            $user->delete();
            $this->dispatch('notify', type: 'success', title: 'Terhapus', message: "User <b>{$userName}</b> berhasil dihapus.");
            // $this->loadData(); <-- HAPUS
        }
    }

    public function resetPassword($id)
    {
        $user = User::find($id);
        if (! $user) {
            return;
        }

        $newPassword = strtolower(Str::random(8));
        $user->update(['password' => Hash::make($newPassword)]);

        $this->dispatch(
            'notify',
            type: 'success',
            title: 'Reset Berhasil',
            message: "Password baru untuk <b>{$user->name}</b>:<br><span class='font-mono bg-zinc-100 px-2 py-1 rounded text-lg select-all'>{$newPassword}</span>",
            timeout: 15000
        );
    }

    public function render()
    {
        // 1. Definisikan Urutan Custom
        $urutanBidang = [
            'Pengurus Harian', 'Kurikulum', 'Tenaga Pendidik', 'Penggalang Dana', 'Sarana Prasarana',
            'KMM', 'Olahraga dan Seni', 'Kemandirian', 'Keputrian',
            'Bimbingan Konseling', 'Tahfidz',
        ];

        $urutanDesa = ['Pondok Pesantren', 'Bandar', 'Karangsono', 'Mrican', 'Bagol', 'Pojok'];

        $urutanKelompok = [
            'Pondok Pesantren Nurul Hakim Al-Fatah',
            "Pondok Pesantren Ummul Qur'an", // <--- Penyebab error (ada tanda petik)
            'Brojoguno', 'Bandar Anyar', 'Bandar Lor', 'Wakhid Hasyim', 'Ploso', 'Maesan',
            'Muning', 'Pulosari', 'Campurejo Barat', 'Campurejo Timur', 'Bujel',
            'Mrican', 'Templek', 'Banyakan',
            'Bagol 1', 'Bagol 2', 'Combre',
            'Pojok Timur', 'Pojok Barat', 'Pojok Utara', 'Pojok Raya',
            'Bedrek', 'Pilangbango', 'Sarasehan', 'Gambyok', 'Sagi',
        ];

        // 2. HELPER FUNCTION: ESCAPE SINGLE QUOTE
        // Fungsi ini akan mengubah ' menjadi '' agar aman dibaca SQL
        $sanitize = function ($items) {
            return array_map(function ($item) {
                return str_replace("'", "''", $item);
            }, $items);
        };

        // Terapkan sanitize sebelum implode
        $sqlBidang = "'".implode("','", $sanitize($urutanBidang))."'";
        $sqlDesa = "'".implode("','", $sanitize($urutanDesa))."'";
        $sqlKelompok = "'".implode("','", $sanitize($urutanKelompok))."'";

        // 3. Mulai Query
        $query = User::query()->with('roles', 'location');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            });
        }

        $query->leftJoin('model_has_roles', function ($join) {
            $join->on('users.id', '=', 'model_has_roles.model_id')
                ->where('model_has_roles.model_type', '=', User::class);
        })
            ->leftJoin('roles', 'model_has_roles.role_id', '=', 'roles.id')
            ->leftJoin('locations', 'users.location_id', '=', 'locations.id')
            ->select('users.*');

        // 4. SORTING (Syntax FIELD Aman)
        $query->orderByRaw("FIELD(roles.name, 'super-admin', 'pembina', 'admin-bidang', 'anggota-bidang', 'pjp-wilayah')");

        // Gunakan variabel yang sudah di-sanitize di atas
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
