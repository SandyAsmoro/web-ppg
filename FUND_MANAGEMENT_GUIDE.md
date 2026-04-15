# Panduan Pengelolaan Dana Infaq - Pembaruan Terbaru

## 📋 Overview

Halaman **Pengelolaan Dana Infaq** telah diperbarui untuk fokus **hanya pada data infaq dari Form Muslimun**. Sistem ini terintegrasi penuh dengan fitur WebSocket untuk real-time updates dan mendukung export ke Excel.

## ✨ Fitur Utama

### 1. **Dashboard Real-Time**
- **Total Infaq (Semua Form)**: Menampilkan total nominal infaq dari seluruh form aktif
- **Total Response**: Jumlah responden yang telah mengisi infaq
- **Form Aktif**: Jumlah form yang memiliki pertanyaan infaq

### 2. **Filter & Pencarian**
- Dropdown untuk memilih form yang ingin ditampilkan
- Search real-time untuk mencari anggota berdasarkan nama
- Integrasi dengan fitur Livewire `wire:model.live`

### 3. **Tabel Data Infaq**
Menampilkan:
- Nomor urut
- Nama anggota
- Email
- **Nominal Infaq** (dalam format Rp)
- Tanggal input
- Tanggal update terakhir

### 4. **Export Excel**
- Tombol "Export Excel" tersedia saat form dipilih
- File Excel berisi:
  - Nama Anggota
  - Email
  - Nominal Infaq (format Rp)
  - Tanggal Input
  - Tanggal Update
- Nama file: `Infaq_[Judul Form]_[Tanggal].xlsx`
- Header berwarna hijau (Emerald) untuk styling profesional

### 5. **Real-Time Updates (WebSocket)**
- Saat admin-bidang mengisi/mengubah jawaban form, halaman fund-management otomatis refresh
- Event `FundUpdated` di-broadcast melalui private channel
- Notifikasi pop-up muncul: "Ada laporan infaq baru yang masuk atau diubah"

## 🔧 Struktur File

### Component Livewire
```
app/Livewire/AdminBidang/FundManagement.php
```
**Fungsi utama:**
- `mount()`: Inisialisasi form pertama kali
- `selectForm($id)`: Ubah form yang ditampilkan
- `exportForm($formId)`: Trigger export Excel
- `refreshData()`: Listen WebSocket event
- `render()`: Query data dan pass ke view

### Export Class
```
app/Exports/InfaqExport.php
```
**Menggunakan:**
- `FromCollection`: Ambil data dari collection
- `WithHeadings`: Header tabel
- `WithMapping`: Format data sebelum export
- `WithStyles`: Styling header (hijau)

### View Blade
```
resources/views/livewire/admin-bidang/dana/fund-management.blade.php
```

### Event
```
app/Events/FundUpdated.php
```
- Private channel: `fund-management`
- Trigger dari: `UserFormFill.php` saat submit form

## 🔄 Alur Kerja

```
Admin-Bidang mengisi Form Muslimun
        ↓
UserFormFill::submit() dipanggil
        ↓
broadcast(new FundUpdated())
        ↓
FundManagement mendengarkan event (echo-private)
        ↓
Halaman refresh dan tampilkan data terbaru
        ↓
Notifikasi pop-up muncul
```

## 📊 Database Relations

```php
// FundManagement → MuslimunForm
MuslimunForm::where('status', 'published')
    ->whereHas('questions', function($q) {
        $q->where('question_text', 'like', '%Infaq%')
    })

// MuslimunForm → MuslimunResponse → MuslimunAnswer
MuslimunResponse::where('muslimun_form_id', $formId)
    ->with(['user', 'answers'])
    ->whereHas('answers', function($q) {
        $q->where('muslimun_question_id', $infaqQuestionId)
    })
```

## 🎯 Akses & Role

| Role | Akses | Catatan |
|------|-------|---------|
| Super Admin | ✅ Read/View | Route: `/admin/dana` |
| Admin Bidang | ✅ Read/View | Route: `/bidang/dana` |
| Pembina | ❌ | Tidak memiliki akses |
| PJP Wilayah | ❌ | Tidak memiliki akses |

## ⚙️ Konfigurasi Broadcasting

Pastikan di `.env`:
```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=xxx
PUSHER_APP_KEY=xxx
PUSHER_APP_SECRET=xxx
PUSHER_APP_CLUSTER=xxx
```

## 🚀 Penggunaan

### Akses Halaman
- **Admin Bidang**: `/bidang/dana`
- **Super Admin**: `/admin/dana`

### Memilih Form
1. Buka dropdown "Pilih Form"
2. Pilih form yang ingin dimonitor
3. Tabel otomatis update dengan data infaq form tersebut

### Export Data
1. Pilih form
2. Klik tombol "Export Excel"
3. File akan didownload ke komputer

### Cari Anggota
1. Ketik nama anggota di field "Cari Anggota"
2. Tabel filter otomatis (real-time)

## 📝 Query Performance

Untuk optimasi, component menggunakan:
```php
->with(['user'])  // Eager load user
->with(['answers' => function($q) { ... }])  // Load answers dengan filter
->whereHas() // Kondisional query
->paginate(15) // Pagination per 15 item
```

## 🔐 Validasi Keamanan

- Hanya admin-bidang & super-admin yang bisa akses
- Data difilter berdasarkan form yang published
- WebSocket hanya di private channel
- Export file hanya untuk form yang dipilih

## 📞 Support

Jika ada pertanyaan atau bug:
1. Check console browser (F12) untuk JavaScript errors
2. Check Laravel logs di `storage/logs/laravel.log`
3. Pastikan WebSocket connection aktif (check Pusher dashboard)

---

**Last Updated**: April 15, 2026
**Version**: 1.0.0
