<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- HEADER PAGE --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Muslimun</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Daftar form yang telah diisi oleh anggota.</p>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col sm:flex-row gap-3 sm:gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari user atau judul form..." class="w-full sm:flex-1" />
    </div>

    {{-- VIEW 1: TABLE (DESKTOP) --}}
    {{-- Header tabel menggunakan bg-zinc-50, hover row menggunakan transisi warna halus --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium w-16">No</th>
                        <th class="px-6 py-4 font-medium">Nama User</th>
                        <th class="px-6 py-4 font-medium">Judul Form</th>
                        <th class="px-6 py-4 font-medium">Tanggal Isi</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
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
                                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 text-xs font-bold text-zinc-600 dark:text-zinc-300 ring-1 ring-zinc-200 dark:ring-zinc-700">
                                        {{ substr($response->user->name, 0, 2) }}
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $response->user->name }}</span>
                                        <span class="text-xs text-zinc-500">{{ $response->user->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-zinc-900 dark:text-zinc-200">
                                {{ $response->form->title }}
                            </td>
                            <td class="px-6 py-4 text-sm text-zinc-500 dark:text-zinc-400">
                                {{ $response->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-6 py-4 text-end whitespace-nowrap">
                                <flux:button wire:click="openDetail({{ $response->id }})" size="sm" icon="eye"
                                    variant="ghost" class="text-zinc-500 hover:text-blue-600" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-12 text-zinc-500">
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
            <div class="relative flex flex-col p-4 sm:p-5 bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

                {{-- Badge Nomor: pojok kanan atas --}}
                <div class="absolute top-4 right-4">
                    <span class="text-xs font-bold bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 px-2 py-1 rounded">
                        #{{ $responses->firstItem() + $loop->index }}
                    </span>
                </div>

                {{-- Header Card --}}
                <div class="flex items-center gap-3 mb-3 pr-16">
                    <div class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 text-sm font-bold text-zinc-600 dark:text-zinc-300 ring-1 ring-zinc-200 dark:ring-zinc-700">
                        {{ substr($response->user->name, 0, 2) }}
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-bold text-sm text-zinc-900 dark:text-zinc-100 truncate">{{ $response->user->name }}</span>
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 truncate">{{ $response->created_at->format('d M Y, H:i') }}</span>
                    </div>
                </div>

                {{-- Content Card --}}
                <div class="mb-4">
                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500 uppercase font-semibold tracking-wider">Judul Form</span>
                    <p class="text-sm font-medium text-zinc-800 dark:text-zinc-200 mt-0.5 line-clamp-2">{{ $response->form->title }}</p>
                </div>

                {{-- Footer Action Bar --}}
                <div class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 sm:-mx-5 sm:-mb-5 rounded-b-xl">
                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500 uppercase font-semibold tracking-wider">Aksi</span>
                    <button wire:click="openDetail({{ $response->id }})" class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors" title="Lihat Detail">
                        <flux:icon.eye class="size-4" />
                    </button>
                </div>
            </div>
        @endforeach

        {{-- Empty State Mobile --}}
        @if ($responses->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-8 text-center bg-zinc-50 dark:bg-zinc-800/50">
                <flux:icon.document-text class="size-8 text-zinc-400 mx-auto mb-3" />
                <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Data Kosong</h3>
                <p class="text-zinc-500 dark:text-zinc-400 text-sm">Belum ada data masuk.</p>
            </div>
        @endif
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $responses->links() }}
    </div>

    {{-- MODAL DETAIL --}}
    <flux:modal wire:model="detailModalOpen" class="w-full max-w-lg">
        <div class="flex flex-col h-full space-y-4 sm:space-y-6">

            {{-- Header Modal --}}
            <div>
                <h2 class="text-base sm:text-lg font-bold text-zinc-900 dark:text-white">Detail Jawaban</h2>
                <p class="text-xs sm:text-sm text-zinc-500 dark:text-zinc-400 mt-1">Rincian isian form dari user.</p>
            </div>

            @if ($selectedResponse)
                {{-- Info User & Form --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div
                        class="p-3 sm:p-4 bg-zinc-50 dark:bg-zinc-800 rounded-xl border border-zinc-200 dark:border-zinc-700 flex items-center gap-3">
                        <div
                            class="size-10 shrink-0 rounded-full bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 flex items-center justify-center font-bold text-sm text-zinc-700 dark:text-zinc-200">
                            {{ substr($selectedResponse->user->name, 0, 2) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] sm:text-xs text-zinc-500 uppercase font-bold">User</p>
                            <p class="font-medium text-sm text-zinc-900 dark:text-white truncate">{{ $selectedResponse->user->name }}</p>
                        </div>
                    </div>

                    <div
                        class="p-3 sm:p-4 bg-zinc-50 dark:bg-zinc-800 rounded-xl border border-zinc-200 dark:border-zinc-700 flex items-center gap-3">
                        <div
                            class="size-10 shrink-0 rounded-full bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 flex items-center justify-center text-zinc-700 dark:text-zinc-200">
                            <flux:icon.document-text class="size-5" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] sm:text-xs text-zinc-500 uppercase font-bold">Form</p>
                            <p class="font-medium text-sm text-zinc-900 dark:text-white truncate">{{ $selectedResponse->form->title }}</p>
                        </div>
                    </div>
                </div>

                {{-- List Q&A --}}
                <div
                    class="space-y-3 sm:space-y-4 max-h-96 overflow-y-auto pr-2 custom-scrollbar border-t border-zinc-100 dark:border-zinc-700 pt-4">
                    @foreach ($selectedResponse->answers as $answer)
                        <div
                            class="p-3 sm:p-4 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-xl">
                            <p class="text-[10px] sm:text-xs font-bold text-zinc-500 dark:text-zinc-400 uppercase tracking-wide mb-2">
                                {{ $answer->question->question_text }}
                            </p>
                            <p class="text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 whitespace-pre-line leading-relaxed">
                                {{ $answer->answer_value ?? '-' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Footer Modal --}}
            <div class="flex justify-end gap-2 border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button wire:click="$set('detailModalOpen', false)" variant="ghost" size="sm" class="w-full sm:w-auto">Tutup</flux:button>
            </div>
        </div>
    </flux:modal>

</div>
