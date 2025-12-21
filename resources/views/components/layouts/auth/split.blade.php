<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">
    <head>
        @include('partials.head')
    </head>
    <body class="h-full font-sans antialiased text-gray-900 bg-white dark:bg-zinc-950">
        <div class="w-full min-h-screen lg:grid lg:grid-cols-2">

            <div class="hidden lg:flex relative flex-col justify-between bg-[#0B1120] p-12 text-white overflow-hidden">

                <div class="absolute inset-0 w-full h-full pointer-events-none">
                    <div class="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-blue-600/20 rounded-full mix-blend-screen filter blur-[120px]"></div>
                    <div class="absolute bottom-[-10%] left-[-5%] w-[400px] h-[400px] bg-purple-600/10 rounded-full mix-blend-screen filter blur-[100px]"></div>
                    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 30px 30px;"></div>
                </div>

                <a href="{{ route('home') }}" class="relative z-10 flex items-center gap-3 w-fit" wire:navigate>
                    {{-- <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary text-white font-bold shadow-lg shadow-primary/30">
                        <x-app-logo-icon class="w-6 h-6 fill-current" />
                    </div> --}}

                    <div class="flex items-center">
                        <img src="{{ asset('images/logo.svg') }}" alt="Logo" class="h-8 w-auto">
                    </div>
                    <span class="text-xl font-bold tracking-wide">PPG Kediri Barat</span>
                </a>

                <div class="relative z-10 my-auto py-12">
                    <h1 class="text-4xl font-extrabold leading-tight">
                        Berakhlakul Karimah, <br>
                        Alim Faqih dan Mandiri
                    </h1>
                    <span class="text-primary text-2xl font-extrabold leading-tight">#ProfesionalReligius</span>
                    <p class="text-zinc-400 text-lg leading-relaxed max-w-md mt-4">
                        Manajemen sistem informasi untuk mendukung pembinaan generasi penerus yang lebih terorganisir, efektif, dan modern.
                    </p>
                </div>

                <div class="relative z-10 text-sm text-zinc-500">
                    &copy; {{ date('Y') }} PPG Kediri Barat. All rights reserved.
                </div>
            </div>

            <div class="flex flex-col items-center justify-center px-6 py-12 lg:px-8 relative">
                <a href="{{ route('home') }}" class="lg:hidden flex flex-col items-center gap-2 mb-8" wire:navigate>
                    <div class="flex items-center">
                        <img src="{{ asset('images/logo.svg') }}" alt="Logo" class="h-24 w-auto">
                    </div>
                    <span class="font-bold text-zinc-900">PPG Kediri Barat</span>
                </a>

                <div class="w-full max-w-[400px] space-y-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
