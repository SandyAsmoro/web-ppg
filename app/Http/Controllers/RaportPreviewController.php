<?php

namespace App\Http\Controllers;

use App\Models\RaportEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RaportPreviewController extends Controller
{
    public function show(Request $request, int $entryId)
    {
        $user  = Auth::user();
        $entry = RaportEntry::with([
            'generus',
            'template.sections.items',
            'values.templateItem',
        ])->findOrFail($entryId);

        // Validasi akses
        if ($user->hasRole('pjp-wilayah') && $entry->pjp_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke raport ini.');
        }

        $generus  = $entry->generus;
        $template = $entry->template;
        $sections = $template->sections->sortBy('sort_order');

        $hasAngka = $template->hasItemsWithValueType('angka');
        $hasHuruf = $template->hasItemsWithValueType('huruf');

        return view('pjp-wilayah.e-raport.preview', compact(
            'entry', 'generus', 'template', 'sections', 'hasAngka', 'hasHuruf'
        ));
    }

    // Helper: deskripsi nilai untuk ditampilkan di view
    public static function nilaiKeterangan(string $tipe, ?string $nilai): string
    {
        if (!$nilai) return '-';
        if ($tipe === 'angka') {
            $n = (int) $nilai;
            return match(true) {
                $n >= 91 => 'Sangat Baik',
                $n >= 81 => 'Baik',
                $n >= 71 => 'Cukup',
                default  => 'Kurang',
            };
        }
        return match($nilai) {
            'A' => 'Sangat Baik',
            'B' => 'Baik',
            'C' => 'Cukup',
            'D' => 'Kurang',
            default => '-',
        };
    }
}
