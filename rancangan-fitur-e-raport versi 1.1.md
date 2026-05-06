# Rancangan Fitur E-Raport — Web PPG

> Versi: 1.1  
> Tanggal: 2026-05-04  
> Referensi: Rapor Pra Remaja Semester 1 (Ahmad Fulan, Kelas 7, TA 2026/2027)

---

## 1. Gambaran Umum

Fitur **E-Raport** adalah modul dalam sistem Web PPG yang memungkinkan pengelolaan laporan hasil belajar (rapor) secara digital, berjenjang, dan terstruktur. Alur kerja fitur ini melibatkan tiga peran utama:

1. **Super Admin** — Akses penuh ke seluruh sistem, termasuk pembuatan dan pengelolaan template form raport.
2. **Admin Bidang (Scope: Kurikulum)** — Bertanggung jawab merancang dan menerbitkan form pengisian raport per jenjang dan semester.
3. **PJP-Wilayah Level Kelompok** — Pengguna yang mengisi nilai, catatan guru, dan data tanda tangan untuk setiap generus (santri) dalam kelompoknya.

---

## 2. Struktur Jenjang Kelas & Semester

Setiap jenjang memiliki jumlah semester yang berbeda. Template form raport dibuat per jenjang dan per semester.

| Jenjang            | Kode      | Jumlah Semester |
|--------------------|-----------|-----------------|
| Caberawit PAUD     | CB-PAUD   | 2               |
| Caberawit A        | CB-A      | 4               |
| Caberawit B        | CB-B      | 4               |
| Caberawit C        | CB-C      | 4               |
| Pra Remaja         | PRA-RMJ   | 6               |
| Remaja             | RMJ       | 6               |

**Total kombinasi jenjang-semester:** 26 template form yang dapat dibuat dan dikustomisasi secara independen.

---

## 3. Struktur Materi dalam Form Raport

Setiap form raport terdiri dari tiga kelompok materi utama. Isi setiap kelompok **dapat dikustomisasi** oleh Super Admin atau Admin Bidang Kurikulum sesuai kurikulum yang berlaku pada jenjang dan semester tersebut.

### 3.1 Kelompok Materi

#### A. Alim - Faqih
Materi yang berkaitan dengan ilmu agama dan pemahaman fikih. Contoh isi (dari referensi PDF):
- Hafalan Surat (misal: Al Buruuj – Al Insyiqoq)
- Bacaan Al-Qur'an (misal: Juz 12, 13, dan 14)
- Makna Al-Qur'an (misal: Juz 21 dan 22)
- Hafalan Dalil (misal: Dalil Wajibnya Berjamaah)
- Makna Kitab (misal: Kitabul Adab)
- Pemahaman hukum/fikih tertentu

#### B. Akhlaqul Karimah
Materi yang berkaitan dengan perilaku dan sikap. Contoh isi:
- Menjaga diri dari larangan, kemaksiatan, dan keharaman
- Praktik menjaga kesucian
- Menjaga pergaulan antara laki-laki dan perempuan yang bukan mahramnya

#### C. Kemandirian
Materi yang berkaitan dengan sikap mandiri dan tanggung jawab pribadi. Contoh isi:
- Terampil beramal sholih
- Bertutur kata dengan bahasa yang halus dan sopan
- Ta'dhim dan berbuat baik kepada guru
- Peduli terhadap kebersihan lingkungan
- Terampil mengatur waktu (ibadah, mengaji, belajar, bermain, istirahat)
- Membawa kitab yang dimanqulkan

### 3.2 Tipe Nilai per Materi

Setiap item materi mendukung dua tipe penilaian yang dapat dipilih saat perancangan form:

| Tipe | Deskripsi | Contoh |
|------|-----------|--------|
| **Angka** | Nilai numerik (0–100) | 90, 85, 75 |
| **Huruf** | Nilai predikat | A, B, C, D |

Pilihan tipe nilai ini dikonfigurasi oleh Admin Bidang Kurikulum saat membuat form. PJP-Wilayah tidak dapat mengubah tipe nilai.

### 3.3 Kolom Capaian Target

Setiap materi memiliki kolom **Capaian Target** yang diisi oleh PJP-Wilayah berupa kalimat deskriptif otomatis atau manual, contoh:  
*"Ananda mampu membaca Al-Qur'an Juz 12, 13 dan 14 dengan baik."*

Sistem dapat menyediakan template teks otomatis berdasarkan nama materi dan nilai yang diinputkan, namun PJP-Wilayah tetap dapat mengedit secara manual.

---

## 4. Alur Kerja (Workflow)

```
[Super Admin / Admin Bidang Kurikulum]
        │
        ▼
  Buat Template Form Raport
  (Pilih jenjang, semester, tambah/edit/hapus item materi
   per kelompok A/B/C, tentukan tipe nilai per item)
        │
        ▼
  Terbitkan Form (Publish)
        │
        ▼
[PJP-Wilayah Level Kelompok]
        │
        ▼
  Lihat Daftar Generus dalam Kelompoknya
        │
        ├──► Isi Nilai & Capaian Target per Generus
        │         (per item materi A, B, C)
        │
        ├──► Isi Catatan Guru
        │
        └──► Isi Data Tanda Tangan
                  (Nama Guru Kelas, Nama Kepala TPA)
                  → dapat diisi sekali untuk semua generus
                    dalam satu kelompok
        │
        ▼
  Simpan / Submit Raport per Generus
        │
        ▼
[Sistem]
  Generate preview raport & simpan ke database
```

---

## 5. Spesifikasi Fitur per Role

### 5.1 Super Admin & Admin Bidang Kurikulum

#### 5.1.1 Halaman Manajemen Template Form Raport

**URL:** `/e-raport/templates`

**Fitur:**
- Daftar semua template form raport (filter: jenjang, semester, tahun ajaran, status)
- Tombol **Buat Template Baru**
- Status template: `Draft` | `Aktif` | `Nonaktif`
- Aksi per baris: Edit, Duplikat, Aktifkan/Nonaktifkan, Hapus (hanya jika Draft)

**Kolom tabel daftar:**

| No | Jenjang | Semester | Tahun Ajaran | Status | Dibuat Oleh | Tanggal Dibuat | Aksi |
|----|---------|----------|--------------|--------|-------------|----------------|------|

#### 5.1.2 Form Pembuatan / Edit Template Raport

**URL:** `/e-raport/templates/create` atau `/e-raport/templates/{id}/edit`

**Field Metadata Template:**
- Jenjang *(dropdown: CB-PAUD, CB-A, CB-B, CB-C, PRA-RMJ, RMJ)*
- Semester *(dropdown, disesuaikan jumlah semester per jenjang)*
- Tahun Ajaran *(input teks, misal: 2026/2027)*
- Deskripsi / Catatan Internal *(opsional, textarea)*

**Bagian Kustomisasi Materi:**

Terdapat tiga seksi yang dapat dikelola secara independen: **A. Alim - Faqih**, **B. Akhlaqul Karimah**, **C. Kemandirian**.

Untuk setiap seksi:
- Daftar item materi yang sudah ditambahkan (dapat diurutkan ulang dengan drag-and-drop)
- Tombol **+ Tambah Item Materi**
- Setiap item materi memiliki field:
  - Nama/deskripsi materi *(input teks)*
  - Tipe nilai *(radio: Angka | Huruf)*
  - Aktif/nonaktif item *(toggle)*
  - Aksi: Edit, Hapus

**Tombol Aksi:**
- **Simpan sebagai Draft**
- **Simpan & Terbitkan** (mengubah status menjadi Aktif)
- **Batal**

---

### 5.2 PJP-Wilayah Level Kelompok

#### 5.2.1 Halaman Daftar Raport Kelompok

**URL:** `/e-raport/kelompok`

**Tampilan:**
- Filter: Jenjang, Semester, Tahun Ajaran
- Daftar generus dalam kelompok beserta status pengisian raport masing-masing

**Kolom tabel:**

| No | Nama Generus | Kelas | Status Raport | Terakhir Diubah | Aksi |
|----|--------------|-------|---------------|-----------------|------|

**Status Raport:**
- `Belum Diisi` — form belum dibuka sama sekali
- `Sedang Diisi` — sudah ada sebagian nilai tersimpan
- `Selesai` — semua field terisi dan telah di-submit

**Aksi per baris:**
- **Isi / Edit Raport** → membuka form pengisian nilai
- **Pratinjau Raport** → melihat preview tampilan raport
- **Cetak / Export PDF** *(opsional, fase berikutnya)*

#### 5.2.2 Halaman Pengisian Nilai Raport per Generus

**URL:** `/e-raport/kelompok/{generus_id}/isi`

**Bagian Header (read-only, otomatis dari data sistem):**
- Nama Generus
- Kelas / Jenjang
- Semester
- Tahun Ajaran

**Bagian Penilaian Materi:**

Ditampilkan dalam tiga seksi sesuai kelompok materi (A, B, C). Untuk setiap item materi:

| No | Nama Materi | Nilai | Capaian Target |
|----|-------------|-------|----------------|
| 1  | Hafalan Surat Al Buruuj – Al Insyiqoq | [input angka/huruf] | [textarea / teks otomatis] |
| …  | … | … | … |

- Kolom **Nilai**: input sesuai tipe (angka 0–100 atau huruf A/B/C/D)
- Kolom **Capaian Target**: textarea, dapat diisi manual atau menggunakan template otomatis yang di-generate sistem
- Tombol **Generate Teks Otomatis** per baris (menghasilkan kalimat capaian berdasarkan nama materi dan nilai)

**Bagian Keterangan Nilai & Catatan Guru:**

Ditampilkan berdampingan dalam satu baris layout: **Keterangan Nilai di sebelah kiri**, **Catatan Guru di sebelah kanan**. Kedua bagian ini wajib ada pada setiap raport generus dan tidak dapat dihapus.

**Keterangan Nilai** *(kiri — read-only, otomatis dari sistem, tidak dapat diedit oleh PJP-Wilayah):*

Tabel keterangan nilai ditampilkan otomatis berdasarkan tipe nilai yang digunakan dalam template. Jika template menggunakan campuran tipe angka dan huruf, kedua tabel keterangan ditampilkan sekaligus.

*Keterangan nilai angka:*

| Rentang Nilai | Keterangan |
|---------------|------------|
| 91 – 100      | Sangat Baik |
| 81 – 90       | Baik |
| 71 – 80       | Cukup |

*Keterangan nilai huruf:*

| Nilai | Keterangan |
|-------|------------|
| A     | Sangat Baik |
| B     | Baik |
| C     | Cukup |

> **Catatan Implementasi:** Tabel keterangan nilai bersifat statis dan hardcoded di level sistem — tidak dapat dikustomisasi oleh Admin maupun PJP-Wilayah. Sistem menentukan tabel mana yang ditampilkan berdasarkan `tipe_nilai` yang ada pada item-item materi dalam template aktif. Jika template hanya menggunakan tipe angka, hanya tabel angka yang muncul; jika hanya huruf, hanya tabel huruf; jika keduanya ada, kedua tabel ditampilkan berurutan.

**Catatan Guru** *(kanan):*
- Textarea bebas
- Label: *Catatan Guru*

**Bagian Data Tanda Tangan:**

> Bagian ini **tidak harus diisi dalam satu form** yang sama dengan nilai. Dapat diisi atau diperbarui kapan saja selama status raport belum final.

- **Tempat dan Tanggal** *(default: diisi otomatis dari data kelompok, dapat diedit)*
- **Nama Guru Kelas** *(input teks — satu nama untuk semua generus dalam kelompok, dapat diisi sekali dan berlaku untuk semua)*
- **Nama Kepala TPA** *(input teks — satu nama untuk semua generus dalam kelompok)*
- **Nama Orang Tua / Wali Murid** *(input teks — spesifik per generus)*

> **Catatan Implementasi:** Nama Guru Kelas dan Nama Kepala TPA disimpan di level kelompok, bukan per generus. Saat PJP-Wilayah mengisi salah satu generus, sistem menampilkan nilai tersebut sebagai default dan memberikan opsi untuk menyeragamkan ke semua generus dalam kelompok.

**Tombol Aksi:**
- **Simpan Draft** — menyimpan sementara, status tetap "Sedang Diisi"
- **Submit / Selesaikan** — menandai raport generus ini sebagai selesai (memerlukan konfirmasi)
- **Kembali ke Daftar**

---

## 6. Model Data (Skema Ringkas)

### 6.1 Tabel `raport_templates`

| Field | Tipe | Keterangan |
|-------|------|------------|
| id | UUID | Primary key |
| jenjang | enum | CB-PAUD, CB-A, CB-B, CB-C, PRA-RMJ, RMJ |
| semester | integer | 1–6 (sesuai jenjang) |
| tahun_ajaran | string | misal: 2026/2027 |
| status | enum | draft, aktif, nonaktif |
| dibuat_oleh | UUID | FK ke tabel users |
| created_at | timestamp | — |
| updated_at | timestamp | — |

### 6.2 Tabel `raport_template_items`

| Field | Tipe | Keterangan |
|-------|------|------------|
| id | UUID | Primary key |
| template_id | UUID | FK ke raport_templates |
| kelompok_materi | enum | A (Alim-Faqih), B (Akhlaqul Karimah), C (Kemandirian) |
| nama_materi | string | Deskripsi item materi |
| tipe_nilai | enum | angka, huruf |
| urutan | integer | Urutan tampil dalam seksi |
| is_aktif | boolean | — |

### 6.3 Tabel `raport_generus`

| Field | Tipe | Keterangan |
|-------|------|------------|
| id | UUID | Primary key |
| template_id | UUID | FK ke raport_templates |
| generus_id | UUID | FK ke tabel generus/santri |
| kelompok_id | UUID | FK ke tabel kelompok |
| status | enum | belum_diisi, sedang_diisi, selesai |
| catatan_guru | text | — |
| nama_orang_tua | string | Spesifik per generus |
| submitted_at | timestamp | — |
| created_at | timestamp | — |
| updated_at | timestamp | — |

### 6.4 Tabel `raport_generus_items`

| Field | Tipe | Keterangan |
|-------|------|------------|
| id | UUID | Primary key |
| raport_generus_id | UUID | FK ke raport_generus |
| template_item_id | UUID | FK ke raport_template_items |
| nilai | string | Angka atau huruf (disimpan sebagai string) |
| capaian_target | text | Deskripsi capaian |

### 6.5 Tabel `raport_kelompok_meta`

| Field | Tipe | Keterangan |
|-------|------|------------|
| id | UUID | Primary key |
| kelompok_id | UUID | FK ke tabel kelompok |
| template_id | UUID | FK ke raport_templates |
| nama_guru_kelas | string | Berlaku untuk semua generus dalam kelompok |
| nama_kepala_tpa | string | Berlaku untuk semua generus dalam kelompok |
| tempat_tanggal | string | misal: Kediri, 30 Juni 2027 |
| updated_at | timestamp | — |

---

## 7. Aturan Bisnis & Validasi

1. **Template Aktif bersifat read-only:** Template yang sudah berstatus `Aktif` tidak dapat dihapus. Hanya dapat dinonaktifkan atau diduplikasi untuk dimodifikasi.
2. **Satu template aktif per kombinasi jenjang-semester-tahun ajaran:** Sistem mencegah duplikasi template aktif untuk kombinasi yang sama.
3. **Nilai angka:** Harus dalam rentang 0–100.
4. **Nilai huruf:** Hanya menerima A, B, C, atau D.
5. **Submit hanya jika lengkap:** Tombol Submit hanya aktif jika semua item materi telah diisi nilainya.
6. **Raport yang sudah disubmit:** Tidak dapat diedit oleh PJP-Wilayah. Hanya Super Admin atau Admin Bidang Kurikulum yang dapat membuka kunci (unlock) untuk koreksi.
7. **Nama Guru Kelas & Kepala TPA:** Perubahan di level kelompok akan otomatis diterapkan ke semua raport generus dalam kelompok tersebut yang belum disubmit.

---

## 8. Notifikasi & Audit Log

### 8.1 Notifikasi

| Trigger | Penerima | Pesan |
|---------|----------|-------|
| Template baru diterbitkan | PJP-Wilayah (kelompok terkait) | "Form raport [Jenjang] Semester [X] TA [Y] telah tersedia untuk diisi." |
| Raport generus disubmit | Admin Bidang Kurikulum | "PJP [Nama] telah menyelesaikan raport kelompok [Nama Kelompok]." |
| Template dinonaktifkan | PJP-Wilayah (sedang mengisi) | "Form raport yang sedang Anda isi telah dinonaktifkan. Hubungi Admin." |

### 8.2 Audit Log

Setiap aksi penting dicatat:
- Pembuatan/perubahan template
- Penerbitan/penonaktifan template
- Pengisian/perubahan nilai raport generus
- Submit raport
- Unlock raport oleh admin

---

## 9. Rencana Pengembangan Fase

| Fase | Lingkup |
|------|---------|
| **Fase 1** | Manajemen template form (Super Admin & Admin Bidang Kurikulum), pengisian nilai & capaian target oleh PJP-Wilayah, penyimpanan data tanda tangan di level kelompok |
| **Fase 2** | Preview raport dalam format yang menyerupai dokumen fisik, generate teks capaian otomatis berbasis nama materi & nilai |
| **Fase 3** | Export PDF raport per generus, export massal per kelompok, riwayat raport lintas semester per generus |
| **Fase 4** | Dashboard statistik nilai per kelompok/jenjang/semester untuk Admin Bidang Kurikulum |

---

## 10. Catatan Tambahan

- **Kustomisasi konten materi sepenuhnya fleksibel:** Tidak ada item materi yang "hardcoded" di sistem. Semua item dikonfigurasi melalui form template.
- **Jenjang PAUD (2 semester):** Meskipun jumlah semesternya sedikit, struktur form tetap sama — hanya konten materi yang berbeda.
- **Bahasa antarmuka:** Indonesia.
- **Stack yang direkomendasikan (sesuai konteks Web PPG):** Laravel + Livewire (Volt), dengan komponen form yang reaktif untuk pengelolaan item materi secara dinamis.

---

*Dokumen ini merupakan rancangan awal dan dapat direvisi sesuai kebutuhan pengembangan lebih lanjut.*
