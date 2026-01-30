<div class="relative w-full h-screen min-h-[600px] flex items-center justify-center overflow-hidden">

    <div class="absolute inset-0 z-0">
        <img
            {{-- src="https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=1920&auto=format&fit=crop" --}}
            src="{{ asset('images/hero-bg.jpeg') }}"
            alt="Office Background"
            class="w-full h-full object-cover"
        >
    </div>

    {{-- Overlay gradient agar teks lebih terbaca dengan warna brand --}}
    <div class="absolute inset-0 z-10 bg-primary-dark/40 mix-blend-multiply"></div>

    <div class="relative z-20 container mx-auto px-6 text-center">

        <h1 class="text-4xl md:text-6xl lg:text-7xl font-bold text-white mb-6 leading-tight tracking-tight drop-shadow-[0_5px_5px_rgba(0,0,0,0.8)]">
            PENGGERAK PEMBINA GENERUS <br class="hidden md:block" />

            {{-- Menggunakan zinc-200 (#BFD3E6) sebagai warna aksen terang --}}
            <span class="text-zinc-400 drop-shadow-[0_2px_2px_rgba(0,0,0,0.8)]">KEDIRI BARAT</span>
        </h1>

    </div>
</div>
