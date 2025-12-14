<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Arsip Digital</title>

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Alpine.js (dibutuhkan untuk interaksi navbar) --}}
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50 text-gray-800">

    <!-- NAVBAR -->
    <header class="bg-white shadow fixed top-0 inset-x-0 z-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center h-16" x-data="{ open: false }">
                <!-- Logo -->
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-blue-600 text-white flex items-center justify-center rounded font-bold">MA</div>
                    <span class="font-semibold text-lg">Manajemen Arsip</span>
                </div>

                <!-- Menu Desktop -->
                <nav class="hidden md:flex gap-6 text-sm font-medium">
                    <a href="#" class="hover:text-blue-600">Beranda</a>
                    <a href="#fitur" class="hover:text-blue-600">Fitur</a>
                    <a href="#keunggulan" class="hover:text-blue-600">Keunggulan</a>
                    <a href="#kontak" class="hover:text-blue-600">Kontak</a>
                </nav>

                <!-- Action Desktop -->
                <div class="hidden md:flex gap-3">
                    <a href="/login" class="px-4 py-2 text-sm rounded border border-blue-600 text-blue-600 hover:bg-blue-50">Masuk</a>
                    <a href="/register" class="px-4 py-2 text-sm rounded bg-blue-600 text-white hover:bg-blue-700">Daftar</a>
                </div>

                <!-- Burger Button -->
                <button @click="open = !open" class="md:hidden focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <!-- Mobile Menu -->
                <div x-show="open" @click.outside="open = false" x-transition
                     class="absolute top-16 left-0 w-full bg-white border-t md:hidden">
                    <nav class="flex flex-col px-4 py-4 gap-3 text-sm">
                        <a href="#" class="hover:text-blue-600">Beranda</a>
                        <a href="#fitur" class="hover:text-blue-600">Fitur</a>
                        <a href="#keunggulan" class="hover:text-blue-600">Keunggulan</a>
                        <a href="#kontak" class="hover:text-blue-600">Kontak</a>
                        <hr>
                        <a href="/login" class="py-2 text-blue-600">Masuk</a>
                        <a href="/register" class="py-2 text-blue-600">Daftar</a>
                    </nav>
                </div>
            </div>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="pt-20">
        <!-- HERO SECTION -->
        <section class="bg-gradient-to-br from-blue-600 to-blue-800 text-white">
            <div class="max-w-7xl mx-auto px-4 py-20 grid md:grid-cols-2 gap-10 items-center">
                <div>
                    <h1 class="text-3xl md:text-4xl font-bold mb-4 leading-tight">
                        Sistem Manajemen Arsip Digital
                    </h1>
                    <p class="text-blue-100 mb-6">
                        Kelola dokumen dan arsip secara terpusat, aman, dan efisien dengan sistem berbasis web modern.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <a href="/register" class="px-6 py-3 bg-white text-blue-700 rounded font-medium hover:bg-blue-100">
                            Mulai Sekarang
                        </a>
                        <a href="#fitur" class="px-6 py-3 border border-white rounded font-medium hover:bg-white hover:text-blue-700">
                            Lihat Fitur
                        </a>
                    </div>
                </div>
                <div class="hidden md:block">
                    <div class="bg-white/10 rounded-xl h-64 flex items-center justify-center">
                        <span class="text-blue-100">Ilustrasi Dashboard Arsip</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- FITUR SECTION -->
        <section id="fitur" class="py-20">
            <div class="max-w-7xl mx-auto px-4">
                <h2 class="text-2xl font-bold text-center mb-12">Fitur Unggulan</h2>
                <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-6">
                    <div class="bg-white p-6 rounded-xl shadow">
                        <h3 class="font-semibold mb-2">Manajemen Dokumen</h3>
                        <p class="text-sm text-gray-600">Upload, edit, dan kelola arsip digital dengan mudah.</p>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow">
                        <h3 class="font-semibold mb-2">Hak Akses User</h3>
                        <p class="text-sm text-gray-600">Pengaturan role dan permission sesuai kebutuhan.</p>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow">
                        <h3 class="font-semibold mb-2">Pencarian Cepat</h3>
                        <p class="text-sm text-gray-600">Cari arsip berdasarkan kategori, tanggal, atau kata kunci.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- FOOTER -->
    <footer class="bg-gray-900 text-gray-300">
        <div class="max-w-7xl mx-auto px-4 py-8 text-center text-sm">
            © {{ date('Y') }} Manajemen Arsip Digital. All rights reserved.
        </div>
    </footer>

</body>
</html>
