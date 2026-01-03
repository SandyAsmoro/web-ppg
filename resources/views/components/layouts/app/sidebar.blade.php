<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')

    <style>
        body {
            padding-right: 0 !important;
            overflow: hidden !important;
            /* Memastikan body tetap tidak scroll */
        }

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
</head>

<body class="h-screen overflow-hidden bg-white dark:bg-zinc-800 p-0">

    {{-- ================= SIDEBAR ================= --}}
    <flux:sidebar stashable
        class="
        fixed inset-y-0 left-0 z-40
        w-72
        flex flex-col
        bg-zinc-50 dark:bg-zinc-900
        border-e border-zinc-200 dark:border-zinc-700
        transform transition-transform
        data-[state=closed]:-translate-x-full
        lg:translate-x-0
    ">

        {{-- ===== SIDEBAR HEADER (TIDAK SCROLL) ===== --}}
        <div class="shrink-0 px-4 pt-4 pb-3">
            <a href="{{ route('dashboard') }}" class="mt-3 flex items-center gap-2" wire:navigate>
                <div
                    class="flex items-center justify-center p-1.5 rounded-xl bg-white shadow-sm ring-1 ring-zinc-200 dark:bg-zinc-800 dark:ring-zinc-700">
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
        <div class="flex-1 overflow-y-auto no-scrollbar px-2">

            <flux:navlist variant="outline">

                {{-- PLATFORM --}}
                <flux:navlist.group heading="Platform">
                    <flux:navlist.item icon="home" :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')" wire:navigate>
                        Dashboard
                    </flux:navlist.item>
                </flux:navlist.group>

                @role('super-admin')
                    {{-- ADMIN --}}
                    <flux:navlist.group heading="Administrator" expandable class="mt-4">
                        <flux:navlist.item icon="users" :href="route('users.index')"
                            :current="request()->routeIs('users.*')" wire:navigate>
                            User Management
                        </flux:navlist.item>

                        <flux:navlist.item icon="shield-check" :href="route('roles.index')"
                            :current="request()->routeIs('roles.*')" wire:navigate>
                            Role Management
                        </flux:navlist.item>

                        <flux:navlist.item icon="lock-closed" :href="route('permissions.index')"
                            :current="request()->routeIs('permissions.*')" wire:navigate>
                            Permission Management
                        </flux:navlist.item>
                    </flux:navlist.group>

                    {{-- CMS --}}
                    <flux:navlist.group heading="Content Management" expandable class="mt-4">
                        <flux:navlist.item icon="calendar-days" :href="route('agendas.index')"
                            :current="request()->routeIs('agendas.*')" wire:navigate>
                            Agenda & Pengumuman
                        </flux:navlist.item>

                        <flux:navlist.item icon="newspaper" :href="route('article-management.index')"
                            :current="request()->routeIs('article-management.*')" wire:navigate>
                            Artikel
                        </flux:navlist.item>

                        <flux:navlist.item icon="photo" :href="route('gallery-management.index')"
                            :current="request()->routeIs('gallery-management.*')" wire:navigate>
                            Galeri Kegiatan
                        </flux:navlist.item>

                        <flux:navlist.item icon="arrow-down-tray" :href="route('file-management.index')"
                            :current="request()->routeIs('file-management.*')" wire:navigate>

                            <div class="flex w-full items-center justify-between">
                                <span>Download Area</span>

                                {{-- Panggil Komponen Badge Real-time di sini --}}
                                <livewire:layout.download-badge />
                            </div>

                        </flux:navlist.item>

                        <flux:navlist.item icon="video-camera" :href="route('activity-management.index')"
                            :current="request()->routeIs('activity-management.*')" wire:navigate>
                            Video Kegiatan
                        </flux:navlist.item>

                        <flux:navlist.item icon="academic-cap" :href="route('video-management.index')"
                            :current="request()->routeIs('video-management.*')" wire:navigate>
                            Video Tutorial
                        </flux:navlist.item>
                    </flux:navlist.group>

                    {{-- PROFILE MANAGEMENT --}}
                    <flux:navlist.group heading="Profile Management" expandable class="mt-4">
                        {{-- <flux:navlist.item icon="information-circle" href="#" wire:navigate>
                            Tentang Kami
                        </flux:navlist.item> --}}

                        <flux:navlist.item icon="identification" :href="route('structure-management.index')"
                            :current="request()->routeIs('structure-management.*')" wire:navigate>
                            Struktur Pengurus
                        </flux:navlist.item>

                        <flux:navlist.item icon="clipboard-document-list" :href="route('duty-management.index')"
                            :current="request()->routeIs('duty-management.*')" wire:navigate>
                            Tugas & Tanggung Jawab
                        </flux:navlist.item>

                        <flux:navlist.item icon="briefcase" :href="route('program-management.index')"
                            :current="request()->routeIs('program-management.*')" wire:navigate>
                            Program Kerja
                        </flux:navlist.item>

                        <flux:navlist.item icon="map" :href="route('location-management.index')"
                            :current="request()->routeIs('location-management.*')" wire:navigate>
                            Lokasi & Peta
                        </flux:navlist.item>
                    </flux:navlist.group>

                    {{-- GENERUS MANAGEMENT --}}
                    <flux:navlist.group heading="Generus Management" expandable class="mt-4">
                        <flux:navlist.item icon="users" :href="route('generus-management.index')"
                            :current="request()->routeIs('generus-management.*')" wire:navigate>
                            Data Generus
                        </flux:navlist.item>

                        <flux:navlist.item icon="user-plus" href="#" wire:navigate>
                            Generus Unggulan
                        </flux:navlist.item>

                        <flux:navlist.item icon="book-open" href="#" wire:navigate>
                            Generus Tahfidz
                        </flux:navlist.item>
                    </flux:navlist.group>
                @endrole

            </flux:navlist>
        </div>

        {{-- ===== SIDEBAR FOOTER (TIDAK SCROLL) ===== --}}
        <div class="shrink-0 border-t border-zinc-200 dark:border-zinc-700 px-2 py-3">

            <flux:navlist variant="outline">
                {{-- <flux:navlist.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit"
                    target="_blank">
                    Repository
                </flux:navlist.item> --}}

                <flux:navlist.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire"
                    target="_blank">
                    Documentation
                </flux:navlist.item>
            </flux:navlist>

            {{-- PROFILE --}}
            <flux:dropdown class="hidden lg:block mt-3" position="bottom" align="start">
                <flux:profile :name="auth()->user()->name" :initials="auth()->user()->initials()"
                    icon:trailing="chevrons-up-down" />

                <flux:menu class="w-[220px]">
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        Settings
                    </flux:menu.item>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                            class="w-full">
                            Log Out
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>

        </div>

    </flux:sidebar>

    {{-- ================= HEADER MOBILE ================= --}}
    <flux:header class="lg:hidden border-b border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <flux:sidebar.toggle icon="bars-2" inset="left" />

        <flux:spacer />
        <flux:dropdown position="bottom" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                    Settings
                </flux:menu.item>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                        Log Out
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{-- ================= MAIN CONTENT ================= --}}
    <main class="
        h-screen
        overflow-y-auto
        lg:ml-72
    ">
        <flux:main class="no-scrollbar">
            {{ $slot }}
        </flux:main>
    </main>

    @fluxScripts
</body>

</html>
