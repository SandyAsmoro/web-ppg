<?php

namespace App\Livewire\Users;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

#[Layout('components.layouts.app')]
#[Title('User Management')]
class UserManagement extends Component
{
    public $modalOpen = false;

    // Form Properties
    public $name, $email, $role;
    public $password;
    public $password_confirmation;

    // Data & State
    public $users; // Hapus $roles dari sini, kita load di render/computed agar ringan
    public $userId;
    public $isEdit = false;

    // Lifecycle Hook: Saat modalOpen berubah (dibuka/ditutup)
    public function updatedModalOpen($value)
    {
        // Jika modal ditutup (false), reset form otomatis
        if (!$value) {
            $this->resetForm();
        }
    }

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $this->users = User::with('roles')->latest()->get();
    }

    public function resetForm()
    {
        $this->reset(['name', 'email', 'role', 'password', 'password_confirmation', 'userId', 'isEdit']);
        $this->resetErrorBag(); // Hapus pesan error validasi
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

        // Guard clause jika user tidak ditemukan
        if (!$user) {
            $this->dispatch('notify', type: 'error', message: 'User tidak ditemukan.');
            return;
        }

        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->getRoleNames()->first();

        $this->modalOpen = true;
    }

    public function store()
    {
        $this->validate([
            'name' => 'required|min:3',
            'email' => 'required|email|unique:users,email',
            'role' => 'required',
            'password' => 'required|confirmed|min:8',
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
        ]);

        $user->assignRole($this->role);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'User berhasil ditambahkan.');

        // Tidak perlu panggil resetForm() manual disini, karena akan dipanggil otomatis
        // oleh updatedModalOpen saat $modalOpen jadi false
        $this->loadData();
        $this->modalOpen = false;
    }

    public function update()
    {
        $this->validate([
            'name' => 'required|min:3',
            'email' => ['required', 'email', Rule::unique('users')->ignore($this->userId)],
            'role' => 'required',
            'password' => 'nullable|confirmed|min:8',
        ]);

        $user = User::find($this->userId);

        $dataToUpdate = [
            'name' => $this->name,
            'email' => $this->email,
        ];

        if (!empty($this->password)) {
            $dataToUpdate['password'] = Hash::make($this->password);
        }

        $user->update($dataToUpdate);
        $user->syncRoles($this->role);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Data user diperbarui.');

        $this->loadData();
        $this->modalOpen = false;
    }

    public function cancel()
    {
        $this->modalOpen = false;
        // resetForm akan dipanggil otomatis oleh updatedModalOpen
    }

    // ... (Fungsi delete dan resetPassword biarkan sama) ...
    public function delete($id)
    {
        if ($id === auth()->id()) {
            $this->dispatch('notify', type: 'error', title: 'Gagal', message: 'Anda tidak bisa menghapus akun sendiri!');
            return;
        }

        User::find($id)->delete();
        $this->dispatch('notify', type: 'success', title: 'Terhapus', message: 'User berhasil dihapus.');
        $this->loadData();
    }

    public function resetPassword($id)
    {
        $user = User::find($id);
        $newPassword = strtolower(\Illuminate\Support\Str::random(6));

        $user->update(['password' => Hash::make($newPassword)]);

        $this->dispatch(
            'notify',
            type: 'success',
            title: 'Reset Berhasil',
            message: "Password baru untuk <b>{$user->name}</b>:<br><strong class='text-lg select-all'>{$newPassword}</strong>",
            timeout: 10000
        );
    }

    public function render()
    {
        // Load Roles di sini agar selalu fresh
        return view('livewire.users.user-management', [
            'roles' => Role::all()
        ]);
    }
}
