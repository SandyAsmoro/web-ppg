<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

// Models
use App\Models\Document;

// Livewire Components (Non-Volt)
use App\Livewire\AdminBidang\UserFormIndex as AdminBidangUserFormIndex;
use App\Livewire\AdminBidang\UserFormFill as AdminBidangUserFormFill;

/*
|--------------------------------------------------------------------------
| 1. PUBLIC ROUTES (LANDING PAGE)
|--------------------------------------------------------------------------
| Route yang dapat diakses oleh siapa saja (Guest).
*/

Volt::route('/', 'view.home')->name('home');
Volt::route('/tentang', 'view.about')->name('about');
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


/*
|--------------------------------------------------------------------------
| 2. AUTHENTICATED COMMON ROUTES
|--------------------------------------------------------------------------
| Route untuk user yang sudah login (Semua Role).
*/

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard Utama
    Route::view('dashboard', 'dashboard')->name('dashboard');

    // User Settings & Profile
    Route::prefix('settings')->group(function () {
        Route::redirect('/', 'settings/profile');
        Volt::route('profile', 'settings.profile')->name('profile.edit');
        Volt::route('password', 'settings.password')->name('user-password.edit');
        Volt::route('appearance', 'settings.appearance')->name('appearance.edit');

        // Two Factor Auth
        Volt::route('two-factor', 'settings.two-factor')
            ->middleware(when(
                Features::canManageTwoFactorAuthentication() && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                []
            ))
            ->name('two-factor.show');
    });
});


/*
|--------------------------------------------------------------------------
| 3. ROLE: SUPER ADMIN
|--------------------------------------------------------------------------
| Route khusus untuk Super Admin (Manajemen Pusat).
*/

Route::middleware(['auth', 'role:super-admin'])->prefix('admin')->group(function () {

    // --- User & Role Management ---
    Volt::route('users', 'users.user-management')->name('users.index');
    Volt::route('roles', 'roles.role-management')->name('roles.index');
    Volt::route('permissions', 'roles.permission-management')->name('permissions.index');

    // --- Content Management ---
    Volt::route('agenda', 'content.agenda-management')->name('agendas.index');
    Volt::route('artikel', 'content.article-management')->name('article-management.index');
    Volt::route('galeri', 'content.gallery-management')->name('gallery-management.index');
    Volt::route('files', 'content.file-management')->name('file-management.index');
    Volt::route('video-kegiatan', 'content.activity-management')->name('activity-management.index');
    Volt::route('video-tutorial', 'content.video-management')->name('video-management.index');

    // --- Profile & Organization Management ---
    Volt::route('struktur', 'profile.structure-management')->name('structure-management.index');
    Volt::route('tugas', 'profile.duty-management')->name('duty-management.index');
    Volt::route('program', 'profile.program-management')->name('program-management.index');
    Volt::route('lokasi', 'profile.location-management')->name('location-management.index');

    // --- Generus Management ---
    Volt::route('generus', 'profile.generus-management')->name('generus-management.index');

    // --- Muslimun Form Management ---
    Volt::route('muslimun/manage', 'super-admin.muslimun.form-management')->name('muslimun-form.index');
    Volt::route('muslimun/data', 'super-admin.muslimun.muslimun-data')->name('muslimun-data.index');
});


/*
|--------------------------------------------------------------------------
| 4. ROLE: ADMIN BIDANG
|--------------------------------------------------------------------------
| Route khusus Admin Bidang (Internal Read-Only & Form Filling).
*/

Route::middleware(['auth', 'role:admin-bidang'])->group(function () {

    // --- Internal Information (Read Only) ---
    Route::prefix('internal')->group(function () {
        Volt::route('/struktur', 'admin_bidang.structure')->name('internal.structure');
        Volt::route('/tugas', 'admin_bidang.duties')->name('internal.duties');
        Volt::route('/program', 'admin_bidang.program')->name('internal.program');
        Volt::route('/lokasi', 'admin_bidang.location')->name('internal.location');
    });

    // --- Muslimun Form Filling ---
    Route::prefix('muslimun')->group(function () {
        // Daftar Form Saya
        Route::get('/forms', AdminBidangUserFormIndex::class)
            ->name('muslimun-user.index');

        // Isi Form
        Route::get('/forms/{id}/fill', AdminBidangUserFormFill::class)
            ->name('muslimun-fill.show');
    });
});


/*
|--------------------------------------------------------------------------
| 5. UTILITY ROUTES
|--------------------------------------------------------------------------
| Route fungsional khusus.
*/

// Custom File Download Logic (Security & Renaming)
Route::get('/download-file/{id}', function ($id) {
    $document = Document::findOrFail($id);

    // Security Check
    if ($document->status !== 'published' && !auth()->check()) {
        abort(404);
    }

    // Generate safe filename: "Judul-Dokumen.pdf"
    $filename = Str::slug($document->title) . '.' . $document->file_type;

    return Storage::disk('public')->download($document->file_path, $filename);
})->name('download.file'); // Beri nama route agar bisa dipanggil via route()
