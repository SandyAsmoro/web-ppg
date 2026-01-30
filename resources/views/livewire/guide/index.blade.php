<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new #[Layout('components.layouts.app')] #[Title('Panduan Pengguna')] class extends Component {
    // Daftar Video Panduan
    public function videos()
    {
        return [
            [
                'title' => 'Cara Login & Mengatur Profil',
                'description' => 'Panduan dasar untuk masuk ke aplikasi dan mengubah informasi akun.',
                'youtube_id' => 'dQw4w9WgXcQ', // Ganti dengan ID video asli
                'duration' => '02:30'
            ],
            [
                'title' => 'Manajemen Data Generus',
                'description' => 'Tutorial cara menambah, mengedit, dan memfilter data generus.',
                'youtube_id' => 'tgbNymZ7vqY', // Ganti dengan ID video asli
                'duration' => '05:15'
            ],
            [
                'title' => 'Mengisi Form Muslimun',
                'description' => 'Langkah-langkah mengisi laporan form rutin bulanan.',
                'youtube_id' => 'LXb3EKWsInQ', // Ganti dengan ID video asli
                'duration' => '03:45'
            ],
            [
                'title' => 'Upload & Download Dokumen',
                'description' => 'Cara menggunakan fitur Download Area dan manajemen file.',
                'youtube_id' => 'jNQXAC9IVRw', // Ganti dengan ID video asli
                'duration' => '04:20'
            ],
        ];
    }
}; ?>

<div class="flex flex-col gap-6">

    {{-- Header --}}
    <div class="flex flex-col gap-2">
        <flux:heading size="lg" class="lg:text-xl">Panduan Pengguna</flux:heading>
        <flux:subheading>Kumpulan video tutorial penggunaan aplikasi PPG Kediri Barat.</flux:subheading>
    </div>

    {{-- Grid Video --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @foreach ($this->videos() as $video)
            <div class="flex flex-col bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden shadow-sm hover:shadow-md transition-shadow">

                {{-- Video Container (Aspect Ratio 16:9) --}}
                <div class="relative w-full aspect-video bg-zinc-100 dark:bg-zinc-800">
                    <iframe
                        class="absolute inset-0 w-full h-full"
                        src="https://www.youtube.com/embed/{{ $video['youtube_id'] }}"
                        title="{{ $video['title'] }}"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen>
                    </iframe>
                </div>

                {{-- Content --}}
                <div class="p-4 flex flex-col flex-1 gap-2">
                    <div class="flex justify-between items-start gap-2">
                        <h3 class="font-bold text-zinc-900 dark:text-zinc-100 line-clamp-2">
                            {{ $video['title'] }}
                        </h3>
                        <span class="shrink-0 text-[10px] font-medium px-2 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700">
                            {{ $video['duration'] }}
                        </span>
                    </div>

                    <p class="text-sm text-zinc-500 dark:text-zinc-400 line-clamp-2 leading-relaxed">
                        {{ $video['description'] }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Empty State (Jika Video Kosong) --}}
    @if(empty($this->videos()))
        <div class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center bg-zinc-50 dark:bg-zinc-800/50">
            <flux:icon.video-camera class="size-10 text-zinc-400 mx-auto mb-3" />
            <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Belum ada panduan</h3>
            <p class="text-zinc-500 text-sm">Video tutorial akan segera ditambahkan.</p>
        </div>
    @endif

</div>
