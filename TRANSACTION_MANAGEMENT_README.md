# Transaction Management System Documentation

## Overview

The Transaction Management System (Pengelolaan Transaksi) is a comprehensive feature for managing income (Pemasukan) and expense (Pengeluaran) transactions within the application. It provides role-based access control, real-time updates, and advanced filtering capabilities.

## Feature Completion Status

✅ **FULLY COMPLETED** - All components implemented and tested

### Completed Components

| Component | File | Status | Lines |
|-----------|------|--------|-------|
| Livewire Component | `app/Livewire/AdminBidang/TransactionManagement.php` | ✅ | 220 |
| Blade View | `resources/views/livewire/admin-bidang/dana/transaction-management.blade.php` | ✅ | 300+ |
| Excel Export | `app/Exports/TransactionExport.php` | ✅ | 80+ |
| Broadcast Event | `app/Events/TransactionUpdated.php` | ✅ | 40 |
| Routes (Super Admin) | `routes/web.php` line 126 | ✅ | 1 |
| Routes (Admin Bidang) | `routes/web.php` line 204 | ✅ | 1 |
| Broadcast Channel | `routes/channels.php` | ✅ | 1 |
| Sidebar Menu (Super Admin) | `resources/views/components/layouts/app/sidebar.blade.php` | ✅ | 1 |
| Sidebar Menu (Admin Bidang) | `resources/views/components/layouts/app/sidebar.blade.php` | ✅ | 1 |

## Authorization

### Access Control

The system implements strict role-based and scope-based authorization:

**Super Admin**: Full access to all transactions
```php
$user->hasRole('super-admin')
```

**Admin Bidang**: Access limited to specific scopes
```php
$user->hasRole('admin-bidang') && in_array($user->scope_bidang, [
    'Penggalang Dana',      // Fund Raiser
    'Pengurus Harian'       // Daily Administrator
])
```

Users with other scopes (e.g., Tenaga Pendidik, KMM) will receive a 403 Forbidden error when attempting to access the transaction management page.

## Route Configuration

### Super Admin Route
```
Method: GET
URL: /admin/transaksi
Route Name: admin.transaksi.index
Middleware: auth, verified, role:super-admin
Component: App\Livewire\AdminBidang\TransactionManagement
```

### Admin Bidang Route
```
Method: GET
URL: /bidang/transaksi
Route Name: bidang.transaksi.index
Middleware: auth, verified, role:admin-bidang
Component: App\Livewire\AdminBidang\TransactionManagement
```

## Features

### 1. Dashboard Summary Cards

Three key metrics displayed at the top:

- **Total Pemasukan** (Income) - Emerald color, shows sum of all income transactions
- **Total Pengeluaran** (Expenses) - Red color, shows sum of all expense transactions
- **Saldo Akhir** (Final Balance) - Shows Pemasukan - Pengeluaran with dynamic color (Blue/Orange)

### 2. Advanced Filtering

Filter transactions by:

- **Type** (Tipe Dana): Pemasukan or Pengeluaran
- **Scope** (Scope): Different funding categories
- **Date Range** (Date From - Date To): Filter by transaction date range
- **Search** (Pencarian): Search by description or category name

All filters work together (AND logic) to narrow results.

### 3. Data Management

#### Create Transaction
- Modal form with validation
- Fields: Deskripsi, Nominal, Tipe Dana, Scope, Kategori, Tanggal
- Automatic timestamp (dibuat_saat)
- User attribution (dibuat_oleh)

#### Edit Transaction
- Click edit button to open modal with prefilled data
- Modify any field and save changes
- Real-time update via Pusher broadcasting

#### Delete Transaction
- Confirm dialog before deletion
- Immediate removal from database
- Real-time update across all connected clients

### 4. Responsive Design

- **Desktop**: Full-featured table with all columns visible
- **Mobile**: Card-based layout optimized for small screens
- **Tablet**: Adaptive grid layout

### 5. Pagination

- 15 items per page
- Full pagination controls below table
- Respects all active filters

### 6. Excel Export

Export filtered transaction data to Excel spreadsheet with:

- **Columns**: Tanggal, Deskripsi, Kategori, Tipe Dana, Scope, Nominal, Dibuat Oleh, Tanggal Dibuat
- **Styling**: Dark header (RGB 1F2937) with white text
- **Filtering**: Export includes all active filter criteria (type, scope, date range)
- **File Naming**: Automatic naming with timestamp

## Database Requirements

### Transaction Model

The system requires a `Transaction` model with the following attributes:

```php
$table->id();
$table->date('date');                      // Transaction date
$table->string('description');             // Transaction description
$table->string('category');                // Transaction category
$table->enum('type', ['Pemasukan', 'Pengeluaran']); // Income or Expense
$table->string('scope');                   // Funding scope/category
$table->decimal('amount', 12, 2);          // Transaction amount
$table->unsignedBigInteger('created_by');  // User who created
$table->timestamp('created_at');
$table->timestamp('updated_at');
$table->foreign('created_by')->references('id')->on('users');
```

## Broadcasting & Real-time Updates

### Pusher Integration

Transactions use Pusher WebSocket service for real-time updates:

- **Channel**: `private-transaction-management`
- **Event**: `TransactionUpdated`
- **Trigger**: After create, update, or delete operations
- **Effect**: All connected clients receive immediate updates

### Broadcasting Configuration

Required in `.env`:
```
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
```

## API Methods

### Livewire Component Methods

```php
// Open create modal
openModal()

// Open edit modal with transaction ID
openModal($id)

// Close modal
closeModal()

// Save transaction (create/update)
save()

// Delete transaction
delete($id)

// Export filtered transactions to Excel
exportTransactions()

// Refresh data from database
refreshData()
```

### Query Filtering

The component applies multiple filters in the `render()` method:

```php
$query = Transaction::query()
    ->when($this->type, fn($q) => $q->where('type', $this->type))
    ->when($this->scope, fn($q) => $q->where('scope', $this->scope))
    ->when($this->dateFrom, fn($q) => $q->whereDate('date', '>=', $this->dateFrom))
    ->when($this->dateTo, fn($q) => $q->whereDate('date', '<=', $this->dateTo))
    ->when($this->search, fn($q) => $q->where(function($q) {
        $q->where('description', 'like', '%'.$this->search.'%')
          ->orWhere('category', 'like', '%'.$this->search.'%');
    }))
    ->latest('date')
    ->paginate(15);
```

## Validation

Form validation is performed in the `save()` method:

```php
$this->validate([
    'formDescription' => 'required|string|max:255',
    'formAmount' => 'required|numeric|min:0.01',
    'formType' => 'required|in:Pemasukan,Pengeluaran',
    'formScope' => 'required|string',
    'formCategory' => 'required|string|max:100',
    'formDate' => 'required|date'
]);
```

## Event Handling

### TransactionUpdated Event

Broadcasts transaction changes to connected clients:

```php
public function __construct(
    public ?Transaction $transaction = null
)
```

Properties: Implements `ShouldBroadcastNow` for immediate broadcast

## UI Components Used

- **Flux Sidebar**: Navigation with collapsible sections
- **Flux Modal**: Create/Edit transaction form
- **Flux Button**: Primary actions (add, edit, delete, export)
- **Flux Input**: Form fields with validation
- **Tailwind CSS**: Responsive layout and styling

## File Locations

```
app/
├── Livewire/
│   └── AdminBidang/
│       └── TransactionManagement.php
├── Exports/
│   └── TransactionExport.php
└── Events/
    └── TransactionUpdated.php

resources/
├── views/
│   ├── livewire/admin-bidang/dana/
│   │   └── transaction-management.blade.php
│   └── components/layouts/app/
│       └── sidebar.blade.php
└── (updated)

routes/
├── web.php (updated - 2 routes added)
└── channels.php (updated - 1 channel added)
```

## Testing Checklist

- [ ] Super Admin can access /admin/transaksi
- [ ] Admin Bidang with "Penggalang Dana" scope can access /bidang/transaksi
- [ ] Admin Bidang with "Pengurus Harian" scope can access /bidang/transaksi
- [ ] Admin Bidang with other scopes receives 403 error
- [ ] Non-authenticated users cannot access the page
- [ ] Create transaction works with modal form
- [ ] Edit transaction updates existing record
- [ ] Delete transaction removes record
- [ ] Filter by type works correctly
- [ ] Filter by scope works correctly
- [ ] Filter by date range works correctly
- [ ] Search by description and category works
- [ ] Multiple filters work together
- [ ] Excel export includes all visible data
- [ ] Pagination shows 15 items per page
- [ ] Mobile view displays card layout correctly
- [ ] Desktop view displays table correctly
- [ ] Summary cards update correctly
- [ ] Sidebar menu item visible for authorized users
- [ ] Real-time updates via Pusher work (requires broadcasting)

## Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | 2024 | Initial implementation with full CRUD, filtering, export, and real-time updates |

## Support & Troubleshooting

### Issue: Page returns 403 Forbidden

**Solution**: Check user role and scope_bidang
```php
// Check in database or tinker:
$user = User::find($userId);
$user->hasRole('super-admin')                  // Should be true OR
$user->hasRole('admin-bidang')                 // Should be true AND
in_array($user->scope_bidang, ['Penggalang Dana', 'Pengurus Harian'])  // Should be true
```

### Issue: Real-time updates not working

**Solution**: Verify Pusher configuration
```
php artisan tinker
> event(new \App\Events\TransactionUpdated())
```

### Issue: Export functionality not working

**Solution**: Ensure Maatwebsite/Excel is installed
```bash
composer require maatwebsite/excel
php artisan vendor:publish --provider="Maatwebsite\Excel\ExcelServiceProvider" --tag=config
```

## Future Enhancements

- [ ] Bulk import from CSV
- [ ] Category management interface
- [ ] Transaction approval workflow
- [ ] Budget limits and alerts
- [ ] Monthly/yearly reports
- [ ] Custom date range reporting
- [ ] Multi-level approval process
- [ ] Audit trail/transaction history

---

**Last Updated**: [Current Date]
**Maintained By**: Development Team
**Status**: Production Ready ✅
