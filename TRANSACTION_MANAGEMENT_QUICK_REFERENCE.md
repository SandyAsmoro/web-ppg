# Quick Reference Guide - Transaction Management System

## 🚀 Quick Start

### For Super Admin
1. Navigate to Dashboard
2. Click "Pengelolaan Transaksi" in sidebar (under "Pengelolaan Dana")
3. Access URL: `/admin/transaksi`

### For Admin Bidang (Penggalang Dana / Pengurus Harian)
1. Navigate to Dashboard
2. Click "Pengelolaan Transaksi" in sidebar (under "Pengelolaan Dana")
3. Access URL: `/bidang/transaksi`

---

## 📋 Core Features at a Glance

| Feature | Details |
|---------|---------|
| **Create** | Click "Tambah Transaksi" button, fill form, save |
| **Read** | View transactions in table or card layout |
| **Edit** | Click edit icon, modify fields, save |
| **Delete** | Click delete icon, confirm, transaction removed |
| **Filter** | Use Type, Scope, Date range, Search filters |
| **Export** | Click export button to download Excel file |
| **Summary** | See totals at top (Pemasukan, Pengeluaran, Saldo) |

---

## 🔐 Authorization Rules

```
Super Admin (role: super-admin)
├── Full access to all transactions
└── Can manage all scopes

Admin Bidang (role: admin-bidang)
├── Penggalang Dana scope ✅ Allowed
├── Pengurus Harian scope ✅ Allowed
├── Tenaga Pendidik scope ❌ Denied (403)
└── KMM scope ❌ Denied (403)
```

---

## 📊 Dashboard Cards Explained

```
┌─────────────────────────────────────┐
│ TOTAL PEMASUKAN  │ TOTAL PENGELUARAN│ SALDO AKHIR
│ Rp 50,000,000   │ Rp 30,000,000    │ Rp 20,000,000
│ (Emerald)       │ (Red)            │ (Blue/Orange)
└─────────────────────────────────────┘
```

- **Pemasukan** (Income): Sum of all Pemasukan type transactions
- **Pengeluaran** (Expenses): Sum of all Pengeluaran type transactions  
- **Saldo Akhir** (Final Balance): Pemasukan minus Pengeluaran

---

## 🔍 Filtering Guide

### 1. By Type (Tipe Dana)
- **Pemasukan**: Show only income transactions
- **Pengeluaran**: Show only expense transactions
- Leave empty: Show all types

### 2. By Scope (Scope)
- Select from available scopes
- Leave empty: Show all scopes
- Filters to specific funding category

### 3. By Date Range
- **Date From**: Start date (transaction >= this date)
- **Date To**: End date (transaction <= this date)
- Leave empty: Show all dates

### 4. By Search
- Search in Description field
- Search in Category field
- Case-insensitive partial match

### Example Filter Scenarios

**Scenario 1**: "Show income from Penggalang Dana in January"
```
Type: Pemasukan
Scope: Penggalang Dana
Date From: 2024-01-01
Date To: 2024-01-31
```

**Scenario 2**: "Find all expenses mentioning 'renovation'"
```
Type: Pengeluaran
Search: renovation
```

---

## 📝 Form Fields Explained

| Field | Type | Required | Example | Notes |
|-------|------|----------|---------|-------|
| Deskripsi | Text | ✅ | "Penerimaan infaq dari donatur" | Max 255 characters |
| Nominal | Number | ✅ | 500000 | Must be positive |
| Tipe Dana | Select | ✅ | Pemasukan | Pemasukan or Pengeluaran |
| Scope | Text | ✅ | "Penggalang Dana" | Funding category |
| Kategori | Text | ✅ | "Infaq Jamaah" | Category name |
| Tanggal | Date | ✅ | 2024-01-15 | Transaction date |

---

## 📊 Export File Structure

**Filename**: `Transaksi-YYYY-MM-DD-HH:MM:SS.xlsx`

**Columns**:
1. Tanggal - Date of transaction
2. Deskripsi - Description
3. Kategori - Category
4. Tipe Dana - Type (Pemasukan/Pengeluaran)
5. Scope - Funding scope
6. Nominal - Amount in Rupiah
7. Dibuat Oleh - User name who created
8. Tanggal Dibuat - Creation timestamp

**Styling**: Dark header (dark gray), bold white text

---

## 🔄 Real-Time Updates

Transactions update in **real-time** when:
- ✅ New transaction is created
- ✅ Existing transaction is edited
- ✅ Transaction is deleted

**No page refresh needed!** All connected users see updates immediately.

---

## 📱 Responsive Layouts

### Desktop (Laptop/Monitor)
- Full table with all columns
- All data visible at once
- Optimal for data entry

### Mobile (Phone/Tablet)
- Card-based layout
- Stacked information
- Touch-friendly buttons
- Swipe to see more

---

## 🚨 Common Issues & Solutions

### Issue: "Anda tidak memiliki akses ke halaman ini" (403 Error)
**Solution**: Check your role and scope
- User must have Super Admin role OR
- User must have Admin Bidang role AND (Penggalang Dana OR Pengurus Harian scope)

### Issue: Export button not working
**Solution**: Verify Excel is installed
```bash
composer require maatwebsite/excel
php artisan vendor:publish --provider="Maatwebsite\Excel\ExcelServiceProvider"
```

### Issue: Real-time updates not working
**Solution**: Verify Pusher configuration in `.env`
```
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=xxx
PUSHER_APP_KEY=xxx
PUSHER_APP_SECRET=xxx
```

---

## 📞 Database Fields (For Developers)

```sql
id              - Unique identifier
date            - Transaction date
description     - Text description
category        - Category name
type            - Enum: 'Pemasukan' or 'Pengeluaran'
scope           - Funding scope/area
amount          - Decimal amount
created_by      - User ID who created
created_at      - Timestamp created
updated_at      - Timestamp updated
```

---

## 🎯 Keyboard Shortcuts (Browser)

| Shortcut | Action |
|----------|--------|
| `Enter` | Submit form in modal |
| `Escape` | Close modal |
| `Tab` | Move between form fields |

---

## 📚 Related Features

- **Pengelolaan Dana Infaq** (Phase 1): See donor/form data
- **User Management**: Create users with specific roles/scopes
- **Role Management**: Define role permissions
- **Dashboard**: Central hub for all operations

---

## ⚙️ System Configuration

### Required Environment Variables
```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_id
PUSHER_APP_KEY=your_key
PUSHER_APP_SECRET=your_secret
PUSHER_APP_CLUSTER=your_cluster
```

### Required Packages
- laravel/framework ^11.0
- livewire/livewire ^3.0
- maatwebsite/excel ^3.0
- pusher/pusher-php-server

---

## 📖 Documentation Files

| File | Purpose |
|------|---------|
| `TRANSACTION_MANAGEMENT_README.md` | Comprehensive documentation |
| `PHASE_2_TRANSACTION_MANAGEMENT_SUMMARY.md` | Implementation summary |
| This file | Quick reference guide |

---

## ✅ Implementation Status

| Component | Status |
|-----------|--------|
| Livewire Component | ✅ Complete |
| Blade Template | ✅ Complete |
| Excel Export | ✅ Complete |
| Broadcasting | ✅ Complete |
| Routes | ✅ Complete |
| Menu Integration | ✅ Complete |
| Documentation | ✅ Complete |

**Overall Status**: 🎉 **PRODUCTION READY**

---

## 🎓 Best Practices

1. **Always set a date** when creating transaction
2. **Use consistent categories** for easier searching
3. **Export regularly** for backup and reporting
4. **Review summary cards** before taking decisions
5. **Filter before export** to get specific datasets
6. **Keep descriptions clear** for future reference

---

## 📞 Support

For detailed information, see:
- Main documentation: `TRANSACTION_MANAGEMENT_README.md`
- Implementation details: `PHASE_2_TRANSACTION_MANAGEMENT_SUMMARY.md`

---

**Last Updated**: 2024
**Version**: 1.0
**Status**: Production Ready ✅

For questions or issues, refer to the comprehensive documentation files.
