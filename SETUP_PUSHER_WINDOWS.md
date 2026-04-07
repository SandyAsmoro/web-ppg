# 📖 Panduan Setup Pusher - Windows

## 📋 Daftar Isi
1. [Membuat Account Pusher](#1-membuat-account-pusher)
2. [Mendapatkan Credentials](#2-mendapatkan-credentials)
3. [Update Konfigurasi](#3-update-konfigurasi)
4. [Setup Frontend](#4-setup-frontend)
5. [Testing](#5-testing)
6. [Troubleshooting](#6-troubleshooting)

---

## 1. Membuat Account Pusher

### Step 1.1: Kunjungi Pusher
- Buka browser, akses: **https://pusher.com**
- Klik tombol **Sign Up** atau **Get Started**

### Step 1.2: Pilih Plan
- Pilih plan **Sandbox** (gratis untuk testing)
- Plan ini cocok untuk development dan testing
- Batas: 200 koneksi concurrent, 100 messages/second

### Step 1.3: Isi Form Registrasi
- Email: masukkan email Anda
- Password: buat password yang aman
- Klik **Sign Up**
- Verifikasi email Anda

### Step 1.4: Setup First App
Setelah login, Anda akan diminta untuk membuat aplikasi pertama:
- **App Name**: `PPG KEDIRI BARAT` (atau nama sesuai APP_NAME)
- **Environment**: `Production` atau `Development` (pilih Development untuk testing)
- **Front-end technology**: `Laravel`
- **Back-end technology**: `Laravel`
- Klik **Create App**

---

## 2. Mendapatkan Credentials

### Step 2.1: Akses Dashboard
- Setelah membuat app, Anda akan masuk ke dashboard
- Di sisi kiri, klik **App Keys** (atau bisa langsung terlihat)

### Step 2.2: Salin Credentials
Anda akan melihat 4 informasi penting:

```
App ID:        1234567
Key:           abcdef1234567890
Secret:        xyz9876543210abc
Cluster:       mt1
```

**Simpan informasi ini di tempat aman!**

### Step 2.3: Verifikasi Credentials
- Akses halaman: **https://dashboard.pusher.com/apps**
- Pilih app yang baru dibuat
- Di tab **Keys**, Anda akan melihat 4 informasi di atas

---

## 3. Update Konfigurasi

### Step 3.1: Edit File `.env`

Buka file `.env` di root project (d:\My Project\ppg\web-ppg\.env)

**Cari dan ubah baris berikut:**

```diff
# SEBELUM (jika masih ada):
- BROADCAST_CONNECTION=reverb

# SESUDAH:
+ BROADCAST_CONNECTION=pusher
```

### Step 3.2: Tambah Pusher Credentials

**Cari atau tambahkan baris berikut di akhir file .env:**

```
# Pusher Broadcasting Configuration
PUSHER_APP_ID=1234567
PUSHER_APP_KEY=abcdef1234567890
PUSHER_APP_SECRET=xyz9876543210abc
PUSHER_APP_CLUSTER=mt1
PUSHER_HOST=api-mt1.pusher.com
PUSHER_PORT=443
PUSHER_SCHEME=https

# Vite Pusher Configuration
VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
```

**Ganti nilai dengan credentials dari Pusher Dashboard!**

### Step 3.3: Simpan `.env`
- Ctrl+S untuk simpan

---

## 4. Setup Frontend

### Step 4.1: Buka Terminal
- Di VS Code, buka terminal baru (Ctrl+`)
- Atau buka Command Prompt di folder project

### Step 4.2: Install Pusher JS
```bash
npm install pusher-js
```

**Output yang diharapkan:**
```
added 3 packages in 2.5s
```

### Step 4.3: Periksa `bootstrap.js`

Lokasi: `resources/js/bootstrap.js`

**Pastikan sudah ada kode seperti ini:**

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

**Jika tidak ada**, silakan tambahkan.

### Step 4.4: Build Frontend

Di terminal, jalankan:

```bash
npm run dev
```

**Output yang diharapkan:**
```
VITE v5.x.x  ready in xxx ms

➜  Local:   http://localhost:5173/
```

---

## 5. Testing

### Step 5.1: Buka Dashboard Pusher
- Buka: **https://dashboard.pusher.com**
- Pilih app Anda
- Klik tab **Console**

### Step 5.2: Buka Aplikasi Anda
- Di browser lain, buka: **http://localhost:8000**
- Login dengan akun Anda

### Step 5.3: Trigger Broadcast Event
- Lakukan aksi yang memicu broadcast, misal:
  - **Tambah data Generus** (Super Admin)
  - **Catat Transaksi** (Admin Bidang)
  - **Tugaskan Form** (Admin)

### Step 5.4: Monitor di Pusher Console
- Lihat tab **Console** di Pusher Dashboard
- Anda seharusnya melihat event muncul
- Contoh event yang muncul:
  ```
  Channel: generus-channel
  Event: generus.created
  Timestamp: 2026-04-07 10:30:45
  ```

### Step 5.5: Real-Time Test
- Buka aplikasi di 2 browser/tab berbeda
- Login dengan 2 user berbeda
- Di browser 1, tambah data generus
- Di browser 2, data seharusnya auto-refresh tanpa reload halaman

---

## 6. Troubleshooting

### ❌ Problem: "VITE_PUSHER_APP_KEY is undefined"

**Solusi:**
1. Pastikan `.env` sudah di-update dengan benar
2. Restart server Laravel:
   ```bash
   php artisan serve
   ```
3. Restart Vite dev server (Ctrl+C, lalu `npm run dev`)

### ❌ Problem: "Failed to connect to Pusher"

**Solusi:**
1. Periksa internet connection
2. Periksa Pusher credentials benar (copas ulang dari dashboard)
3. Pastikan cluster benar (misal: `mt1`, `us2`, `eu`)
4. Clear browser cache (Ctrl+Shift+Delete)

### ❌ Problem: "Event tidak muncul di Console Pusher"

**Solusi:**
1. Periksa `BROADCAST_CONNECTION=pusher` di `.env`
2. Pastikan Laravel sudah restart:
   ```bash
   php artisan cache:clear
   php artisan config:clear
   ```
3. Check log Laravel:
   ```bash
   tail -f storage/logs/laravel.log
   ```

### ❌ Problem: "npm install pusher-js gagal"

**Solusi:**
1. Hapus `node_modules` dan `package-lock.json`:
   ```bash
   rmdir /s node_modules
   del package-lock.json
   ```
2. Install ulang:
   ```bash
   npm install
   npm install pusher-js
   ```

### ❌ Problem: Browser console error "Pusher is not defined"

**Solusi:**
1. Pastikan `resources/js/bootstrap.js` sudah ada kode Pusher
2. Pastikan `resources/js/app.js` mengimport bootstrap:
   ```javascript
   import './bootstrap';
   ```
3. Build ulang frontend:
   ```bash
   npm run dev
   ```

### ❌ Problem: "Private channel unauthorized"

**Solusi:**
1. Pastikan user sudah authenticated (login)
2. Pastikan file `routes/channels.php` sudah include di `routes/web.php`:
   ```php
   require base_path('routes/channels.php');
   ```
3. Restart Laravel server

---

## 📝 Checklist Verifikasi

- [ ] Account Pusher sudah dibuat
- [ ] App sudah dibuat di Pusher Dashboard
- [ ] Credentials sudah salin (App ID, Key, Secret, Cluster)
- [ ] File `.env` sudah diupdate dengan credentials
- [ ] `npm install pusher-js` sudah berhasil
- [ ] `bootstrap.js` sudah punya kode Echo/Pusher
- [ ] `npm run dev` sudah running tanpa error
- [ ] Laravel server sudah berjalan
- [ ] Tested broadcast event muncul di Pusher Console
- [ ] Real-time update working di aplikasi

---

## 🎓 Informasi Tambahan

### Pusher Pricing
- **Sandbox (Gratis)**: 200 concurrent, 100 msg/sec
- **Pro**: Pay as you go
- **Cocok untuk**: Development, testing, small apps

### Cluster Map
| Cluster | Region |
|---------|--------|
| mt1 | Multi-region (default) |
| us2 | US East (N. Virginia) |
| us3 | US West (Oregon) |
| eu | EU (Frankfurt/Ireland) |
| ap1 | Asia Pacific (Singapore) |

### Event Broadcasting Best Practices
1. ✅ Gunakan Private Channel untuk data sensitive
2. ✅ Implement authorization di `channels.php`
3. ✅ Use `ShouldBroadcastNow` untuk immediate delivery
4. ✅ Limit broadcast frequency untuk performance
5. ❌ Jangan broadcast sensitive data (password, token)

---

## 📞 Support

- **Pusher Support**: https://support.pusher.com
- **Laravel Broadcasting Docs**: https://laravel.com/docs/broadcasting
- **Stack Overflow**: Tag dengan `pusher` dan `laravel`

---

**Selamat! Setup Pusher Anda sudah siap! 🚀**
