<?php

namespace App\Console\Commands;

use App\Services\ERaport\RaportPeriodMapper;
use Illuminate\Console\Command;

class MapRaportPeriods extends Command
{
    protected $signature = 'raport:map-periods {--apply : Terapkan perubahan (tanpa opsi ini hanya dry-run)} {--create-missing : Buat tahun ajaran legacy yang belum ada (draft)}';

    protected $description = 'Petakan raport lama ke periode akademik berdasarkan tahun ajaran dan semester template';

    public function handle(RaportPeriodMapper $mapper): int
    {
        $apply = (bool) $this->option('apply');
        $report = $mapper->run($apply, (bool) $this->option('create-missing'));

        $this->line($apply ? '== DITERAPKAN ==' : '== DRY-RUN (database tidak diubah) ==');
        $this->table(['Metrik', 'Jumlah'], [
            ['Total entry', $report['entries_total']],
            ['Sudah terpetakan sebelumnya', $report['already_mapped']],
            [$apply ? 'Berhasil dipetakan' : 'Akan dipetakan', $report['mapped']],
            ['Tidak dapat dipetakan', $report['unmapped']],
        ]);

        if ($report['created_years'] !== []) {
            $this->line('Tahun ajaran '.($apply ? 'dibuat' : 'akan dibuat').': '.implode(', ', $report['created_years']));
        }

        if ($report['reasons'] !== []) {
            $this->warn('Alasan entry tidak dipetakan:');
            foreach ($report['reasons'] as $reason => $count) {
                $this->line("  - {$reason} ({$count} entry)");
            }
        }

        return self::SUCCESS;
    }
}
