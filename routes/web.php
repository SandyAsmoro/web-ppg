<?php

use App\Http\Middleware\BlockGuestUser;
use App\Livewire\AdminBidang\UserFormFill as AdminBidangUserFormFill;
use App\Livewire\AdminBidang\UserFormIndex as AdminBidangUserFormIndex;
use App\Livewire\AdminBidang\FundManagement;
use App\Livewire\Content\AgendaManagement;
use App\Livewire\Content\GalleryManagement;
// Models
use App\Livewire\Roles\PermissionManagement;
// Import Livewire Class Components
use App\Livewire\Roles\RoleManagement;
use App\Livewire\Users\UserManagement;
use App\Models\Document;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
// Livewire Components (Non-Volt)
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| 1. PUBLIC ROUTES (LANDING PAGE)
|--------------------------------------------------------------------------
*/

// PERUBAHAN 1: Redirect Root (/) ke Login
Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    // PERUBAHAN 2: Landing Page dipindah ke '/home'
    Volt::route('/home', 'view.home')->name('home');

    // Route halaman publik lainnya
    Volt::route('/tentang', 'view.about')->name('about');
    Volt::route('/lokasi', 'view.location')->name('location');
    Volt::route('/struktur', 'view.structure')->name('structure');
    Volt::route('/tugas', 'view.duties')->name('duties');
    Volt::route('/program', 'view.program')->name('program');
    Volt::route('/galeri', 'view.gallery')->name('gallery');
    Volt::route('/activity', 'view.activity')->name('activity');
    Volt::route('/video', 'view.video')->name('video');
    Volt::route('/kelas', 'view.classes')->name('classes');
    Volt::route('/gun', 'view.gun')->name('gun');
    Volt::route('/tahfidz', 'view.tahfidz')->name('tahfidz');
    Volt::route('/teacher', 'view.teacher')->name('teacher');
    Volt::route('/pjp', 'view.pjp')->name('pjp');
    Volt::route('/download', 'view.download')->name('download');
    Volt::route('/berita', 'view.index')->name('news.index');
    Volt::route('/berita/{slug}', 'view.show')->name('news.show');

});

/*
|--------------------------------------------------------------------------
| 2. AUTHENTICATED COMMON ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {

    /**
     * PERBAIKAN: Gunakan Class Middleware, bukan Closure.
     */
    Route::middleware(BlockGuestUser::class)->group(function () {

        // 1. Dashboard Utama
        Route::view('dashboard', 'dashboard')->name('dashboard');

        Volt::route('panduan', 'guide.index')->name('guide.index');

        // 2. User Settings & Profile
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

        Volt::route('teachers', 'admin-bidang.generus.teacher-management')->name('admin-bidang.teacher.index');

        Volt::route('aghnia-muda', 'admin-bidang.generus.aghnia-management')->name('admin-bidang.aghnia.index');

        Volt::route('kmm-structure', 'admin-bidang.generus.youth-structure-management')->name('admin-bidang.kmm.index');

        Volt::route('pjps', 'super-admin.generus.pjp-management')->name('pjp-management.index');

        Volt::route('pengelolaan-dana', 'admin-bidang.dana.fund-management')->name('admin-bidang.dana.index');
        // Route::get('/pengelolaan-dana', FundManagement::class)->name('fund.management');
    });

});

/*
|--------------------------------------------------------------------------
| 3. ROLE: SUPER ADMIN
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:super-admin'])->prefix('admin')->group(function () {

    // --- User & Role Management ---
    Route::get('users', UserManagement::class)->name('users.index');
    Route::get('roles', RoleManagement::class)->name('roles.index');
    Route::get('permissions', PermissionManagement::class)->name('permissions.index');

    // --- Content Management ---
    Route::get('/agendas', AgendaManagement::class)->name('agendas.index');
    Volt::route('artikel', 'super-admin.content.article-management')->name('article-management.index');
    Route::get('/gallery-management', GalleryManagement::class)->name('gallery-management.index');
    Volt::route('files', 'super-admin.content.file-management')->name('file-management.index');
    Volt::route('video-kegiatan', 'super-admin.content.activity-management')->name('activity-management.index');
    Volt::route('video-tutorial', 'super-admin.content.video-management')->name('video-management.index');

    // --- Profile & Organization Management ---
    Volt::route('struktur', 'super-admin.profile.structure-management')->name('structure-management.index');
    Volt::route('tugas', 'super-admin.profile.duty-management')->name('duty-management.index');
    Volt::route('program', 'super-admin.profile.program-management')->name('program-management.index');
    Volt::route('lokasi', 'super-admin.profile.location-management')->name('location-management.index');

    // --- Generus Management ---
    Volt::route('generus', 'super-admin.generus.generus-management')->name('generus-management.index');

    // --- Muslimun Form Management ---
    Volt::route('muslimun/manage', 'super-admin.muslimun.form-management')->name('muslimun-form.index');
    Volt::route('muslimun/data', 'super-admin.muslimun.muslimun-data')->name('muslimun-data.index');
});

/*
|--------------------------------------------------------------------------
| 4. ROLE: PEMBINA
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:pembina'])->prefix('pembina')->group(function () {

    // --- Internal Information (Read Only) ---
    Route::prefix('internal')->group(function () {
        Volt::route('/struktur', 'admin-bidang.profile.structure')->name('internal.structure');
        Volt::route('/tugas', 'admin-bidang.profile.duties')->name('internal.duties');
        Volt::route('/program', 'admin-bidang.profile.program')->name('internal.program');
        Volt::route('/lokasi', 'admin-bidang.profile.location')->name('internal.location');
    });

    // Generus Management (Read Only)
    Volt::route('generus', 'pembina.generus.view-generus-management')->name('pembina.generus.index');

    // File Management (Read Only)
    Volt::route('files', 'pembina.content.view-file-management')->name('pembina.file.index');

    // Data Muslimun (Form Responses)
    Route::get('/muslimun-data', \App\Livewire\Pembina\MuslimunData::class)
        ->name('pembina.muslimun.index');
});

/*
|--------------------------------------------------------------------------
| 5. ROLE: ADMIN BIDANG
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin-bidang'])->group(function () {

    // --- Internal Information (Read Only) ---
    Route::prefix('internal')->group(function () {
        Volt::route('/structure', 'admin-bidang.profile.structure')->name('internal.structure');
        Volt::route('/tugas', 'admin-bidang.profile.duties')->name('internal.duties');
        Volt::route('/program', 'admin-bidang.profile.program')->name('internal.program');
        Volt::route('/lokasi', 'admin-bidang.profile.location')->name('internal.location');
    });

    Volt::route('files', 'admin-bidang.content.file-management')->name('admin-bidang.file.index');

    Volt::route('generus', 'admin-bidang.generus.view-generus-management')->name('admin-bidang.generus.index');

    // --- Muslimun Form Filling ---
    Route::prefix('muslimun')->group(function () {
        // Daftar Form Saya
        Route::get('/forms', AdminBidangUserFormIndex::class)
            ->name('muslimun-user.index');

        // Isi Form
        Route::get('/forms/{id}/fill', AdminBidangUserFormFill::class)
            ->name('muslimun-fill.show');

        Route::get('/data', \App\Livewire\AdminBidang\MuslimunData::class)
            ->name('admin-bidang.muslimun.data');
    });
});

/*
|--------------------------------------------------------------------------
| 6. ROLE: PJP WILAYAH
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:pjp-wilayah'])->prefix('pjp')->group(function () {
    // Halaman Manajemen Generus PJP
    Volt::route('generus', 'pjp.generus.generus-management')->name('pjp.generus.index');
});

/*
|--------------------------------------------------------------------------
| 7. UTILITY ROUTES
|--------------------------------------------------------------------------
*/

// Custom File Download Logic (Security & Renaming)
Route::get('/download-file/{id}', function ($id) {
    $document = Document::findOrFail($id);

    if ($document->status !== 'published' && ! auth()->check()) {
        abort(404);
    }

    $filename = Str::slug($document->title).'.'.$document->file_type;

    return Storage::disk('public')->download($document->file_path, $filename);
})->name('download.file');
