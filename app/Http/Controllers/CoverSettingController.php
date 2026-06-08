<?php

namespace App\Http\Controllers;

use App\Models\CoverSetting;
use App\Models\Generus;
use App\Models\Location;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CoverSettingController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // SETUP / EDIT FORM
    // Menampilkan form setup pertama kali atau form update jika sudah ada.
    // ─────────────────────────────────────────────────────────────────────────

    public function setup(): View
    {
        $user     = Auth::user();
        $location = $this->resolveUserLocation($user);

        // Ambil setting yang sudah ada (null jika belum pernah setup)
        $setting = $location
            ? CoverSetting::findByLocation($location->id)
            : null;

        // Nama & alamat default yang akan ditampilkan di form sebagai hint
        $defaultNamaInstansi   = $location ? 'KELOMPOK ' . $location->name : "Taman Pendidikan Al-Qur'an";
        $defaultAlamatInstansi = $location?->address ?? '';

        return view('pjp-wilayah.e-raport.cover-setup', [
            'setting'              => $setting,
            'defaultNamaInstansi'  => $defaultNamaInstansi,
            'defaultAlamatInstansi'=> $defaultAlamatInstansi,
            'backRoute'            => $this->coverIndexRoute($user),
            'saveRoute'            => $this->coverSaveRoute($user),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SAVE (CREATE atau UPDATE)
    // ─────────────────────────────────────────────────────────────────────────

    public function save(Request $request): RedirectResponse
    {
        $user     = Auth::user();
        $location = $this->resolveUserLocation($user);

        if (! $location) {
            return redirect()->back()->with('error', 'Lokasi tidak ditemukan. Hubungi administrator.');
        }

        $request->validate([
            'logo_option'          => ['required', 'in:default,custom'],
            'logo_custom'          => ['nullable', 'image', 'max:2048'],
            'nama_instansi_option' => ['required', 'in:default,custom'],
            'nama_instansi_custom' => ['nullable', 'string', 'max:255'],
            'alamat_instansi'      => ['nullable', 'string', 'max:1000'],
        ]);

        // ── Ambil atau buat setting baru ───────────────────────────────────
        $setting = CoverSetting::firstOrNew(['location_id' => $location->id]);

        // ── Proses logo ────────────────────────────────────────────────────
        if ($request->logo_option === 'custom' && $request->hasFile('logo_custom')) {
            // Hapus logo lama jika ada
            if ($setting->logo_path) {
                Storage::disk('public')->delete($setting->logo_path);
            }
            // Simpan logo baru
            $setting->logo_path = $request->file('logo_custom')
                ->store('cover-logos', 'public');
        } elseif ($request->logo_option === 'default') {
            // Hapus logo custom jika ada, pakai default sistem
            if ($setting->logo_path) {
                Storage::disk('public')->delete($setting->logo_path);
                $setting->logo_path = null;
            }
        }
        // Jika logo_option=custom tapi tidak ada file baru → pertahankan logo lama

        // ── Proses nama instansi ───────────────────────────────────────────
        $setting->nama_instansi = $request->nama_instansi_option === 'custom'
            ? trim($request->nama_instansi_custom)
            : null;  // null = sistem pakai nama default dari lokasi

        // ── Proses alamat instansi ─────────────────────────────────────────
        $setting->alamat_instansi = $request->filled('alamat_instansi')
            ? trim($request->alamat_instansi)
            : null;

        $setting->save();

        return redirect()->route($this->coverIndexRouteName($user))
            ->with('success', 'Pengaturan cover berhasil disimpan.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DOWNLOAD PDF — cover satu santri berdasarkan ID
    // ─────────────────────────────────────────────────────────────────────────

    public function downloadPdf(int $generusId): mixed
    {
        $user = Auth::user();

        // ── 1. Ambil data generus dengan scope role ────────────────────────
        $generus = $this->scopedGenerus($user)->findOrFail($generusId);

        // ── 2. Filter jenjang — hanya Caberawit, Pra Remaja, Remaja ────────
        $allowedLevels = ['Caberawit', 'Pra-Remaja', 'Remaja'];
        if (! in_array($generus->level, $allowedLevels)) {
            abort(403, 'Cover hanya tersedia untuk jenjang Caberawit, Pra Remaja, dan Remaja.');
        }

        // ── 3. Aset frame (background ornamen pojok + border halaman) ──────
        $framePath   = public_path('images/frame.png');
        $frameBase64 = file_exists($framePath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($framePath))
            : '';

        // ── 4. Cover elements — satu gambar penuh, ditampilkan sekali ──────
        // Tinggi dikontrol via CSS height:145mm di blade.
        // DomPDF akan scale gambar secara proporsional (width:auto).
        $coverElementsPath   = public_path('images/cover-elements.png');
        $coverElementsBase64 = file_exists($coverElementsPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($coverElementsPath))
            : '';

        // ── 5. Resolusi logo, nama, alamat instansi custom ─────────────────
        [$logoBase64, $namaInstansi, $alamatInstansi] = $this->resolveCoverData($user, $generus);

        // ── 6. Generate PDF ────────────────────────────────────────────────
        $pdf = Pdf::loadView('pjp-wilayah.e-raport.cover-pdf', [
            'frameBase64'         => $frameBase64,
            'coverElementsBase64' => $coverElementsBase64,
            'logoBase64'          => $logoBase64,
            'namaInstansi'        => $namaInstansi,
            'alamatInstansi'      => $alamatInstansi,
            'generuses'           => collect([$generus]),
            'tagline'             => 'Mewujudkan Generasi Penerus yang Profesional Religius, '
                                   . 'memiliki 29 Karakter Luhur dan meraih Tri Sukses Generus',
        ])->setPaper('a4', 'portrait');

        $filename = 'Cover_Raport_' . Str::slug($generus->name) . '.pdf';

        return $pdf->download($filename);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Scope query Generus berdasarkan role & pjp_level user.
     */
    private function scopedGenerus($user)
    {
        $query = Generus::query();

        if ($user->hasRole('pjp-wilayah')) {
            if ($user->pjp_level === 'desa' && $user->location_id) {
                $query->whereHas('location', function ($q) use ($user) {
                    $q->where('parent_id', $user->location_id)
                      ->orWhere('id', $user->location_id);
                });
            } elseif ($user->pjp_level === 'kelompok' && $user->location_id) {
                $query->where('location_id', $user->location_id);
            }
        }

        return $query;
    }

    /**
     * Resolusi logo, nama, dan alamat instansi.
     * Prioritas: CoverSetting → Location → Default sistem.
     *
     * @return array{string, string, string} [logoBase64, namaInstansi, alamatInstansi]
     */
    private function resolveCoverData($user, $generus): array
    {
        // Cari setting dari kelompok generus
        $locationId = $generus->location_id
            ?? ($user->pjp_level === 'kelompok' ? $user->location_id : null);

        $setting = $locationId ? CoverSetting::findByLocation($locationId) : null;

        // ── Logo ───────────────────────────────────────────────────────────
        $logoBase64 = $setting
            ? $setting->logoBase64()
            : $this->defaultLogoBase64();

        // ── Nama instansi ──────────────────────────────────────────────────
        if ($setting && $setting->nama_instansi) {
            $namaInstansi = $setting->nama_instansi;
        } elseif ($generus->location) {
            $namaInstansi = 'KELOMPOK ' . $generus->location->name;
        } elseif ($user->pjp_level === 'kelompok' && $user->location_id) {
            $loc = Location::find($user->location_id);
            $namaInstansi = $loc ? 'KELOMPOK ' . $loc->name : "Taman Pendidikan Al-Qur'an";
        } else {
            $namaInstansi = "Taman Pendidikan Al-Qur'an";
        }

        // ── Alamat instansi ────────────────────────────────────────────────
        if ($setting && $setting->alamat_instansi) {
            $alamatInstansi = $setting->alamat_instansi;
        } elseif ($generus->location?->address) {
            $alamatInstansi = $generus->location->address;
        } elseif ($user->pjp_level === 'kelompok' && $user->location_id) {
            $loc = Location::find($user->location_id);
            $alamatInstansi = $loc?->address ?? '';
        } else {
            $alamatInstansi = '';
        }

        return [$logoBase64, $namaInstansi, $alamatInstansi];
    }

    /** Logo default sistem dalam base64. */
    private function defaultLogoBase64(): string
    {
        $path = public_path('images/logo.png');
        return file_exists($path)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($path))
            : '';
    }

    /** Lokasi aktif user (kelompok). */
    private function resolveUserLocation($user): ?Location
    {
        if ($user->hasRole('pjp-wilayah') && $user->pjp_level === 'kelompok' && $user->location_id) {
            return Location::find($user->location_id);
        }
        return null;
    }

    /** Named route untuk cover index berdasarkan role. */
    private function coverIndexRouteName($user): string
    {
        return match (true) {
            $user->hasRole('super-admin')  => 'admin.e-raport.cover.index',
            $user->hasRole('admin-bidang') => 'bidang.e-raport.cover.index',
            default                        => 'pjp-wilayah.e-raport.cover.index',
        };
    }

    /** URL untuk cover index berdasarkan role. */
    private function coverIndexRoute($user): string
    {
        return route($this->coverIndexRouteName($user));
    }

    /** URL untuk save/update setting berdasarkan role. */
    private function coverSaveRoute($user): string
    {
        return match (true) {
            $user->hasRole('super-admin')  => route('admin.e-raport.cover.save'),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.cover.save'),
            default                        => route('pjp-wilayah.e-raport.cover.save'),
        };
    }
}
