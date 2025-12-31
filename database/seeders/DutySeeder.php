<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Duty;

class DutySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $duties = [
            [
                'role' => 'Ketua',
                'icon' => 'user-group',
                'description' => 'Bertanggung jawab penuh atas jalannya roda organisasi dan pengambilan keputusan strategis.',
                'tasks' => [
                    'Bertanggungjawab atas semua kegiatan PPG di daerah.',
                    'Melaksanakan musyawaroh bersama pengurus PPG.',
                    'Melaporkan hasil musyawaroh PPG kepada keimaman dan 4S daerah.',
                    'Bertangung jawab terhadap pelaksanaan pembinaan generus di kelompok se daerah sesuai dengan buku Garis-Garis Besar Materi dan Target Pembinaan Generus.',
                    'Mengkoordinasikan turba pengurus PPG pada pertemuan Lima Unsur Pembina Generus di kelompok.',
                    'Menyusun perencanaan anggaran kegiatan PPG dan kegiatan pembinaan generus selama satu tahun yang diusulkan oleh masing-masing bidang.'
                ],
                'order' => 1
            ],
            [
                'role' => 'Sekretaris',
                'icon' => 'document-text',
                'description' => 'Mengelola administrasi, surat-menyurat, dan pengarsipan data organisasi.',
                'tasks' => [
                    'Bertanggung jawab atas administrasi PPG di daerah.'
                ],
                'order' => 2
            ],
            [
                'role' => 'Bendahara',
                'icon' => 'calculator',
                'description' => 'Mengelola keuangan, pembukuan, dan pelaporan dana organisasi.',
                'tasks' => [
                    'Membuat pengajuan pembiayaan kegiatan yang akan dilaksana kan oleh PPG pada bulan tersebut kepada keimaman daerah berdasarkan program tahunan yang telah ditentukan serta menyalurkan sesuai dengan peruntukannya.',
                    'Membuat laporan penggunaan keuangan (pemasukan pengeluaran) kepada ketua PPG untuk dilaporkan kepada keimaman daerah.',
                ],
                'order' => 3
            ],
            [
                'role' => 'Kurikulum',
                'icon' => 'book-open',
                'description' => 'Menyusun silabus, program tahunan, dan memantau target materi pendidikan generus.',
                'tasks' => [
                    'Menyusun program tahunan, program semester dan program bulanan, dalam bentuk cetak atau perangkat lunak (software) untuk pembinaan generus mengacu pada buku Garis Garis Besar Materi dan Target Pembinaan Generus.',
                    'Menyosialisasikan semua program kepada penanggung jawab program tingkat desa, tingkat kelompok, tenaga pengajar dan Lima Unsur Pembina Generus.',
                    'Membuat evaluasi program pembinaan generus secara berkala.',
                    'Menindaklanjuti hasil evaluasi.',
                ],
                'order' => 4
            ],
            [
                'role' => 'Tenaga Pendidik',
                'icon' => 'academic-cap',
                'description' => 'Mengelola sumber daya pengajar (Muballigh/ot) dan peningkatan kompetensi SDM.',
                'tasks' => [
                    'Menghimpun data tenaga pengajar (mubaligh/mubalighot tugasan (MT) maupun setempat (MS).',
                    'Menyediakan tenaga pengajar secara kuantitas dan kualitas untuk tiap-tiap kelompok, agar kurikulum berjalan dengan baik.',
                    'Menyusun dan melaksanakan program peningkatan SDM tenaga pengajar.',
                    'Mengoptimalkan amal sholih nya para muballigh/muballighot.',
                    'Bekerjasama dengan ketua muballigh daerah dalam peramutan muballigh/muballighot.'
                ],
                'order' => 5
            ],
            [
                'role' => 'Penggalangan Dana',
                'icon' => 'banknotes',
                'description' => 'Mengupayakan pendanaan mandiri untuk kelancaran operasional kegiatan PPG.',
                'tasks' => [
                    'Mengadakan kegiatan penggalian dana dari orang tua/ wali generus, aghniyak, dan pihak lain yang tidak mengikat untuk kelancaran semua kegiatan PPG dan pembinaan generus sesuai dengan perencanaan anggaran yang telah disusun oleh masing-masing bidang atas seizin keimaman.',
                    'Berupaya secara maksimal agar semua kegiatan yang telah direncanakan bisa terlaksana.',
                ],
                'order' => 6
            ],
            [
                'role' => 'Sarana Prasarana',
                'icon' => 'wrench-screwdriver',
                'description' => 'Menyediakan, mendata, dan memelihara fasilitas pendukung kegiatan belajar mengajar.',
                'tasks' => [
                    'Merancang standar minimal sarana dan prasarana yang harus disediakan untuk kegiatan pembinaan generus di kelompok.',
                    'Membuat daftar inventaris sarana dan prasarana yang ada di tiap-tiap Kelompok, dan mengadakan pengecekan secara berkala.',
                ],
                'order' => 7
            ],
            [
                'role' => 'Kegiatan Muda Mudi',
                'icon' => 'sparkles',
                'description' => 'Menggerakkan dinamika remaja agar aktif, kompak, rukun, dan terbina.',
                'tasks' => [
                    'Memiliki database/biodata muda-mudi (pra remaja, remaja dan pra nikah).',
                    'Menyusun program kegiatan ekstra kulikuler muda-mudi (pra remaja, remaja dan pra nikah).',
                    'Melaksanakan turba pengurus muda-mudi daerah ke pengajian muda-mudi desa.',
                    'Mengontrol kelengkapan kepengurusan muda-mudi di tingkat desa dan kelompok.'
                ],
                'order' => 8
            ],
            [
                'role' => 'Olahraga & Seni',
                'icon' => 'trophy',
                'description' => 'Mewadahi bakat minat generus dalam bidang fisik, kesehatan, dan kreativitas positif.',
                'tasks' => [
                    'Menyusun program olah raga dan seni (yang tidak ber tentangan dengan Syari’at), bekerja sama dengan bidang kurikulum, bidang KMM dan bidang-bidang lain yang diperlukan.',
                    'Membuat program pelatihan bagi para muballigh/muballighot untuk mendesain pembelajaran yang menyenangkan.',
                ],
                'order' => 9
            ],
            [
                'role' => 'Kemandirian',
                'icon' => 'briefcase',
                'description' => 'Membekali generus dengan soft-skill dan hard-skill agar siap bekerja atau berwirausaha.',
                'tasks' => [
                    'Mendata generus (remaja) yang telah lulus sekolah SMP/ SMA dan tidak sekolah/drop out di kelompok berdasarkan bakat dan minat generus.',
                    'Merencanakan dan mengadakan pelatihan kemandirian bagi para generus yang disesuaikan dengan buku Garis-Garis Besar Materi dan Target Pembinaan Generus.',
                    'Mencarikan serta meng informasikan peluang kerja kepada generus.',
                ],
                'order' => 10
            ],
            [
                'role' => 'Keputrian',
                'icon' => 'heart',
                'description' => 'Membina generus putri menjadi wanita sholihah, serta persiapan menjadi istri dan ibu ideal.',
                'tasks' => [
                    'Merencanakan dan mengadakan pelatihan untuk mempersiapkan generus putri menjadi generus yang sholihah.',
                    'Merencanakan dan mengadakan pelatihan untuk mempersiapkan generus putri menjadi calon istri yang sholihah.',
                    'Merencanakan dan mengadakan pelatihan untuk mempersiapkan generus putri menjadi calon ibu yang sholihah.',
                    'Memberikan pembekalan kemandirian kepada generus putri.'
                ],
                'order' => 11
            ],
            [
                'role' => 'Bimbingan Konseling',
                'icon' => 'chat-bubble-left-right',
                'description' => 'Memberikan layanan konsultasi, motivasi, dan solusi atas permasalahan generus.',
                'tasks' => [
                    'Membentuk tenaga konseling di tingkat desa/kelompok dan melakukan pendampingan dalam memberikan layanan konsultasi.',
                    'Mengidentifikasi permasalahan permasalahan yang timbul dalam pembinaan generus.',
                    'Memberikan bimbingan, motivasi dan layanan konseling kepada generus, tenaga pendidik dan orang tua, agar program pembinaan generus berhasil dengan optimal yang disesuai kan dengan buku Garis-Garis Besar Materi dan Target Pembinaan Generus.',
                    'Melakukan sharing dan pem bekalan kepada pembina generus, agar proses pembina an generus lebih optimal.'
                ],
                'order' => 12
            ],
            [
                'role' => 'Tahfidz Al-Qur’an',
                'icon' => 'bookmark-square',
                'description' => 'Mewadahi dan membina generus penghafal Al-Qur\'an agar mutqin dan terjaga.',
                'tasks' => [
                    'Mendata generus yang punya minat dan kemampuan untuk menghafal al-Qur’an.',
                    'Menyusun program pembinaan tahfidz al-Qur`an untuk menampung generus yang minat dan punya kemampuan dengan mengacu pada kurikulum tahfidz.',
                    'Melakukan sosialisasi program tahfidz al-Qur’an kepada orang tua dan pengajar.',
                    'Memberikan bimbingan kepada guru dan generus yang mengikuti program tahfidz agar berhasil dengan optimal.',
                    'Melakukan monitoring dan evaluasi (monev) terkait pelaksanaan program tahfidz secara berkala.'
                ],
                'order' => 13
            ],
        ];

        foreach ($duties as $duty) {
            Duty::updateOrCreate(
                ['role' => $duty['role']], // Cek agar tidak duplikat
                $duty
            );
        }
    }
}
