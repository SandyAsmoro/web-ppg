# Fitur E-Raport — Web PPG
**Versi:** 1.1  
**Status:** Phase 2 In Progress 🔄  
**Tanggal Update:** 2026-05-04

---

## 📋 Ringkasan Fitur

Fitur **E-Raport** adalah modul dalam sistem Web PPG yang memungkinkan pengelolaan laporan hasil belajar (rapor) secara digital, berjenjang, dan terstruktur. Fitur ini melibatkan tiga peran utama:

1. **Super Admin** — Akses penuh, termasuk pembuatan template form raport
2. **Admin Bidang (Kurikulum)** — Perancang dan penerbit form raport per jenjang/semester
3. **PJP-Wilayah Level Kelompok** — Pengisi nilai, catatan guru, dan data tanda tangan

---

## 🏗️ Struktur Jenjang Kelas & Semester

| Jenjang | Kode | Jumlah Semester | Template |
|---------|------|-----------------|----------|
| Caberawit PAUD | CB-PAUD | 2 | Dapat dibuat |
| Caberawit A | CB-A | 4 | Dapat dibuat |
| Caberawit B | CB-B | 4 | Dapat dibuat |
| Caberawit C | CB-C | 4 | Dapat dibuat |
| Pra Remaja | PRA-RMJ | 6 | Dapat dibuat |
| Remaja | RMJ | 6 | Dapat dibuat |

**Total Kombinasi:** 26 template form dapat dikustomisasi secara independen.

---

## 📚 Struktur Materi dalam Form Raport

Setiap form raport terdiri dari **tiga kelompok materi** yang dapat dikustomisasi sepenuhnya:

### A. Alim - Faqih
Materi berkaitan dengan ilmu agama dan pemahaman fikih. Contoh:
- Hafalan Surat
- Bacaan Al-Qur'an
- Makna Al-Qur'an
- Hafalan Dalil
- Pemahaman fikih

### B. Akhlaqul Karimah
Materi berkaitan dengan perilaku dan sikap. Contoh:
- Menjaga diri dari larangan & keharaman
- Praktik menjaga kesucian
- Menjaga pergaulan yang halal

### C. Kemandirian
Materi berkaitan dengan sikap mandiri dan tanggung jawab pribadi. Contoh:
- Terampil beramal sholih
- Bertutur kata sopan
- Ta'dhim kepada guru
- Peduli kebersihan lingkungan
- Mengatur waktu (ibadah, mengaji, belajar, bermain)

---

## 🎯 Tipe Nilai Per Materi

Setiap item materi mendukung dua tipe penilaian:

| Tipe | Deskripsi | Contoh |
|------|-----------|--------|
| **Angka** | Nilai numerik (0–100) | 90, 85, 75 |
| **Huruf** | Nilai predikat | A, B, C, D |

Pilihan tipe ini dikonfigurasi saat perancangan form oleh Admin Bidang Kurikulum.

### Keterangan Nilai (Otomatis, Non-Editable)

**Untuk Tipe Angka:**
- 91 – 100: Sangat Baik
- 81 – 90: Baik
- 71 – 80: Cukup
- < 71: Kurang

**Untuk Tipe Huruf:**
- A: Sangat Baik
- B: Baik
- C: Cukup
- D: Kurang

---

## 🗂️ Struktur Database

### Tabel Utama

#### 1. `raport_templates`
Menyimpan informasi template raport.

```sql
- id (PK)
- jenjang (enum: CB-PAUD, CB-A, ... RMJ)
- semester (integer: 1-6)
- tahun_ajaran (string: 2026/2027)
- deskripsi (text, nullable)
- status (enum: draft, aktif, nonaktif)
- created_by (FK → users)
- updated_by (FK → users)
- created_at, updated_at
```

#### 2. `raport_template_sections`
Menyimpan tiga seksi materi (A, B, C) per template.

```sql
- id (PK)
- template_id (FK → raport_templates)
- section (enum: alim-faqih, akhlaqul-karimah, kemandirian)
- sort_order (integer)
- created_at, updated_at
```

#### 3. `raport_template_items`
Menyimpan item materi individual dalam setiap seksi.

```sql
- id (PK)
- section_id (FK → raport_template_sections)
- nama_materi (string)
- tipe_nilai (enum: angka, huruf)
- sort_order (integer)
- created_at, updated_at
```

#### 4. `raport_entries`
Menyimpan pengisian raport per generus.

```sql
- id (PK)
- template_id (FK → raport_templates)
- generus_id (FK → generuses)
- location_id (FK → locations) — Kelompok
- status (enum: belum-diisi, sedang-diisi, selesai)
- tempat_tanda_tangan (string, nullable)
- tanggal_tanda_tangan (date, nullable)
- nama_guru_kelas (string, nullable)
- nama_kepala_tpa (string, nullable)
- nama_orang_tua_wali (string, nullable)
- catatan_guru (longText, nullable)
- pjp_id (FK → users)
- created_at, updated_at
```

#### 5. `raport_entry_values`
Menyimpan nilai dan capaian target per item materi.

```sql
- id (PK)
- entry_id (FK → raport_entries)
- template_item_id (FK → raport_template_items)
- nilai (string, nullable) — Nilai angka/huruf
- capaian_target (longText, nullable) — Deskripsi hasil
- created_at, updated_at
```

---

## 🔐 Models & Relationships

### RaportTemplate
```php
- hasMany('sections', RaportTemplateSection)
- hasMany('entries', RaportEntry)
- belongsTo('createdBy', User)
- belongsTo('updatedBy', User)
- scopeActive()
- scopeDraft()
- getAllItems()
- hasItemsWithValueType(string)
```

### RaportTemplateSection
```php
- belongsTo('template', RaportTemplate)
- hasMany('items', RaportTemplateItem)
- getSectionName()
```

### RaportTemplateItem
```php
- belongsTo('section', RaportTemplateSection)
- hasMany('entryValues', RaportEntryValue)
```

### RaportEntry
```php
- belongsTo('template', RaportTemplate)
- belongsTo('generus', Generus)
- belongsTo('location', Location)
- belongsTo('pjp', User)
- hasMany('values', RaportEntryValue)
- scopeSelesai()
- scopeSedangDiisi()
- scopeBelumDiisi()
```

### RaportEntryValue
```php
- belongsTo('entry', RaportEntry)
- belongsTo('templateItem', RaportTemplateItem)
- getNilaiDescription() — Helper untuk deskripsi nilai
```

---

## 🛣️ Routes (URL Mapping)

### Super Admin
```
GET  /admin/e-raport/templates          → Template management page
```

### PJP-Wilayah
```
GET  /pjp-wilayah/e-raport/raport-list  → Daftar raport kelompok
GET  /pjp-wilayah/e-raport/{id}/entry   → Form pengisian raport [TODO]
```

---

## 📱 Halaman & Fitur

### 1. Halaman Manajemen Template Raport ✅
**Role:** Super Admin, Admin Bidang Kurikulum  
**URL:** `/admin/e-raport/templates`

**Fitur:**
- ✅ Daftar template (filter: jenjang, semester, status)
- ✅ Buat template baru
- ✅ Edit template (only draft)
- ✅ Publikasikan template (draft → aktif)
- ✅ Nonaktifkan template (aktif → nonaktif)
- ✅ Hapus template (only draft)
- ⏳ Manajemen item materi per template [TODO]

**Kolom Tabel:**
| No | Jenjang | Semester | Tahun Ajaran | Status | Dibuat Oleh | Tanggal Dibuat | Aksi |

---

### 2. Halaman Daftar Raport Kelompok ✅
**Role:** PJP-Wilayah Level Kelompok  
**URL:** `/pjp-wilayah/e-raport/raport-list`

**Fitur:**
- ✅ Daftar generus dalam kelompok
- ✅ Filter: Jenjang, Semester
- ✅ Tampilkan status raport (Belum Diisi, Sedang Diisi, Selesai)
- ✅ Navigasi ke form pengisian raport [TODO]
- ⏳ Pratinjau raport [TODO]
- ⏳ Export PDF [TODO]

**Kolom Tabel:**
| No | Nama Generus | Kelas | Status Raport | Terakhir Diubah | Aksi |

---

### 3. Halaman Pengisian Nilai Raport ⏳ [TODO]
**Role:** PJP-Wilayah Level Kelompok  
**URL:** `/pjp-wilayah/e-raport/{generus_id}/entry`

**Fitur yang akan diimplementasikan:**
- [ ] Header read-only (Nama Generus, Kelas, Semester, TA)
- [ ] Tiga seksi materi (A, B, C) dengan item penilaian
- [ ] Input nilai (angka 0-100 atau huruf A/B/C/D)
- [ ] Textarea capaian target per item
- [ ] Tombol "Generate Teks Otomatis" untuk capaian target
- [ ] Keterangan nilai (otomatis, bersifat read-only)
- [ ] Textarea catatan guru
- [ ] Bagian data tanda tangan (tempat, tanggal, nama guru, kepala TPA, orang tua)
- [ ] Tombol "Simpan Draft" dan "Submit/Selesaikan"

---

## 📋 Panduan Implementasi

### Fase 1: Foundation ✅ (SELESAI)
- [x] Create migrations (5 table)
- [x] Create models dengan relationships
- [x] Create Livewire component untuk template management
- [x] Create Livewire component untuk raport list
- [x] Update routes (super-admin, pjp-wilayah)
- [x] Update sidebar navigation

### Fase 2: Manajemen Item Materi ⏳ (TODO)
- [ ] Create form untuk menambah/edit item materi per template
- [ ] Implement drag-and-drop untuk reorder item
- [ ] Create modal/form untuk edit item materi
- [ ] Implement validasi jumlah minimal item per seksi

### Fase 3: Pengisian Raport ⏳ (TODO)
- [ ] Create Livewire component pengisian raport detail
- [ ] Implement form input nilai (angka/huruf)
- [ ] Implement field capaian target dengan template otomatis
- [ ] Implement keterangan nilai (read-only, auto-generated)
- [ ] Implement catatan guru
- [ ] Implement data tanda tangan
- [ ] Implement save & submit workflows
- [ ] Add validation rules

### Fase 4: Preview & Export ⏳ (TODO)
- [ ] Create halaman preview raport (read-only)
- [ ] Implement export to PDF functionality
- [ ] Design template tampilan raport final

### Fase 5: Broadcast & Real-Time ⏳ (TODO)
- [ ] Setup Pusher untuk notifikasi real-time
- [ ] Update tabel daftar raport secara live
- [ ] Broadcast status changes

---

## 🎨 UI Components Digunakan

- ✅ `flux:button` — Tombol aksi
- ✅ `flux:badge` — Status indicator
- ✅ `flux:modal` — Dialog/popup
- ✅ `flux:input` — Text input
- ✅ `flux:textarea` — Multi-line text
- ✅ `flux:select` — Dropdown
- ✅ `flux:icon.*` — Icon utilities
- 🔲 `flux:table` — [Belum dipakai pada form input]

---

## 🔧 Teknologi Stack

- **Laravel 11** — Backend framework
- **Livewire Volt** — Reactive UI components
- **Flux UI** — Component library
- **Tailwind CSS v4** — Styling
- **MySQL** — Database
- **Pusher** — Real-time broadcasting [Optional, Phase 5]

---

## 📝 Catatan Penting

1. **Capaian Target Otomatis:** Template teks dapat di-generate berdasarkan nama materi dan nilai yang diinput. Contoh: "Ananda mampu membaca Al-Qur'an Juz 12, 13, dan 14 dengan baik."

2. **Keterangan Nilai:** Bersifat statis, hardcoded di sistem, dan tidak dapat dikustomisasi oleh Admin/PJP. Sistem otomatis menampilkan tabel yang sesuai berdasarkan tipe nilai dalam template.

3. **Nama Guru Kelas & Kepala TPA:** Disimpan di level kelompok (bukan per generus), namun dapat disesuaikan saat pengisian.

4. **Status Raport:**
   - `belum-diisi`: Form belum dibuka
   - `sedang-diisi`: Ada sebagian nilai tersimpan
   - `selesai`: Semua field terisi & submitted

5. **Scope PJP-Wilayah:**
   - `pjp_level = 'kelompok'`: Hanya lihat generus dalam kelompoknya
   - `pjp_level = 'desa'`: Lihat generus di semua kelompok dalam desa yang sama

---

---

## 🔧 Phase 2: Manajemen Item Materi (IMPLEMENTATION COMPLETE ✅)

### Fitur yang Diimplementasikan:

#### 1. **Expandable Template Sections**
- Setiap template dapat di-expand untuk melihat tiga seksi materi (Alim-Faqih, Akhlaqul Karimah, Kemandirian)
- Toggle expand/collapse dengan icon chevron
- Tampil dalam row expanded dengan background berbeda

#### 2. **CRUD Items per Section**
- **Create:** Tombol "Tambah Item" per seksi, membuka modal form
  - Input: nama_materi, tipe_nilai (angka/huruf)
  - Otomatis set sort_order ke max + 1
  - Validasi: nama_materi required, tipe_nilai harus angka/huruf
  
- **Read:** Items ditampilkan dalam list per seksi
  - Menampilkan: nama_materi, tipe_nilai, dan action buttons
  - Sorted by sort_order secara otomatis
  
- **Update:** Edit button membuka modal dengan data item terlengkap
  - Dapat mengubah nama_materi dan tipe_nilai
  - Validasi sama seperti create
  
- **Delete:** Button trash membuka delete confirmation modal
  - Hanya bisa delete setelah confirm

#### 3. **Reorder Functionality**
- **Up Arrow:** Move item ke posisi atas (tukar sort_order dengan item sebelumnya)
- **Down Arrow:** Move item ke posisi bawah (tukar sort_order dengan item berikutnya)
- Up arrow hilang untuk item pertama
- Down arrow hilang untuk item terakhir

#### 4. **Item Modal Form**
Fitur-fitur:
- Form validation untuk nama_materi dan tipe_nilai
- Informasi helper untuk nilai scale berdasarkan tipe_nilai yang dipilih
- Mode create vs edit yang jelas
- Cancel dan Save buttons

### Methods Added:

```php
// UI Toggle
toggleExpandTemplate($templateId)

// Item CRUD
createItem($sectionId)
editItem($itemId)
saveItem()
confirmDeleteItem($itemId)
deleteItem()

// Reorder
moveItemUp($itemId)
moveItemDown($itemId)

// Form Reset
resetItemForm()
resetForm() // Updated

// Helper
getSectionName() // Computed property untuk display nama seksi
```

### UI Components:

1. **Expanded Row Template** (Blade)
   - Container untuk 3 seksi
   - Per seksi: header dengan "Tambah Item" button
   - Items list dengan action buttons (up, down, edit, delete)

2. **Item Modal Form** (Blade)
   - Input: nama_materi (text), tipe_nilai (select)
   - Helper text untuk nilai scale
   - Submit/Cancel buttons

3. **Delete Confirmation Modal** (Blade)
   - Konfirmasi sebelum delete item
   - Cancel/Confirm buttons

### Data Flow:

```
Template → Expand → Toggle expandedTemplateId
         ↓
      Sections (3 default dari Phase 1)
         ↓
      Items per Section (sorted by sort_order)
         ↓
      CRUD via modals
         ↓
      Reorder via moveUp/moveDown
```

### Validasi & Business Logic:

- Items dibuat dengan sort_order otomatis (max + 1 per seksi)
- Reorder menggunakan swap sort_order dengan tetangga
- Nama materi required, max 255 chars
- Tipe nilai restricted ke enum: angka, huruf

### Files Modified:

1. `resources/views/livewire/super-admin/e-raport/template-management.blade.php`
   - Properties: Added itemModalOpen, itemSectionId, editingItemId, deleteItemModalOpen, deleteItemId, expandedTemplateId
   - Methods: Added 10 item management methods
   - Template: Added expanded row with sections & items, 2 new modals (item form, delete confirmation)

---

## 🚀 Next Steps

1. ✅ Phase 1 — Foundation (migrations, models, routes, sidebar)
2. ✅ Phase 2 — Manajemen Item Materi (CRUD & Reorder)
3. ⏳ Phase 3 — Pengisian Raport Detail (form entry)
4. ⏳ Phase 4 — Preview & PDF Export
5. ⏳ Phase 5 — Real-time Notifications (Pusher)

---

**Terakhir Update:** 2026-05-04  
**Status:** Phase 2 Complete, Ready for Phase 3 🎯
