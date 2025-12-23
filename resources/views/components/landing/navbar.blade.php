<nav x-data="{
    open: false,
    scrolled: false
}" @scroll.window="scrolled = (window.pageYOffset > 20)"
    :class="scrolled ? 'bg-[#14539a] border-b border-white/10 shadow-lg' : 'bg-transparent border-transparent'"
    class="fixed w-full z-50 top-0 start-0 transition-all duration-300 ease-in-out">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <div class="flex-shrink-0 flex items-center gap-2">
                <div class="flex items-center gap-2">
                    <img src="{{ asset('images/logo.svg') }}" alt="Logo" class="h-8 w-auto">
                </div>
                <span class="font-bold text-xl text-white tracking-wide shadow-black/50 drop-shadow-md">
                    PPG KEDIRI BARAT
                </span>
            </div>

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

    <div x-show="open" x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-black/80 z-40 backdrop-blur-sm" @click="open = false"
        style="display: none;">
    </div>

    <div x-show="open" x-transition:enter="transition ease-in-out duration-300 transform"
        x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in-out duration-300 transform" x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed top-0 left-0 bottom-0 w-80 bg-[#ffffff] border-r border-white/10 z-50 shadow-2xl overflow-y-auto"
        style="display: none;">

        <div class="px-6 py-4 flex items-center justify-between border-b border-white/10 h-16">
            <span class="text-xl font-bold text-gray-600">Menu</span>
            <button @click="open = false" type="button" class="text-gray-600 hover:text-black transition">
                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="px-4 py-6 space-y-2">

            <a href="{{ route('home') }}" wire:navigate
                class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('home') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                Home
            </a>

            @php
                // Cek apakah salah satu sub-menu Profile sedang aktif
                $isProfileActive =
                    request()->routeIs('about') ||
                    request()->routeIs('location') ||
                    request()->routeIs('structure') ||
                    request()->routeIs('duties') ||
                    request()->routeIs('program');
            @endphp
            <div x-data="{ expanded: {{ $isProfileActive ? 'true' : 'false' }} }">
                <button @click="expanded = !expanded"
                    class="flex items-center justify-between w-full px-4 py-3 rounded-lg text-base font-medium transition {{ $isProfileActive ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                    <span>Profile</span>
                    <svg :class="expanded ? 'rotate-180' : ''" class="w-4 h-4 transition-transform duration-200"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="expanded" class="space-y-1 pl-4 mt-1">

                    <a href="{{ route('about') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('about') ? 'text-primary bg-primary/10 border border-primary/20' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                        Tentang
                    </a>

                    <a href="{{ route('location') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('location') ? 'text-primary bg-primary/10 border border-primary/20' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                        Lokasi
                    </a>

                    <a href="{{ route('structure') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('structure') ? 'text-primary bg-primary/10 border border-primary/20' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                        Struktur Pengurus
                    </a>

                    <a href="{{ route('duties') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('duties') ? 'text-primary bg-primary/10 border border-primary/20' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                        Tugas Pengurus
                    </a>

                    <a href="{{ route('program') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('program') ? 'text-primary bg-primary/10 border border-primary/20' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                        Program Kerja
                    </a>
                </div>
            </div>

            @php
                // Cek apakah sub-menu Media aktif (Ganti nama route sesuai nanti jika sudah dibuat)
                $isMediaActive =
                    request()->routeIs('gallery') || request()->routeIs('video') || request()->routeIs('classes');
            @endphp
            <div x-data="{ expanded: {{ $isMediaActive ? 'true' : 'false' }} }">
                <button @click="expanded = !expanded"
                    class="flex items-center justify-between w-full px-4 py-3 rounded-lg text-base font-medium transition {{ $isMediaActive ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                    <span>Media</span>
                    <svg :class="expanded ? 'rotate-180' : ''" class="w-4 h-4 transition-transform duration-200"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="expanded" class="space-y-1 pl-4 mt-1">
                    <a href="{{ route('gallery') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('gallery') ? 'text-primary bg-primary/10 border border-primary/20' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                        Galeri
                    </a>
                    <a href="#video" @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 transition">
                        Video Kegiatan
                    </a>
                    <a href="{{ route('video') }}" wire:navigate @click="open = false"
                        class="block px-4 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('video') ? 'text-primary bg-primary/10 border border-primary/20' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                        Video Pembelajaran
                    </a>
                </div>
            </div>

            <a href="#kelas" @click="open = false"
                        class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('kelas') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                        Daftar Kelas
                    </a>

            <a href="{{ route('download') }}" wire:navigate @click="open = false"
                class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('download') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                Download
            </a>
            <a href="{{ route('news.index') }}" wire:navigate @click="open = false"
                class="block px-4 py-3 rounded-lg text-base font-medium transition {{ request()->routeIs('news.index') || request()->routeIs('news.show') ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-gray-600 hover:text-black hover:bg-white/5' }}">
                Berita
            </a>

            <div class="border-t border-white/10 my-4 pt-4">
                <a href="{{ route('login') }}"
                    class="block px-4 py-3 rounded-lg text-base font-medium text-gray-600 hover:text-black hover:bg-white/5 transition">
                    Sign In
                </a>
            </div>
        </nav>
    </div>
</nav>
