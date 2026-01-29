<?php

namespace App\Livewire\Roles;

use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

#[Layout('components.layouts.app')]
#[Title('Permission Management')]
class PermissionManagement extends Component
{
    public $modalOpen = false;

    public $isEdit = false;

    public $deleteModalOpen = false;

    public $deleteId = null;

    public $permissionId;

    public $name;

    public $permissions;

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $this->permissions = Permission::orderBy('name')->get();
    }

    public function resetForm()
    {
        $this->reset(['name', 'permissionId', 'isEdit']);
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
        $this->permissionId = $id;

        $permission = Permission::findOrFail($id);
        $this->name = $permission->name;

        $this->modalOpen = true;
    }

    public function store()
    {
        $this->validate([
            'name' => 'required|min:3|unique:permissions,name',
        ]);

        Permission::create(['name' => $this->name, 'guard_name' => 'web']);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Permission berhasil dibuat.');

        $this->loadData();
        $this->modalOpen = false;
    }

    public function update()
    {
        $this->validate([
            'name' => ['required', 'min:3', Rule::unique('permissions', 'name')->ignore($this->permissionId)],
        ]);

        $permission = Permission::findOrFail($this->permissionId);
        $permission->update(['name' => $this->name]);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Permission berhasil diperbarui.');

        $this->loadData();
        $this->modalOpen = false;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        $permission = Permission::findOrFail($this->deleteId);

        // Proteksi: Cek apakah permission ini dipakai oleh Role
        if ($permission->roles()->count() > 0) {
            $this->dispatch('notify', type: 'error', title: 'Gagal', message: 'Permission ini sedang digunakan oleh Role tertentu. Lepaskan dulu dari Role sebelum menghapus.');
            $this->deleteModalOpen = false;

            return;
        }

        $permission->delete();

        $this->dispatch('notify', type: 'success', title: 'Terhapus', message: 'Permission berhasil dihapus.');
        $this->loadData();
        $this->deleteModalOpen = false;
    }

    public function cancel()
    {
        $this->modalOpen = false;
    }

    public function render()
    {
        return view('livewire.super-admin.users.permission-management');
    }
}
