<section id="contact" class="py-24 bg-white relative overflow-hidden">
    <div class="absolute right-0 top-0 -mr-20 -mt-20 hidden lg:block opacity-50">
        <svg width="404" height="404" fill="none" viewBox="0 0 404 404" aria-hidden="true">
            <defs>
                <pattern id="pattern-contact" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                    <rect x="0" y="0" width="4" height="4" class="text-zinc-200" fill="currentColor" />
                </pattern>
            </defs>
            <rect width="404" height="404" fill="url(#pattern-contact)" />
        </svg>
    </div>

    <div class="container mx-auto px-6 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-24 items-center">

            <div>
                <span class="text-primary font-semibold tracking-wider uppercase text-sm">Hubungi Kami</span>
                {{-- Menggunakan zinc-700 (#163172) untuk heading --}}
                <h2 class="text-3xl md:text-4xl font-bold text-zinc-700 mt-2 mb-6">Mari Terhubung</h2>
                <p class="text-zinc-500 text-lg mb-10 leading-relaxed">
                    Punya pertanyaan seputar kegiatan, jadwal, atau ingin berkolaborasi? Jangan ragu untuk menghubungi
                    sekretariat kami.
                </p>

                <div class="space-y-6">
                    {{-- Item Contact --}}
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            {{-- Update: bg-zinc-100, border-zinc-200 --}}
                            <div
                                class="flex items-center justify-center w-12 h-12 rounded-lg bg-zinc-100 text-primary border border-zinc-200">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-bold text-zinc-700">Alamat Sekretariat</h3>
                            <p class="text-zinc-500 mt-1">
                                Jl. Bandar Kidul II No.38, Bandar Kidul, <br>
                                Kec. Mojoroto, Kota Kediri, Jawa Timur 63118
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div
                                class="flex items-center justify-center w-12 h-12 rounded-lg bg-zinc-100 text-primary border border-zinc-200">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-bold text-zinc-700">Telepon / WhatsApp</h3>
                            <p class="text-zinc-500 mt-1 mb-1">Senin - Jumat, 08:00 - 16:00</p>
                            <a href="https://wa.me/6282278110083" target="_blank"
                                class="text-primary font-semibold hover:underline">
                                +62 822-7811-0083
                            </a>
                        </div>
                    </div>

                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div
                                class="flex items-center justify-center w-12 h-12 rounded-lg bg-zinc-100 text-primary border border-zinc-200">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-bold text-zinc-700">Email</h3>
                            <p class="text-zinc-500 mt-1 mb-1">Kirimkan pertanyaan Anda kapan saja.</p>
                            <a href="mailto:info@generuskediribarat.com"
                                class="text-primary font-semibold hover:underline">
                                ppgkebar@gmail.com
                            </a>
                        </div>
                    </div>
                </div>

                {{-- <div class="mt-10 pt-10 border-t border-zinc-200">
                    <h4 class="text-sm font-semibold text-zinc-700 uppercase tracking-wide mb-4">Ikuti Kami</h4>
                    <div class="flex gap-4">
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-zinc-100 flex items-center justify-center text-zinc-500 hover:bg-primary hover:text-white transition-all duration-300">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill-rule="evenodd"
                                    d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"
                                    clip-rule="evenodd" />
                            </svg>
                        </a>
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-zinc-100 flex items-center justify-center text-zinc-500 hover:bg-pink-600 hover:text-white transition-all duration-300">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd"
                                    d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.416 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772 4.902 4.902 0 011.772-1.153c.636-.247 1.363-.416 2.427-.465 1.067-.047 1.407-.06 4.123-.06h.08zm-1.634 9.208a3.666 3.666 0 115.093 5.093 3.666 3.666 0 01-5.093-5.093z"
                                    clip-rule="evenodd" />
                            </svg>
                        </a>
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-zinc-100 flex items-center justify-center text-zinc-500 hover:bg-red-600 hover:text-white transition-all duration-300">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill-rule="evenodd"
                                    d="M19.812 5.418c.861.23 1.538.907 1.768 1.768C21.998 8.746 22 12 22 12s0 3.255-.418 4.814a2.504 2.504 0 01-1.768 1.768c-1.56.419-7.814.419-7.814.419s-6.255 0-7.814-.419a2.505 2.505 0 01-1.768-1.768C2 15.255 2 12 2 12s0-3.255.418-4.814a2.507 2.507 0 011.768-1.768C5.744 5 12 5 12 5s6.256 0 7.812.418zM15.96 12L8.5 16.297V7.703L15.96 12z"
                                    clip-rule="evenodd" />
                            </svg>
                        </a>
                    </div>
                </div> --}}
            </div>

            <div
                class="relative h-[400px] lg:h-[500px] w-full bg-zinc-100 rounded-3xl overflow-hidden shadow-2xl shadow-zinc-200 border-4 border-white">
                <iframe
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d247.04155241842955!2d112.00347818434243!3d-7.825253599917959!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7857ead91c7171%3A0x82bcdcecab8b966!2sPONDOK%20PESANTREN%20PELAJAR%20DAN%20MAHASISWA%20%22PPPM%22%20NURUL%20HAKIM%20KEDIRI%20(LDII)!5e0!3m2!1sid!2sid!4v1765887103905!5m2!1sid!2sid"
                    width="100%" height="100%" style="border:0; filter: grayscale(20%) contrast(1.1);"
                    allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                </iframe>
                {{-- ... --}}
            </div>

        </div>
    </div>
</section>
