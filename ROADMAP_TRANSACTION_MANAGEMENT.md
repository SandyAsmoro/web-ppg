# 🚀 Roadmap: Halaman Dana Pemasukan & Pengeluaran (v2.0)

## 📌 Konteks

Saat ini, **FundManagement** fokus hanya pada **Dana Infaq** dari Form Muslimun. 

Untuk masa depan, kita perlu membuat halaman **terpisah** untuk mengelola:
1. Dana Pemasukan (non-infaq)
2. Dana Pengeluaran

## 🎯 Rencana Implementasi

### Phase 1: Persiapan Model & Migration

#### Model: TransactionManagement
```php
// Rename/update dari Transaction model yang ada
app/Models/Transaction.php

// Kolom existing:
- type: enum('Pemasukan', 'Pengeluaran')
- category: string
- amount: integer/decimal
- description: text
- date: timestamp
- location_id: foreign
- user_id: foreign
```

#### Buat Migration (jika perlu update)
```bash
php artisan make:migration add_scope_to_transactions_table
```

**Kolom baru yang mungkin perlu ditambah:**
```php
- scope: enum('Penggalang Dana', 'Pengurus Harian', 'Umum')
- attachment: string (path ke file jika ada)
- approved_by: integer (user_id yang approve)
- approval_status: enum('Pending', 'Approved', 'Rejected')
```

### Phase 2: Buat Component Livewire Baru

```
app/Livewire/AdminBidang/TransactionManagement.php
```

**Fitur yang harus ada:**
```php
class TransactionManagement extends Component {
    use WithPagination;
    
    // Filters
    public $search = '';
    public $typeFilter = ''; // Pemasukan/Pengeluaran
    public $scopeFilter = '';
    public $dateFrom = '';
    public $dateTo = '';
    
    // Modal
    public $modalOpen = false;
    public $editId = null;
    public $formType = 'Pemasukan';
    public $category = '';
    public $amount = '';
    // ... dll
    
    // Methods
    public function createTransaction() { }
    public function editTransaction($id) { }
    public function saveTransaction() { }
    public function deleteTransaction($id) { }
    public function exportTransactions() { }
}
```

### Phase 3: Buat View Blade

```
resources/views/livewire/admin-bidang/dana/transaction-management.blade.php
```

**Layout:**
1. Header dengan Title & Description
2. Summary Cards (Total Pemasukan, Total Pengeluaran, Saldo Akhir)
3. Filter Section (Type, Scope, Date Range, Search)
4. Table dengan Pemasukan & Pengeluaran (bisa tab atau section terpisah)
5. Modal untuk Create/Edit Transaction
6. Tombol Export Excel

### Phase 4: Buat Export Class

```
app/Exports/TransactionExport.php
```

**Fitur:**
- Export semua transactions atau filter tertentu
- Pisahkan sheet untuk Pemasukan & Pengeluaran
- Include summary di sheet terpisah

### Phase 5: Update Routes

```php
// routes/web.php

// Super Admin
Route::get('dana-detail', TransactionManagement::class)->name('dana-detail.index');

// Admin Bidang (dengan scope filter)
Route::get('dana-detail', TransactionManagement::class)->name('dana-detail.index');
```

### Phase 6: Buat Event & Broadcasting (Optional)

```php
// app/Events/TransactionCreated.php
// app/Events/TransactionUpdated.php
// app/Events/TransactionDeleted.php

// Broadcasting ke private channel untuk real-time notification
```

## 📊 Database Schema

### transactions table

```sql
CREATE TABLE transactions (
    id BIGINT PRIMARY KEY,
    user_id BIGINT FOREIGN KEY,
    location_id BIGINT FOREIGN KEY (nullable),
    type ENUM('Pemasukan', 'Pengeluaran'),
    scope ENUM('Penggalang Dana', 'Pengurus Harian', 'Umum') DEFAULT 'Umum',
    category VARCHAR(255),
    amount DECIMAL(15, 2),
    description TEXT nullable,
    date DATE,
    attachment VARCHAR(255) nullable,
    approved_by BIGINT FOREIGN KEY (nullable),
    approval_status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Approved',
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP nullable
);
```

## 🎨 UI/UX Design

### Dashboard Tab/Section View
```
┌─────────────────────────────────────┐
│ Pengelolaan Dana Lengkap            │
├─────────────────────────────────────┤
│
│ 📊 SUMMARY CARDS
│ ├─ Total Pemasukan (Hijau)
│ ├─ Total Pengeluaran (Merah)
│ └─ Saldo Akhir (Biru)
│
│ 🔍 FILTERS
│ ├─ Type: Pemasukan / Pengeluaran
│ ├─ Scope: Penggalang Dana / Pengurus Harian
│ ├─ Date Range
│ └─ Search
│
│ 📋 TABS / SECTIONS
│ ├─ Tab 1: Pemasukan
│ │   └─ Table dengan data pemasukan
│ ├─ Tab 2: Pengeluaran
│ │   └─ Table dengan data pengeluaran
│ └─ Tab 3: Ringkasan
│     └─ Summary report
│
│ 📥 ACTION BUTTONS
│ ├─ Tambah Transaksi (Pemasukan)
│ ├─ Tambah Transaksi (Pengeluaran)
│ └─ Export Excel
│
└─────────────────────────────────────┘
```

## 🔐 Access Control

```
┌─────────────────────────────────────────┐
│ Role         │ Akses        │ Route     │
├──────────────┼──────────────┼───────────┤
│ Super Admin  │ Full CRUD    │ /admin/dana-detail   │
│ Admin Bidang │ Scope Based* │ /bidang/dana-detail  │
│ Pembina      │ Read Only    │ /pembina/dana (new)  │
│ PJP Wilayah  │ Read Only    │ /pjp/dana (new)      │
└─────────────────────────────────────────┘

* Scope Based = Hanya lihat transaksi sesuai scope mereka
```

## 🔄 Workflow Example

### Membuat Pemasukan Baru
```
1. Admin Bidang click "Tambah Pemasukan"
2. Modal terbuka dengan form:
   - Kategori (e.g., Hasil Penjualan, Donasi, dll)
   - Nominal
   - Tanggal
   - Lokasi
   - Deskripsi
   - Scope (Penggalang Dana / Pengurus Harian)
3. Click Submit
4. Data disimpan ke DB
5. Event TransactionCreated di-broadcast
6. Dashboard FundManagement update (infaq) & TransactionManagement update
7. Notifikasi pop-up
```

### Export Report
```
1. Set filter (Type, Scope, Date)
2. Click "Export Excel"
3. File `Transactions_[Type]_[Date].xlsx` download
4. File berisi:
   - Tabel transactions dengan filter
   - Summary sheet
   - Chart (optional)
```

## 📈 Future Enhancements

### v2.1: Approval System
- Tambah workflow approval untuk transaksi > nilai tertentu
- Notifikasi ke super admin untuk approve
- Audit trail

### v2.2: Reporting & Analytics
- Dashboard dengan chart/graph
- Monthly/Yearly reports
- Export PDF
- Budget vs Actual comparison

### v2.3: Integration
- Integrate dengan accounting system
- Auto-posting ke accounting ledger
- Bank reconciliation

## 🛠️ Implementation Timeline

| Phase | Task | Estimasi | Status |
|-------|------|----------|--------|
| 1 | Database schema update | 1-2 hari | ❌ Belum dimulai |
| 2 | Livewire component | 2-3 hari | ❌ Belum dimulai |
| 3 | Blade template | 2-3 hari | ❌ Belum dimulai |
| 4 | Export functionality | 1 hari | ❌ Belum dimulai |
| 5 | Routes & security | 1 hari | ❌ Belum dimulai |
| 6 | Testing | 2 hari | ❌ Belum dimulai |
| 7 | Documentation | 1 hari | ❌ Belum dimulai |

**Total Estimasi**: 10-14 hari

## ✅ Pre-Implementation Checklist

Sebelum mulai development v2.0:
- [ ] Approve design dengan stakeholder
- [ ] Finalize scope & access control
- [ ] Update database design
- [ ] Create user acceptance test scenarios
- [ ] Prepare training documentation

## 📞 Notes

- Saat ini, **FundManagement v1.0** fokus 100% pada **Infaq dari Form Muslimun**
- TransactionManagement v2.0 akan mengelola transaksi manual (Pemasukan/Pengeluaran)
- Kedua system bisa berjalan bersamaan tanpa konflik
- Data Infaq di FundManagement terus update dari Form submission
- Data Pemasukan/Pengeluaran di TransactionManagement input manual oleh admin

---

**Document Version**: 1.0
**Created**: April 15, 2026
**Status**: Planning Phase
