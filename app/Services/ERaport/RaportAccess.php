<?php

namespace App\Services\ERaport;

use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportEntry;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Satu-satunya tempat aturan cakupan wilayah E-Raport didefinisikan.
 * Dipakai oleh RaportEntryPolicy dan oleh pemeriksaan berbasis Generus
 * (form pengisian, Full Raport).
 *
 * Prinsip: akses ditolak kecuali cakupan pengguna dapat dibuktikan.
 * PJP tanpa level/lokasi/desa yang jelas TIDAK mendapat akses.
 */
class RaportAccess
{
    /** Admin Bidang yang berwenang atas E-Raport (bidang Kurikulum). */
    public function isRaportAdmin(User $user): bool
    {
        if (! $user->hasRole('admin-bidang')) {
            return false;
        }

        // Terima "Kurikulum" maupun "Bidang Kurikulum" (kedua format ada di data).
        $scope = preg_replace('/^bidang\s+/i', '', trim((string) $user->scope_bidang));

        return strcasecmp($scope, 'Kurikulum') === 0;
    }

    /** Mengelola template raport: super-admin atau admin bidang Kurikulum. */
    public function canManageTemplates(?User $user): bool
    {
        return $user !== null
            && ($user->hasRole('super-admin') || $this->isRaportAdmin($user));
    }

    /**
     * Mengelola kalender akademik (tahun ajaran & periode). Sama dengan hak
     * mengelola template: super-admin atau admin bidang Kurikulum. PJP tidak.
     */
    public function canManageAcademicCalendar(?User $user): bool
    {
        return $this->canManageTemplates($user);
    }

    /** Apakah lokasi (kelompok) berada dalam cakupan PJP Wilayah ini. */
    public function pjpCoversLocation(User $user, ?Location $location): bool
    {
        if (! $location || ! $user->hasRole('pjp-wilayah')) {
            return false;
        }

        return match ($user->pjp_level) {
            'kelompok' => $user->location_id !== null
                && (int) $user->location_id === (int) $location->id,
            'desa' => filled($user->scope_bidang)
                && filled($location->village)
                && $location->village === $user->scope_bidang,
            default => false,
        };
    }

    /** Boleh melihat data raport generus ini (Full Raport, rekap, dll). */
    public function canViewGenerus(User $user, Generus $generus): bool
    {
        return $user->hasRole('super-admin')
            || $this->isRaportAdmin($user)
            || $this->pjpCoversLocation($user, $generus->location);
    }

    /**
     * Raport generus yang boleh dilihat/diunduh. Jika generus masih dalam
     * cakupan: semua. Jika sudah pindah: hanya raport yang dibuat di wilayah
     * pengguna (lokasi tersimpan pada entry).
     *
     * @param  Collection<int, RaportEntry>  $entries  milik $generus
     * @return Collection<int, RaportEntry>
     */
    public function viewableEntries(User $user, Generus $generus, Collection $entries): Collection
    {
        if ($this->canViewGenerus($user, $generus)) {
            return $entries;
        }

        return $entries
            ->filter(fn (RaportEntry $e) => $this->pjpCoversLocation($user, $e->location))
            ->values();
    }

    /** Boleh mengisi raport generus ini (hanya PJP dalam cakupannya). */
    public function canFillGenerus(User $user, Generus $generus): bool
    {
        return $user->hasRole('super-admin')
            || $this->pjpCoversLocation($user, $generus->location);
    }
}
