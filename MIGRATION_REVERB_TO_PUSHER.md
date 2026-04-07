# Migrasi dari Laravel Reverb ke Pusher

## 📋 Ringkasan Perubahan

Aplikasi telah diperbarui untuk menggunakan **Pusher** sebagai pengganti **Laravel Reverb**. Berikut perubahan yang dilakukan:

### ✅ Perubahan di `.env`

```diff
- BROADCAST_CONNECTION=reverb
+ BROADCAST_CONNECTION=pusher

- REVERB_APP_ID=398465
- REVERB_APP_KEY=hxbftxtnq3e7ur4szlav
- REVERB_APP_SECRET=cfak4eoadajsqg8jxw7n
- REVERB_HOST="ppgkebar.com"
- REVERB_SCHEME=https
- REVERB_SERVER_HOST="0.0.0.0"
- REVERB_SERVER_PORT=8080

+ PUSHER_APP_ID=your_app_id
+ PUSHER_APP_KEY=your_app_key
+ PUSHER_APP_SECRET=your_app_secret
+ PUSHER_APP_CLUSTER=mt1
+ PUSHER_HOST=api-mt1.pusher.com
+ PUSHER_PORT=443
+ PUSHER_SCHEME=https
+ 
+ VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
+ VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
```

## 🚀 File-File yang Sudah Kompatibel dengan Pusher

Berikut adalah file-file yang menggunakan WebSocket dan sudah menggunakan format yang kompatibel dengan Pusher:

### Event Classes (✅ No changes needed - fully compatible)
- `app/Events/GenerusCreated.php` - Public Channel `generus-channel`
- `app/Events/GenerusUpdated.php` - Public Channel `generus-channel`
- `app/Events/GenerusDeleted.php` - Public Channel `generus-channel`
- `app/Events/FundUpdated.php` - Private Channel `fund-management`
- `app/Events/FormAssigned.php` - Private Channel `App.Models.User.{userId}`

### Blade/Livewire Components yang Mendengarkan WebSocket

#### 1. **Fund Management** (Admin Bidang)
- File: `resources/views/livewire/admin-bidang/dana/fund-management.blade.php`
- Listener: `echo-private:fund-management,.FundUpdated`
- Fungsi: Refresh data transaksi saat ada pembaruan

#### 2. **Generus Management - Super Admin**
- File: `resources/views/livewire/super-admin/generus/generus-management.blade.php`
- Listeners:
  - `echo:generus-channel,.generus.created`
  - `echo:generus-channel,.generus.updated`
  - `echo:generus-channel,.generus.deleted`
- Fungsi: Real-time update data generus

#### 3. **Generus Management - Admin Bidang**
- File: `resources/views/livewire/admin-bidang/generus/view-generus-management.blade.php`
- Listeners: Sama seperti Super Admin
- Fungsi: Real-time update dan auto-close modal jika data dihapus

#### 4. **Generus Management - Pembina**
- File: `resources/views/livewire/pembina/generus/view-generus-management.blade.php`
- Listeners: Sama seperti Super Admin
- Fungsi: Monitoring real-time

#### 5. **Generus Management - PJP**
- File: `resources/views/livewire/pjp/generus/generus-management.blade.php`
- Listeners: Sama seperti Super Admin
- Fungsi: CRUD dengan real-time sync

#### 6. **User Form Index - Admin Bidang** (PHP Class)
- File: `app/Livewire/AdminBidang/UserFormIndex.php`
- Listener: `echo-private:App.Models.User.{userId},.FormAssigned`
- Fungsi: Notifikasi real-time saat form baru ditugaskan

## 📝 Langkah-Langkah Setup Pusher

### 1. Buat Account di Pusher
- Kunjungi: https://pusher.com
- Daftar atau login ke akun Anda
- Buat aplikasi baru

### 2. Dapatkan Credentials
Dari dashboard Pusher, salin:
- **App ID** → `PUSHER_APP_ID`
- **Key** → `PUSHER_APP_KEY`
- **Secret** → `PUSHER_APP_SECRET`
- **Cluster** (misal: `mt1`, `us2`, `eu`) → `PUSHER_APP_CLUSTER`

### 3. Update `.env` dengan Credentials Pusher
```bash
PUSHER_APP_ID=your_app_id_from_pusher
PUSHER_APP_KEY=your_app_key_from_pusher
PUSHER_APP_SECRET=your_app_secret_from_pusher
PUSHER_APP_CLUSTER=mt1
```

### 4. Setup Frontend (Vite)
File: `resources/js/app.js` atau `bootstrap.js` harus sudah menggunakan Pusher.

Pastikan `bootstrap.js` (atau file yang mengatur Echo) sudah berisi:
```javascript
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
    forceTLS: true,
});
```

### 5. Install Dependency (jika belum)
```bash
npm install pusher-js
# atau
yarn add pusher-js
```

### 6. Rebuild Frontend
```bash
npm run build
# atau saat development:
npm run dev
```

### 7. Test Pusher Connection
- Buka aplikasi di browser
- Buka Pusher Dashboard → "Console"
- Lakukan aksi yang memicu broadcast (misal: tambah data generus)
- Anda seharusnya melihat event muncul di Pusher Console

## ⚙️ Konfigurasi yang Sudah Benar

### Broadcasting Config (`config/broadcasting.php`)
✅ Sudah mendukung Pusher:
```php
'pusher' => [
    'driver' => 'pusher',
    'key' => env('PUSHER_APP_KEY'),
    'secret' => env('PUSHER_APP_SECRET'),
    'app_id' => env('PUSHER_APP_ID'),
    'options' => [
        'cluster' => env('PUSHER_APP_CLUSTER'),
        'host' => env('PUSHER_HOST') ?: 'api-'.env('PUSHER_APP_CLUSTER', 'mt1').'.pusher.com',
        'port' => env('PUSHER_PORT', 443),
        'scheme' => env('PUSHER_SCHEME', 'https'),
        'encrypted' => true,
        'useTLS' => env('PUSHER_SCHEME', 'https') === 'https',
    ],
]
```

## 🔍 Format Listener yang Digunakan

### Public Channel
```php
new Channel('generus-channel')
// Di Blade/Livewire:
#[On('echo:generus-channel,.generus.created')]
```

### Private Channel
```php
new PrivateChannel('fund-management')
// Di Blade/Livewire:
"echo-private:fund-management,.FundUpdated" => 'refreshForms'
```

### User-Specific Private Channel
```php
new PrivateChannel('App.Models.User.' . $userId)
// Di Blade/Livewire:
"echo-private:App.Models.User.{$userId},.FormAssigned" => 'refreshForms'
```

## 📚 Event Broadcasting Summary

| Event | Channel | Type | Broadcast As |
|-------|---------|------|--------------|
| `GenerusCreated` | `generus-channel` | Public | `generus.created` |
| `GenerusUpdated` | `generus-channel` | Public | `generus.updated` |
| `GenerusDeleted` | `generus-channel` | Public | `generus.deleted` |
| `FundUpdated` | `fund-management` | Private | `FundUpdated` |
| `FormAssigned` | `App.Models.User.{userId}` | Private | `FormAssigned` |

## ✨ Perbedaan Reverb vs Pusher

| Aspek | Reverb | Pusher |
|-------|--------|--------|
| Setup | Local server | Cloud service |
| Cost | Gratis (self-hosted) | Freemium (ada limit) |
| Scalability | Terbatas pada server | Unlimited scaling |
| Reliability | Tergantung server | Enterprise-grade |
| Maintenance | Harus manage sendiri | Managed service |
| Latency | Rendah (local) | Rendah (CDN) |

## 🎯 Checklist Verifikasi

- [ ] `.env` sudah diupdate dengan Pusher credentials
- [ ] Account Pusher sudah dibuat dan app sudah dibuat
- [ ] `npm install pusher-js` sudah dijalankan
- [ ] Frontend sudah di-rebuild (`npm run dev` atau `npm run build`)
- [ ] Test broadcast event di Pusher Console
- [ ] Semua listener di Blade sudah working
- [ ] Private channel authorization sudah setup (jika diperlukan)

## 🆘 Troubleshooting

### Problem: "Event tidak muncul di Pusher Console"
- Pastikan `BROADCAST_CONNECTION=pusher` di `.env`
- Restart server aplikasi
- Check `storage/logs/laravel.log` untuk error

### Problem: "Private channel authorization failed"
- Pastikan routes `broadcasting.php` sudah include di `web.php`:
  ```php
  require base_path('routes/channels.php');
  ```
- Pastikan user sudah authenticated

### Problem: "Pusher JS not found"
- Jalankan: `npm install pusher-js`
- Clear cache: `npm run dev` (untuk development)

## 📖 Referensi

- Pusher Documentation: https://pusher.com/docs
- Laravel Broadcasting: https://laravel.com/docs/broadcasting
- Laravel Echo: https://github.com/laravel/echo

---

**Migrasi selesai! Aplikasi Anda sekarang menggunakan Pusher untuk WebSocket.**
