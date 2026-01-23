<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">

<head>
    @include('partials.head')
</head>
{{-- Hapus class 'dark' dan hapus background dark mode --}}

<body class="h-full font-sans antialiased text-zinc-900 bg-white">
    <div class="w-full min-h-screen lg:grid lg:grid-cols-2">

        {{-- Sidebar Kiri: Tetap Gelap (Brand Identity) --}}
        <div class="hidden lg:flex relative flex-col justify-between bg-primary p-12 text-white overflow-hidden">

            {{-- Background Effects --}}
            <div class="absolute inset-0 w-full h-full pointer-events-none">
                <div
                    class="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-primary/30 rounded-full mix-blend-screen filter blur-[120px]">
                </div>
                <div
                    class="absolute bottom-[-10%] left-[-5%] w-[400px] h-[400px] bg-purple-600/20 rounded-full mix-blend-screen filter blur-[100px]">
                </div>
                <div class="absolute inset-0 opacity-[0.05]"
                    style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 30px 30px;">
                </div>
            </div>

            {{-- <a href="{{ route('home') }}" class="relative z-10 flex items-center gap-3 w-fit" wire:navigate>
                    <div class="flex items-center justify-center">
                        <x-app-logo />
                    </div>
                </a> --}}

            <a href="{{ route('home') }}"
                class="relative z-10 flex items-center gap-3 w-fit transition hover:opacity-90" wire:navigate>
                <div
                    class="flex items-center justify-center p-2.5 bg-white/10 rounded-xl backdrop-blur-sm border border-white/20 shadow-sm">
                    {{-- Logo menggunakan fill-current agar mengikuti warna text-white --}}
                    <x-app-logo class="h-8 w-auto text-white fill-current" />
                </div>
            </a>

            <div class="relative z-10 my-auto py-12">
                <h1 class="text-4xl font-extrabold leading-tight text-white">
                    Berakhlakul Karimah, <br>
                    Alim Faqih dan Mandiri
                </h1>
                <span class="text-zinc-200 text-2xl font-extrabold leading-tight">#ProfesionalReligius</span>

                <p class="text-zinc-200 text-lg leading-relaxed max-w-md mt-6 border-l-4 border-white pl-4">
                    Manajemen sistem informasi untuk mendukung pembinaan generasi penerus yang lebih terorganisir,
                    efektif, dan modern.
                </p>
            </div>

            <div
                class="relative z-10 flex justify-between items-center text-xs text-blue-200 border-t border-white/10 pt-6">
                <span>&copy; {{ date('Y') }} PPG Kediri Barat. All rights reserved.</span>
                <span class="font-mono opacity-80">#ProfesionalReligius</span>
            </div>
        </div>

        {{-- Form Area Kanan: Light Mode Only --}}
        <div class="flex flex-col items-center justify-center px-6 py-12 lg:px-16 relative bg-white">

            {{-- Mobile Header (Logo muncul di atas form pada layar HP) --}}
            <div class="lg:hidden w-full max-w-[400px] mb-4 text-center">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3" wire:navigate>
                    {{-- Logo --}}
                    <div>
                        <x-app-logo-login class="h-18 w-auto text-primary" />
                    </div>

                    {{-- Teks (Rata Kiri) --}}
                    {{-- <div class="text-left">
                        <h2 class="text-lg font-bold text-zinc-900 leading-tight">PPG Kediri Barat</h2>
                        <p class="text-[10px] text-zinc-500 uppercase tracking-widest font-semibold">Admin Panel</p>
                    </div> --}}
                </a>
            </div>

            {{-- Container Form --}}
            <div class="w-full max-w-[400px] space-y-6">
                {{ $slot }}
            </div>

            {{-- Footer Mobile --}}
            <div class="lg:hidden mt-8 text-center text-xs text-zinc-400">
                &copy; {{ date('Y') }} PPG Kediri Barat.
            </div>
        </div>
    </div>

    @fluxScripts
</body>

</html>
