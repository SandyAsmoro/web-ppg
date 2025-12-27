<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="antialiased font-sans text-zinc-900 bg-white">

    <x-landing.navbar />

    <main>
        {{ $slot }}
    </main>

    <footer class="bg-zinc-600 text-zinc-200 pt-20 pb-10 border-t border-white/10 relative overflow-hidden">

        {{-- Gradient overlay diperhalus agar menyatu dengan background dark blue --}}
        <div
            class="absolute top-0 left-1/2 -translate-x-1/2 w-full h-20 bg-gradient-to-b from-white/5 to-transparent pointer-events-none">
        </div>

        <div class="container mx-auto px-6 relative z-10">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-12 mb-16">

                <div class="lg:col-span-5 space-y-6">
                    <div class="flex items-center gap-2 text-white">
                        <x-app-logo />
                    </div>

                    {{-- Menggunakan zinc-200 (#BFD3E6) agar kontras namun lembut di mata --}}
                    <p class="text-sm leading-relaxed text-zinc-100">
                        Mewujudkan Generasi Penerus yang Profesional Religius, memiliki 29 Karakter Luhur dan meraih Tri Sukses Generus.
                    </p>

                    <div class="flex gap-4">
                        {{-- Tombol Social Media: Base color disesuaikan, Hover tetap warna brand sosmed --}}
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center text-white hover:bg-[#1877F2] hover:scale-110 transition-all duration-300 border border-white/10">
                            <span class="sr-only">Facebook</span>
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd"
                                    d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"
                                    clip-rule="evenodd" />
                            </svg>
                        </a>
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center text-white hover:bg-[#E4405F] hover:scale-110 transition-all duration-300 border border-white/10">
                            <span class="sr-only">Instagram</span>
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd"
                                    d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.416 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772 4.902 4.902 0 011.772-1.153c.636-.247 1.363-.416 2.427-.465 1.067-.047 1.407-.06 4.123-.06h.08zm-1.634 9.208a3.666 3.666 0 115.093 5.093 3.666 3.666 0 01-5.093-5.093z"
                                    clip-rule="evenodd" />
                            </svg>
                        </a>
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center text-white hover:bg-[#FF0000] hover:scale-110 transition-all duration-300 border border-white/10">
                            <span class="sr-only">Youtube</span>
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd"
                                    d="M19.812 5.418c.861.23 1.538.907 1.768 1.768C21.998 8.746 22 12 22 12s0 3.255-.418 4.814a2.504 2.504 0 01-1.768 1.768c-1.56.419-7.814.419-7.814.419s-6.255 0-7.814-.419a2.505 2.505 0 01-1.768-1.768C2 15.255 2 12 2 12s0-3.255.418-4.814a2.507 2.507 0 011.768-1.768C5.744 5 12 5 12 5s6.256 0 7.812.418zM15.96 12L8.5 16.297V7.703L15.96 12z"
                                    clip-rule="evenodd" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-2 space-y-4">
                    <h3 class="text-white font-bold text-lg mb-2">Tentang</h3>
                    <ul class="space-y-3">
                        {{-- Hover diubah menjadi text-white atau primary agar lebih kontras di background biru --}}
                        <li><a href="#" class="hover:text-white transition-colors">Visi & Misi</a></li>
                        {{-- <li><a href="#" class="hover:text-white transition-colors">Sejarah</a></li> --}}
                        <li><a href="#" class="hover:text-white transition-colors">Struktur Organisasi</a></li>
                        {{-- <li><a href="#" class="hover:text-white transition-colors">Legalitas</a></li> --}}
                    </ul>
                </div>

                <div class="lg:col-span-2 space-y-4">
                    <h3 class="text-white font-bold text-lg mb-2">Informasi</h3>
                    <ul class="space-y-3">
                        <li><a href="#" class="hover:text-white transition-colors">Berita Terbaru</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Agenda Kegiatan</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Galeri Foto</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Download Area</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-3 space-y-4">
                    <h3 class="text-white font-bold text-lg mb-2">Hubungi Kami</h3>
                    <ul class="space-y-4">
                        <li class="flex items-start gap-3">
                            {{-- Icon diubah menjadi zinc-200 agar serasi dengan teks --}}
                            <svg class="w-6 h-6 text-zinc-200 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="text-zinc-200">
                                Jl. Bandar Kidul II No.38, Bandar Kidul, <br>
                                Kec. Mojoroto, Kota Kediri, Jawa Timur 63118
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <svg class="w-6 h-6 text-zinc-200 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <a href="https://wa.me/6282278110083" target="_blank"
                                class="text-zinc-200 hover:text-white transition-colors">
                                +62 822-7811-0083
                            </a>
                        </li>
                        <li class="flex items-start gap-3">
                            <svg class="w-6 h-6 text-zinc-200 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <a href="mailto:info@generuskediribarat.com"
                                class="text-zinc-200 hover:text-white transition-colors">
                                ppgkebar@gmail.com
                            </a>
                        </li>
                    </ul>
                </div>

            </div>

            {{-- Menggunakan zinc-300 (#94B5D6) untuk teks footer bawah --}}
            <div
                class="pt-8 border-t border-white/10 flex flex-col md:flex-row justify-between items-center gap-4 text-sm text-zinc-100">
                <div class="text-center md:text-left">
                    &copy; {{ date('Y') }} PPG Kediri Barat. All rights reserved.
                </div>
                <div class="flex gap-6">
                    <a href="#" class="hover:text-white transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-white transition-colors">Terms of Service</a>
                    <a href="#" class="hover:text-white transition-colors">Sitemap</a>
                </div>
            </div>
        </div>
    </footer>

</body>

</html>
