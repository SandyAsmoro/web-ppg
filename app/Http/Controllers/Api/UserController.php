<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Menampilkan daftar user (Menggantikan query render & pencarian di Livewire)
     */
    public function index(Request $request)
    {
        // Sama seperti di UserManagement.php, kita gunakan eager loading
        $query = User::query()->with(['roles', 'location']);

        // Implementasi pencarian dari parameter API (misal: /api/users?search=sandy)
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Paginate hasilnya (misalnya 10 data per halaman)
        $users = $query->paginate(10);

        // Kembalikan response menggunakan UserResource
        return UserResource::collection($users);
    }

    /**
     * Menyimpan user baru (Menggantikan metode create/save di Livewire)
     */
    public function store(Request $request)
    {
        // 1. Validasi Input
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed',
            'scope_bidang' => 'nullable|string',
            'location_id' => 'nullable|exists:locations,id',
            'pjp_level' => 'nullable|string',
        ]);

        // 2. Hash Password
        $validated['password'] = bcrypt($validated['password']);

        // 3. Simpan ke Database
        $user = User::create($validated);

        // 4. Kembalikan Response Sukses
        return response()->json([
            'message' => 'User berhasil ditambahkan',
            'data' => new UserResource($user)
        ], 201);
    }

    /**
     * Menampilkan detail satu user spesifik
     */
    public function show(User $user)
    {
        $user->load(['roles', 'location']);
        return new UserResource($user);
    }

    /**
     * Memperbarui data user yang sudah ada (Edit)
     */
    public function update(Request $request, User $user)
    {
        // 1. Validasi Input (perhatikan bahwa semuanya opsional/'sometimes' saat update)
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            // Pengecekan email unique diabaikan untuk ID user ini sendiri
            'email' => 'sometimes|required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|min:8|confirmed',
            'scope_bidang' => 'nullable|string',
            'location_id' => 'nullable|exists:locations,id',
            'pjp_level' => 'nullable|string',
        ]);

        // 2. Jika user mengisi password baru, kita hash. Jika tidak, hapus dari data yang akan diupdate.
        if ($request->filled('password')) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            unset($validated['password']);
        }

        // 3. Update data ke database
        $user->update($validated);

        // 4. Kembalikan Response
        return response()->json([
            'message' => 'User berhasil diperbarui',
            'data' => new UserResource($user)
        ], 200);
    }

    /**
     * Menghapus user dari database
     */
    public function destroy(User $user)
    {
        $user->delete();

        return response()->json([
            'message' => 'User berhasil dihapus'
        ], 200);
    }
    // Nanti kita bisa tambahkan fungsi update() dan destroy() dengan pola serupa!
}
