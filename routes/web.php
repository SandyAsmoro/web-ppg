<?php

use App\Http\Controllers\BiodataPreviewController;
use App\Http\Controllers\CoverSettingController;
use App\Http\Controllers\FullRaportController;
use App\Http\Controllers\RaportPreviewController;
use App\Http\Middleware\BlockGuestUser;
use App\Livewire\AdminBidang\FundManagement;
use App\Livewire\AdminBidang\MuslimunData as AdminBidangMuslimunData;
use App\Livewire\AdminBidang\TransactionManagement;
use App\Livewire\AdminBidang\UserFormFill as AdminBidangUserFormFill;
use App\Livewire\AdminBidang\UserFormIndex as AdminBidangUserFormIndex;
use App\Livewire\Content\AgendaManagement;
use App\Livewire\Content\GalleryManagement;
use App\Livewire\Pembina\MuslimunData as PembinaMuslimunData;
use App\Livewire\Roles\PermissionManagement;
use App\Livewire\Roles\RoleManagement;
use App\Livewire\Users\UserManagement;
use App\Models\Document;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| 1. ROOT — Redirect ke Login
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| 2. PUBLIC (auth only) — Halaman informasi publik & landing
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Volt::route('/home', 'view.home')->name('home');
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
| 3. AUTHENTICATED — Route bersama semua role (kecuali guest)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', BlockGuestUser::class])->group(function () {

    Route::view('dashboard', 'dashboard')->name('dashboard');
    Volt::route('panduan', 'guide.index')->name('guide.index');

    Route::prefix('settings')->group(function () {
        Route::redirect('/', 'settings/profile');
        Volt::route('profile', 'settings.profile')->name('profile.edit');
        Volt::route('password', 'settings.password')->name('user-password.edit');
        Volt::route('appearance', 'settings.appearance')->name('appearance.edit');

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
| 4. ROLE: SUPER ADMIN
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:super-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // --- User, Role & Permission ---
        Route::get('users', UserManagement::class)->name('users.index');
        Route::get('roles', RoleManagement::class)->name('roles.index');
        Route::get('permissions', PermissionManagement::class)->name('permissions.index');

        // --- Content Management ---
        Route::get('agendas', AgendaManagement::class)->name('agendas.index');
        Volt::route('artikel', 'super-admin.content.article-management')->name('article-management.index');
        Route::get('gallery', GalleryManagement::class)->name('gallery-management.index');
        Volt::route('files', 'super-admin.content.file-management')->name('file-management.index');
        Volt::route('video-kegiatan', 'super-admin.content.activity-management')->name('activity-management.index');
        Volt::route('video-tutorial', 'super-admin.content.video-management')->name('video-management.index');

        // --- Profile & Organisasi ---
        Volt::route('struktur', 'super-admin.profile.structure-management')->name('structure-management.index');
        Volt::route('tugas', 'super-admin.profile.duty-management')->name('duty-management.index');
        Volt::route('program', 'super-admin.profile.program-management')->name('program-management.index');
        Volt::route('lokasi', 'super-admin.profile.location-management')->name('location-management.index');

        // --- Data Generus & Database ---
        Volt::route('generus', 'super-admin.generus.generus-management')->name('generus-management.index');
        Volt::route('pjp', 'super-admin.generus.pjp-management')->name('pjp-management.index');
        Volt::route('guru', 'admin-bidang.generus.teacher-management')->name('teacher-management.index');
        Volt::route('aghnia', 'admin-bidang.generus.aghnia-management')->name('aghnia-management.index');
        Volt::route('pengusaha', 'admin-bidang.generus.pengusaha-management')->name('pengusaha-management.index');
        Volt::route('kmm', 'admin-bidang.generus.youth-structure-management')->name('kmm-management.index');

        // --- Pengelolaan Dana ---
        Route::get('dana', FundManagement::class)->name('dana.index');
        Route::get('transaksi', TransactionManagement::class)->name('transaksi.index');

        // --- Muslimun ---
        Volt::route('muslimun/manage', 'super-admin.muslimun.form-management')->name('muslimun-form.index');
        Volt::route('muslimun/data', 'super-admin.muslimun.muslimun-data')->name('muslimun-data.index');

        // --- E-Raport ---
        Route::prefix('e-raport')->name('e-raport.')->group(function () {
            Volt::route('template', 'super-admin.e-raport.template-management')->name('index');
            Volt::route('academic-years', 'super-admin.e-raport.academic-years')->name('academic-years');
            Volt::route('publish', 'admin-bidang.e-raport.template-publish')->name('publish');
            Volt::route('status', 'admin-bidang.e-raport.entry-status')->name('entry.status');
            Volt::route('detail/{entryId}', 'pjp-wilayah.e-raport.detail')->name('entry.detail');
            Route::get('preview/{entryId}', [RaportPreviewController::class, 'show'])->name('entry.preview');
            Route::get('preview/{entryId}/pdf', [RaportPreviewController::class, 'downloadPdf'])->name('entry.preview.pdf');
            Volt::route('kepala-tpa', 'super-admin.e-raport.tpa-management')->name('tpa.index');

            // Biodata Generus — alur baru: index → detail → preview
            Volt::route('biodata', 'super-admin.e-raport.biodata')->name('biodata.index');
            Route::get('/biodata/{generusId}/detail', [BiodataPreviewController::class, 'detail'])->name('biodata.detail');
            Route::patch('/biodata/{generusId}/detail', [BiodataPreviewController::class, 'detailUpdate'])->name('biodata.detail.update');
            Route::get('/biodata/{generusId}/preview', [BiodataPreviewController::class, 'show'])->name('biodata.preview');
            Route::patch('/biodata/{generusId}/preview', [BiodataPreviewController::class, 'update'])->name('biodata.preview.update');
            Route::get('/biodata/{generusId}/preview/pdf', [BiodataPreviewController::class, 'downloadPdf'])->name('biodata.preview.pdf');

            // Cover Raport
            Volt::route('cover', 'pjp-wilayah.e-raport.cover-list')->name('cover.index');
            Route::get('cover/setup', [CoverSettingController::class, 'setup'])->name('cover.setup');
            Route::post('cover/save', [CoverSettingController::class, 'save'])->name('cover.save');
            Route::get('cover/{generusId}/pdf', [CoverSettingController::class, 'downloadPdf'])->name('cover.pdf');

            // Full Raport
            Volt::route('full-raport', 'pjp-wilayah.e-raport.full-raport-list')->name('full.index');
            Route::get('full-raport/{generusId}/pdf', [FullRaportController::class, 'downloadPdf'])->name('full.pdf');
        });
    });

/*
|--------------------------------------------------------------------------
| 5. ROLE: PEMBINA
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:pembina'])
    ->prefix('pembina')
    ->name('pembina.')
    ->group(function () {

        Route::prefix('internal')->name('internal.')->group(function () {
            Volt::route('struktur', 'pembina.profile.structure')->name('structure');
            Volt::route('tugas', 'pembina.profile.duties')->name('duties');
            Volt::route('program', 'pembina.profile.program')->name('program');
            Volt::route('lokasi', 'pembina.profile.location')->name('location');
        });

        Volt::route('generus', 'pembina.generus.view-generus-management')->name('generus.index');
        Volt::route('pjp', 'super-admin.generus.pjp-management')->name('pjp.index');
        Volt::route('guru', 'admin-bidang.generus.teacher-management')->name('teacher.index');
        Volt::route('aghnia', 'admin-bidang.generus.aghnia-management')->name('aghnia.index');
        Volt::route('pengusaha', 'admin-bidang.generus.pengusaha-management')->name('pengusaha.index');
        Volt::route('files', 'pembina.content.view-file-management')->name('file.index');
        Route::get('muslimun', PembinaMuslimunData::class)->name('muslimun.index');
        Volt::route('e-raport/kepala-tpa', 'super-admin.e-raport.tpa-management')->name('e-raport.tpa.index');
    });

/*
|--------------------------------------------------------------------------
| 6. ROLE: ADMIN BIDANG
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:admin-bidang'])
    ->prefix('bidang')
    ->name('bidang.')
    ->group(function () {

        Route::prefix('internal')->name('internal.')->group(function () {
            Volt::route('struktur', 'admin-bidang.profile.structure')->name('structure');
            Volt::route('tugas', 'admin-bidang.profile.duties')->name('duties');
            Volt::route('program', 'admin-bidang.profile.program')->name('program');
            Volt::route('lokasi', 'admin-bidang.profile.location')->name('location');
        });

        Volt::route('files', 'admin-bidang.content.file-management')->name('file.index');
        Volt::route('generus', 'admin-bidang.generus.view-generus-management')->name('generus.index');
        Volt::route('pjp', 'super-admin.generus.pjp-management')->name('pjp.index');
        Volt::route('guru', 'admin-bidang.generus.teacher-management')->name('teacher.index');
        Volt::route('aghnia', 'admin-bidang.generus.aghnia-management')->name('aghnia.index');
        Volt::route('pengusaha', 'admin-bidang.generus.pengusaha-management')->name('pengusaha.index');
        Volt::route('kmm', 'admin-bidang.generus.youth-structure-management')->name('kmm.index');
        Route::get('dana', FundManagement::class)->name('dana.index');
        Route::get('transaksi', TransactionManagement::class)->name('transaksi.index');

        Route::prefix('muslimun')->name('muslimun.')->group(function () {
            Route::get('forms', AdminBidangUserFormIndex::class)->name('forms.index');
            Route::get('forms/{id}/fill', AdminBidangUserFormFill::class)->name('forms.fill');
            Route::get('data', AdminBidangMuslimunData::class)->name('data');
        });

        // --- E-Raport (Admin Bidang Kurikulum) ---
        Route::prefix('e-raport')->name('e-raport.')->group(function () {
            Volt::route('template', 'super-admin.e-raport.template-management')->name('index');
            Volt::route('academic-years', 'super-admin.e-raport.academic-years')->name('academic-years');
            Volt::route('publish', 'admin-bidang.e-raport.template-publish')->name('publish');
            Volt::route('status', 'admin-bidang.e-raport.entry-status')->name('entry.status');
            Volt::route('detail/{entryId}', 'pjp-wilayah.e-raport.detail')->name('entry.detail');
            Route::get('preview/{entryId}', [RaportPreviewController::class, 'show'])->name('entry.preview');
            Route::get('preview/{entryId}/pdf', [RaportPreviewController::class, 'downloadPdf'])->name('entry.preview.pdf');
            Volt::route('kepala-tpa', 'super-admin.e-raport.tpa-management')->name('tpa.index');

            // Biodata Generus — alur baru: index → detail → preview
            Volt::route('biodata', 'super-admin.e-raport.biodata')->name('biodata.index');
            Route::get('/biodata/{generusId}/detail', [BiodataPreviewController::class, 'detail'])->name('biodata.detail');
            Route::patch('/biodata/{generusId}/detail', [BiodataPreviewController::class, 'detailUpdate'])->name('biodata.detail.update');
            Route::get('/biodata/{generusId}/preview', [BiodataPreviewController::class, 'show'])->name('biodata.preview');
            Route::patch('/biodata/{generusId}/preview', [BiodataPreviewController::class, 'update'])->name('biodata.preview.update');
            Route::get('/biodata/{generusId}/preview/pdf', [BiodataPreviewController::class, 'downloadPdf'])->name('biodata.preview.pdf');

            // Cover Raport
            Volt::route('cover', 'pjp-wilayah.e-raport.cover-list')->name('cover.index');
            Route::get('cover/setup', [CoverSettingController::class, 'setup'])->name('cover.setup');
            Route::post('cover/save', [CoverSettingController::class, 'save'])->name('cover.save');
            Route::get('cover/{generusId}/pdf', [CoverSettingController::class, 'downloadPdf'])->name('cover.pdf');

            // Full Raport
            Volt::route('full-raport', 'pjp-wilayah.e-raport.full-raport-list')->name('full.index');
            Route::get('full-raport/{generusId}/pdf', [FullRaportController::class, 'downloadPdf'])->name('full.pdf');
        });
    });

/*
|--------------------------------------------------------------------------
| 7. ROLE: PJP WILAYAH
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:pjp-wilayah'])
    ->prefix('pjp-wilayah')
    ->name('pjp-wilayah.')
    ->group(function () {
        Volt::route('generus', 'pjp-wilayah.generus.generus-management')->name('generus.index');
        Volt::route('data-pjp', 'super-admin.generus.pjp-management')->name('pjp.index');
        Volt::route('guru', 'admin-bidang.generus.teacher-management')->name('teacher.index');
        Volt::route('aghnia', 'admin-bidang.generus.aghnia-management')->name('aghnia.index');
        Volt::route('pengusaha', 'admin-bidang.generus.pengusaha-management')->name('pengusaha.index');

        Route::prefix('e-raport')->name('e-raport.')->group(function () {
            // --- E-Raport ---
            Volt::route('raport-list', 'pjp-wilayah.e-raport.raport-list')->name('list');
            Volt::route('entry/{generusId}', 'pjp-wilayah.e-raport.entry')->name('entry');
            Volt::route('detail/{entryId}', 'pjp-wilayah.e-raport.detail')->name('detail');
            Route::get('preview/{entryId}', [RaportPreviewController::class, 'show'])->name('preview');
            Route::get('preview/{entryId}/pdf', [RaportPreviewController::class, 'downloadPdf'])->name('preview.pdf');
            Volt::route('kepala-tpa', 'super-admin.e-raport.tpa-management')->name('tpa.index');

            // Biodata Generus — alur baru: index → detail → preview
            Volt::route('biodata', 'pjp-wilayah.e-raport.biodata')->name('biodata.index');
            Route::get('biodata/{generusId}/detail', [BiodataPreviewController::class, 'detail'])->name('biodata.detail');
            Route::patch('biodata/{generusId}/detail', [BiodataPreviewController::class, 'detailUpdate'])->name('biodata.detail.update');
            Route::get('biodata/{generusId}/preview', [BiodataPreviewController::class, 'show'])->name('biodata.preview');
            Route::patch('biodata/{generusId}/preview', [BiodataPreviewController::class, 'update'])->name('biodata.preview.update');
            Route::get('biodata/{generusId}/preview/pdf', [BiodataPreviewController::class, 'downloadPdf'])->name('biodata.preview.pdf');

            // Cover Raport
            Volt::route('cover', 'pjp-wilayah.e-raport.cover-list')->name('cover.index');
            Route::get('cover/setup', [CoverSettingController::class, 'setup'])->name('cover.setup');
            Route::post('cover/save', [CoverSettingController::class, 'save'])->name('cover.save');
            Route::get('cover/{generusId}/pdf', [CoverSettingController::class, 'downloadPdf'])->name('cover.pdf');

            // Full Raport
            Volt::route('full-raport', 'pjp-wilayah.e-raport.full-raport-list')->name('full.index');
            Route::get('full-raport/{generusId}/pdf', [FullRaportController::class, 'downloadPdf'])->name('full.pdf');
        });
    });

/*
|--------------------------------------------------------------------------
| 8. UTILITY — Download file dengan validasi akses
|--------------------------------------------------------------------------
*/

Route::get('/download-file/{id}', function ($id) {
    $document = Document::findOrFail($id);

    if ($document->status !== 'published' && ! auth()->check()) {
        abort(404);
    }

    $filename = Str::slug($document->title).'.'.$document->file_type;

    return Storage::disk('public')->download($document->file_path, $filename);
})->name('download.file');
