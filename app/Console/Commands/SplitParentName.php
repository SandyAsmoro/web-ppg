<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Generus;

class SplitParentName extends Command
{
    protected $signature = 'data:split-parents';
    protected $description = 'Memisahkan kolom parent_name menjadi father_name dan mother_name';

    public function handle()
    {
        $this->info('Memulai pemisahan data nama orang tua...');

        $allGenerus = Generus::whereNotNull('parent_name')->where('parent_name', '!=', '')->get();
        $count = 0;

        foreach ($allGenerus as $generus) {
            // Pemisahan berdasarkan simbol &, /, -, atau ,
            $parts = preg_split('/[&,\/\-]/', $generus->parent_name);

            $father = isset($parts[0]) ? trim($parts[0]) : null;
            $mother = isset($parts[1]) ? trim($parts[1]) : null;

            $generus->update([
                'father_name' => $father,
                'mother_name' => $mother,
            ]);
            $count++;
        }

        $this->info("Selesai! Berhasil memproses {$count} data generus.");
    }
}
