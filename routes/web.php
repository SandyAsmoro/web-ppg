<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

use App\Livewire\Users\UserManagement;
use App\Livewire\Roles\RoleManagement;
use App\Livewire\Roles\PermissionManagement;

use App\Livewire\Content\AgendaManagement;
use App\Livewire\Content\GalleryManagement;

// Route::get('/', function () {
//     return view('welcome');
// })->name('home');

// Route Landing Page
Volt::route('/', 'home')->name('home');

Volt::route('/tentang', 'profile.about')->name('about');

Volt::route('/lokasi', 'profile.location')->name('location');

Volt::route('/struktur', 'profile.structure')->name('structure');

Volt::route('/tugas', 'profile.duties')->name('duties');

Volt::route('/program', 'profile.program')->name('program');

Volt::route('/galeri', 'media.gallery')->name('gallery');

Volt::route('/video-kegiatan', 'media.activity')->name('activity');

Volt::route('/video', 'media.video')->name('video');

Volt::route('/kelas', 'classes')->name('classes');

Volt::route('/download', 'download')->name('download');

Volt::route('/berita', 'news.index')->name('news.index');

Volt::route('/berita/{slug}', 'news.show')->name('news.show');

// Route Super Admin
Route::middleware(['role:super-admin'])->group(function () {
    Route::get('/users', UserManagement::class)->name('users.index');

    Route::get('/roles', RoleManagement::class)->name('roles.index');

    Route::get('/permissions', PermissionManagement::class)->name('permissions.index');

    Route::get('/agendas', AgendaManagement::class)->name('agendas.index');

    Route::get('/gallery-management', GalleryManagement::class)->name('gallery-management.index');

    // Route::get('/structure-management', 'profile.structure-management')->name('structure-management.index');

    Volt::route('/structure-management', 'profile.structure-management')->name('structure-management.index');

    Volt::route('/program-management', 'profile.program-management')->name('program-management.index');

    Volt::route('/activity-management', 'media.activity-management')->name('activity-management.index');

    Volt::route('/video-management', 'media.video-management')->name('video-management.index');

    Volt::route('/article-management', 'news.article-management')->name('article-management.index');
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
});
