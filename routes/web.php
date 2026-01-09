<?php

use App\Livewire\Content\AgendaManagement;
use App\Livewire\Content\GalleryManagement;
use App\Livewire\Roles\PermissionManagement;
use App\Livewire\Roles\RoleManagement;
use App\Livewire\Users\UserManagement;
use App\Livewire\SuperAdmin\Muslimun\MuslimunData;
use App\Livewire\AnggotaBidang\UserFormIndex;
use App\Livewire\AnggotaBidang\UserFormFill;
// use App\Livewire\AnggotaBidang\UserFormFill;
use App\Models\Document;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

// Route::get('/', function () {
//     return view('welcome');
// })->name('home');

// Route Landing Page
Volt::route('/', 'view.home')->name('home');

// Volt::route('/tentang', 'view.about')->name('about');

Volt::route('/lokasi', 'view.location')->name('location');

Volt::route('/struktur', 'view.structure')->name('structure');

Volt::route('/tugas', 'view.duties')->name('duties');

Volt::route('/program', 'view.program')->name('program');

Volt::route('/galeri', 'view.gallery')->name('gallery');

Volt::route('/activity', 'view.activity')->name('activity');

Volt::route('/video', 'view.video')->name('video');

Volt::route('/kelas', 'view.classes')->name('classes');

Volt::route('/download', 'view.download')->name('download');

Volt::route('/berita', 'view.index')->name('news.index');

Volt::route('/berita/{slug}', 'view.show')->name('news.show');

// Route Super Admin
Route::middleware(['role:super-admin'])->group(function () {
    Route::get('/users', UserManagement::class)->name('users.index');

    Route::get('/roles', RoleManagement::class)->name('roles.index');

    Route::get('/permissions', PermissionManagement::class)->name('permissions.index');

    Route::get('/agendas', AgendaManagement::class)->name('agendas.index');

    Route::get('/gallery-management', GalleryManagement::class)->name('gallery-management.index');

    // Route::get('/structure-management', 'profile.structure-management')->name('structure-management.index');

    Volt::route('/structure-management', 'super_admin.profile.structure-management')->name('structure-management.index');

    Volt::route('/duty-management', 'super_admin.profile.duty-management')->name('duty-management.index');

    Volt::route('/program-management', 'super_admin.profile.program-management')->name('program-management.index');

    Volt::route('/location-management', 'super_admin.profile.location-management')->name('location-management.index');

    Volt::route('/activity-management', 'super_admin.content.activity-management')->name('activity-management.index');

    Volt::route('/video-management', 'super_admin.content.video-management')->name('video-management.index');

    Volt::route('/article-management', 'super_admin.content.article-management')->name('article-management.index');

    Volt::route('/file-management', 'super_admin.content.file-management')->name('file-management.index');

    Volt::route('/generus-management', 'super_admin.generus.generus-management')->name('generus-management.index');

    Volt::route('/muslimun-form-management', 'super_admin.muslimun.form-management')
        ->name('muslimun-form.index');

    Route::get('/muslimun-data', MuslimunData::class)
    ->name('muslimun-data.index');
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');

    Volt::route('settings/two-factor', 'settings.two-factor')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');

    // ROUTE ADMIN BIDANG
    // Mengarah ke file: resources/views/livewire/profile/duties.blade.php
    Volt::route('/internal/tugas', 'admin_bidang.duties')->name('internal.duties');

    Volt::route('/internal/struktur', 'admin_bidang.structure')->name('internal.structure');

    Volt::route('/internal/program', 'admin_bidang.program')->name('internal.program');

    Volt::route('/internal/lokasi', 'admin_bidang.location')->name('internal.location');
});

// ROUTE KHUSUS ADMIN BIDANG
use App\Livewire\AdminBidang\UserFormIndex as AdminBidangUserFormIndex;
use App\Livewire\AdminBidang\UserFormFill as AdminBidangUserFormFill;
Route::middleware(['auth', 'role:admin-bidang'])->group(function () {
    // List Form yang ditugaskan
    Route::get('/muslimun/forms', AdminBidangUserFormIndex::class)
        ->name('muslimun-user.index');

    // Halaman Mengisi Form
    Route::get('/muslimun/forms/{id}/fill', AdminBidangUserFormFill::class)
        ->name('muslimun-fill.show');
});

// ROUTE KHUSUS DOWNLOAD (Agar nama file sesuai Title)
Route::get('/download-file/{id}', function ($id) {
    $document = Document::findOrFail($id);

    // Cek status 'published'
    if ($document->status !== 'published' && ! auth()->check()) {
        abort(404);
    }

    // Buat nama file baru: "Judul-Dokumen.pdf"
    // Str::slug() digunakan agar nama file aman dari karakter aneh
    $filename = Str::slug($document->title).'.'.$document->file_type;

    // Paksa download dengan nama baru
    return Storage::disk('public')->download($document->file_path, $filename);

})->name('download.file');
