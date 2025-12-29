<nav x-data="{
    open: false,
    scrolled: false
}" @scroll.window="scrolled = (window.pageYOffset > 20)" {{-- Navbar Desktop: Tetap menggunakan Primary karena teks putih --}}
    :class="scrolled ? 'bg-zinc-600 border-b border-white/10 shadow-lg' : 'bg-transparent border-transparent'"
    class="fixed w-full z-50 top-0 start-0 transition-all duration-300 ease-in-out">

    {{-- 1. Tambahkan Style Custom untuk Hide Scrollbar --}}
    <style>
        /* Hide scrollbar for Chrome, Safari and Opera */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        /* Hide scrollbar for IE, Edge and Firefox */
        .no-scrollbar {
            -ms-overflow-style: none;
            /* IE and Edge */
            scrollbar-width: none;
            /* Firefox */
        }
    </style>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <a href="{{ route('home') }}">
                <div class="flex-shrink-0 flex items-center gap-2">
                    <x-app-logo />
                </div>
            </a>

            {{-- Menu Desktop --}}
            <button @click="open = true" type="button"
                class="p-2 rounded-md text-white hover:bg-white/10 focus:outline-none transition-colors">
                <span class="sr-only">Open menu</span>
                <svg class="h-6 w-6 drop-shadow-md" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Overlay --}}
    <div x-show="open" x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-zinc-900/80 z-40 backdrop-blur-sm"
        @click="open = false" style="display: none;">
    </div>

    {{-- Sidebar Mobile --}}
    {{-- 2. Tambahkan class 'no-scrollbar' di sini --}}
    <div x-show="open" x-transition:enter="transition ease-in-out duration-300 transform"
        x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in-out duration-300 transform" x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed top-0 left-0 bottom-0 w-80 bg-zinc-50 border-r border-zinc-200 z-50 shadow-2xl overflow-y-auto no-scrollbar"
        style="display: none;">

        <div class="px-6 py-4 flex items-center justify-between border-b border-zinc-200 h-16">
            {{-- Text Zinc-700 (Brand Dark) --}}
            <span class="text-xl font-bold text-zinc-700">Menu</span>
            <button @click="open = false" type="button" class="text-zinc-500 hover:text-primary transition">
                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="px-4 py-6 space-y-2">

            {{-- Inactive: text-zinc-700 hover:bg-zinc-100 (Secondary BG) --}}
            <a href="{{ route('home') }}" wire:navigate
                class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('home') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                Home
            </a>

            @php
                $isProfileActive =
                    request()->routeIs('about') ||
                    request()->routeIs('location') ||
                    request()->routeIs('structure') ||
                    request()->routeIs('duties') ||
                    request()->routeIs('program');
            @endphp
            <div x-data="{ expanded: {{ $isProfileActive ? 'true' : 'false' }} }">
                <button @click="expanded = !expanded"
                    class="flex items-center justify-between w-full px-4 py-3 rounded-lg text-base font-medium transition {{ $isProfileActive ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                    <span>Profile</span>
                    <svg :class="expanded ? 'rotate-180' : ''" class="w-4 h-4 transition-transform duration-200"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="expanded" class="space-y-1 pl-4 mt-1">

                    {{-- <a href="{{ route('about') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('about') ? 'text-primary bg-zinc-100 border border-zinc-200' : 'text-zinc-600 hover:text-primary hover:bg-zinc-100' }}">
                        Tentang
                    </a> --}}

                    <a href="{{ route('structure') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('structure') ? 'text-primary bg-zinc-100 border border-zinc-200' : 'text-zinc-600 hover:text-primary hover:bg-zinc-100' }}">
                        Struktur Pengurus
                    </a>

                    <a href="{{ route('duties') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('duties') ? 'text-primary bg-zinc-100 border border-zinc-200' : 'text-zinc-600 hover:text-primary hover:bg-zinc-100' }}">
                        Tugas Pengurus
                    </a>

                    <a href="{{ route('program') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('program') ? 'text-primary bg-zinc-100 border border-zinc-200' : 'text-zinc-600 hover:text-primary hover:bg-zinc-100' }}">
                        Program Kerja
                    </a>

                    <a href="{{ route('location') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('location') ? 'text-primary bg-zinc-100 border border-zinc-200' : 'text-zinc-600 hover:text-primary hover:bg-zinc-100' }}">
                        Lokasi
                    </a>
                </div>
            </div>

            @php
                $isMediaActive =
                    request()->routeIs('gallery') || request()->routeIs('video') || request()->routeIs('activity');
            @endphp
            <div x-data="{ expanded: {{ $isMediaActive ? 'true' : 'false' }} }">
                <button @click="expanded = !expanded"
                    class="flex items-center justify-between w-full px-4 py-3 rounded-lg text-base font-medium transition {{ $isMediaActive ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                    <span>Media</span>
                    <svg :class="expanded ? 'rotate-180' : ''" class="w-4 h-4 transition-transform duration-200"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="expanded" class="space-y-1 pl-4 mt-1">
                    <a href="{{ route('gallery') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('gallery') ? 'text-primary bg-zinc-100 border border-zinc-200' : 'text-zinc-600 hover:text-primary hover:bg-zinc-100' }}">
                        Galeri
                    </a>
                    <a href="{{ route('activity') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('video-activity') ? 'text-primary bg-zinc-100 border border-zinc-200' : 'text-zinc-600 hover:text-primary hover:bg-zinc-100' }}">
                        Video Kegiatan
                    </a>
                    <a href="{{ route('video') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('video') ? 'text-primary bg-zinc-100 border border-zinc-200' : 'text-zinc-600 hover:text-primary hover:bg-zinc-100' }}">
                        Video Pembelajaran
                    </a>
                </div>
            </div>

            @php
                $isMediaActive =
                    request()->routeIs('classes') || request()->routeIs('gun') || request()->routeIs('tahfidz');
            @endphp
            <div x-data="{ expanded: {{ $isMediaActive ? 'true' : 'false' }} }">
                <button @click="expanded = !expanded"
                    class="flex items-center justify-between w-full px-4 py-3 rounded-lg text-base font-medium transition {{ $isMediaActive ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                    <span>Daftar Kelas</span>
                    <svg :class="expanded ? 'rotate-180' : ''" class="w-4 h-4 transition-transform duration-200"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="expanded" class="space-y-1 pl-4 mt-1">
                    <a href="{{ route('classes') }}" wire:navigate @click="open = false"
                        class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('classes') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                        Data Generus
                    </a>
                    <a href="{{ route('classes') }}" wire:navigate @click="open = false"
                        class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('classes') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                        Generus Unggulan
                    </a>
                    <a href="{{ route('classes') }}" wire:navigate @click="open = false"
                        class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('classes') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                        Generus Tahfidz
                    </a>
                </div>

                <a href="{{ route('download') }}" wire:navigate @click="open = false"
                    class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('download') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                    Download
                </a>
                <a href="{{ route('news.index') }}" wire:navigate @click="open = false"
                    class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('news.index') || request()->routeIs('news.show') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-zinc-700 hover:text-primary hover:bg-zinc-100' }}">
                    Artikel Kegiatan
                </a>

                <div class="border-t border-zinc-200 my-4 pt-4">
                    <a href="{{ route('login') }}"
                        class="block px-4 py-3 rounded-lg text-base font-medium text-zinc-700 hover:text-primary hover:bg-zinc-100 transition">
                        Sign In
                    </a>
                </div>
        </nav>
    </div>
</nav>
