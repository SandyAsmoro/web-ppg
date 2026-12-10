<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')

    {{-- SCRIPT INISIALISASI TEMA (ANTI-FLICKER) --}}
    <script>
        (function() {
            const theme = localStorage.getItem('theme') || 'system';
            const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (theme === 'dark' || (theme === 'system' && systemDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <style>
        body {
            padding-right: 0 !important;
            overflow: hidden !important;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>

<body class="h-screen overflow-hidden bg-white dark:bg-zinc-800 p-0">

    <flux:sidebar stashable
        class="fixed inset-y-0 left-0 z-40 w-72 flex flex-col bg-zinc-50 dark:bg-zinc-900 border-e border-zinc-200 dark:border-zinc-700 transform transition-transform data-[state=closed]:-translate-x-full lg:translate-x-0">

        {{-- ===== SIDEBAR HEADER ===== --}}
        <div class="shrink-0 px-4 pt-4 pb-3">
            <a href="{{ route('home') }}" class="mt-3 flex items-center gap-2">
                <div
                    class="flex items-center justify-center p-1.5 rounded-xl bg-white shadow-sm ring-1 ring-zinc-200 dark:bg-zinc-800 dark:ring-zinc-700">
                    <x-app-logo-icon class="size-6 text-primary" />
                </div>
                <div class="flex flex-col">
                    <span class="font-bold text-sm text-zinc-900 dark:text-white">PPG KEDIRI BARAT</span>
                    <span class="text-[10px] text-zinc-500 dark:text-zinc-400">Admin Panel</span>
                </div>
            </a>
        </div>

        {{-- ===== MENU SCROLLABLE ===== --}}
        <div class="flex-1 overflow-y-auto no-scrollbar px-2">

            <flux:navlist variant="outline"
                class="**:data-current:bg-zinc-100! dark:**:data-current:bg-zinc-800! **:data-current:text-zinc-500! dark:**:data-current:text-zinc-400!">

                {{-- ============================================================ --}}
                {{-- MENU UNIVERSAL — semua role yang bukan guest               --}}
                {{-- ============================================================ --}}
                <flux:navlist.group heading="Platform">
                    <flux:navlist.item icon="home" :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')" wire:navigate>
                        Dashboard
                    </flux:navlist.item>
                    <flux:navlist.item icon="book-open-text" :href="route('guide.index')"
                        :current="request()->routeIs('guide.index')" wire:navigate>
                        Panduan Pengguna
                    </flux:navlist.item>
                </flux:navlist.group>

                {{-- ============================================================ --}}
                {{-- SUPER ADMIN                                                  --}}
                {{-- ============================================================ --}}
                @role('super-admin')
                    <flux:navlist.group heading="Administrator" expandable class="mt-4">
                        <flux:navlist.item icon="users" :href="route('admin.users.index')"
                            :current="request()->routeIs('admin.users.*')" wire:navigate>
                            User Management
                        </flux:navlist.item>
                        <flux:navlist.item icon="shield-check" :href="route('admin.roles.index')"
                            :current="request()->routeIs('admin.roles.*')" wire:navigate>
                            Role Management
                        </flux:navlist.item>
                        <flux:navlist.item icon="lock-closed" :href="route('admin.permissions.index')"
                            :current="request()->routeIs('admin.permissions.*')" wire:navigate>
                            Permission Management
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Profile Management" expandable class="mt-4">
                        <flux:navlist.item icon="identification" :href="route('admin.structure-management.index')"
                            :current="request()->routeIs('admin.structure-management.*')" wire:navigate>
                            Struktur Pengurus
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-list" :href="route('admin.duty-management.index')"
                            :current="request()->routeIs('admin.duty-management.*')" wire:navigate>
                            Tugas & Tanggung Jawab
                        </flux:navlist.item>
                        <flux:navlist.item icon="briefcase" :href="route('admin.program-management.index')"
                            :current="request()->routeIs('admin.program-management.*')" wire:navigate>
                            Program Kerja
                        </flux:navlist.item>
                        <flux:navlist.item icon="map" :href="route('admin.location-management.index')"
                            :current="request()->routeIs('admin.location-management.*')" wire:navigate>
                            Lokasi & Peta
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Content Management" expandable class="mt-4">
                        <flux:navlist.item icon="calendar-days" :href="route('admin.agendas.index')"
                            :current="request()->routeIs('admin.agendas.*')" wire:navigate>
                            Agenda & Pengumuman
                        </flux:navlist.item>
                        <flux:navlist.item icon="newspaper" :href="route('admin.article-management.index')"
                            :current="request()->routeIs('admin.article-management.*')" wire:navigate>
                            Artikel
                        </flux:navlist.item>
                        <flux:navlist.item icon="photo" :href="route('admin.gallery-management.index')"
                            :current="request()->routeIs('admin.gallery-management.*')" wire:navigate>
                            Galeri Kegiatan
                        </flux:navlist.item>
                        <flux:navlist.item icon="arrow-down-tray" :href="route('admin.file-management.index')"
                            :current="request()->routeIs('admin.file-management.*')" wire:navigate>
                            <div class="flex w-full items-center justify-between">
                                <span>Download Area</span>
                                <livewire:layout.download-badge />
                            </div>
                        </flux:navlist.item>
                        <flux:navlist.item icon="video-camera" :href="route('admin.activity-management.index')"
                            :current="request()->routeIs('admin.activity-management.*')" wire:navigate>
                            Video Kegiatan
                        </flux:navlist.item>
                        <flux:navlist.item icon="academic-cap" :href="route('admin.video-management.index')"
                            :current="request()->routeIs('admin.video-management.*')" wire:navigate>
                            Video Tutorial
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Database Management" expandable class="mt-4">
                        <flux:navlist.item icon="users" :href="route('admin.generus-management.index')"
                            :current="request()->routeIs('admin.generus-management.*')" wire:navigate>
                            Data Generus
                        </flux:navlist.item>
                        <flux:navlist.item icon="user-group" :href="route('admin.pjp-management.index')"
                            :current="request()->routeIs('admin.pjp-management.*')" wire:navigate>
                            Data PJP
                        </flux:navlist.item>
                        <flux:navlist.item icon="academic-cap" :href="route('admin.teacher-management.index')"
                            :current="request()->routeIs('admin.teacher-management.*')" wire:navigate>
                            Tenaga Pendidik
                        </flux:navlist.item>
                        <flux:navlist.item icon="briefcase" :href="route('admin.aghnia-management.index')"
                            :current="request()->routeIs('admin.aghnia-management.*')" wire:navigate>
                            Data Aghnia Muda
                        </flux:navlist.item>
                        <flux:navlist.item icon="building-storefront" :href="route('admin.pengusaha-management.index')"
                            :current="request()->routeIs('admin.pengusaha-management.*')" wire:navigate>
                            Pengusaha Sukses
                        </flux:navlist.item>
                        <flux:navlist.item icon="user-group" :href="route('admin.kmm-management.index')"
                            :current="request()->routeIs('admin.kmm-management.*')" wire:navigate>
                            Struktur KMM
                        </flux:navlist.item>
                        <flux:navlist.item icon="banknotes" :href="route('admin.dana.index')"
                            :current="request()->routeIs('admin.dana.*')" wire:navigate>
                            Pengelolaan Dana
                        </flux:navlist.item>
                        <flux:navlist.item icon="arrow-trending-up" :href="route('admin.transaksi.index')"
                            :current="request()->routeIs('admin.transaksi.*')" wire:navigate>
                            Pengelolaan Transaksi
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Muslimun" expandable class="mt-4">
                        <flux:navlist.item icon="document" :href="route('admin.muslimun-form.index')"
                            :current="request()->routeIs('admin.muslimun-form.*')" wire:navigate>
                            Form Muslimun
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-check" :href="route('admin.muslimun-data.index')"
                            :current="request()->routeIs('admin.muslimun-data.*')" wire:navigate>
                            Data Muslimun
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="E-Raport" expandable class="mt-4">
                        <flux:navlist.item icon="document-duplicate" :href="route('admin.e-raport.index')"
                            :current="request()->routeIs('admin.e-raport.index')" wire:navigate>
                            Template Raport
                        </flux:navlist.item>
                        <flux:navlist.item icon="calendar" :href="route('admin.e-raport.academic-years')"
                            :current="request()->routeIs('admin.e-raport.academic-years')" wire:navigate>
                            Tahun Ajaran
                        </flux:navlist.item>
                        <flux:navlist.item icon="chart-bar" :href="route('admin.e-raport.entry.status')"
                            :current="request()->routeIs('admin.e-raport.entry.status')" wire:navigate>
                            Status Pengisian
                        </flux:navlist.item>
                        <flux:navlist.item icon="building-office-2" :href="route('admin.e-raport.tpa.index')"
                            :current="request()->routeIs('admin.e-raport.tpa.*')" wire:navigate>
                            Data Kepala TPA
                        </flux:navlist.item>
                        <flux:navlist.item icon="book-open" :href="route('admin.e-raport.cover.index')"
                            :current="request()->routeIs('admin.e-raport.cover.*')" wire:navigate>
                            Cover Raport
                        </flux:navlist.item>
                        <flux:navlist.item icon="identification" :href="route('admin.e-raport.biodata.index')"
                            :current="request()->routeIs('admin.e-raport.biodata.*')" wire:navigate>
                            Biodata Generus
                        </flux:navlist.item>
                        <flux:navlist.item icon="document-text" :href="route('admin.e-raport.full.index')"
                            :current="request()->routeIs('admin.e-raport.full.*')" wire:navigate>
                            Full Raport
                        </flux:navlist.item>
                    </flux:navlist.group>
                @endrole

                {{-- ============================================================ --}}
                {{-- PEMBINA                                                       --}}
                {{-- ============================================================ --}}
                @role('pembina')
                    <flux:navlist.group heading="Profile Management" expandable class="mt-4">
                        <flux:navlist.item icon="identification" :href="route('pembina.internal.structure')"
                            :current="request()->routeIs('pembina.internal.structure')" wire:navigate>
                            Struktur Pengurus
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-list" :href="route('pembina.internal.duties')"
                            :current="request()->routeIs('pembina.internal.duties')" wire:navigate>
                            Tugas & Tanggung Jawab
                        </flux:navlist.item>
                        <flux:navlist.item icon="briefcase" :href="route('pembina.internal.program')"
                            :current="request()->routeIs('pembina.internal.program')" wire:navigate>
                            Program Kerja
                        </flux:navlist.item>
                        <flux:navlist.item icon="map" :href="route('pembina.internal.location')"
                            :current="request()->routeIs('pembina.internal.location')" wire:navigate>
                            Lokasi & Peta
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Content Management" expandable class="mt-4">
                        <flux:navlist.item icon="arrow-down-tray" :href="route('pembina.file.index')"
                            :current="request()->routeIs('pembina.file.*')" wire:navigate>
                            Download Area
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Database Management" expandable class="mt-4">
                        <flux:navlist.item icon="users" :href="route('pembina.generus.index')"
                            :current="request()->routeIs('pembina.generus.*')" wire:navigate>
                            Data Generus
                        </flux:navlist.item>
                        <flux:navlist.item icon="user-group" :href="route('pembina.pjp.index')"
                            :current="request()->routeIs('pembina.pjp.*')" wire:navigate>
                            Data PJP
                        </flux:navlist.item>
                        <flux:navlist.item icon="academic-cap" :href="route('pembina.teacher.index')"
                            :current="request()->routeIs('pembina.teacher.*')" wire:navigate>
                            Tenaga Pendidik
                        </flux:navlist.item>
                        <flux:navlist.item icon="briefcase" :href="route('pembina.aghnia.index')"
                            :current="request()->routeIs('pembina.aghnia.*')" wire:navigate>
                            Aghnia Muda
                        </flux:navlist.item>
                        <flux:navlist.item icon="building-storefront" :href="route('pembina.pengusaha.index')"
                            :current="request()->routeIs('pembina.pengusaha.*')" wire:navigate>
                            Pengusaha Sukses
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Muslimun" expandable class="mt-4">
                        <flux:navlist.item icon="clipboard-document-check" :href="route('pembina.muslimun.index')"
                            :current="request()->routeIs('pembina.muslimun.*')" wire:navigate>
                            Data Muslimun
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="E-Raport" expandable class="mt-4">
                        <flux:navlist.item icon="building-office-2" :href="route('pembina.e-raport.tpa.index')"
                            :current="request()->routeIs('pembina.e-raport.tpa.*')" wire:navigate>
                            Data Kepala TPA
                        </flux:navlist.item>
                    </flux:navlist.group>
                @endrole

                {{-- ============================================================ --}}
                {{-- ADMIN BIDANG                                                  --}}
                {{-- ============================================================ --}}
                @role('admin-bidang')

                    <flux:navlist.group heading="Profile Management" expandable class="mt-4">
                        <flux:navlist.item icon="identification" :href="route('bidang.internal.structure')"
                            :current="request()->routeIs('bidang.internal.structure')" wire:navigate>
                            Struktur Pengurus
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-list" :href="route('bidang.internal.duties')"
                            :current="request()->routeIs('bidang.internal.duties')" wire:navigate>
                            Tugas & Tanggung Jawab
                        </flux:navlist.item>
                        <flux:navlist.item icon="briefcase" :href="route('bidang.internal.program')"
                            :current="request()->routeIs('bidang.internal.program')" wire:navigate>
                            Program Kerja
                        </flux:navlist.item>
                        <flux:navlist.item icon="map" :href="route('bidang.internal.location')"
                            :current="request()->routeIs('bidang.internal.location')" wire:navigate>
                            Lokasi & Peta
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Content Management" expandable class="mt-4">
                        <flux:navlist.item icon="arrow-down-tray" :href="route('bidang.file.index')"
                            :current="request()->routeIs('bidang.file.*')" wire:navigate>
                            Download Area
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="Database Management" expandable class="mt-4">
                        <flux:navlist.item icon="users" :href="route('bidang.generus.index')"
                            :current="request()->routeIs('bidang.generus.*')" wire:navigate>
                            Data Generus
                        </flux:navlist.item>
                        <flux:navlist.item icon="user-group" :href="route('bidang.pjp.index')"
                            :current="request()->routeIs('bidang.pjp.*')" wire:navigate>
                            Data PJP
                        </flux:navlist.item>
                        <flux:navlist.item icon="building-storefront" :href="route('bidang.pengusaha.index')"
                            :current="request()->routeIs('bidang.pengusaha.*')" wire:navigate>
                            Pengusaha Sukses
                        </flux:navlist.item>

                        {{-- Tenaga Pendidik — hanya untuk scope Tenaga Pendidik --}}
                        @if (str_contains(auth()->user()->scope_bidang ?? '', 'Tenaga Pendidik'))
                            <flux:navlist.item icon="academic-cap" :href="route('bidang.teacher.index')"
                                :current="request()->routeIs('bidang.teacher.*')" wire:navigate>
                                Tenaga Pendidik
                            </flux:navlist.item>
                        @endif

                        {{-- Aghnia Muda — hanya untuk scope Penggalang Dana --}}
                        @if (str_contains(auth()->user()->scope_bidang ?? '', 'Penggalang Dana'))
                            <flux:navlist.item icon="briefcase" :href="route('bidang.aghnia.index')"
                                :current="request()->routeIs('bidang.aghnia.*')" wire:navigate>
                                Aghnia Muda
                            </flux:navlist.item>
                        @endif

                        {{-- KMM — hanya untuk scope KMM --}}
                        @if (str_contains(auth()->user()->scope_bidang ?? '', 'KMM'))
                            <flux:navlist.item icon="user-group" :href="route('bidang.kmm.index')"
                                :current="request()->routeIs('bidang.kmm.*')" wire:navigate>
                                Struktur KMM
                            </flux:navlist.item>
                        @endif

                        {{-- Dana — hanya untuk scope Penggalang Dana atau Pengurus Harian --}}
                        @if (str_contains(auth()->user()->scope_bidang ?? '', 'Penggalang Dana') ||
                                str_contains(auth()->user()->scope_bidang ?? '', 'Pengurus Harian'))
                            <flux:navlist.item icon="banknotes" :href="route('bidang.dana.index')"
                                :current="request()->routeIs('bidang.dana.*')" wire:navigate>
                                Pengelolaan Dana
                            </flux:navlist.item>
                            <flux:navlist.item icon="arrow-trending-up" :href="route('bidang.transaksi.index')"
                                :current="request()->routeIs('bidang.transaksi.*')" wire:navigate>
                                Pengelolaan Transaksi
                            </flux:navlist.item>
                        @endif
                    </flux:navlist.group>

                    <flux:navlist.group heading="Muslimun" expandable class="mt-4">
                        <flux:navlist.item icon="document-text" :href="route('bidang.muslimun.forms.index')"
                            :current="request()->routeIs('bidang.muslimun.forms.*')" wire:navigate>
                            <div class="flex w-full items-center justify-between">
                                <span>Form Saya</span>
                                <livewire:layout.muslimun-badge />
                            </div>
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-check" :href="route('bidang.muslimun.data')"
                            :current="request()->routeIs('bidang.muslimun.data')" wire:navigate>
                            Data Muslimun
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="E-Raport" expandable class="mt-4">
                        {{-- Dana — hanya untuk scope Penggalang Dana atau Pengurus Harian --}}
                        @if (str_contains(auth()->user()->scope_bidang ?? '', 'Kurikulum') ||
                                str_contains(auth()->user()->scope_bidang ?? '', 'Pengurus Harian'))
                            <flux:navlist.item icon="document-duplicate" :href="route('bidang.e-raport.index')"
                                :current="request()->routeIs('bidang.e-raport.index')" wire:navigate>
                                Template Raport
                            </flux:navlist.item>
                            <flux:navlist.item icon="calendar" :href="route('bidang.e-raport.academic-years')"
                                :current="request()->routeIs('bidang.e-raport.academic-years')" wire:navigate>
                                Tahun Ajaran
                            </flux:navlist.item>
                            <flux:navlist.item icon="chart-bar" :href="route('bidang.e-raport.entry.status')"
                                :current="request()->routeIs('bidang.e-raport.entry.status')" wire:navigate>
                                Status Pengisian
                            </flux:navlist.item>
                        @endif
                        <flux:navlist.item icon="building-office-2" :href="route('bidang.e-raport.tpa.index')"
                            :current="request()->routeIs('bidang.e-raport.tpa.*')" wire:navigate>
                            Data Kepala TPA
                        </flux:navlist.item>
                        <flux:navlist.item icon="book-open" :href="route('bidang.e-raport.cover.index')"
                            :current="request()->routeIs('bidang.e-raport.cover.*')" wire:navigate>
                            Cover Raport
                        </flux:navlist.item>
                        <flux:navlist.item icon="identification" :href="route('bidang.e-raport.biodata.index')"
                            :current="request()->routeIs('bidang.e-raport.biodata.*')" wire:navigate>
                            Biodata Generus
                        </flux:navlist.item>
                        <flux:navlist.item icon="document-text" :href="route('bidang.e-raport.full.index')"
                            :current="request()->routeIs('bidang.e-raport.full.*')" wire:navigate>
                            Full Raport
                        </flux:navlist.item>
                    </flux:navlist.group>

                @endrole

                {{-- ============================================================ --}}
                {{-- PJP WILAYAH                                                   --}}
                {{-- ============================================================ --}}
                @role('pjp-wilayah')
                    <flux:navlist.group heading="Database Management" expandable class="mt-4">
                        <flux:navlist.item icon="users" :href="route('pjp-wilayah.generus.index')"
                            :current="request()->routeIs('pjp-wilayah.generus.*')" wire:navigate>
                            Data Generus
                        </flux:navlist.item>
                        <flux:navlist.item icon="user-group" :href="route('pjp-wilayah.pjp.index')"
                            :current="request()->routeIs('pjp-wilayah.pjp.*')" wire:navigate>
                            Data PJP
                        </flux:navlist.item>
                        <flux:navlist.item icon="academic-cap" :href="route('pjp-wilayah.teacher.index')"
                            :current="request()->routeIs('pjp-wilayah.teacher.*')" wire:navigate>
                            Tenaga Pendidik
                        </flux:navlist.item>
                        <flux:navlist.item icon="briefcase" :href="route('pjp-wilayah.aghnia.index')"
                            :current="request()->routeIs('pjp-wilayah.aghnia.*')" wire:navigate>
                            Aghnia
                        </flux:navlist.item>
                        <flux:navlist.item icon="building-storefront" :href="route('pjp-wilayah.pengusaha.index')"
                            :current="request()->routeIs('pjp-wilayah.pengusaha.*')" wire:navigate>
                            Pengusaha Sukses
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group heading="E-Raport" expandable class="mt-4">
                        <flux:navlist.item icon="building-office-2" :href="route('pjp-wilayah.e-raport.tpa.index')"
                            :current="request()->routeIs('pjp-wilayah.e-raport.tpa.*')" wire:navigate>
                            Data Kepala TPA
                        </flux:navlist.item>
                        <flux:navlist.item icon="book-open" :href="route('pjp-wilayah.e-raport.cover.index')"
                            :current="request()->routeIs('pjp-wilayah.e-raport.cover.index')" wire:navigate>
                            Cover Raport
                        </flux:navlist.item>
                        <flux:navlist.item icon="identification" :href="route('pjp-wilayah.e-raport.biodata.index')"
                            :current="request()->routeIs('pjp-wilayah.e-raport.biodata.*')" wire:navigate>
                            Biodata Generus
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-check" :href="route('pjp-wilayah.e-raport.list')"
                            :current="request()->routeIs('pjp-wilayah.e-raport.list*')" wire:navigate>
                            Data Raport
                        </flux:navlist.item>
                        <flux:navlist.item icon="document-text" :href="route('pjp-wilayah.e-raport.full.index')"
                            :current="request()->routeIs('pjp-wilayah.e-raport.full.*')" wire:navigate>
                            Full Raport
                        </flux:navlist.item>
                    </flux:navlist.group>
                @endrole

            </flux:navlist>
        </div>

        {{-- ===== SIDEBAR FOOTER ===== --}}
        <div class="shrink-0 border-t border-zinc-200 dark:border-zinc-700 px-2 py-3">
            <flux:dropdown class="hidden lg:block mt-3" position="bottom" align="start">
                <flux:profile :name="auth()->user()->name" :initials="auth()->user()->initials()"
                    icon:trailing="chevrons-up-down" />
                <flux:menu class="w-55">
                    {{-- Theme Selector --}}
                    <div x-data="{
                        theme: localStorage.getItem('theme') || 'system'
                    }" class="px-2 py-2">
                        <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 mb-2">{{ __('Appearance') }}
                        </p>
                        <div class="space-y-1">
                            <button
                                @click="theme = 'light'; localStorage.setItem('theme', 'light'); window.updateTheme('light');"
                                :class="theme === 'light' ? 'bg-zinc-200 dark:bg-zinc-700' :
                                    'hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                class="w-full flex items-center gap-2 px-2 py-1.5 rounded text-sm text-zinc-700 dark:text-zinc-300 transition-colors">
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 3v1m0 16v1m9-9h-1m-16 0H1m15.364 1.636l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z">
                                    </path>
                                </svg>
                                <span>{{ __('Light') }}</span>
                            </button>
                            <button
                                @click="theme = 'dark'; localStorage.setItem('theme', 'dark'); window.updateTheme('dark');"
                                :class="theme === 'dark' ? 'bg-zinc-200 dark:bg-zinc-700' :
                                    'hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                class="w-full flex items-center gap-2 px-2 py-1.5 rounded text-sm text-zinc-700 dark:text-zinc-300 transition-colors">
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z">
                                    </path>
                                </svg>
                                <span>{{ __('Dark') }}</span>
                            </button>
                            <button
                                @click="theme = 'system'; localStorage.setItem('theme', 'system'); window.updateTheme('system');"
                                :class="theme === 'system' ? 'bg-zinc-200 dark:bg-zinc-700' :
                                    'hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                class="w-full flex items-center gap-2 px-2 py-1.5 rounded text-sm text-zinc-700 dark:text-zinc-300 transition-colors">
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9.75 17L9 20m0 0l-.75 3M9 20a6 6 0 1112 0m-8-3l.75-3M15 20l.75 3M15 20a6 6 0 01-12 0">
                                    </path>
                                </svg>
                                <span>{{ __('System') }}</span>
                            </button>
                        </div>
                    </div>
                    <flux:menu.separator />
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

    {{-- ===== HEADER MOBILE ===== --}}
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

                {{-- Theme Selector for Mobile --}}
                <div x-data="{
                    theme: localStorage.getItem('theme') || 'system'
                }" class="px-2 py-2">
                    <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 mb-2">{{ __('Appearance') }}</p>
                    <div class="space-y-1">
                        <button
                            @click="theme = 'light'; localStorage.setItem('theme', 'light'); window.updateTheme('light');"
                            :class="theme === 'light' ? 'bg-zinc-200 dark:bg-zinc-700' :
                                'hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                            class="w-full flex items-center gap-2 px-2 py-1.5 rounded text-sm text-zinc-700 dark:text-zinc-300 transition-colors">
                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 3v1m0 16v1m9-9h-1m-16 0H1m15.364 1.636l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z">
                                </path>
                            </svg>
                            <span>{{ __('Light') }}</span>
                        </button>
                        <button
                            @click="theme = 'dark'; localStorage.setItem('theme', 'dark'); window.updateTheme('dark');"
                            :class="theme === 'dark' ? 'bg-zinc-200 dark:bg-zinc-700' :
                                'hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                            class="w-full flex items-center gap-2 px-2 py-1.5 rounded text-sm text-zinc-700 dark:text-zinc-300 transition-colors">
                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z">
                                </path>
                            </svg>
                            <span>{{ __('Dark') }}</span>
                        </button>
                        <button
                            @click="theme = 'system'; localStorage.setItem('theme', 'system'); window.updateTheme('system');"
                            :class="theme === 'system' ? 'bg-zinc-200 dark:bg-zinc-700' :
                                'hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                            class="w-full flex items-center gap-2 px-2 py-1.5 rounded text-sm text-zinc-700 dark:text-zinc-300 transition-colors">
                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9.75 17L9 20m0 0l-.75 3M9 20a6 6 0 1112 0m-8-3l.75-3M15 20l.75 3M15 20a6 6 0 01-12 0">
                                </path>
                            </svg>
                            <span>{{ __('System') }}</span>
                        </button>
                    </div>
                </div>

                <flux:menu.separator />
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
    </flux:header>

    <main class="flex-1 h-full overflow-y-auto overflow-x-hidden lg:ml-72 relative"
        style="-webkit-overflow-scrolling: touch;">
        <flux:main class="pb-32 lg:pb-8 pt-6 px-4 md:px-8 no-scrollbar">
            {{ $slot }}
        </flux:main>
    </main>

    @fluxScripts
</body>

</html>
