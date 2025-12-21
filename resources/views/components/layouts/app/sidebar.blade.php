<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>

<body class="h-screen overflow-hidden bg-white dark:bg-zinc-800">

{{-- ================= SIDEBAR ================= --}}
<flux:sidebar
    stashable
    class="
        fixed inset-y-0 left-0 z-40
        w-72
        flex flex-col
        bg-zinc-50 dark:bg-zinc-900
        border-e border-zinc-200 dark:border-zinc-700
        transform transition-transform
        data-[state=closed]:-translate-x-full
        lg:translate-x-0
    "
>

    {{-- ===== SIDEBAR HEADER (TIDAK SCROLL) ===== --}}
    <div class="shrink-0 px-4 pt-4 pb-3">
        <a href="{{ route('dashboard') }}"
           class="mt-3 flex items-center gap-2"
           wire:navigate>
            <div class="flex items-center justify-center p-1.5 rounded-xl bg-white shadow-sm ring-1 ring-zinc-200 dark:bg-zinc-800 dark:ring-zinc-700">
                <x-app-logo-icon class="size-6 text-primary" />
            </div>
            <div class="flex flex-col">
                <span class="font-bold text-sm text-zinc-900 dark:text-white">
                    PPG KEDIRI BARAT
                </span>
                <span class="text-[10px] text-zinc-500 dark:text-zinc-400">
                    Admin Panel
                </span>
            </div>
        </a>
    </div>

    {{-- ===== MENU SCROLLABLE (INI KUNCI) ===== --}}
    <div class="flex-1 overflow-y-auto px-2">

        <flux:navlist variant="outline">

            {{-- PLATFORM --}}
            <flux:navlist.group heading="Platform">
                <flux:navlist.item
                    icon="home"
                    :href="route('dashboard')"
                    :current="request()->routeIs('dashboard')"
                    wire:navigate>
                    Dashboard
                </flux:navlist.item>
            </flux:navlist.group>

            @role('super-admin')

            {{-- ADMIN --}}
            <flux:navlist.group heading="Administrator" class="mt-4">
                <flux:navlist.item
                    icon="users"
                    :href="route('users.index')"
                    :current="request()->routeIs('users.*')"
                    wire:navigate>
                    User Management
                </flux:navlist.item>
            </flux:navlist.group>

            {{-- LANDING PAGE --}}
            <flux:navlist.group heading="Landing Page" class="mt-4">
                <flux:navlist.item icon="megaphone" href="#" wire:navigate>
                    Hero & Banner
                </flux:navlist.item>

                <flux:navlist.item icon="chart-bar" href="#" wire:navigate>
                    Statistik Generus
                </flux:navlist.item>

                <flux:navlist.item icon="calendar-days" href="#" wire:navigate>
                    Agenda & Pengumuman
                </flux:navlist.item>

                <flux:navlist.item icon="phone" href="#" wire:navigate>
                    Kontak & Peta
                </flux:navlist.item>
            </flux:navlist.group>

            {{-- CMS --}}
            <flux:navlist.group heading="Content Management" class="mt-4">
                <flux:navlist.item icon="newspaper" href="#" wire:navigate>
                    Berita & Artikel
                </flux:navlist.item>

                <flux:navlist.item icon="photo" href="#" wire:navigate>
                    Galeri Kegiatan
                </flux:navlist.item>

                <flux:navlist.item icon="arrow-down-tray" href="#" wire:navigate>
                    Download Area
                </flux:navlist.item>

                <flux:navlist.item icon="video-camera" href="#" wire:navigate>
                    Video Tutorial
                </flux:navlist.item>
            </flux:navlist.group>

            {{-- PROFILE MANAGEMENT (MENU BARU) --}}
            <flux:navlist.group heading="Profile Management" class="mt-4">
                <flux:navlist.item icon="information-circle" href="#" wire:navigate>
                    Tentang Kami
                </flux:navlist.item>

                <flux:navlist.item icon="identification" href="#" wire:navigate>
                    Struktur Pengurus
                </flux:navlist.item>

                <flux:navlist.item icon="clipboard-document-list" href="#" wire:navigate>
                    Tugas & Tanggung Jawab
                </flux:navlist.item>

                <flux:navlist.item icon="briefcase" href="#" wire:navigate>
                    Program Kerja
                </flux:navlist.item>

                <flux:navlist.item icon="map" href="#" wire:navigate>
                    Lokasi & Peta
                </flux:navlist.item>
            </flux:navlist.group>

            @endrole

        </flux:navlist>
    </div>

    {{-- ===== SIDEBAR FOOTER (TIDAK SCROLL) ===== --}}
    <div class="shrink-0 border-t border-zinc-200 dark:border-zinc-700 px-2 py-3">

        <flux:navlist variant="outline">
            <flux:navlist.item
                icon="folder-git-2"
                href="https://github.com/laravel/livewire-starter-kit"
                target="_blank">
                Repository
            </flux:navlist.item>

            <flux:navlist.item
                icon="book-open-text"
                href="https://laravel.com/docs/starter-kits#livewire"
                target="_blank">
                Documentation
            </flux:navlist.item>
        </flux:navlist>

        {{-- PROFILE --}}
        <flux:dropdown class="hidden lg:block mt-3" position="bottom" align="start">
            <flux:profile
                :name="auth()->user()->name"
                :initials="auth()->user()->initials()"
                icon:trailing="chevrons-up-down"
            />

            <flux:menu class="w-[220px]">
                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                    Settings
                </flux:menu.item>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <flux:menu.item
                        as="button"
                        type="submit"
                        icon="arrow-right-start-on-rectangle"
                        class="w-full">
                        Log Out
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>

    </div>

</flux:sidebar>

{{-- ================= HEADER MOBILE ================= --}}
<flux:header class="lg:hidden">
    <flux:sidebar.toggle icon="bars-2" inset="left" />
    <flux:spacer />
</flux:header>

{{-- ================= MAIN CONTENT ================= --}}
<main
    class="
        h-screen
        overflow-y-auto
        pt-16 lg:pt-0
        lg:ml-72
    "
>
    <flux:main>
        {{ $slot }}
    </flux:main>
</main>

@fluxScripts
</body>
</html>
