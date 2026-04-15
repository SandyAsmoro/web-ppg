# 🚀 QUICK REFERENCE: Fund Management v1.0

## 📁 File Locations

```
├── app/
│   ├── Livewire/AdminBidang/
│   │   └── FundManagement.php                    (147 lines)
│   ├── Exports/
│   │   └── InfaqExport.php                       (91 lines)
│   └── Events/
│       └── FundUpdated.php                       (existing)
│
├── resources/views/livewire/admin-bidang/dana/
│   └── fund-management.blade.php                 (289 lines)
│
├── routes/
│   └── web.php                                   (updated)
│
└── Dokumentasi/
    ├── FUND_MANAGEMENT_GUIDE.md
    ├── IMPLEMENTATION_CHECKLIST.md
    ├── ROADMAP_TRANSACTION_MANAGEMENT.md
    └── FUND_MANAGEMENT_SUMMARY.md
```

---

## 🎯 Component Methods Quick Lookup

### FundManagement.php

| Method | Purpose | Parameters | Returns |
|--------|---------|------------|---------|
| `mount()` | Initialize | - | void |
| `updatedSearch()` | Reset page on search | - | void |
| `selectForm($id)` | Change active form | `$id: integer` | void |
| `refreshData()` | WebSocket listener | - | void |
| `exportForm($formId)` | Download Excel | `$formId: integer` | Excel download |
| `render()` | Query & render | - | View |

### Key Variables

```php
public $search = '';           // Search string
public $formId = null;         // Selected form ID
public $infaqData;             // Paginated responses
public $totalInfaq;            // Sum of infaq
public $totalAllForms;         // Sum all forms
public $totalResponses;        // Count responses
public $selectedForm;          // Current form object
```

---

## 📊 Query Template Reference

### Get Infaq Question
```php
$infaqQuestion = $form->questions()
    ->where('question_text', 'like', '%Infaq%')
    ->first();
```

### Get Responses with Infaq
```php
MuslimunResponse::where('muslimun_form_id', $formId)
    ->with(['user', 'answers'])
    ->whereHas('answers', function($q) use ($infaqQuestion) {
        $q->where('muslimun_question_id', $infaqQuestion->id);
    })
    ->paginate(15);
```

### Calculate Total
```php
->get()
->sum(function($response) {
    $answer = $response->answers->first();
    return $answer ? (int) $answer->answer_value : 0;
})
```

---

## 🔄 WebSocket Event Chain

```
UserFormFill@submit()
    → broadcast(new FundUpdated())
    
FundUpdated event
    → private channel: 'fund-management'
    → broadcastAs(): 'FundUpdated'
    
Browser listener (Livewire Echo)
    → #[On('echo-private:fund-management,.FundUpdated')]
    → refreshData() method triggered
    
refreshData()
    → dispatch('notify')          (pop-up)
    → resetPage()                  (reload data)
```

---

## 📱 Blade Template Structure

```blade
{{-- Header --}}
<header>Title & Description</header>

{{-- Summary Cards (3 cols) --}}
<div class="grid grid-cols-1 md:grid-cols-3">
    <card>Total Infaq</card>
    <card>Total Response</card>
    <card>Form Aktif</card>
</div>

{{-- Filters --}}
<div>
    <flux:select wire:model.live="formId" />
    <flux:input wire:model.live.debounce.300ms="search" />
    <flux:button wire:click="exportForm()" />
</div>

{{-- Desktop Table (hidden md:block) --}}
<table class="hidden md:block">

{{-- Mobile Cards (md:hidden) --}}
<div class="md:hidden space-y-3">
    @forelse ($infaqData as $response)
        <card />
    @endforelse
</div>

{{-- Pagination --}}
{{ $infaqData->links() }}
```

---

## 💾 InfaqExport.php Methods

```php
public function __construct($formId)     // Initialize with form
public function collection()             // Get data collection
public function map($response): array    // Format row data
public function headings(): array        // Column headers
public function styles(Worksheet $sheet) // Header styling
public function title(): string          // Sheet name
```

---

## 🔐 Route & Access

```php
// Super Admin
Route::middleware(['role:super-admin'])
    ->get('admin/dana', FundManagement::class)

// Admin Bidang
Route::middleware(['role:admin-bidang'])
    ->get('bidang/dana', FundManagement::class)
```

---

## 🐛 Common Issues & Fixes

### Issue 1: Export button doesn't appear
**Check**: Is form selected? `if ($selectedForm)`

### Issue 2: No data in table
**Check**:
- Form has questions with "Infaq" text?
- Form is 'published' status?
- User has responses?

### Issue 3: WebSocket not updating
**Check**:
- Pusher/Reverb running?
- .env BROADCAST_DRIVER set?
- Browser console for WebSocket error?

### Issue 4: Search not working
**Check**: `wire:model.live.debounce.300ms="search"`

### Issue 5: Export file empty
**Check**: Does form have any responses with infaq > 0?

---

## 📊 Data Validation

```php
// Nominal harus number
(int) $answer->answer_value

// Format untuk display
number_format($amount, 0, ',', '.')

// Format untuk Excel
'Rp ' . number_format($infaqAmount, 0, ',', '.')
```

---

## 🎨 CSS Classes Reference

```blade
{{-- Colors --}}
text-emerald-600          // Infaq nominal (color)
border-emerald-200        // Infaq card border
bg-zinc-50               // Table header background

{{-- Sizing --}}
text-sm, text-base, text-lg, text-xl, text-2xl, text-3xl

{{-- Spacing --}}
p-4, p-5, p-6, p-8, p-12
gap-4, gap-6, gap-8
mb-2, mb-4, mb-6

{{-- Responsive --}}
hidden md:block           // Desktop only
md:hidden                 // Mobile only
grid-cols-1 md:grid-cols-3  // 1 col mobile, 3 col desktop
```

---

## 🔗 Related Models

### MuslimunForm
```php
$form->questions()        // HasMany
$form->muslimunResponses()// HasMany
$form->assignedUsers()    // BelongsToMany
```

### MuslimunResponse
```php
$response->form()         // BelongsTo
$response->user()         // BelongsTo
$response->answers()      // HasMany
```

### MuslimunAnswer
```php
$answer->response()       // BelongsTo
$answer->question()       // BelongsTo
```

---

## 🧪 Testing Commands

```bash
# Clear cache before testing
php artisan cache:clear
php artisan view:clear
php artisan config:clear

# Check for syntax errors
php app/Livewire/AdminBidang/FundManagement.php

# Run tests (if exists)
php artisan test

# Serve
php artisan serve
```

---

## 📦 Dependencies

```json
{
  "laravel/framework": "^11.0",
  "livewire/livewire": "^3.0",
  "maatwebsite/excel": "^3.1",
  "pusher/pusher-php-server": "^7.0"
}
```

---

## 📞 Emergency Contacts

**Issue Type** | **Check First** | **Solution**
---|---|---
WebSocket not updating | Browser console errors | Restart Pusher connection
Export fails | File permissions | Check `storage/` writable
Query timeout | Too many records | Add pagination, limit
Visual bugs | CSS conflicts | Clear browser cache

---

## ✨ Pro Tips

1. **Debounce Search**: `300ms` delay prevents excessive queries
2. **Eager Loading**: `.with(['user', 'answers'])` prevents N+1
3. **Pagination**: 15 items balances performance & usability
4. **WebSocket**: Private channels ensure security
5. **Format Numbers**: Always use `number_format()` for display
6. **Error Handling**: Check `@empty` in foreach loops

---

## 📝 Code Snippets

### Add new filter
```php
public $filterLocation = '';

public function updatedFilterLocation() {
    $this->resetPage();
}

// In query:
->when($this->filterLocation, function($q) {
    $q->where('location_id', $this->filterLocation);
})
```

### Add new export column
```php
// In map():
return [
    $response->user->name,
    $response->user->email,
    'Rp ' . number_format($infaqAmount, 0, ',', '.'),
    $response->created_at->format('d-m-Y H:i'),
    // ADD NEW COLUMN HERE
];

// In headings():
return [
    'Nama Anggota',
    'Email',
    'Nominal Infaq',
    'Tanggal Input',
    'New Column Name',  // ADD HERE
];
```

---

## 🚀 Deployment Checklist

- [ ] All files uploaded to server
- [ ] Routes updated
- [ ] Broadcasting configured (.env)
- [ ] Cache cleared
- [ ] Permissions set (storage/)
- [ ] Excel export working
- [ ] WebSocket connection tested
- [ ] User acceptance testing done
- [ ] Documentation shared

---

**Version**: 1.0.0  
**Last Updated**: April 15, 2026  
**Status**: ✅ Production Ready

For more details, see full documentation files.
