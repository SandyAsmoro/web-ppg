# Dokumentasi Perubahan: Penambahan Level Mahasiswa ke Management Generus

## Ringkasan Perubahan
Telah ditambahkan level baru "Mahasiswa" ke sistem management generus dengan form fields yang spesifik sesuai kebutuhan.

## File yang Diubah

### 1. Database Migration
**File:** `database/migrations/2026_01_11_143000_add_mahasiswa_fields_to_generus_table.php`

**Perubahan:**
- Menambahkan 10 kolom baru ke tabel `generus`:
  - `university` (string) - Nama Universitas
  - `major` (string) - Jurusan
  - `semester` (string) - Semester
  - `whatsapp` (string) - No. WhatsApp Mahasiswa
  - `origin_group` (string) - Asal Sambung (Klp, Desa, Daerah)
  - `current_address` (longText) - Alamat Domisili Sekarang
  - `living_with` (enum: 'Ortu', 'Kost') - Tinggal Bersama
  - `parent_whatsapp` (string) - No. WhatsApp Orang Tua
  - `boarding_owner_whatsapp` (string) - No. WhatsApp Pemilik Kost (opsional)
  - `current_group` (string) - Sambung Sekarang (Desa & Kelompok)

- Update enum `level` untuk menambahkan nilai 'Mahasiswa' ke nilai yang ada

**Status:** ✅ Migration sudah dijalankan dengan sukses

### 2. Model Generus
**File:** `app/Models/Generus.php`

**Perubahan:**
- Menambahkan 10 field baru ke array `$fillable`:
  - `university`, `major`, `semester`, `whatsapp`
  - `origin_group`, `current_address`, `living_with`
  - `parent_whatsapp`, `boarding_owner_whatsapp`, `current_group`

### 3. Livewire Component - Generus Management
**File:** `resources/views/livewire/super-admin/generus/generus-management.blade.php`

**Perubahan di Logic/PHP:**
- Tambah 10 public properties baru untuk fields Mahasiswa
- Update method `create()` untuk reset semua fields termasuk Mahasiswa
- Update method `edit()` untuk load Mahasiswa fields jika level adalah 'Mahasiswa'
- Update method `save()` dengan conditional validation berdasarkan level:
  - **Untuk Mahasiswa:** Validasi field universitas, jurusan, semester, WhatsApp, dsb (wajib)
  - **Untuk Non-Mahasiswa:** Validasi parent_name, parent_phone, location_id, selectedVillage (wajib)
- Update `updateOrCreate()` untuk handle penyimpanan data berdasarkan level

**Perubahan di UI/HTML:**
- Update dropdown jenjang untuk menambahkan opsi "Mahasiswa"
- Update filter level untuk menambahkan opsi "Mahasiswa"
- Membuat section form yang conditional:
  - Jika level ≠ Mahasiswa: Tampilkan field parent_name, parent_phone, dan section lokasi
  - Jika level = Mahasiswa: Tampilkan fields spesifik Mahasiswa (universitas, jurusan, semester, dll)
- Fields Mahasiswa ditampilkan dalam section yang bergaya biru dengan judul "Data Mahasiswa"
- Conditional display untuk field "No. WhatsApp Pemilik Kost" hanya muncul jika dipilih "Kost"

### 4. Halaman Landing
**File:** `resources/views/components/landing/generus.blade.php`

**Perubahan:**
- Menambahkan satu item statistik baru untuk "Mahasiswa":
  - Label: "Mahasiswa"
  - Count: 0 (siap untuk diupdate dari database)
  - Icon: Academic Cap
  - Description: "Mahasiswa Aktif"
- Total grid statistik berubah dari 4 kolom menjadi 5 kolom (hanya pada versi mobile 2 per baris)

## Field Spesifik Mahasiswa

Ketika user memilih level "Mahasiswa", form akan menampilkan field-field berikut:

### Informasi Dasar (dari semua level)
- ✅ Nama Lengkap (wajib)
- ✅ Tempat Lahir (wajib)
- ✅ Tanggal Lahir (opsional)
- ✅ Jenis Kelamin (wajib)
- ✅ Foto (opsional)

### Informasi Akademik
- ✅ Universitas (wajib)
- ✅ Jurusan (wajib)
- ✅ Semester (wajib)

### Informasi Kontak & Domisili
- ✅ No. WhatsApp Mahasiswa (wajib)
- ✅ Asal Sambung (Klp, Desa, Daerah) (wajib)
- ✅ Alamat Domisili Sekarang (wajib)
- ✅ Tinggal Bersama Ortu/Kost (wajib)
- ✅ No. WhatsApp Orang Tua (wajib)
- ✅ No. WhatsApp Pemilik Kost (opsional - hanya jika pilih Kost)
- ✅ Sambung Sekarang (Desa & Kelompok) (wajib)

## Fitur Tambahan

1. **Conditional Rendering**: Field yang ditampilkan berubah sesuai dengan level yang dipilih
2. **Validation**: Validasi otomatis berdasarkan level untuk memastikan data yang relevan
3. **Backward Compatibility**: Data lama untuk level Caberawit, Pra-Remaja, Remaja, Pra-Nikah tetap berfungsi normal
4. **Data Cleanup**: Ketika mengubah level dari Mahasiswa ke level lain, field Mahasiswa akan di-null-kan dan vice versa

## Testing Checklist

- [ ] Buat data baru dengan level Mahasiswa
- [ ] Edit data Mahasiswa yang sudah ada
- [ ] Filter data berdasarkan level Mahasiswa
- [ ] Ubah level dari Caberawit ke Mahasiswa (pastikan data berubah dengan benar)
- [ ] Ubah level dari Mahasiswa ke Caberawit (pastikan field Mahasiswa di-null)
- [ ] Test upload foto untuk Mahasiswa
- [ ] Verifikasi bahwa location_id menjadi null untuk Mahasiswa
- [ ] Verifikasi nomor WhatsApp Pemilik Kost hanya tampil saat living_with = 'Kost'

## Notes Penting

1. Data sebelumnya untuk level non-Mahasiswa tidak akan terpengaruh
2. Kolom `location_id` akan null untuk data Mahasiswa, sementara tidak ada untuk data lain
3. Fields Mahasiswa akan null untuk level non-Mahasiswa
4. Filter dan table display masih menampilkan data lama dengan sempurna (backward compatible)
