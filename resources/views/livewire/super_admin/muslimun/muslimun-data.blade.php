<div class="flex flex-col gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Data Muslimun</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Rekap hasil pengisian form berdasarkan Akun User.</p>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama user..." class="w-full md:w-80" />
    </div>

    {{-- VIEW 1: TABLE (DESKTOP) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Nama User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-zinc-500 uppercase tracking-wider">Total Form</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($users as $user)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-200 dark:bg-zinc-700 text-xs font-bold text-zinc-600 dark:text-zinc-300">
                                        {{ substr($user->name, 0, 2) }}
                                    </div>
                                    <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $user->email }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <flux:badge color="zinc">{{ $user->muslimun_responses_count }} Form</flux:badge>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <flux:button wire:click="openDetail({{ $user->id }})" size="sm" icon="eye" variant="ghost">
                                    Lihat Data
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-12 text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.users class="size-8 text-zinc-300" />
                                    <p>Belum ada data form yang masuk.</p>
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
        @foreach ($users as $user)
            <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-4">
                {{-- Header Card --}}
                <div class="flex items-center gap-3 border-b border-zinc-100 dark:border-zinc-800 pb-3">
                    <div class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 text-sm font-bold text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700">
                        {{ substr($user->name, 0, 2) }}
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $user->name }}</span>
                        <span class="text-xs text-zinc-500 truncate">{{ $user->email }}</span>
                    </div>
                </div>

                {{-- Content --}}
                <div class="flex justify-between items-center bg-zinc-50 dark:bg-zinc-800/50 p-3 rounded-lg">
                    <span class="text-xs text-zinc-500">Total Form Diisi</span>
                    <flux:badge color="zinc">{{ $user->muslimun_responses_count }} Form</flux:badge>
                </div>

                {{-- Action --}}
                <button wire:click="openDetail({{ $user->id }})" class="w-full flex items-center justify-center gap-2 py-2.5 bg-primary-50 dark:bg-primary-900/20 text-primary-600 dark:text-primary-400 rounded-lg text-xs font-bold transition-colors">
                    <flux:icon.eye class="size-4" />
                    Lihat Detail Data
                </button>
            </div>
        @endforeach

        {{-- Empty State Mobile --}}
        @if ($users->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-8 text-center bg-zinc-50 dark:bg-zinc-800/50">
                <flux:icon.users class="size-8 text-zinc-400 mx-auto mb-3" />
                <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Data Kosong</h3>
                <p class="text-zinc-500 text-sm">Belum ada data form yang masuk.</p>
            </div>
        @endif
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $users->links() }}
    </div>

    {{-- MODAL DETAIL RESPONS --}}
    {{-- Menggunakan flux:modal agar tidak memicu form submit ke 'store' --}}
    <flux:modal wire:model="detailModalOpen" class="!min-w-[600px] lg:!min-w-[900px]">
        <div class="flex flex-col h-full space-y-6">

            {{-- Header Modal --}}
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Detail Pengisian Form</h2>
                <p class="text-sm text-zinc-500">Melihat jawaban form yang dikirim oleh user.</p>
            </div>

            @if($selectedUser)
                <div class="flex items-center gap-4 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <div class="size-12 rounded-full bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 flex items-center justify-center font-bold text-lg text-zinc-700 dark:text-zinc-200 shadow-sm">
                        {{ substr($selectedUser->name, 0, 2) }}
                    </div>
                    <div>
                        <h3 class="font-bold text-lg text-zinc-900 dark:text-white leading-tight">{{ $selectedUser->name }}</h3>
                        <p class="text-sm text-zinc-500">{{ $selectedUser->email }}</p>
                    </div>
                </div>

                <div class="space-y-4 max-h-[60vh] overflow-y-auto pr-2 custom-scrollbar">
                    @foreach($userResponses as $response)
                        <div class="border border-zinc-200 dark:border-zinc-700 rounded-xl overflow-hidden bg-white dark:bg-zinc-900" x-data="{ expanded: false }">
                            {{-- Header Accordion --}}
                            <button @click="expanded = !expanded" class="w-full flex items-center justify-between p-4 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition duration-200">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="font-bold text-sm text-zinc-900 dark:text-white">{{ $response->form->title }}</span>
                                    <div class="flex items-center gap-1.5 text-xs text-zinc-500">
                                        <flux:icon.calendar class="size-3" />
                                        <span>{{ $response->created_at->format('d M Y, H:i') }}</span>
                                    </div>
                                </div>
                                <div class="size-8 rounded-lg bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-400 group-hover:text-zinc-600 transition-colors">
                                    <flux:icon icon="chevron-down" class="size-4 transition-transform duration-300" x-bind:class="expanded ? 'rotate-180' : ''" />
                                </div>
                            </button>

                            {{-- Body Accordion (Jawaban) --}}
                            <div x-show="expanded" x-collapse style="display: none;" class="bg-zinc-50/50 dark:bg-zinc-800/30 p-5 border-t border-zinc-200 dark:border-zinc-700 space-y-5">
                                @foreach($response->answers as $answer)
                                    <div class="relative pl-4 border-l-2 border-zinc-200 dark:border-zinc-700">
                                        <p class="text-xs font-bold text-zinc-500 uppercase tracking-wide mb-1.5">
                                            {{ $answer->question->question_text }}
                                        </p>
                                        <p class="text-sm text-zinc-900 dark:text-zinc-200 whitespace-pre-line leading-relaxed">
                                            {{ $answer->answer_value ?? '-' }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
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
