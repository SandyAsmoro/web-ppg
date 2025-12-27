<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new #[Layout('components.layouts.landing')] #[Title('Download Area - PPG Kediri Barat')] class extends Component {
    // MOCK DATA...
    public $files = [
        [
            'title' => 'Formulir Pendaftaran Santri Baru 2025',
            'category' => 'Administrasi',
            'type' => 'pdf',
            'size' => '1.2 MB',
            'date' => '10 Jan 2025',
            'url' => '#',
        ],
        [
            'title' => 'Juklak & Juknis Festival Anak Sholeh (FAS)',
            'category' => 'Panduan',
            'type' => 'pdf',
            'size' => '3.5 MB',
            'date' => '15 Feb 2025',
            'url' => '#',
        ],
        [
            'title' => 'Template Laporan Keuangan Bulanan',
            'category' => 'Keuangan',
            'type' => 'xlsx',
            'size' => '500 KB',
            'date' => '01 Mar 2025',
            'url' => '#',
        ],
        [
            'title' => 'Materi Kurikulum Cabe Rawit (Jilid 1-3)',
            'category' => 'Kurikulum',
            'type' => 'docx',
            'size' => '2.1 MB',
            'date' => '20 Mar 2025',
            'url' => '#',
        ],
        [
            'title' => 'Surat Edaran Kegiatan Ramadhan',
            'category' => 'Surat',
            'type' => 'pdf',
            'size' => '800 KB',
            'date' => '01 Apr 2025',
            'url' => '#',
        ],
        [
            'title' => 'Proposal Pembangunan Gedung Sekretariat',
            'category' => 'Proposal',
            'type' => 'pdf',
            'size' => '5.0 MB',
            'date' => '10 Mei 2025',
            'url' => '#',
        ],
    ];
}; ?>

<div>
    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div
                class="absolute bottom-[20%] left-[40%] w-96 h-96 bg-green-500 rounded-full mix-blend-screen filter blur-[100px]">
            </div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Dokumen</span>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Download Area</h1>
            {{-- Text: zinc-200 --}}
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Unduh berbagai dokumen resmi, formulir, panduan, dan materi pembelajaran untuk kebutuhan organisasi.
            </p>
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50 min-h-screen" x-data="{ search: '' }">
        <div class="container mx-auto px-6">

            <div class="max-w-xl mx-auto mb-12 relative">
                <input x-model="search" type="text" placeholder="Cari nama dokumen..."
                    class="w-full pl-12 pr-4 py-4 rounded-xl border border-zinc-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="h-6 w-6 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($files as $file)
                    <div x-show="search === '' || '{{ strtolower($file['title']) }}'.includes(search.toLowerCase())"
                        x-transition.duration.300ms
                        class="bg-white p-6 rounded-2xl border border-zinc-200 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-300 group flex flex-col h-full">
                        <div class="flex justify-between items-start mb-4">
                            <div
                                class="w-12 h-12 rounded-lg flex items-center justify-center
                                {{ $file['type'] == 'pdf'
                                    ? 'bg-red-100 text-red-600'
                                    : ($file['type'] == 'xlsx'
                                        ? 'bg-green-100 text-green-600'
                                        : ($file['type'] == 'docx'
                                            ? 'bg-blue-100 text-blue-600'
                                            : 'bg-zinc-100 text-zinc-600')) }}">

                                @if ($file['type'] == 'pdf')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                @elseif($file['type'] == 'xlsx')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                @elseif($file['type'] == 'docx')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                @endif
                            </div>

                            {{-- Badge Type: bg-zinc-100 --}}
                            <span class="text-xs font-bold uppercase text-zinc-400 bg-zinc-100 px-2 py-1 rounded">
                                {{ $file['type'] }}
                            </span>
                        </div>

                        <div class="mb-2">
                            <span class="text-xs font-semibold text-primary mb-1 block">{{ $file['category'] }}</span>
                            {{-- Title: zinc-700 --}}
                            <h3
                                class="text-lg font-bold text-zinc-700 leading-snug group-hover:text-primary transition-colors">
                                {{ $file['title'] }}
                            </h3>
                        </div>

                        {{-- Footer Card: Border zinc-200 --}}
                        <div
                            class="mt-auto pt-4 border-t border-zinc-200 flex items-center justify-between text-sm text-zinc-500">
                            <span class="flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                {{ $file['date'] }}
                            </span>
                            <span>{{ $file['size'] }}</span>
                        </div>

                        {{-- Button: bg-zinc-100 (Secondary BG) --}}
                        <a href="{{ $file['url'] }}"
                            class="mt-4 w-full block text-center bg-zinc-100 hover:bg-primary hover:text-white text-zinc-700 font-semibold py-2 rounded-lg transition-all duration-300 border border-zinc-200 hover:border-primary">
                            Download
                        </a>
                    </div>
                @endforeach
            </div>

            <div x-show="$el.querySelectorAll('.grid > div[x-show=\'true\']').length === 0" style="display: none;"
                class="text-center py-10 w-full">
                <p class="text-zinc-400">Dokumen tidak ditemukan.</p>
            </div>

        </div>
    </section>
</div>
