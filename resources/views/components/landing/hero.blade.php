<div class="relative relative w-full h-screen min-h-[600px] flex items-center justify-center overflow-hidden">

    <div class="absolute inset-0 z-0">
        <img
            src="https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=1920&auto=format&fit=crop"
            alt="Office Background"
            class="w-full h-full object-cover"
        >
    </div>

    <div class="absolute inset-0 z-10 bg-black/60"></div>

    <div class="relative z-20 container mx-auto px-6 text-center">

        <div class="mb-6 animate-fade-in-up">
            <span class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">
                Versi 2.0 Kini Tersedia
            </span>
        </div>

        <h1 class="text-4xl md:text-6xl lg:text-7xl font-bold text-white mb-6 leading-tight tracking-tight">
            Bangun Website Impian <br class="hidden md:block" />
            <span class="text-blue-400">Lebih Cepat & Efisien</span>
        </h1>

        <p class="text-lg md:text-xl text-zinc-200 mb-10 max-w-2xl mx-auto font-light leading-relaxed">
            Platform all-in-one untuk mengelola bisnis Anda dengan teknologi terbaru Laravel 12 dan Tailwind CSS v4.
        </p>

        <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">

            <a href="{{ route('register') }}"
               class="w-full sm:w-auto px-8 py-4 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-lg transition-all duration-300 transform hover:scale-105 shadow-lg shadow-blue-600/30">
                Mulai Gratis
            </a>

            <a href="#features"
               class="w-full sm:w-auto px-8 py-4 bg-white/10 hover:bg-white/20 text-white border border-white/20 font-semibold rounded-lg backdrop-blur-sm transition-all duration-300">
                Pelajari Lebih Lanjut
            </a>
        </div>

        <div class="mt-12 pt-8 border-t border-white/10 flex flex-col items-center">
            <p class="text-zinc-400 text-sm mb-4">Dipercaya oleh lebih dari 100+ Perusahaan</p>
            <div class="flex gap-6 opacity-60 grayscale hover:grayscale-0 transition-all duration-500">
                <div class="h-8 w-24 bg-white/20 rounded"></div>
                <div class="h-8 w-24 bg-white/20 rounded"></div>
                <div class="h-8 w-24 bg-white/20 rounded hidden sm:block"></div>
            </div>
        </div>

    </div>
</div>
