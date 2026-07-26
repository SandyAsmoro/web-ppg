<?php

namespace App\Console\Commands;

use App\Models\Generus;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateJenjangByAge extends Command
{
    /**
     * php artisan generus:migrate-jenjang-by-age            -> jalan interaktif, minta konfirmasi
     * php artisan generus:migrate-jenjang-by-age --dry-run   -> cuma tampilkan preview, TIDAK menyimpan apa pun
     * php artisan generus:migrate-jenjang-by-age --force     -> jalan tanpa konfirmasi (cocok dipanggil dari script/cron)
     */
    protected $signature = 'generus:migrate-jenjang-by-age
        {--dry-run : Tampilkan preview perubahan tanpa menyimpan ke database}
        {--force : Langsung eksekusi tanpa konfirmasi interaktif}';

    protected $description = 'Mengisi/menyinkronkan level dan caberawit_level generus (Caberawit, Pra-Remaja, Remaja) berdasarkan usia saat ini (hari ini - tanggal lahir), termasuk data yang caberawit_level-nya masih kosong.';

    /**
     * Peta usia -> Jenjang baru. HARUS tetap sinkron dengan jenjangFieldOptions()
     * di generus-management.blade.php -- kalau label/skema di sana berubah, ubah juga di sini.
     *
     * Catatan: usia 16-18 diarahkan ke Remaja / SMA Kelas 10-12 (bukan SMP), menyesuaikan
     * skema Jenjang yang sudah dipakai di form create/edit.
     */
    protected const AGE_MAP = [
        5 => ['level' => 'Caberawit', 'caberawit_level' => 'PAUD 1'],
        6 => ['level' => 'Caberawit', 'caberawit_level' => 'PAUD 2'],
        7 => ['level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 1'],
        8 => ['level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 2'],
        9 => ['level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 3'],
        10 => ['level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 4'],
        11 => ['level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 5'],
        12 => ['level' => 'Caberawit', 'caberawit_level' => 'SD Kelas 6'],
        13 => ['level' => 'Pra-Remaja', 'caberawit_level' => 'SMP Kelas 7'],
        14 => ['level' => 'Pra-Remaja', 'caberawit_level' => 'SMP Kelas 8'],
        15 => ['level' => 'Pra-Remaja', 'caberawit_level' => 'SMP Kelas 9'],
        16 => ['level' => 'Remaja', 'caberawit_level' => 'SMA Kelas 10'],
        17 => ['level' => 'Remaja', 'caberawit_level' => 'SMA Kelas 11'],
        18 => ['level' => 'Remaja', 'caberawit_level' => 'SMA Kelas 12'],
    ];

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');

        // Cakup ketiga level yang punya "kelas" berbasis usia: Caberawit, Pra-Remaja, Remaja.
        // Pra-Nikah & Mahasiswa TIDAK disentuh karena tidak ada di tabel usia (tidak bisa
        // ditentukan otomatis cukup dari umur saja).
        // Catatan: sebelumnya command ini hanya mengambil level='Caberawit', sehingga baris
        // Pra-Remaja/Remaja yang caberawit_level-nya kosong (bukan cuma yang skema lama
        // PAUD/A/B/C) tidak pernah ikut diperiksa/diisi. Sekarang dilonggarkan supaya
        // ketiganya ikut disinkronkan berdasarkan usia.
        $candidates = Generus::query()
            ->whereIn('level', ['Caberawit', 'Pra-Remaja', 'Remaja'])
            ->orderBy('id')
            ->get();

        if ($candidates->isEmpty()) {
            $this->info('Tidak ada data dengan level Caberawit/Pra-Remaja/Remaja yang perlu diperiksa.');
            return self::SUCCESS;
        }

        $rows = [];
        $toUpdate = [];
        $countChanged = 0;
        $countAlreadyOk = 0;
        $countNoBirthDate = 0;
        $countOutOfRange = 0;

        foreach ($candidates as $generus) {
            $oldLabel = $this->formatCurrent($generus->level, $generus->caberawit_level);

            if (empty($generus->birth_date)) {
                $countNoBirthDate++;
                $rows[] = [$generus->id, $generus->name, '-', $oldLabel, '-', '⚠️ Tanpa tgl lahir'];
                continue;
            }

            $age = Carbon::parse($generus->birth_date)->age;

            if (!array_key_exists($age, self::AGE_MAP)) {
                $countOutOfRange++;
                $rows[] = [$generus->id, $generus->name, $age, $oldLabel, '-', '⚠️ Usia di luar rentang 5-18, perlu tinjau manual'];
                continue;
            }

            $target = self::AGE_MAP[$age];
            $newLabel = $this->formatCurrent($target['level'], $target['caberawit_level']);

            $sudahSesuai = $generus->level === $target['level']
                && $generus->caberawit_level === $target['caberawit_level'];

            if ($sudahSesuai) {
                $countAlreadyOk++;
                $rows[] = [$generus->id, $generus->name, $age, $oldLabel, $newLabel, '✅ Sudah sesuai'];
                continue;
            }

            $countChanged++;
            $rows[] = [$generus->id, $generus->name, $age, $oldLabel, $newLabel, $isDryRun ? '➜ Akan diubah' : '➜ Diubah'];
            $toUpdate[] = ['id' => $generus->id, 'level' => $target['level'], 'caberawit_level' => $target['caberawit_level']];
        }

        $this->table(
            ['ID', 'Nama', 'Usia', 'Jenjang Lama', 'Jenjang Baru', 'Status'],
            $rows
        );

        $this->newLine();
        $this->info("Total diperiksa   : {$candidates->count()}");
        $this->info("Akan/telah diubah : {$countChanged}");
        $this->info("Sudah sesuai      : {$countAlreadyOk}");
        if ($countNoBirthDate > 0) {
            $this->warn("Tanpa tanggal lahir (dilewati) : {$countNoBirthDate}");
        }
        if ($countOutOfRange > 0) {
            $this->warn("Usia di luar rentang 5-18 (dilewati) : {$countOutOfRange}");
        }

        if ($countChanged === 0) {
            $this->info('Tidak ada perubahan yang perlu disimpan.');
            return self::SUCCESS;
        }

        if ($isDryRun) {
            $this->newLine();
            $this->comment('Mode --dry-run: tidak ada data yang disimpan. Jalankan tanpa --dry-run (atau dengan --force) untuk menerapkan perubahan di atas.');
            return self::SUCCESS;
        }

        if (!$isForce) {
            if (!$this->confirm("Terapkan {$countChanged} perubahan ke database sekarang?", false)) {
                $this->comment('Dibatalkan. Tidak ada data yang diubah.');
                return self::SUCCESS;
            }
        }

        DB::transaction(function () use ($toUpdate) {
            foreach ($toUpdate as $update) {
                Generus::whereKey($update['id'])->update([
                    'level' => $update['level'],
                    'caberawit_level' => $update['caberawit_level'],
                ]);
            }
        });

        $this->newLine();
        $this->info("Selesai. {$countChanged} data generus berhasil diperbarui.");

        return self::SUCCESS;
    }

    protected function formatCurrent(?string $level, ?string $caberawitLevel): string
    {
        if (empty($level)) {
            return '-';
        }
        return $caberawitLevel ? "{$level} - {$caberawitLevel}" : $level;
    }
}
