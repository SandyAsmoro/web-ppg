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
                'Bertanggungjawab atas semua kegiatan PPG di daerah.',
                'Melaksanakan musyawaroh bersama pengurus PPG.',
                'Melaporkan hasil musyawaroh PPG kepada keimaman dan 4S daerah.',
                'Bertangung jawab terhadap pelaksanaan pembinaan generus di kelompok se daerah sesuai dengan buku Garis-Garis Besar Materi dan Target Pembinaan Generus.',
                'Mengkoordinasikan turba pengurus PPG pada pertemuan Lima Unsur Pembina Generus di kelompok.',
                'Menyusun perencanaan anggaran kegiatan PPG dan kegiatan pembinaan generus selama satu tahun yang diusulkan oleh masing-masing bidang.'
            ]
        ],
        [
            'role' => 'Sekretaris',
            'icon' => 'document-text',
            'desc' => 'Mengelola administrasi, surat-menyurat, dan pengarsipan data organisasi.',
            'tasks' => [
                'Bertanggung jawab atas administrasi PPG di daerah.'
            ]
        ],
        [
            'role' => 'Bendahara',
            'icon' => 'banknotes',
            'desc' => 'Mengelola keuangan, pembukuan, dan pelaporan dana organisasi.',
            'tasks' => [
                'Membuat pengajuan pembiayaan kegiatan yang akan dilaksana kan oleh PPG pada bulan tersebut kepada keimaman daerah berdasarkan program tahunan yang telah ditentukan serta menyalurkan sesuai dengan peruntukannya.',
                'Membuat laporan penggunaan keuangan (pemasukan pengeluaran) kepada ketua PPG untuk dilaporkan kepada keimaman daerah.',
                // 'Mengelola iuran anggota dan sumber pendanaan lainnya.',
                // 'Membuat laporan keuangan bulanan dan tahunan.',
                // 'Mengamankan aset dan inventaris keuangan organisasi.'
            ]
        ],
        [
            'role' => 'Kurikulum',
            'icon' => 'book-open',
            'desc' => 'Menyusun dan memantau pelaksanaan materi pendidikan generus.',
            'tasks' => [
                'Menyusun program tahunan, program semester dan program bulanan, dalam bentuk cetak atau perangkat lunak (software) untuk pembinaan generus mengacu pada buku Garis Garis Besar Materi dan Target Pembinaan Generus.',
                'Menyosialisasikan semua program kepada penanggung jawab program tingkat desa, tingkat kelompok, tenaga pengajar dan Lima Unsur Pembina Generus.',
                'Membuat evaluasi program pembinaan generus secara berkala.',
                'Menindaklanjuti hasil evaluasi.',
            ]
        ],
        [
            'role' => 'Tenaga Pendidik',
            'icon' => 'book-open',
            'desc' => 'Menyusun dan memantau pelaksanaan materi pendidikan generus.',
            'tasks' => [
                'Menghimpun data tenaga pengajar (mubaligh/mubalighot tugasan (MT) maupun setempat (MS).',
                'Menyediakan tenaga pengajar secara kuantitas dan kualitas untuk tiap-tiap kelompok, agar kurikulum berjalan dengan baik.',
                'Menyusun dan melaksanakan program peningkatan SDM tenaga pengajar.',
                'Mengoptimalkan amal sholih nya para muballigh/muballighot.',
                'Bekerjasama dengan ketua muballigh daerah dalam peramutan muballigh/muballighot.'
            ]
        ],
        [
            'role' => 'Penggalangan Dana',
            'icon' => 'briefcase',
            'desc' => 'Membina soft-skill dan hard-skill untuk mencetak generus yang mandiri.',
            'tasks' => [
                'Mengadakan kegiatan penggalian dana  dari orang tua/ wali generus, aghniyak, dan pihak lain yang tidak mengikat untuk kelancaran semua kegiatan PPG dan pembinaan generus sesuai dengan perencanaan anggaran yang telah disusun oleh masing-masing bidang atas seizin keimaman.',
                'Berupaya secara maksimal agar semua kegiatan yang telah direncanakan bisa terlaksana.',
                // 'Membangun kerjasama dengan dunia usaha/industri.',
                // 'Mendampingi usaha rintisan (UMKM) milik generus.'
            ]
        ],
        [
            'role' => 'Sarana Prasarana',
            'icon' => 'briefcase',
            'desc' => 'Membina soft-skill dan hard-skill untuk mencetak generus yang mandiri.',
            'tasks' => [
                'Merancang standar minimal sarana dan prasarana yang harus disediakan untuk kegiatan pembinaan generus di kelompok.',
                'Membuat daftar inventaris sarana dan prasarana yang ada di tiap-tiap Kelompok, dan mengadakan pengecekan secara berkala.',
                // 'Membangun kerjasama dengan dunia usaha/industri.',
                // 'Mendampingi usaha rintisan (UMKM) milik generus.'
            ]
        ],
        [
            'role' => 'Kegiatan Muda Mudi',
            'icon' => 'sparkles',
            'desc' => 'Menggerakkan dinamika remaja agar aktif, kompak, dan rukun.',
            'tasks' => [
                'Memiliki database/biodata muda-mudi (pra remaja, remaja dan pra nikah).',
                'Menyusun program kegiatan ekstra kulikuler muda-mudi (pra remaja, remaja dan pra nikah).',
                'Melaksanakan turba pengurus muda-mudi daerah ke pengajian muda-mudi desa.',
                'Mengontrol kelengkapan kepengurusan muda-mudi di tingkat desa dan kelompok.'
            ]
        ],
        [
            'role' => 'Olahraga & Seni',
            'icon' => 'sparkles',
            'desc' => 'Menggerakkan dinamika remaja agar aktif, kompak, dan rukun.',
            'tasks' => [
                'Menyusun program olah raga dan seni (yang tidak ber tentangan dengan Syari’at), bekerja sama dengan bidang kurikulum, bidang KMM dan bidang-bidang lain yang diperlukan.',
                'Membuat program pelatihan bagi para muballigh/muballighot untuk mendesain pembelajaran yang menyenangkan.',
                // 'Melaksanakan turba pengurus muda-mudi daerah ke pengajian muda-mudi desa.',
                // 'Mengontrol kelengkapan kepengurusan muda-mudi di tingkat desa dan kelompok.'
            ]
        ],
        [
            'role' => 'Kemandirian',
            'icon' => 'briefcase',
            'desc' => 'Membina soft-skill dan hard-skill untuk mencetak generus yang mandiri.',
            'tasks' => [
                'Mendata generus (remaja) yang telah lulus sekolah SMP/ SMA dan tidak sekolah/drop out di kelompok berdasarkan bakat dan minat generus.',
                'Merencanakan dan mengadakan pelatihan kemandirian bagi para generus yang disesuaikan dengan buku Garis-Garis Besar Materi dan Target Pembinaan Generus.',
                'Mencarikan serta meng informasikan peluang kerja kepada generus.',
                // 'Mendampingi usaha rintisan (UMKM) milik generus.'
            ]
        ],
        [
            'role' => 'Keputrian',
            'icon' => 'briefcase',
            'desc' => 'Membina soft-skill dan hard-skill untuk mencetak generus yang mandiri.',
            'tasks' => [
                'Merencanakan dan mengadakan pelatihan untuk mempersiapkan generus putri menjadi generus yang sholihah.',
                'Merencanakan dan mengadakan pelatihan untuk mempersiapkan generus putri menjadi calon istri yang sholihah.',
                'Merencanakan dan mengadakan pelatihan untuk mempersiapkan generus putri menjadi calon ibu yang sholihah.',
                'Memberikan pembekalan kemandirian kepada generus putri.'
            ]
        ],
        [
            'role' => 'Bimbingan Konseling',
            'icon' => 'briefcase',
            'desc' => 'Membina soft-skill dan hard-skill untuk mencetak generus yang mandiri.',
            'tasks' => [
                'Membentuk tenaga konseling di tingkat desa/kelompok dan melakukan pendampingan dalam memberikan layanan konsultasi.',
                'Mengidentifikasi permasalahan permasalahan yang timbul dalam pembinaan generus.',
                'Memberikan bimbingan, motivasi dan layanan konseling kepada generus, tenaga pendidik dan orang tua, agar program pembinaan generus berhasil dengan optimal yang disesuai kan dengan buku Garis-Garis Besar Materi dan Target Pembinaan Generus.',
                'Melakukan sharing dan pem bekalan kepada pembina generus, agar proses pembina an generus lebih optimal.'
            ]
        ],
        [
            'role' => 'Tahfidz Al-Qur’an',
            'icon' => 'briefcase',
            'desc' => 'Membina soft-skill dan hard-skill untuk mencetak generus yang mandiri.',
            'tasks' => [
                'Mendata generus yang punya minat dan kemampuan untuk menghafal al-Qur’an.',
                'Menyusun program pembinaan tahfidz al-Qur`an untuk menampung generus yang minat dan punya kemampuan dengan mengacu pada kurikulum tahfidz.',
                'Melakukan sosialisasi program tahfidz al-Qur’an kepada orang tua dan pengajar.',
                'Memberikan bimbingan kepada guru dan generus yang mengikuti program tahfidz agar berhasil dengan optimal.',
                'Melakukan monitoring dan evaluasi (monev) terkait pelaksanaan program tahfidz secara berkala.'
            ]
        ],
    ];
}; ?>

<div>
    {{-- Header: bg-zinc-700 --}}
    <div class="relative bg-zinc-700 pt-32 pb-20 px-6 text-center text-white overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute top-[-20%] right-[10%] w-96 h-96 bg-primary rounded-full mix-blend-screen filter blur-[100px]"></div>
        </div>

        <div class="mb-6 animate-fade-in-up">
            <span
                class="px-3 py-1 rounded-full border border-white/30 text-white text-xs font-semibold uppercase tracking-wider bg-white/10 backdrop-blur-sm">Profile</span>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-6">Tugas & Tanggung Jawab</h1>
            <p class="text-zinc-200 text-lg leading-relaxed max-w-2xl mx-auto">
                Panduan kerja masing-masing bidang dalam menjalankan amanah organisasi demi tercapainya visi dan misi bersama.
            </p>
        </div>
    </div>

    {{-- Section: bg-zinc-50 --}}
    <section class="py-20 bg-zinc-50">
        <div class="container mx-auto px-6">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($duties as $duty)
                    {{-- Card: border-zinc-200 --}}
                    <div class="bg-white rounded-2xl p-8 border border-zinc-200 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 group">

                        <div class="flex items-center gap-4 mb-6">
                            {{-- Icon BG: bg-primary/10 (Ok to keep or change to zinc-100) --}}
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
                            <h2 class="text-xl font-bold text-zinc-700">{{ $duty['role'] }}</h2>
                        </div>

                        {{-- Desc Divider: border-zinc-200 --}}
                        {{-- <p class="text-zinc-500 text-sm mb-6 leading-relaxed border-b border-zinc-200 pb-4">
                            {{ $duty['desc'] }}
                        </p> --}}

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
                    *Tugas bidang-bidang PPG bersifat kolektif dan pelaksanaannya dengan cara musyawarah.
                </p>
            </div>

        </div>
    </section>
</div>
