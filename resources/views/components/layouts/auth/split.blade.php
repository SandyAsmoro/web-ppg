<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">
    <head>
        @include('partials.head')
    </head>
    {{-- Hapus class 'dark' dan hapus background dark mode --}}
    <body class="h-full font-sans antialiased text-zinc-900 bg-white">
        <div class="w-full min-h-screen lg:grid lg:grid-cols-2">

            {{-- Sidebar Kiri: Tetap Gelap (Brand Identity) --}}
            <div class="hidden lg:flex relative flex-col justify-between bg-zinc-700 p-12 text-white overflow-hidden">

                {{-- Background Effects --}}
                <div class="absolute inset-0 w-full h-full pointer-events-none">
                    <div class="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-primary/30 rounded-full mix-blend-screen filter blur-[120px]"></div>
                    <div class="absolute bottom-[-10%] left-[-5%] w-[400px] h-[400px] bg-purple-600/20 rounded-full mix-blend-screen filter blur-[100px]"></div>
                    <div class="absolute inset-0 opacity-[0.05]" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 30px 30px;"></div>
                </div>

                <a href="{{ route('home') }}" class="relative z-10 flex items-center gap-3 w-fit" wire:navigate>
                    <div class="flex items-center justify-center">
                        <x-app-logo />
                    </div>
                </a>

                <div class="relative z-10 my-auto py-12">
                    <h1 class="text-4xl font-extrabold leading-tight text-white">
                        Berakhlakul Karimah, <br>
                        Alim Faqih dan Mandiri
                    </h1>
                    <span class="text-zinc-200 text-2xl font-extrabold leading-tight">#ProfesionalReligius</span>

                    <p class="text-zinc-200 text-lg leading-relaxed max-w-md mt-6 border-l-4 border-primary pl-4">
                        Manajemen sistem informasi untuk mendukung pembinaan generasi penerus yang lebih terorganisir, efektif, dan modern.
                    </p>
                </div>

                <div class="relative z-10 text-sm text-zinc-300">
                    &copy; {{ date('Y') }} PPG Kediri Barat. All rights reserved.
                </div>
            </div>

            {{-- Form Area Kanan: Light Mode Only --}}
            <div class="flex flex-col items-center justify-center px-6 py-12 lg:px-8 relative bg-white">
                <a href="{{ route('home') }}" class="lg:hidden flex flex-col items-center gap-2 mb-8" wire:navigate>
                    <div class="flex items-center">
                        <x-app-logo class="h-16 w-auto" />
                    </div>
                    <span class="font-bold text-zinc-700 text-xl">PPG Kediri Barat</span>
                </a>

                <div class="w-full max-w-[400px] space-y-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
