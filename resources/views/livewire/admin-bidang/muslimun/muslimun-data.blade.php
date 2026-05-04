<div class="flex h-full w-full flex-1 flex-col gap-6">

    {{-- HEADER PAGE --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                Data Muslimun
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Daftar form yang telah diisi oleh anggota (Lintas Bidang).
            </p>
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
                <thead class="bg-zinc-50 dark:bg-zinc-800 text-xs uppercase text-zinc-500 dark:text-zinc-400">
                    <tr>
                        <th class="px-4 py-3 font-semibold w-12">No</th>
                        <th class="px-4 py-3 font-semibold">Nama User</th>
                        <th class="px-4 py-3 font-semibold">Judul Form</th>
                        <th class="px-4 py-3 font-semibold">Kelompok</th>
                        <th class="px-4 py-3 font-semibold">Tanggal Isi</th>
                        <th class="px-4 py-3 font-semibold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700 bg-white dark:bg-zinc-900">
                    @forelse ($responses as $response)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150">
                            <td class="px-4 py-3 font-medium text-zinc-500 dark:text-zinc-400">
                                {{ $responses->firstItem() + $loop->index }}
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 dark:bg-primary/20 text-xs font-bold text-primary dark:text-primary/90">
                                        {{ substr($response->user->name, 0, 2) }}
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">
                                            {{ $response->user->name }}
                                        </span>
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400 truncate">
                                            {{ $response->user->email }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $response->form->title }}
                            </td>

                            <td class="px-4 py-3 text-sm">
                                @php
                                    $kelompok = null;
                                    foreach ($response->answers as $answer) {
                                        if (stripos($answer->question->question_text, 'kelompok') !== false) {
                                            $kelompok = $answer->answer_value;
                                            break;
                                        }
                                    }
                                @endphp
                                @if ($kelompok)
                                    <flux:badge size="sm" color="zinc" class="inline-flex">
                                        {{ $kelompok }}
                                    </flux:badge>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">-</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400 whitespace-nowrap">
                                {{ $response->created_at->format('d M Y, H:i') }}
                            </td>

                            <td class="px-4 py-3 text-center">
                                <flux:button wire:click="openDetail({{ $response->id }})" size="sm" icon="eye"
                                    variant="ghost" class="text-zinc-500 hover:text-primary dark:hover:text-primary" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-zinc-500 dark:text-zinc-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.document-text class="size-8 text-zinc-300 dark:text-zinc-700" />
                                    <p class="text-sm font-medium">Belum ada data masuk.</p>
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
        @forelse ($responses as $response)
            <div class="relative flex flex-col p-4 sm:p-5
                rounded-xl border border-zinc-200 dark:border-zinc-700
                bg-white dark:bg-zinc-900 shadow-sm">

                {{-- Badge Nomor: pojok kanan atas --}}
                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $responses->firstItem() + $loop->index }}
                </span>

                {{-- Header Card --}}
                <div class="flex items-center gap-3 mb-3 pr-8 min-w-0">
                    <div class="inline-flex size-10 shrink-0 items-center justify-center rounded-full
                        bg-primary/10 dark:bg-primary/20 text-sm font-bold text-primary dark:text-primary/90">
                        {{ substr($response->user->name, 0, 2) }}
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-semibold text-sm text-zinc-900 dark:text-zinc-100 truncate">
                            {{ $response->user->name }}
                        </span>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 truncate">
                            {{ $response->user->email }}
                        </span>
                    </div>
                </div>

                {{-- Judul Form --}}
                <div class="mb-3">
                    <span class="text-[10px] text-zinc-500 dark:text-zinc-400 font-semibold uppercase tracking-wider">
                        Judul Form
                    </span>
                    <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100 mt-0.5 line-clamp-2">
                        {{ $response->form->title }}
                    </p>
                </div>

                {{-- Kelompok & Tanggal --}}
                <div class="grid grid-cols-2 gap-3 mb-3 text-xs border-y border-zinc-100 dark:border-zinc-800 py-3">
                    <div>
                        <span class="text-zinc-500 dark:text-zinc-400 font-semibold uppercase block mb-1 tracking-wider">
                            Kelompok
                        </span>
                        @php
                            $kelompok = null;
                            foreach ($response->answers as $answer) {
                                if (stripos($answer->question->question_text, 'kelompok') !== false) {
                                    $kelompok = $answer->answer_value;
                                    break;
                                }
                            }
                        @endphp
                        @if ($kelompok)
                            <span class="text-zinc-700 dark:text-zinc-300 font-medium">{{ $kelompok }}</span>
                        @else
                            <span class="text-zinc-400 dark:text-zinc-500">-</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-zinc-500 dark:text-zinc-400 font-semibold uppercase block mb-1 tracking-wider">
                            Tanggal
                        </span>
                        <span class="text-zinc-700 dark:text-zinc-300 font-medium">
                            {{ $response->created_at->format('d M Y') }}
                        </span>
                    </div>
                </div>

                {{-- Action Button --}}
                <div class="flex gap-2">
                    <button wire:click="openDetail({{ $response->id }})"
                        class="flex-1 min-h-11 rounded-lg text-xs font-semibold
                        flex items-center justify-center gap-1.5
                        bg-primary/10 hover:bg-primary/20 active:bg-primary/30
                        text-primary dark:bg-primary/20 dark:hover:bg-primary/30
                        transition-colors duration-150">
                        <flux:icon.eye class="size-3.5 shrink-0" />
                        <span>Lihat Detail</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center rounded-xl border border-dashed
                border-zinc-300 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50">
                <flux:icon.document-text class="size-10 mx-auto text-zinc-400 dark:text-zinc-600 mb-3" />
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Belum ada data masuk.
                </p>
            </div>
        @endforelse
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $responses->links() }}
    </div>

    {{-- MODAL DETAIL --}}
    <flux:modal wire:model="detailModalOpen" class="w-full max-w-2xl">
        <div class="flex flex-col h-full space-y-4 sm:space-y-6">

            {{-- Header Modal --}}
            <div>
                <h2 class="text-base sm:text-lg font-bold text-zinc-900 dark:text-zinc-100">
                    Detail Jawaban
                </h2>
                <p class="text-xs sm:text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    Rincian isian form dari user.
                </p>
            </div>

            @if ($selectedResponse)
                {{-- Info Cards Grid --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    {{-- User Info --}}
                    <div class="p-3 sm:p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 flex items-center gap-3">
                        <div class="size-10 shrink-0 rounded-full bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 flex items-center justify-center font-bold text-sm text-primary dark:text-primary/90">
                            {{ substr($selectedResponse->user->name, 0, 2) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] sm:text-xs text-zinc-500 dark:text-zinc-400 uppercase font-bold tracking-wider">
                                User
                            </p>
                            <p class="font-medium text-sm text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $selectedResponse->user->name }}
                            </p>
                            <p class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">
                                {{ $selectedResponse->user->email }}
                            </p>
                        </div>
                    </div>

                    {{-- Form Info --}}
                    <div class="p-3 sm:p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700 flex items-center gap-3">
                        <div class="size-10 shrink-0 rounded-full bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 flex items-center justify-center text-zinc-700 dark:text-zinc-200">
                            <flux:icon.document-text class="size-5" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] sm:text-xs text-zinc-500 dark:text-zinc-400 uppercase font-bold tracking-wider">
                                Form
                            </p>
                            <p class="font-medium text-sm text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $selectedResponse->form->title }}
                            </p>
                        </div>
                    </div>

                    {{-- Tanggal Isi --}}
                    <div class="p-3 sm:p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700">
                        <p class="text-[10px] sm:text-xs text-zinc-500 dark:text-zinc-400 uppercase font-bold tracking-wider">
                            Tanggal Isi
                        </p>
                        <p class="font-medium text-sm text-zinc-900 dark:text-zinc-100 mt-1">
                            {{ $selectedResponse->created_at->format('d M Y, H:i') }}
                        </p>
                    </div>

                    {{-- Kelompok --}}
                    <div class="p-3 sm:p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700">
                        <p class="text-[10px] sm:text-xs text-zinc-500 dark:text-zinc-400 uppercase font-bold tracking-wider">
                            Kelompok
                        </p>
                        @php
                            $kelompok = null;
                            foreach ($selectedResponse->answers as $answer) {
                                if (stripos($answer->question->question_text, 'kelompok') !== false) {
                                    $kelompok = $answer->answer_value;
                                    break;
                                }
                            }
                        @endphp
                        <p class="font-medium text-sm text-zinc-900 dark:text-zinc-100 mt-1">
                            {{ $kelompok ?? '-' }}
                        </p>
                    </div>
                </div>

                {{-- Q&A List --}}
                <div class="border-t border-zinc-200 dark:border-zinc-700 pt-4 sm:pt-6">
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-3">
                        Jawaban Form
                    </h3>
                    <div class="space-y-3 max-h-96 overflow-y-auto pr-2">
                        @foreach ($selectedResponse->answers as $answer)
                            <div class="p-3 sm:p-4 bg-white dark:bg-zinc-900 border border-zinc-100 dark:border-zinc-800 rounded-lg">
                                <p class="text-[10px] sm:text-xs font-bold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-2">
                                    {{ $answer->question->question_text }}
                                </p>
                                <p class="text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 whitespace-pre-line leading-relaxed">
                                    {{ $answer->answer_value ?? '-' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Footer Modal --}}
            <div class="flex justify-end gap-2 border-t border-zinc-200 dark:border-zinc-700 pt-4">
                <flux:button wire:click="$set('detailModalOpen', false)" variant="ghost" class="w-full sm:w-auto justify-center">
                    Tutup
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
