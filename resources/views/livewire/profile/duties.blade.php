<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')]
#[Title('Tugas & Tanggung Jawab - PPG Kediri Barat')]
class extends Component {
    // MOCK DATA: Daftar Tugas per Jabatan
    public $duties = [
        [
            'role' => 'Ketua',
            'icon' => 'user-group',
            'desc' => 'Bertanggung jawab penuh atas jalannya roda organisasi dan pengambilan keputusan strategis.',
            'tasks' => [
                'Memimpin dan mengendalikan kegiatan organisasi secara umum.',
                'Menetapkan kebijakan strategis organisasi bersama pengurus harian.',
                'Mewakili organisasi dalam hubungan dengan pihak eksternal.',
                'Mengevaluasi laporan kegiatan dari setiap divisi/seksi.',
                'Menandatangani surat-surat penting dan keputusan organisasi.'
            ]
        ],
        [
            'role' => 'Sekretaris',
            'icon' => 'document-text',
            'desc' => 'Mengelola administrasi, surat-menyurat, dan pengarsipan data organisasi.',
            'tasks' => [
                'Bertanggung jawab atas pengelolaan administrasi kesekretariatan.',
                'Membuat notulen rapat dan mendistribusikannya.',
                'Mengelola surat masuk dan surat keluar.',
                'Menyusun laporan kegiatan organisasi secara berkala.',
                'Mengelola database anggota dan pengurus.'
            ]
        ],
        [
            'role' => 'Bendahara',
            'icon' => 'banknotes',
            'desc' => 'Mengelola keuangan, pembukuan, dan pelaporan dana organisasi.',
            'tasks' => [
                'Menyusun rencana anggaran belanja organisasi (RAB).',
                'Mencatat setiap transaksi pemasukan dan pengeluaran.',
                'Mengelola iuran anggota dan sumber pendanaan lainnya.',
                'Membuat laporan keuangan bulanan dan tahunan.',
                'Mengamankan aset dan inventaris keuangan organisasi.'
            ]
        ],
        [
            'role' => 'Kurikulum',
            'icon' => 'book-open',
            'desc' => 'Menyusun dan memantau pelaksanaan materi pendidikan generus.',
            'tasks' => [
                'Menyusun silabus dan materi pengajian sesuai jenjang usia.',
                'Mengevaluasi metode pengajaran para tenaga pendidik.',
                'Mengadakan pelatihan (Tot) untuk guru/mubaligh.',
                'Memantau perkembangan pencapaian target kurikulum.',
            ]
        ],
        [
            'role' => 'Kemandirian',
            'icon' => 'briefcase',
            'desc' => 'Membina soft-skill dan hard-skill untuk mencetak generus yang mandiri.',
            'tasks' => [
                'Merancang program pelatihan kewirausahaan.',
                'Memfasilitasi seminar karir dan pengembangan diri.',
                'Membangun kerjasama dengan dunia usaha/industri.',
                'Mendampingi usaha rintisan (UMKM) milik generus.'
            ]
        ],
        [
            'role' => 'Muda Mudi',
            'icon' => 'sparkles',
            'desc' => 'Menggerakkan dinamika remaja agar aktif, kompak, dan rukun.',
            'tasks' => [
                'Mengadakan kegiatan keakraban dan outbond.',
                'Menjaga kerukunan antar remaja di tingkat PAC hingga Daerah.',
                'Mengelola kegiatan positif untuk menyalurkan hobi remaja.',
                'Menjadi wadah aspirasi dan kreasi generasi muda.'
            ]
        ],
    ];
}; ?>

<div>
    <div class="relative bg-[#0B1120] pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute top-[-20%] right-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <span class="text-primary font-semibold tracking-wider uppercase text-sm mb-4 block">Profile</span>
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Tugas & Tanggung Jawab</h1>
            <p class="text-zinc-400 text-lg leading-relaxed max-w-2xl mx-auto">
                Panduan kerja masing-masing bidang dalam menjalankan amanah organisasi demi tercapainya visi dan misi bersama.
            </p>
        </div>
    </div>

    <section class="py-20 bg-zinc-50">
        <div class="container mx-auto px-6">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($duties as $duty)
                    <div class="bg-white rounded-2xl p-8 border border-zinc-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 group">

                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-12 h-12 bg-primary/10 text-primary rounded-xl flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-colors duration-300">
                                @if($duty['icon'] == 'user-group')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                @elseif($duty['icon'] == 'document-text')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                @elseif($duty['icon'] == 'banknotes')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                @elseif($duty['icon'] == 'briefcase')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                @elseif($duty['icon'] == 'sparkles')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 3.214L13 21l-2.286-6.857L5 12l5.714-3.214L13 3z" /></svg>
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                @endif
                            </div>
                            <h2 class="text-xl font-bold text-zinc-900">{{ $duty['role'] }}</h2>
                        </div>

                        <p class="text-zinc-500 text-sm mb-6 leading-relaxed border-b border-zinc-100 pb-4">
                            {{ $duty['desc'] }}
                        </p>

                        <ul class="space-y-3">
                            @foreach($duty['tasks'] as $task)
                                <li class="flex items-start text-sm text-zinc-600">
                                    <svg class="w-4 h-4 text-primary mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    {{ $task }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            <div class="mt-16 text-center">
                <p class="text-zinc-400 text-sm">
                    *Tugas dan tanggung jawab dapat disesuaikan dengan kebutuhan dan keputusan musyawarah daerah.
                </p>
            </div>

        </div>
    </section>
</div>
