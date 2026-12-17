# Panduan Pengembangan Fitur E-Raport

> **Proyek:** `web-ppg`\
> **Stack utama:** Laravel 12, Livewire 3, Volt, Tailwind CSS 4, MySQL\
> **Status dokumen:** Panduan kerja teknis berdasarkan hasil audit
> statis dan keputusan kebutuhan yang telah disepakati.\
> **Tujuan:** Menjadi acuan pengembangan E-Raport secara bertahap tanpa
> membangun ulang aplikasi yang sudah ada.

------------------------------------------------------------------------

## 1. Tujuan dan prinsip pengembangan

Pengembangan E-Raport diarahkan untuk membuat proses pengisian,
penyimpanan, penyelesaian, riwayat, rekap tahunan, pemantauan, dan
pencetakan raport lebih stabil serta mudah dikelola.

Prinsip yang harus dijaga:

1.  **Pertahankan arsitektur yang ada.** Lanjutkan Laravel 12, Livewire
    3/Volt, dan komponen UI yang sudah digunakan.
2.  **Kerjakan secara bertahap.** Selesaikan masalah fondasi sebelum
    menambah fitur lanjutan.
3.  **Jaga data historis.** Perubahan template tidak boleh mengubah isi
    raport semester yang sudah selesai.
4.  **Validasi akses di server.** Pembatasan data tidak cukup hanya
    dengan menyembunyikan menu atau tombol.
5.  **Utamakan konsistensi data.** Penyimpanan dan penyelesaian raport
    harus aman dari kegagalan sebagian.
6.  **Uji aturan bisnis.** Setiap perubahan proses penting harus
    memiliki pengujian otomatis.

## 2. Keputusan kebutuhan yang sudah disepakati

Keputusan berikut menjadi acuan implementasi. Jangan mengubahnya tanpa
keputusan baru dari pemilik aplikasi.

  -----------------------------------------------------------------------
  Area                                Keputusan
  ----------------------------------- -----------------------------------
  Alur publikasi                      **Langsung.** PJP mengisi,
                                      menyimpan, lalu menyelesaikan
                                      raport. Setelah selesai, raport
                                      langsung tersedia untuk preview dan
                                      cetak.

  Persetujuan Admin                   Tidak ada tahap persetujuan Admin
                                      Bidang sebagai prasyarat publikasi.

  Riwayat nilai                       Simpan riwayat per semester dan
                                      sediakan rekap tahunan dari
                                      Semester 1 dan Semester 2.

  Visibilitas raport                  Internal/PJP. Tidak ada portal
                                      orang tua/wali atau akses publik.

  Batas akses PJP                     PJP Desa/Kelompok hanya dapat
                                      mengakses Generus dan raport dalam
                                      wilayah/kelompok yang menjadi
                                      kewenangannya.

  Perubahan raport selesai            Gunakan mekanisme koreksi/buka
                                      kembali yang terkontrol, disertai
                                      alasan dan catatan audit.
  -----------------------------------------------------------------------

### Matriks akses awal

  -----------------------------------------------------------------------
  Peran                               Hak akses yang diharapkan
  ----------------------------------- -----------------------------------
  Super Admin                         Akses dan pengelolaan seluruh data
                                      sesuai kewenangan sistem.

  Admin Bidang                        Mengelola konfigurasi/template dan
                                      memantau data sesuai permission.
                                      Bukan pemberi persetujuan
                                      publikasi.

  PJP Desa                            Mengisi dan melihat raport Generus
                                      dalam desa serta kelompok yang
                                      menjadi kewenangannya.

  PJP Kelompok                        Mengisi dan melihat raport Generus
                                      dalam kelompok yang ditugaskan
                                      kepadanya.
  -----------------------------------------------------------------------

> Sesuaikan nama role dan permission dengan implementasi aktual di
> database. Matriks ini adalah aturan fungsional, bukan instruksi untuk
> membuat role duplikat.

------------------------------------------------------------------------

## 3. Hasil audit awal dan prioritas perbaikan

Audit sebelumnya merupakan **audit statis dan parsial**, bukan hasil
pengujian runtime menyeluruh. Temuan berikut perlu diverifikasi kembali
terhadap branch dan skema database terbaru sebelum mengubah kode.

### 3.1 Penyelesaian raport berpotensi tetap berjalan ketika penyimpanan gagal

Temuan awal: `markAsComplete()` memanggil `save()`, lalu mengubah status
menjadi `selesai`. Jika `save()` menangkap exception sendiri dan tidak
mengembalikan status kegagalan, proses penyelesaian berpotensi tetap
berjalan.

**Arah perbaikan:**

-   Buat proses penyimpanan mengembalikan hasil yang dapat diperiksa
    atau melempar exception.
-   Jalankan penyimpanan nilai dan perubahan status dalam satu
    `DB::transaction()`.
-   Jika validasi atau penyimpanan gagal, status tidak boleh berubah
    menjadi `selesai`.
-   Tampilkan pesan kegagalan yang jelas kepada PJP.
-   Pastikan tombol penyelesaian tidak dapat dikirim berulang kali saat
    proses berjalan.

### 3.2 Template dapat mengubah data raport historis

Temuan awal: template atau item template berpotensi diedit/dihapus
meskipun telah dipakai oleh raport lama.

**Arah perbaikan:**

-   Terapkan versi template.
-   Versi yang telah digunakan untuk membuat raport tidak boleh diubah
    secara destruktif.
-   Saat raport dibuat, simpan referensi versi template dan/atau
    snapshot struktur item yang digunakan.
-   Perubahan template dilakukan dengan membuat versi baru.
-   Jangan menghapus item yang masih direferensikan oleh data historis.

### 3.3 Autosave berpotensi terlalu sering menyimpan

Temuan awal: autosave berpotensi memproses seluruh item setiap kali ada
perubahan, sementara error dapat tertangkap tanpa terlihat oleh
pengguna.

**Arah perbaikan:**

-   Terapkan debounce agar perubahan yang berdekatan tidak memicu banyak
    request.
-   Simpan hanya item yang berubah jika struktur komponen memungkinkan.
-   Tampilkan status `Menyimpan`, `Tersimpan`, atau `Gagal menyimpan`.
-   Sediakan mekanisme retry yang aman.
-   Jangan menganggap data tersimpan jika server belum mengonfirmasi
    keberhasilan.

### 3.4 Pemeriksaan akses belum seragam

Temuan awal: pemeriksaan akses pada preview, detail, PDF, dan halaman
pengisian tampak menggunakan pola yang berbeda.

**Arah perbaikan:**

-   Audit seluruh route, controller, Livewire component, dan query yang
    mengambil data raport.
-   Pusatkan aturan otorisasi pada Laravel Policy atau service otorisasi
    yang konsisten.
-   Terapkan pemeriksaan pada setiap endpoint, termasuk endpoint PDF dan
    unduhan.
-   Uji akses lintas desa/kelompok, bukan hanya akses normal.
-   Jangan mengandalkan filter tampilan sebagai pengamanan.

### 3.5 Pemilihan raport untuk PDF lengkap perlu konteks periode

Temuan awal: `FullRaportController` berpotensi memilih raport selesai
terbaru hanya berdasarkan `generus_id`.

**Arah perbaikan:**

-   Pemilihan raport harus mempertimbangkan tahun ajaran dan
    semester/periode.
-   Pastikan PDF tidak diam-diam mengambil raport dari periode yang
    salah.
-   Jika raport wajib belum selesai, tampilkan kondisi belum tersedia
    dengan jelas.
-   Hindari menghasilkan dokumen yang hanya berisi cover/biodata jika
    pengguna mengharapkan raport lengkap.

### 3.6 Query pencarian template perlu pengelompokan kondisi

Temuan awal: penggunaan `orWhere` yang tidak dikelompokkan dapat
mengubah logika filter lain.

**Arah perbaikan:**

-   Kelompokkan pencarian beberapa kolom dalam closure
    `where(function ($query) { ... })`.
-   Tambahkan pengujian kombinasi pencarian, status, jenjang, dan filter
    lain yang tersedia.

------------------------------------------------------------------------

## 4. Tahapan implementasi

Kerjakan tahapan secara berurutan. Jangan melompat ke rekap tahunan
sebelum identitas periode dan penyimpanan raport semester stabil.

### Sprint 0 --- Verifikasi kondisi aktual

**Tujuan:** Memastikan temuan audit sesuai dengan kode dan database
terbaru.

Checklist:

-   [ ] Pastikan branch dan commit yang menjadi dasar pengerjaan.
-   [ ] Periksa migration terkait template, item template, entry raport,
    nilai/detail raport, Generus, dan relasi wilayah/kelompok.
-   [ ] Periksa model, relasi, casts, enum/status, dan foreign key.
-   [ ] Periksa seluruh route E-Raport.
-   [ ] Periksa Volt component/Livewire class dan Blade view yang
    menangani entry, detail, preview, serta PDF.
-   [ ] Periksa middleware, Policy, Gate, dan permission yang sudah
    tersedia.
-   [ ] Catat struktur tabel aktual sebelum merancang migration baru.
-   [ ] Jalankan test suite dan catat baseline kegagalan.
-   [ ] Buat daftar file yang akan diubah dan risiko migrasinya.

**Output sprint:** catatan audit aktual, peta alur data, daftar masalah
terverifikasi, dan rencana perubahan skema.

### Sprint 1 --- Stabilitas penyimpanan dan keamanan

**Tujuan:** Memastikan nilai tidak hilang dan raport tidak dapat
diselesaikan ketika penyimpanan gagal.

Checklist:

-   [ ] Refactor proses save agar keberhasilan/kegagalan dapat diketahui
    pemanggil.
-   [ ] Gunakan transaksi database untuk operasi penyimpanan yang harus
    atomik.
-   [ ] Perbaiki `markAsComplete()` agar hanya mengubah status setelah
    seluruh data valid dan tersimpan.
-   [ ] Tambahkan validasi kelengkapan sebelum penyelesaian.
-   [ ] Perbaiki autosave dengan debounce dan status penyimpanan yang
    terlihat.
-   [ ] Pastikan kegagalan autosave tidak ditelan tanpa pemberitahuan.
-   [ ] Audit akses entry, detail, preview, dan PDF.
-   [ ] Terapkan Laravel Policy atau pola otorisasi terpusat.
-   [ ] Tambahkan log untuk penyelesaian, pembukaan kembali, dan koreksi
    raport.
-   [ ] Tambahkan pengujian otomatis untuk alur berhasil dan gagal.

**Kriteria selesai:**

-   Kegagalan penyimpanan tidak mengubah status menjadi `selesai`.
-   Tidak ada penyelesaian raport dengan data wajib yang belum valid.
-   PJP tidak dapat membuka data di luar wilayah/kelompoknya melalui URL
    atau request langsung.
-   PDF dan preview menerapkan aturan akses yang sama.
-   Status autosave dapat dipahami pengguna.

### Sprint 2 --- Tahun ajaran dan periode semester

**Tujuan:** Setiap raport terikat pada tahun ajaran dan periode yang
jelas.

Checklist:

-   [ ] Audit apakah tabel tahun ajaran/periode sudah tersedia.
-   [ ] Jika belum tersedia, rancang tabel tahun ajaran dan periode
    semester.
-   [ ] Buat pengelolaan tahun ajaran.
-   [ ] Buat dua periode semester dalam setiap tahun ajaran sesuai
    kebijakan lembaga.
-   [ ] Tentukan periode aktif untuk pengisian.
-   [ ] Tambahkan relasi periode pada entry raport.
-   [ ] Buat strategi backfill untuk data raport lama.
-   [ ] Tambahkan filter tahun ajaran dan semester pada daftar raport.
-   [ ] Cegah duplikasi raport untuk Generus, template/jenis raport, dan
    periode yang sama sesuai aturan bisnis.

**Contoh rancangan konseptual:**

`academic_years` - `id` - `name` --- contoh `2026/2027` - `start_date` -
`end_date` - `is_active` - timestamps

`academic_periods` - `id` - `academic_year_id` - `type` --- misalnya
`semester_1` atau `semester_2` - `start_date` - `end_date` - `status` -
timestamps

Relasi periode ke tabel entry raport yang sudah ada dapat menggunakan
`academic_period_id`.

> Nama tabel dan kolom di atas hanya rancangan konseptual. Periksa
> migration aktual terlebih dahulu agar tidak membuat tabel/kolom
> duplikat. Tentukan juga aturan unik berdasarkan struktur template,
> jenjang, wilayah, dan jenis raport yang benar-benar digunakan.

### Sprint 3 --- Versi template dan perlindungan data historis

**Tujuan:** Template baru tidak mengubah raport yang telah dibuat dengan
template versi lama.

Checklist:

-   [ ] Tentukan struktur versi template sesuai model yang ada.
-   [ ] Tambahkan nomor versi atau entitas versi template.
-   [ ] Simpan versi template yang digunakan pada setiap entry raport.
-   [ ] Simpan snapshot item, urutan, label, tipe input, bobot, dan
    aturan penilaian yang relevan.
-   [ ] Jadikan versi yang sudah digunakan bersifat immutable.
-   [ ] Sediakan aksi duplikasi template untuk membuat versi baru.
-   [ ] Cegah penghapusan versi/item yang masih direferensikan.
-   [ ] Pastikan preview dan PDF membaca struktur historis yang benar.

**Kriteria selesai:**

-   Mengedit template aktif tidak mengubah raport semester sebelumnya.
-   Raport lama tetap dapat dibuka dan dicetak dengan susunan item yang
    sama seperti saat dibuat.
-   Versi template dapat ditelusuri dari setiap entry raport.

### Sprint 4 --- Riwayat semester dan rekap tahunan

**Tujuan:** Menyediakan histori setiap semester dan ringkasan satu tahun
ajaran.

Checklist:

-   [ ] Buat halaman riwayat raport per Generus.
-   [ ] Tampilkan tahun ajaran, semester, status, tanggal penyelesaian,
    dan aksi preview/cetak.
-   [ ] Pastikan setiap semester disimpan sebagai data tersendiri.
-   [ ] Definisikan aturan agregasi tahunan bersama pemilik kebijakan
    penilaian.
-   [ ] Buat rekap tahunan berdasarkan data Semester 1 dan Semester 2.
-   [ ] Tampilkan status kelengkapan kedua semester.
-   [ ] Simpan waktu pembuatan dan pembuat rekap jika rekap disimpan
    sebagai snapshot.
-   [ ] Sediakan proses regenerasi rekap setelah koreksi semester yang
    sah.
-   [ ] Pastikan rekap tahunan tidak menimpa raport semester.

**Catatan penting tentang perhitungan:**

Jangan langsung merata-ratakan seluruh nilai. Tentukan kebijakan
berdasarkan jenis data:

-   Nilai numerik: apakah rata-rata sederhana, bobot tertentu, nilai
    akhir, atau metode lain?
-   Predikat/huruf: apakah ada tabel konversi resmi?
-   Capaian kompetensi: apakah digabung, dibandingkan, atau ditampilkan
    sebagai perkembangan?
-   Catatan naratif: bagaimana merangkum catatan dua semester tanpa
    menghilangkan konteks?
-   Kehadiran dan data kuantitatif: apakah dijumlahkan, dirata-ratakan,
    atau ditampilkan terpisah?

Rekap tahunan sebaiknya hanya berstatus lengkap jika seluruh raport
semester yang diwajibkan sudah selesai.

**Rancangan konseptual opsional:**

`annual_raport_summaries` - `id` - `generus_id` - `academic_year_id` -
`summary_data` --- JSON jika sesuai dengan pola penyimpanan aplikasi -
`annual_notes` - `generated_by` - `generated_at` - timestamps

Tambahkan unique constraint berdasarkan Generus dan tahun ajaran,
setelah memastikan kebutuhan satu atau beberapa jenis raport per
Generus.

### Sprint 5 --- Dashboard pemantauan dan dokumen

**Tujuan:** Memudahkan Admin Bidang dan PJP memantau progres serta
mencetak dokumen.

Checklist:

-   [ ] Dashboard jumlah raport belum dimulai, sedang dikerjakan, dan
    selesai.
-   [ ] Filter tahun ajaran, semester, desa, kelompok, dan jenjang.
-   [ ] Pastikan setiap role hanya melihat cakupan data yang diizinkan.
-   [ ] Tampilkan daftar Generus yang belum memiliki raport pada periode
    aktif.
-   [ ] Tampilkan indikator kelengkapan dan waktu pembaruan.
-   [ ] Optimalkan query dengan eager loading dan pagination.
-   [ ] Sediakan preview dan cetak satu raport.
-   [ ] Evaluasi cetak massal berdasarkan desa/kelompok/periode.
-   [ ] Pastikan proses PDF massal tidak membebani request web terlalu
    lama; pertimbangkan queue jika volume data besar.
-   [ ] Pastikan format PDF konsisten dengan identitas visual dan ukuran
    kertas yang telah digunakan aplikasi.

### Sprint 6 --- Pengujian akhir dan rilis

Checklist:

-   [ ] Jalankan seluruh test suite.
-   [ ] Uji akses semua role.
-   [ ] Uji batas desa dan kelompok.
-   [ ] Uji dua semester dalam satu tahun ajaran.
-   [ ] Uji template versi lama dan versi baru.
-   [ ] Uji kegagalan saat menyimpan dan menyelesaikan raport.
-   [ ] Uji preview, PDF satuan, dan PDF massal.
-   [ ] Periksa query lambat dan N+1.
-   [ ] Siapkan backup database sebelum migration produksi.
-   [ ] Uji migration pada salinan/staging database.
-   [ ] Siapkan prosedur rollback dan pemulihan.
-   [ ] Dokumentasikan perubahan skema, permission, dan alur kerja.
-   [ ] Rilis bertahap dan pantau log setelah deployment.

------------------------------------------------------------------------

## 5. Rekomendasi struktur kode

Gunakan struktur yang mengikuti pola aplikasi saat ini. Jangan
memindahkan seluruh kode hanya demi mengikuti contoh struktur berikut.

Contoh pemisahan tanggung jawab:

``` text
app/
├── Policies/
│   └── RaportEntryPolicy.php
├── Services/
│   └── ERaport/
│       ├── RaportEntryService.php
│       ├── RaportValidationService.php
│       ├── RaportCompletionService.php
│       ├── RaportAccessService.php
│       ├── AcademicPeriodService.php
│       ├── RaportTemplateVersionService.php
│       └── AnnualRaportService.php
```

Tanggung jawab yang disarankan:

  -----------------------------------------------------------------------
  Komponen                            Tanggung jawab
  ----------------------------------- -----------------------------------
  Livewire/Volt                       State UI, interaksi, validasi awal,
                                      memanggil service, dan feedback
                                      pengguna.

  Service                             Menjalankan aturan bisnis dan
                                      transaksi lintas model.

  Policy                              Menentukan apakah pengguna boleh
                                      melihat/mengubah/menyelesaikan
                                      resource.

  Model                               Relasi, casts, scope sederhana, dan
                                      perilaku model yang sesuai.

  Job/Queue                           Pembuatan PDF massal atau pekerjaan
                                      berat jika dibutuhkan.
  -----------------------------------------------------------------------

Hindari menaruh seluruh aturan bisnis dalam Blade view atau callback UI.

------------------------------------------------------------------------

## 6. Rancangan pengujian minimum

Gunakan PHPUnit atau Pest sesuai standar yang sudah dipakai repository.
Jangan menambahkan framework test baru jika tidak diperlukan.

### Penyimpanan dan penyelesaian

-   [ ] Penyimpanan nilai valid berhasil.
-   [ ] Penyimpanan gagal dan transaksi di-rollback.
-   [ ] Status tetap belum selesai ketika penyimpanan gagal.
-   [ ] Data wajib yang kosong menolak penyelesaian.
-   [ ] Penyelesaian berhasil mengubah status tepat satu kali.
-   [ ] Request berulang tidak membuat data duplikat.

### Otorisasi

-   [ ] Super Admin dapat mengakses cakupan yang diizinkan.
-   [ ] Admin Bidang hanya dapat mengakses fitur sesuai permission.
-   [ ] PJP Desa tidak dapat mengakses desa lain.
-   [ ] PJP Kelompok tidak dapat mengakses kelompok lain.
-   [ ] Pengguna tanpa hak tidak dapat mengakses preview/PDF melalui URL
    langsung.

### Periode dan histori

-   [ ] Raport terhubung ke periode yang benar.
-   [ ] Raport Semester 1 dan Semester 2 tersimpan terpisah.
-   [ ] Filter periode mengembalikan data yang sesuai.
-   [ ] Duplikasi raport pada kombinasi unik ditolak.
-   [ ] Data lama berhasil dipetakan melalui proses backfill.

### Template dan rekap tahunan

-   [ ] Versi template lama tidak berubah setelah versi baru dibuat.
-   [ ] Entry lama tetap memakai struktur template historis.
-   [ ] Rekap tahunan menolak atau menandai semester yang belum lengkap.
-   [ ] Aturan agregasi sesuai kebijakan penilaian.
-   [ ] Koreksi semester yang sah dapat memperbarui rekap tanpa
    menghapus histori.

------------------------------------------------------------------------

## 7. Urutan kerja yang disarankan untuk setiap perubahan

Ikuti siklus ini untuk setiap task:

1.  **Pahami alur saat ini.** Telusuri route → komponen Livewire/Volt →
    service/model → database → view/PDF.
2.  **Buat reproduksi masalah.** Tuliskan kondisi awal, langkah, hasil
    aktual, dan hasil yang diharapkan.
3.  **Tulis pengujian.** Buat test yang gagal pada perilaku lama dan
    mengunci perilaku yang diharapkan.
4.  **Implementasikan perubahan terkecil.** Hindari refactor besar yang
    tidak diperlukan untuk menyelesaikan task.
5.  **Jalankan test terkait.** Lanjutkan dengan test suite yang lebih
    luas.
6.  **Periksa dampak data.** Evaluasi migration, data lama, foreign key,
    dan kemungkinan duplikasi.
7.  **Periksa UI dan otorisasi.** Pastikan feedback jelas dan akses
    tetap dibatasi.
8.  **Dokumentasikan.** Catat perubahan, keputusan, cara pengujian, dan
    risiko yang tersisa.

### Format catatan task

Gunakan format berikut pada issue atau catatan pengerjaan:

``` text
Judul:
Latar belakang:
Perilaku saat ini:
Perilaku yang diharapkan:
File/komponen terkait:
Perubahan database:
Aturan akses:
Skenario pengujian:
Risiko dan rencana rollback:
Kriteria selesai:
```

------------------------------------------------------------------------

## 8. Prompt kerja untuk AI coding assistant

Gunakan prompt berikut saat meminta bantuan AI coding assistant.
Jalankan satu task per prompt agar perubahan tetap terarah.

### Prompt A --- Audit sebelum implementasi

``` text
Anda bertindak sebagai Laravel 12 + Livewire 3/Volt senior engineer.
Audit implementasi E-Raport pada repository ini tanpa mengubah kode terlebih dahulu.

Keputusan produk:
- PJP mengisi, menyimpan, lalu menyelesaikan raport secara langsung.
- Tidak ada approval Admin Bidang sebagai prasyarat publikasi.
- Riwayat raport disimpan per semester dan tersedia rekap tahunan.
- Raport hanya untuk penggunaan internal/PJP.
- PJP hanya boleh mengakses Generus sesuai cakupan desa/kelompoknya.

Telusuri route, middleware, Policy, Livewire/Volt, model, migration,
service, query, preview, dan PDF. Verifikasi temuan audit sebelumnya:
1. save() dan markAsComplete() harus konsisten ketika penyimpanan gagal.
2. Template tidak boleh mengubah raport historis.
3. Autosave harus memberi feedback dan tidak membuang error.
4. Otorisasi entry/detail/preview/PDF harus konsisten.
5. Pemilihan PDF harus berdasarkan periode yang benar.
6. Query pencarian template harus mengelompokkan kondisi OR.

Berikan:
- alur data aktual,
- file dan baris kode terkait,
- temuan yang terbukti dan yang belum terbukti,
- risiko terhadap data lama,
- test yang sudah tersedia,
- rencana perubahan terkecil.

Jangan membuat migration atau mengubah file sebelum audit dilaporkan.
```

### Prompt B --- Implementasi satu task dengan test

``` text
Implementasikan task berikut pada repository yang sudah ada:

[TULISKAN SATU TASK SECARA SPESIFIK]

Aturan:
- Pertahankan Laravel 12, Livewire 3/Volt, dan pola arsitektur repository.
- Periksa implementasi dan migration yang ada sebelum menambah file atau kolom.
- Jangan membuat ulang fitur yang sudah tersedia.
- Terapkan authorization server-side.
- Gunakan DB transaction untuk operasi yang harus atomik.
- Tulis atau perbarui automated test terlebih dahulu sesuai perilaku yang diharapkan.
- Jaga kompatibilitas data historis dan siapkan backfill jika diperlukan.
- Jangan mengubah keputusan produk: tidak ada approval Admin Bidang; raport internal/PJP; riwayat semester dan rekap tahunan.

Sebelum selesai:
1. Jalankan test terkait.
2. Laporkan file yang diubah.
3. Jelaskan migration dan dampaknya pada data lama.
4. Sebutkan hasil test yang benar-benar dijalankan.
5. Catat pekerjaan lanjutan dan risiko yang belum terselesaikan.

Jangan mengklaim test berhasil jika belum dijalankan.
```

### Prompt C --- Review perubahan

``` text
Lakukan code review terhadap perubahan E-Raport berikut.
Fokus pada bug, regresi, keamanan otorisasi, konsistensi transaksi,
integritas data historis, performa query, dan kualitas test.

Periksa khusus:
- Apakah PJP dapat mengakses data di luar cakupannya?
- Apakah kegagalan penyimpanan dapat membuat raport berstatus selesai?
- Apakah template baru mengubah raport lama?
- Apakah semester dan tahun ajaran selalu dipilih secara eksplisit?
- Apakah rekap tahunan mengikuti aturan agregasi yang disepakati?
- Apakah preview dan PDF menerapkan Policy yang sama?

Urutkan temuan berdasarkan tingkat risiko.
Sertakan file/baris, skenario reproduksi, dan rekomendasi perbaikan.
Jangan mengubah kode; berikan hasil review terlebih dahulu.
```

------------------------------------------------------------------------

## 9. Risiko dan keputusan yang masih perlu ditetapkan

Sebelum implementasi bagian terkait, pastikan keputusan berikut telah
disepakati:

1.  **Aturan nilai tahunan:** metode penggabungan nilai numerik,
    predikat, capaian, dan catatan naratif.
2.  **Koreksi raport selesai:** role yang boleh membuka kembali, alasan
    wajib, batas waktu, dan apakah perlu notifikasi.
3.  **Periode aktif:** siapa yang boleh mengaktifkan/menutup periode dan
    apakah pengisian terlambat diperbolehkan.
4.  **Duplikasi raport:** apakah satu Generus dapat memiliki lebih dari
    satu jenis/template raport pada periode yang sama.
5.  **Perubahan penugasan PJP:** bagaimana akses terhadap raport lama
    ditangani ketika PJP berpindah desa/kelompok.
6.  **PDF massal:** perkiraan jumlah raport per proses, format bundel,
    dan kebutuhan antrean.
7.  **Retensi dan audit:** berapa lama log perubahan harus disimpan dan
    siapa yang boleh melihatnya.

Jangan menebak kebijakan penilaian atau aturan organisasi. Catat
keputusan sebelum membuat logika final.

------------------------------------------------------------------------

## 10. Estimasi urutan dan beban kerja

Estimasi awal sebelumnya adalah sekitar **25--40 hari kerja untuk satu
developer yang sudah memahami repository**. Angka ini merupakan
perkiraan kasar, bukan komitmen jadwal. Waktu aktual bergantung pada
kondisi migration, kualitas test yang sudah ada, kompleksitas template,
volume data lama, dan aturan penilaian tahunan.

  -----------------------------------------------------------------------
  Tahap                   Fokus                   Prioritas
  ----------------------- ----------------------- -----------------------
  Sprint 0                Verifikasi kode dan     Wajib
                          skema aktual            

  Sprint 1                Stabilitas save,        Paling tinggi
                          completion, autosave,   
                          authorization           

  Sprint 2                Tahun ajaran dan        Tinggi
                          semester                

  Sprint 3                Versi template dan      Tinggi
                          snapshot historis       

  Sprint 4                Riwayat semester dan    Tinggi
                          rekap tahunan           

  Sprint 5                Dashboard dan PDF       Menengah

  Sprint 6                Pengujian, backup, dan  Wajib
                          rilis                   
  -----------------------------------------------------------------------

## 11. Definisi selesai keseluruhan

Fitur E-Raport dapat dianggap siap digunakan ketika:

-   PJP dapat mengisi dan menyimpan raport tanpa kehilangan data.
-   Raport hanya dapat diselesaikan jika valid dan berhasil tersimpan.
-   Raport selesai langsung tersedia untuk preview/cetak sesuai hak
    akses.
-   Tidak ada approval Admin Bidang dalam alur publikasi.
-   Setiap raport semester tersimpan dan dapat ditelusuri berdasarkan
    tahun ajaran/periode.
-   Perubahan template tidak merusak raport historis.
-   Rekap tahunan mengikuti aturan penilaian yang telah disepakati.
-   PJP tidak dapat mengakses data di luar wilayah/kelompoknya.
-   Preview, PDF, dan halaman detail menerapkan otorisasi yang
    konsisten.
-   Pengujian otomatis untuk alur kritis lulus.
-   Migration, backup, dan prosedur pemulihan telah disiapkan.

------------------------------------------------------------------------

**Catatan pemeliharaan dokumen:** Perbarui checklist dan keputusan pada
dokumen ini setiap kali satu sprint selesai. Jika implementasi aktual
berbeda dari rancangan konseptual, dokumentasikan alasan dan struktur
final yang dipakai agar dokumen tetap menjadi acuan yang akurat.
