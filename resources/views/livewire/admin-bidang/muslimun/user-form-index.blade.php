<div class="flex flex-col gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Form Saya</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Daftar form yang perlu Anda isi atau sudah diselesaikan.
            </p>
        </div>
    </div>

    {{-- VIEW 1: TABLE (DESKTOP - Layar Besar) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Informasi Form</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Pertanyaan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($forms as $form)
                        @php
                            $isFilled = $form->muslimunResponses->isNotEmpty();
                        @endphp
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span
                                        class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $form->title }}</span>
                                    <span
                                        class="text-xs text-zinc-500 truncate max-w-sm">{{ $form->description ?? 'Tidak ada deskripsi.' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 text-sm text-zinc-600 dark:text-zinc-400">
                                    <flux:icon.document-text class="size-4 text-zinc-400" />
                                    <span>{{ $form->questions->count() }} butir</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($isFilled)
                                    <flux:badge color="green" size="sm" icon="check-circle">Selesai</flux:badge>
                                @else
                                    <flux:badge color="yellow" size="sm" icon="clock">Perlu Diisi</flux:badge>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @if ($isFilled)
                                    {{-- Tombol EDIT (Warna Abu-abu/Subtle) --}}
                                    <flux:button :href="route('bidang.muslimun.forms.fill', $form->id)" wire:navigate
                                        size="sm" variant="ghost" icon="pencil-square"
                                        class="text-zinc-600 dark:text-zinc-400">
                                        Lihat / Edit
                                    </flux:button>
                                @else
                                    {{-- Tombol ISI BARU (Warna Primary) --}}
                                    <flux:button :href="route('bidang.muslimun.forms.fill', $form->id)" wire:navigate
                                        size="sm" variant="primary" icon="pencil-square">
                                        Isi Form
                                    </flux:button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-12 text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.inbox class="size-8 text-zinc-300" />
                                    <p>Tidak ada form yang ditugaskan.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- VIEW 2: CARD LIST (MOBILE - Layar Kecil) --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($forms as $form)
            @php
                $isFilled = $form->muslimunResponses->isNotEmpty();
            @endphp

            <div
                class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">
                {{-- Header Card --}}
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-2 text-xs text-zinc-500">
                        <flux:icon.document-text class="size-3.5" />
                        <span>{{ $form->questions->count() }} Pertanyaan</span>
                    </div>
                    @if ($isFilled)
                        <flux:badge color="green" size="sm">Selesai</flux:badge>
                    @else
                        <flux:badge color="yellow" size="sm">Perlu Diisi</flux:badge>
                    @endif
                </div>

                {{-- Content Card --}}
                <div>
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $form->title }}</h3>
                    <p class="text-sm text-zinc-500 line-clamp-2 mt-1">
                        {{ $form->description ?? 'Tidak ada deskripsi.' }}</p>
                </div>

                {{-- Action Card --}}
                <div class="pt-3 border-t border-zinc-100 dark:border-zinc-800 mt-auto">
                    @if ($isFilled)
                        <a href="{{ route('bidang.muslimun.forms.fill', $form->id) }}" wire:navigate
                            class="flex items-center justify-center gap-2 w-full py-2 bg-zinc-100 hover:bg-zinc-200 text-zinc-700 dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300 rounded-lg text-xs font-bold transition-colors">
                            <flux:icon.pencil-square class="size-4" />
                            Lihat / Edit Jawaban
                        </a>
                    @else
                        <a href="{{ route('bidang.muslimun.forms.fill', $form->id) }}" wire:navigate
                            class="flex items-center justify-center gap-2 w-full py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-xs font-bold transition-colors">
                            <flux:icon.pencil-square class="size-4" />
                            Isi Form Sekarang
                        </a>
                    @endif
                </div>
            </div>
        @endforeach

        {{-- Empty State Mobile --}}
        @if ($forms->isEmpty())
            <div
                class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-8 text-center bg-zinc-50 dark:bg-zinc-800/50">
                <flux:icon.inbox class="size-8 text-zinc-400 mx-auto mb-3" />
                <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Tidak ada tugas form</h3>
                <p class="text-zinc-500 text-sm">Saat ini belum ada form yang ditugaskan kepada Anda.</p>
            </div>
        @endif
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $forms->links() }}
    </div>

</div>
