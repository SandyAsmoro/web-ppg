<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')] // Menggunakan layout khusus landing page
#[Title('Home - Selamat Datang')]       // Mengatur judul tab browser
class extends Component {
    // Di sini tempat menaruh logic PHP/Backend jika nanti dibutuhkan
    // Contoh: public $email = '';
}; ?>

<div>
    <x-landing.hero />

    <x-landing.visi />

    <x-landing.news />

    <x-landing.agenda />

    {{-- <section id="features" class="py-24 bg-white">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <h2 class="text-3xl font-bold text-zinc-900 mb-4">Kenapa Memilih Kami?</h2>
                <p class="text-zinc-500 text-lg">
                    Kami menyediakan solusi teknologi terbaik untuk membantu bisnis Anda berkembang lebih cepat.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                <div class="p-8 rounded-2xl bg-zinc-50 border border-zinc-100 hover:shadow-lg transition-shadow duration-300">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center mb-6">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-zinc-900 mb-3">Performa Tinggi</h3>
                    <p class="text-zinc-500 leading-relaxed">
                        Dibangun dengan teknologi terbaru untuk memastikan website Anda berjalan cepat dan responsif.
                    </p>
                </div>

                <div class="p-8 rounded-2xl bg-zinc-50 border border-zinc-100 hover:shadow-lg transition-shadow duration-300">
                    <div class="w-12 h-12 bg-green-100 text-green-600 rounded-lg flex items-center justify-center mb-6">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 4.97-4.03 9-9 9s-9-4.03-9-9 4.03-9 9-9 9 4.03 9 9Z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-zinc-900 mb-3">Keamanan Terjamin</h3>
                    <p class="text-zinc-500 leading-relaxed">
                        Data Anda aman bersama kami dengan sistem enkripsi dan proteksi standar industri.
                    </p>
                </div>

                <div class="p-8 rounded-2xl bg-zinc-50 border border-zinc-100 hover:shadow-lg transition-shadow duration-300">
                    <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-lg flex items-center justify-center mb-6">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-zinc-900 mb-3">Mobile Friendly</h3>
                    <p class="text-zinc-500 leading-relaxed">
                        Tampilan yang adaptif di semua perangkat, mulai dari smartphone hingga desktop.
                    </p>
                </div>
            </div>
        </div>
    </section> --}}

    <section class="py-20 bg-zinc-900 relative overflow-hidden">
        <div class="absolute top-0 left-0 w-64 h-64 bg-blue-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10 animate-blob"></div>
        <div class="absolute bottom-0 right-0 w-64 h-64 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10 animate-blob animation-delay-2000"></div>

        <div class="container mx-auto px-6 relative z-10 text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">Siap Memulai Project Anda?</h2>
            <p class="text-zinc-400 mb-10 max-w-2xl mx-auto text-lg">
                Bergabunglah sekarang dan rasakan kemudahan mengelola bisnis dengan platform kami.
            </p>
            <div class="flex justify-center gap-4">
                <a href="{{ route('register') }}" class="px-8 py-3 bg-white text-zinc-900 font-bold rounded-lg hover:bg-zinc-100 transition shadow-lg">
                    Daftar Sekarang
                </a>
                <a href="#contact" class="px-8 py-3 border border-zinc-700 text-white font-medium rounded-lg hover:bg-zinc-800 transition">
                    Hubungi Sales
                </a>
            </div>
        </div>
    </section>
</div>
