# Dedy Jaya Farm

Website peternakan sapi dan kambing untuk peternak perseorangan. Peternak mencatat perkembangan setiap ternak: bobot, vaksin, perawatan, booking, dan penjualan. Calon pembeli bisa melihat data itu langsung dari website atau dengan memindai QR code yang terpasang di kandang.

> Dibuat supaya mudah dipakai siapa saja, termasuk pengelola yang baru pertama kali memakai aplikasi, dan nyaman dibuka dari HP.

---

## Daftar isi

- [Untuk siapa aplikasi ini?](#untuk-siapa-aplikasi-ini)
- [Fitur utama](#fitur-utama)
- [Cara kerja singkat](#cara-kerja-singkat)
- [Teknologi](#teknologi)
- [Menjalankan di komputer sendiri](#menjalankan-di-komputer-sendiri)
- [Penggunaan pertama kali](#penggunaan-pertama-kali)
- [Peran dan hak akses](#peran-dan-hak-akses)
- [Daftar alamat penting](#daftar-alamat-penting)
- [Perintah yang sering dipakai](#perintah-yang-sering-dipakai)
- [Memasang di server (production)](#memasang-di-server-production)
- [Struktur proyek](#struktur-proyek)
- [Pengujian](#pengujian)
- [Kontribusi](#kontribusi)

---

## Untuk siapa aplikasi ini?

| Pengguna | Yang bisa dilakukan |
|---|---|
| **Calon pembeli** | Melihat katalog sapi dan kambing, riwayat bobot dan kesehatan tiap ternak, harga, lalu menghubungi peternak lewat WhatsApp atau mengajukan booking. |
| **Pemilik peternakan** | Mengelola semua data: ternak, kesehatan, booking, penjualan, QR code, pengaturan website, pengguna, dan hak akses. |
| **Pekerja kandang** | Mencatat timbangan dan kegiatan kesehatan (vaksin, obat, perawatan) tanpa bisa mengubah harga, penjualan, atau pengaturan. |

## Fitur utama

### Website publik
- **Katalog per jenis ternak** (`/sapi` dan `/kambing`) dengan pencarian pintar, tombol **Saring** (ras, jenis kelamin, bobot, harga, umur), pilihan **Siap qurban**, dan **Urutkan**.
- **Pencarian yang paham bahasa sehari-hari.** Singkatan, bahasa gaul, dan salah ketik tetap dimengerti, misalnya `kmb pe jtn murah`, `sapi limo 20an jt`, `kambing di bawah 5 juta`, atau `djf1001`. Kalau hasilnya kosong, sistem menampilkan ternak yang mirip.
- **Halaman profil tiap ternak:** galeri foto, status (tersedia, sudah dipesan, terjual), harga, grafik perkembangan bobot, riwayat dan jadwal kesehatan, tombol WhatsApp, dan formulir ajukan booking.
- **QR code di kandang.** Pengunjung yang memindai QR langsung dibawa ke profil ternak tersebut.
- **Galeri ternak terjual** (`/terjual`) dan **halaman kontak** (`/kontak`) yang lengkap dengan peta, jam buka, cara berkunjung, dan cara membeli.
- **SEO lengkap:** meta Open Graph dan Twitter, data terstruktur JSON-LD, serta `sitemap.xml`, `robots.txt`, `llms.txt`, dan `llms-full.txt` yang otomatis mengikuti isi database. Tidak perlu diperbarui manual saat ada ternak baru.

### Dashboard pengelola (`/dashboard`)
- **Beranda "Hari ini":** ringkasan ternak, aksi cepat, dan tiga pekerjaan terpenting (vaksin terlambat, ternak belum ditimbang, booking hampir habis).
- **Data ternak:** tambah ternak lewat formulir bertahap, foto (otomatis dikompres ke WebP), arsip (mati, dipotong, lainnya), Sampah dan pulihkan, serta aksi massal.
- **Timbang dan kesehatan:** catat bobot, jadwalkan vaksin atau perawatan, tandai selesai, dan tandai beberapa jadwal sekaligus.
- **Booking dan penjualan:** booking dengan DP dan batas waktu, permintaan booking dari website, penjualan langsung, dan koreksi penjualan dengan riwayat.
- **QR code:** buat dan pasang dalam satu langkah, buat banyak QR kosong, cetak label A4, dan statistik berapa kali QR dipindai. Tag QR bisa dipakai ulang setelah ternak terjual.
- **Ras ternak, pengaturan website** (profil, kontak, logo, tampilan beranda, alamat web), **pengguna**, serta **peran dan hak akses**.
- **Ramah HP:** navigasi bawah khusus HP, tombol besar, konfirmasi sebelum aksi penting, dan bisa dipasang di layar HP seperti aplikasi (PWA).

## Cara kerja singkat

```
Peternak mencatat data di dashboard
        │
        ▼
Data tersimpan ──► Website publik & profil ternak ikut ter-update
        │                         ▲
        ▼                         │
Cetak QR & pasang di kandang ─────┘  (pengunjung memindai QR → profil ternak)
```

Status ternak berjalan seperti ini:

```
Tersedia ──booking──► Sudah dipesan ──jual──► Terjual
   ▲                      │
   └─────batal booking────┘
Tersedia / Sudah dipesan ──arsip──► Diarsipkan (mati, dipotong, lainnya)
```

QR tetap terpasang selama ternak dipesan, lalu dilepas otomatis saat ternak terjual atau diarsipkan.

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | Laravel 13, PHP 8.4, MySQL (pengujian memakai SQLite) |
| Autentikasi API | Laravel Sanctum (cookie, satu domain) |
| Frontend | Blade, Alpine.js, Tailwind CSS v4, Vite |
| Grafik | Chart.js (hanya dimuat di halaman yang membutuhkannya) |
| QR code | endroid/qr-code |
| Gambar | Intervention Image (WebP dan gambar untuk dibagikan ke media sosial) |
| Pengujian | PHPUnit dan tes JavaScript bawaan Node (`node --test`) |

Halaman web hanya menampilkan kerangka tampilan. Semua data dashboard diambil dan disimpan lewat API di `/api/v1`, sambil menampilkan *skeleton* selama data dimuat. Halaman publik tetap dirender dari server agar bisa dibaca mesin pencari dan pratinjau WhatsApp.

## Menjalankan di komputer sendiri

### Yang perlu disiapkan
- PHP 8.4 dengan ekstensi `gd`, `intl`, `pdo_mysql`, dan `pdo_sqlite`
- Composer 2
- Node.js 20.19+ atau 22.12+, dan npm
- MySQL 8 (atau MariaDB)

> Pengguna [Laravel Herd](https://herd.laravel.com) cukup menaruh folder proyek di folder Herd. Situs langsung bisa dibuka di `http://dedy-jaya-farm.test` (sesuai nama folder).

### Langkah instalasi

```bash
git clone https://github.com/PutryAzaila/dedy-jaya-farm.git
cd dedy-jaya-farm

composer install
cp .env.example .env
php artisan key:generate
```

Buka `.env`, lalu sesuaikan:

```dotenv
APP_URL=http://localhost:8000     # atau alamat Herd, mis. http://dedy-jaya-farm.test
DB_DATABASE=dedy_jaya_farm
DB_USERNAME=root
DB_PASSWORD=
```

Lanjutkan:

```bash
php artisan migrate --seed        # membuat tabel + daftar hak akses + data ras
php artisan storage:link          # agar foto & logo bisa tampil
npm install
npm run build                     # atau `npm run dev` selama mengembangkan
php artisan serve                 # tidak perlu jika memakai Herd
```

### Data contoh (opsional, hanya untuk lokal)

```bash
php artisan db:seed --class=DemoFarmSeeder
```

Perintah ini membuat sekitar 40 ternak lengkap dengan riwayat, booking, penjualan, dan QR, serta dua akun demo:

| Akun | Email | Kata sandi |
|---|---|---|
| Pemilik | `pemilik@dedyjayafarm.test` | `DedyJayaDemo!2026` |
| Pekerja | `pekerja@dedyjayafarm.test` | `DedyJayaDemo!2026` |

Seeder demo menolak berjalan di luar lingkungan `local`. Jangan pakai akun demo di situs sungguhan.

## Penggunaan pertama kali

1. Buka website. Selama belum ada akun pemilik, semua halaman diarahkan ke **wizard `/setup`**.
2. Isi wizard: profil peternakan, kontak dan WhatsApp, alamat, lalu akun pemilik.
3. Setelah selesai, `/setup` terkunci otomatis. Masuk lewat tautan **"Masuk Pengelola"** di bagian bawah website, atau buka `/dashboard/masuk`.
4. Ikuti kartu "Ayo siapkan peternakan Anda" di beranda dashboard: lengkapi WhatsApp, tambah ternak pertama, lalu cetak QR pertama.

Tidak bisa membuka browser di server? Pakai `php artisan farm:setup` sebagai pengganti wizard.

**Lupa kata sandi?** Pemilik bisa mengatur ulang kata sandi pengguna lain dari menu **Pengguna**. Kalau pemilik sendiri yang lupa, jalankan di server:

```bash
php artisan farm:reset-password email@pemilik.com
```

## Peran dan hak akses

Ada dua peran bawaan:

- **Pemilik:** semua hak akses.
- **Pekerja:** beranda, profil sendiri, melihat ternak, mencatat timbangan, dan mencatat kesehatan.

Pemilik bisa membuat peran baru dan memilih hak aksesnya satu per satu di menu **Peran & Akses**. Hak akses ditulis dengan format `area:fitur:aksi`, misalnya `dashboard:animals:create` atau `dashboard:sales:view`. Daftar lengkapnya ada di `app/Enums/PermissionKey.php`.

Untuk developer, pengecekan hak akses ada di **Policy** (fitur yang punya model, di `app/Policies`) dan **Gate** (fitur tanpa model), bukan di file route.
- Aksi yang punya FormRequest mengecek izin di `authorize()`, sehingga pengguna tanpa izin selalu mendapat 403 sebelum validasi.
- Aksi lain memanggil `Gate::authorize()` di baris pertama controller.

Halaman web dan API sama-sama dicek, dan ada tes otomatis yang gagal jika ada route dashboard atau API yang belum diuji hak aksesnya.

## Daftar alamat penting

| Alamat | Keterangan |
|---|---|
| `/` | Beranda publik |
| `/sapi`, `/kambing` | Katalog dengan pencarian dan filter |
| `/sapi/{slug}`, `/kambing/{slug}` | Profil ternak |
| `/terjual` | Galeri ternak terjual |
| `/kontak` | Halaman kontak |
| `/q/{kode}` | Alamat yang tertanam di QR (mis. `/q/Q001`) |
| `/sitemap.xml`, `/robots.txt`, `/llms.txt`, `/llms-full.txt` | File SEO otomatis |
| `/setup` | Wizard penyiapan (hanya sebelum ada pemilik) |
| `/dashboard/masuk` | Halaman masuk pengelola (`/login` dan `/admin` diarahkan ke sini) |
| `/dashboard` | Dashboard pengelola |
| `/api/v1/...` | API untuk dashboard dan halaman publik |

## Perintah yang sering dipakai

| Perintah | Fungsi |
|---|---|
| `composer run dev` | Menjalankan server, Vite, dan log sekaligus untuk pengembangan |
| `npm run dev` / `npm run build` | Menjalankan Vite (pengembangan) / membuat aset produksi |
| `php artisan test --compact` | Menjalankan semua tes PHP |
| `npm run test:js` | Menjalankan tes JavaScript |
| `vendor/bin/pint --dirty` | Merapikan format kode PHP yang berubah |
| `php artisan farm:setup` | Penyiapan awal lewat terminal |
| `php artisan farm:reset-password {email}` | Mengganti kata sandi sebuah akun |
| `php artisan model:prune` | Menghapus permanen catatan timbang dan kesehatan yang sudah 30 hari di Sampah (otomatis harian lewat scheduler) |

## Memasang di server (production)

Daftar periksa sebelum situs dibuka untuk umum:

1. **`.env` production**
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-anda.com   # wajib domain asli
   SESSION_SECURE_COOKIE=true        # jika memakai HTTPS
   ```
   - `APP_ENV=production` wajib. Di luar production, `robots.txt` sengaja memblokir semua mesin pencari.
   - `APP_URL` wajib sama dengan domain yang dipakai. Aplikasi hanya melayani domain itu, untuk mencegah serangan *Host header*.
2. **Install dan build:**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force --seed
   php artisan storage:link
   php artisan optimize
   ```
3. **Scheduler:** tambahkan cron `* * * * * php /path/ke/proyek/artisan schedule:run` untuk pembersihan data otomatis.
4. **Queue (opsional):** secara bawaan `QUEUE_CONNECTION=sync`, jadi pekerjaan seperti kompres foto langsung dijalankan tanpa proses tambahan. Jika upload foto terasa berat, ganti ke `QUEUE_CONNECTION=database` lalu jalankan `php artisan queue:work` (misalnya lewat Supervisor).
5. **Buka situs** dan selesaikan wizard `/setup`.

> **Penting soal QR:** alamat yang tercetak di QR memakai domain dari pengaturan **Alamat website** (menu Pengaturan). Kalau domain diganti, QR yang sudah tercetak tetap mengarah ke domain lama. Pertahankan domain lama dengan pengalihan ke domain baru, atau cetak ulang QR.

## Struktur proyek

```
app/
├── Console/Commands/      # farm:setup, farm:reset-password
├── Data/                  # objek data (DTO)
├── Enums/                 # Species, AnimalStatus, PermissionKey, dll.
├── Http/
│   ├── Controllers/Api/V1 # controller API (tipis)
│   ├── Controllers/Web    # controller halaman (hanya menampilkan tampilan)
│   ├── Requests/Api/V1    # validasi + otorisasi (FormRequest)
│   └── Resources/V1       # bentuk respons JSON
├── Jobs/                  # pemrosesan foto
├── Models/                # Animal (induk), Cow & Goat (turunan), dll.
├── Policies/              # aturan hak akses per model
├── Repositories/          # Contracts (interface) + Eloquent (implementasi)
└── Services/              # aturan bisnis (booking, penjualan, QR, SEO, pencarian, …)
config/farm.php            # pengaturan khusus peternakan
config/search.php          # kamus singkatan & bahasa gaul untuk pencarian
database/                  # migrasi (3NF, supertype animals + subtype cows/goats), factory, seeder
resources/
├── css/                   # Tailwind (token warna & komponen)
├── js/                    # Alpine, klien API, modul per halaman
└── views/                 # layouts, components, pages (public, dashboard, auth, setup), errors
routes/web.php             # halaman
routes/api.php             # API /api/v1
tests/                     # Unit, Feature, dan tes JS
```

Alur kode di backend: **Controller → FormRequest → Service → Repository → Model**, dengan respons JSON lewat **API Resource**.

## Pengujian

```bash
php artisan test --compact   # semua tes PHP (unit + feature)
npm run test:js              # tes JavaScript
```

Tes mencakup aturan bisnis (booking, penjualan, QR), hak akses setiap route untuk setiap peran, pencarian bahasa gaul, file SEO, halaman error, dan satu tes alur lengkap dari setup sampai penjualan (`tests/Feature/EndToEnd`). Tes memakai SQLite di memori, jadi tidak menyentuh database pengembangan.

## Kontribusi

1. Buat branch baru dari `main`.
2. Tulis tes terlebih dahulu untuk perilaku yang ingin ditambah atau diperbaiki.
3. Pastikan `php artisan test --compact` lolos dan jalankan `vendor/bin/pint --dirty`.
4. Gunakan format commit `jenis(konteks): pesan`, misalnya `feat(qr): add bulk print` atau `fix(sales): reject double correction`.
