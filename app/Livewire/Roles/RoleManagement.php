<?php

namespace App\Livewire\Roles;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Validation\Rule;

#[Layout('components.layouts.app')]
#[Title('Role Management')]
class RoleManagement extends Component
{
    public $modalOpen = false;
    public $isEdit = false;

    // Form Properties
    public $roleId;
    public $name;
    public $selectedPermissions = []; // Array untuk menampung ID permission yang dicentang

    // Data List
    public $roles;
    public $allPermissions;

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        // Load semua role (kecuali super-admin jika ingin diproteksi, tapi ditampilkan saja biar transparan)
        $this->roles = Role::with('permissions')->orderBy('name')->get();

        // Load semua permission yang tersedia di database
        $this->allPermissions = Permission::all();
    }

    public function resetForm()
    {
        $this->reset(['name', 'roleId', 'isEdit', 'selectedPermissions']);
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
        $this->roleId = $id;

        $role = Role::findOrFail($id);
        $this->name = $role->name;

        // Ambil permission yang sudah dimiliki role tersebut (pluck ID-nya saja)
        // Kita ubah ke array string agar cocok dengan wire:model checkbox
        $this->selectedPermissions = $role->permissions->pluck('name')->toArray();

        $this->modalOpen = true;
    }

    public function store()
    {
        $this->validate([
            'name' => 'required|min:3|unique:roles,name',
            'selectedPermissions' => 'array'
        ]);

        // 1. Buat Role
        $role = Role::create(['name' => $this->name, 'guard_name' => 'web']);

        // 2. Assign Permission yang dicentang ke Role ini
        // Spatie otomatis membaca nama permission dari array
        $role->syncPermissions($this->selectedPermissions);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Role baru berhasil dibuat.');

        $this->loadData();
        $this->modalOpen = false;
    }

    public function update()
    {
        $this->validate([
            'name' => ['required', 'min:3', Rule::unique('roles', 'name')->ignore($this->roleId)],
            'selectedPermissions' => 'array'
        ]);

        $role = Role::findOrFail($this->roleId);

        // Proteksi: Jangan biarkan nama Super Admin diubah sembarangan
        if ($role->name === 'super-admin' && $this->name !== 'super-admin') {
             $this->dispatch('notify', type: 'error', title: 'Gagal', message: 'Nama Role Super Admin tidak boleh diubah.');
             return;
        }

        // 1. Update Nama
        $role->update(['name' => $this->name]);

        // 2. Sync Permission (Hapus yang lama, masukkan yang baru sesuai centangan)
        $role->syncPermissions($this->selectedPermissions);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Role berhasil diperbarui.');

        $this->loadData();
        $this->modalOpen = false;
    }

    public function delete($id)
    {
        $role = Role::findOrFail($id);

        // Proteksi: Jangan hapus Super Admin
        if ($role->name === 'super-admin') {
            $this->dispatch('notify', type: 'error', title: 'Dilarang', message: 'Role Super Admin tidak boleh dihapus!');
            return;
        }

        // Proteksi: Jangan hapus jika masih ada user yang memakainya
        if ($role->users()->count() > 0) {
            $this->dispatch('notify', type: 'error', title: 'Gagal', message: 'Role ini masih dipakai oleh user. Ganti role user tersebut terlebih dahulu.');
            return;
        }

        $role->delete();

        $this->dispatch('notify', type: 'success', title: 'Terhapus', message: 'Role berhasil dihapus.');
        $this->loadData();
    }

    public function cancel()
    {
        $this->modalOpen = false;
    }

    public function render()
    {
        return view('livewire.super_admin.users.role-management');
    }
}
