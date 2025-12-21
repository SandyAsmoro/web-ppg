<?php

namespace App\Livewire\Users;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash; // Gunakan Facade Hash
use Illuminate\Validation\Rule;

#[Layout('components.layouts.app')]
#[Title('User Management')]
class UserManagement extends Component
{
    public $name, $email, $role;

    // 1. Tambahkan Properti Password
    public $password;
    public $password_confirmation;

    public $users, $roles;
    public $userId;
    public $isEdit = false;

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $this->users = User::with('roles')->latest()->get();
        $this->roles = Role::all();
    }

    // Fungsi Reset Form
    public function resetForm()
    {
        $this->reset(['name', 'email', 'role', 'password', 'password_confirmation', 'userId', 'isEdit']);
        $this->resetErrorBag();
    }

    public function store()
    {
        // 2. Validasi untuk Create (Password Wajib)
        $this->validate([
            'name' => 'required|min:3',
            'email' => 'required|email|unique:users,email',
            'role' => 'required',
            'password' => 'required|confirmed|min:8', // Wajib & Minimal 8 Karakter
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password), // Hash Password
        ]);

        $user->assignRole($this->role);

        session()->flash('success', 'User berhasil ditambahkan.');
        $this->resetForm();
        $this->loadData();
    }

    public function edit($id)
    {
        $this->resetForm(); // Bersihkan form dulu
        $this->isEdit = true;
        $this->userId = $id;

        $user = User::find($id);
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->getRoleNames()->first();

        // Password TIDAK di-load demi keamanan
    }

    public function update()
    {
        // 3. Validasi untuk Update (Password Opsional)
        $this->validate([
            'name' => 'required|min:3',
            'email' => ['required', 'email', Rule::unique('users')->ignore($this->userId)],
            'role' => 'required',
            'password' => 'nullable|confirmed|min:8', // Nullable (Boleh Kosong)
        ]);

        $user = User::find($this->userId);

        $dataToUpdate = [
            'name' => $this->name,
            'email' => $this->email,
        ];

        // 4. Cek apakah password diisi?
        if (!empty($this->password)) {
            $dataToUpdate['password'] = Hash::make($this->password);
        }

        $user->update($dataToUpdate);
        $user->syncRoles($this->role);

        session()->flash('success', 'Data user berhasil diperbarui.');
        $this->resetForm();
        $this->loadData();
    }

    public function cancel()
    {
        $this->resetForm();
    }

    public function delete($id)
    {
        if ($id === auth()->id()) {
            session()->flash('error', 'Anda tidak bisa menghapus akun sendiri!');
            return;
        }

        User::find($id)->delete();
        session()->flash('success', 'User berhasil dihapus.');
        $this->loadData();
    }

    public function render()
    {
        return view('livewire.users.user-management');
    }
}
