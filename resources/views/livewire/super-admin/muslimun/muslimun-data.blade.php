<div class="flex flex-col gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Muslimun</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Daftar form yang telah diisi oleh anggota.</p>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari user atau judul form..." class="w-full md:w-80" />
    </div>

    {{-- VIEW 1: TABLE (DESKTOP) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama
                            User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Judul
                            Form</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Tanggal Isi</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($responses as $response)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $responses->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-200 dark:bg-zinc-700 text-xs font-bold text-zinc-600 dark:text-zinc-300">
                                        {{ substr($response->user->name, 0, 2) }}
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $response->user->name }}</span>
                                        <span class="text-xs text-zinc-500">{{ $response->user->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $response->form->title }}
                            </td>
                            <td class="px-6 py-4 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $response->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <flux:button wire:click="openDetail({{ $response->id }})" size="sm" icon="eye"
                                    variant="ghost">
                                    Lihat Jawaban
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-12 text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.document-text class="size-8 text-zinc-300" />
                                    <p>Belum ada data masuk.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- VIEW 2: CARD LIST (MOBILE) --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($responses as $response)
            <div
                class="relative bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">

                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $responses->firstItem() + $loop->index }}
                </span>

                {{-- Header Card --}}
                <div class="flex items-center gap-3 pb-3 border-b border-zinc-100 dark:border-zinc-800 pr-6">
                    <div
                        class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 text-sm font-bold text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700">
                        {{ substr($response->user->name, 0, 2) }}
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span
                            class="font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $response->user->name }}</span>
                        <span
                            class="text-xs text-zinc-500 truncate">{{ $response->created_at->format('d M Y, H:i') }}</span>
                    </div>
                </div>

                {{-- Content --}}
                <div>
                    <span class="text-xs text-zinc-500 uppercase tracking-wider font-bold">Judul Form</span>
                    <p class="text-sm font-medium text-zinc-900 dark:text-white mt-1">{{ $response->form->title }}</p>
                </div>

                {{-- Action --}}
                <button wire:click="openDetail({{ $response->id }})"
                    class="w-full flex items-center justify-center gap-2 py-2.5 bg-zinc-50 hover:bg-zinc-100 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700 rounded-lg text-xs font-bold transition-colors mt-2">
                    <flux:icon.eye class="size-4" />
                    Lihat Detail
                </button>
            </div>
        @endforeach

        {{-- Empty State Mobile --}}
        @if ($responses->isEmpty())
            <div
                class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-8 text-center bg-zinc-50 dark:bg-zinc-800/50">
                <flux:icon.document-text class="size-8 text-zinc-400 mx-auto mb-3" />
                <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Data Kosong</h3>
                <p class="text-zinc-500 text-sm">Belum ada data masuk.</p>
            </div>
        @endif
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $responses->links() }}
    </div>

    {{-- MODAL DETAIL --}}
    <flux:modal wire:model="detailModalOpen" class="!min-w-[600px] lg:!min-w-[900px]">
        <div class="flex flex-col h-full space-y-6">

            {{-- Header Modal --}}
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Detail Jawaban</h2>
                <p class="text-sm text-zinc-500">Rincian isian form dari user.</p>
            </div>

            @if ($selectedResponse)
                {{-- Info User & Form --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        class="p-4 bg-zinc-50 dark:bg-zinc-800 rounded-xl border border-zinc-200 dark:border-zinc-700 flex items-center gap-3">
                        <div
                            class="size-10 rounded-full bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 flex items-center justify-center font-bold text-sm text-zinc-700 dark:text-zinc-200">
                            {{ substr($selectedResponse->user->name, 0, 2) }}
                        </div>
                        <div>
                            <p class="text-xs text-zinc-500 uppercase font-bold">User</p>
                            <p class="font-medium text-zinc-900 dark:text-white">{{ $selectedResponse->user->name }}
                            </p>
                        </div>
                    </div>

                    <div
                        class="p-4 bg-zinc-50 dark:bg-zinc-800 rounded-xl border border-zinc-200 dark:border-zinc-700 flex items-center gap-3">
                        <div
                            class="size-10 rounded-full bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 flex items-center justify-center text-zinc-700 dark:text-zinc-200">
                            <flux:icon.document-text class="size-5" />
                        </div>
                        <div>
                            <p class="text-xs text-zinc-500 uppercase font-bold">Form</p>
                            <p class="font-medium text-zinc-900 dark:text-white">{{ $selectedResponse->form->title }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- List Q&A --}}
                <div
                    class="space-y-4 max-h-[60vh] overflow-y-auto pr-2 custom-scrollbar border-t border-zinc-100 dark:border-zinc-700 pt-4">
                    @foreach ($selectedResponse->answers as $answer)
                        <div
                            class="p-4 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl">
                            <p class="text-xs font-bold text-zinc-500 uppercase tracking-wide mb-2">
                                {{ $answer->question->question_text }}
                            </p>
                            <p class="text-sm text-zinc-900 dark:text-zinc-100 whitespace-pre-line leading-relaxed">
                                {{ $answer->answer_value ?? '-' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Footer Modal --}}
            <div class="flex justify-end border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button wire:click="$set('detailModalOpen', false)" variant="ghost">Tutup</flux:button>
            </div>
        </div>
    </flux:modal>

</div>
