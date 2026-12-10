@props(['entry'])

{{--
    Riwayat audit raport — READ-ONLY. Hanya tampil untuk pengguna yang berhak
    melihat riwayat raport ini (Policy: viewHistory). Tidak ada aksi ubah/hapus.
--}}
@can('viewHistory', $entry)
    @php
        $logs = $entry->auditLogs()->with('user:id,name')->latest('id')->limit(50)->get();
        $statusLabel = fn (?string $s) => match ($s) {
            'belum-diisi' => 'Belum Diisi',
            'sedang-diisi' => 'Sedang Diisi',
            'selesai' => 'Selesai',
            default => '-',
        };
        $actionLabel = fn (string $a) => match ($a) {
            'reopened' => 'Dibuka kembali untuk koreksi',
            'completed' => 'Diselesaikan',
            'period_force_closed' => 'Periode akademik ditutup paksa',
            default => $a,
        };
    @endphp

    @if ($logs->isNotEmpty())
        <details class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4">
            <summary class="cursor-pointer text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                Riwayat Perubahan ({{ $logs->count() }})
            </summary>

            <ol class="mt-3 space-y-3">
                @foreach ($logs as $log)
                    <li class="rounded-lg border border-zinc-200 dark:border-zinc-700 p-3 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-1">
                            <span class="font-medium text-zinc-900 dark:text-white">{{ $actionLabel($log->action) }}</span>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $log->created_at?->format('d-m-Y H:i') }}
                            </span>
                        </div>
                        <p class="text-xs text-zinc-600 dark:text-zinc-400 mt-1">
                            Oleh {{ $log->user?->name ?? ($log->metadata['actor_name'] ?? 'pengguna yang sudah dihapus') }}
                            · {{ $statusLabel($log->old_status) }} → {{ $statusLabel($log->new_status) }}
                        </p>
                        @if ($log->reason)
                            <p class="mt-2 text-sm text-zinc-700 dark:text-zinc-300 whitespace-pre-line">{{ $log->reason }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </details>
    @endif
@endcan
