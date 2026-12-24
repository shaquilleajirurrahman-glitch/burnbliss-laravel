# Burn & Bliss — Website E-Commerce Bakery & Cafe

Toko online **Burn & Bliss** untuk memesan Basque burnt cheesecake, pastry, dan minuman dengan sistem **pre-order**.
Pelanggan dapat memesan sebagai **tamu** atau **membuat akun** (riwayat pesanan, kupon, profil), membayar lewat
transfer/QRIS (unggah bukti) atau tunai, lalu melacak status pesanannya. Tim internal (Admin, Koordinator, Staf)
memverifikasi pembayaran, menjalankan alur produksi, mengatur kuota harian, mengelola katalog dan promosi, serta melihat
laporan penjualan.

> Tugas Besar Pemrograman Web — **Kelompok 4**, S1 Teknologi Informasi, Telkom University Jakarta, 2026.
> Dosen pengampu: Aries Saifudin, S.Kom., M.Kom.

| Nama | NIM | Peran |
|---|---|---|
| Shaquille Ajirur Rahman | 103062400117 | Project Manager / Lead |
| Daniswara Rafi Pandora | 103062400031 | Backend Developer |
| Aurellia Fira Artanti | 103062430009 | Web Designer / Frontend |
| Vallencia Febriana | 103062400108 | QA Tester / UX |

---

## Daftar Isi

1. [Pemenuhan Ketentuan Tugas](#pemenuhan-ketentuan-tugas)
2. [Prasyarat Sistem](#prasyarat-sistem)
3. [Cara Instalasi](#cara-instalasi)
4. [Akun Demo](#akun-demo)
5. [Fitur Utama](#fitur-utama)
6. [Arsitektur & Teknologi](#arsitektur--teknologi)
7. [Struktur Folder](#struktur-folder)
8. [Pengujian](#pengujian)
9. [Dokumentasi](#dokumentasi)
10. [Catatan & Batasan](#catatan--batasan)

---

## Pemenuhan Ketentuan Tugas

| # | Ketentuan | Implementasi di proyek ini |
|---|---|---|
| 1 | **Topik bebas** | E-commerce **Burn & Bliss**: katalog, paket bundling, keranjang, checkout pre-order, pembayaran, kupon, lacak pesanan, dan panel internal. |
| 2 | **Database + CRUD** | Database relasional (SQLite bawaan, MySQL opsional) dengan 15 tabel aplikasi: `categories`, `products`, `product_variants`, `daily_quotas`, `packages`, `package_variants`, `coupons`, `banners`, `customers`, `users`, `orders`, `order_items`, `payments`, `order_status_logs`, ditambah tabel token reset kata sandi (migration di `database/migrations`). CRUD lengkap lewat antarmuka:<br>• **Produk & Varian** (termasuk stok dan kuota harian varian) → `/internal/produk`<br>• **Kategori**, **Banner** → `/internal/kategori`, `/internal/banner`<br>• **Paket bundling** → `/internal/paket`<br>• **Kupon** → `/internal/kupon`<br>• **Kuota harian** → `/internal/kuota`<br>• **Pengguna internal** → `/internal/pengguna`<br>• **Akun pelanggan** (daftar, profil) → `/daftar`, `/akun/profil`<br>• **Pesanan & Pembayaran** — dibuat saat checkout, diverifikasi dan diubah statusnya di `/internal/pesanan`<br>• **Keranjang** (session) — tambah, ubah jumlah, hapus item → `/cart` |
| 3 | **Minimal 3 level pengguna** | Admin, Koordinator, dan Staf untuk panel internal, ditambah **Pelanggan** (akun atau tamu). Hak akses ditegakkan oleh `RoleMiddleware` dan *Policy* (`OrderPolicy`, `ProductPolicy`, `DailyQuotaPolicy`, `UserPolicy`, dan lainnya):<br>• **Admin**: mengelola akun pengguna internal dan melihat dashboard admin.<br>• **Koordinator**: verifikasi pembayaran, pesanan, katalog, kuota, kupon, banner, dan laporan.<br>• **Staf**: antrean produksi, ubah status produksi, dan tandai lunas pesanan tunai. |
| 4 | **Materi Pemrograman Web** | • **HTML** — template Blade di `resources/views`.<br>• **CSS** — `public/css` (`design.css` untuk toko; `burnbliss.css` dan `panel.css` untuk panel internal).<br>• **Bootstrap 5** — tampilan panel internal (grid, card, table, form, modal, toast).<br>• **JavaScript / jQuery** — `public/js/*.js` (keranjang, checkout, menu, lacak, panel pesanan, laporan, produk, kuota, pengguna).<br>• **AJAX / JSON** — keranjang, ketersediaan kuota per tanggal, filter dan cari pesanan, verifikasi bayar, ubah status, filter laporan, lacak pesanan.<br>• **PHP 8.3+** dan **Laravel 13** — MVC, Eloquent, migration & seeder, Form Request, Policy, middleware, rate limiting, notifikasi email.<br>• **SQLite / MySQL** — penyimpanan data. |

---

## Prasyarat Sistem

Proyek ini dibuat agar mudah dijalankan tanpa Docker dan tanpa konfigurasi database tambahan.

- **PHP 8.3 atau lebih baru** dengan ekstensi umum Laravel (`mbstring`, `openssl`, `pdo_sqlite`, `sqlite3`, `fileinfo`, `curl`, `zip`, `gd`).
- **Composer** 2.x.
- Koneksi internet saat pertama kali (mengunduh dependensi Composer; Bootstrap, jQuery, dan font dimuat dari CDN).
- Tidak perlu Node.js/npm: aset frontend berupa file statis di `public/`.

Pengguna Windows dapat memakai **XAMPP** (PHP 8.3+), **Laragon**, atau PHP standalone. Pastikan `extension=pdo_sqlite` dan
`extension=sqlite3` aktif di `php.ini`.

---

## Cara Instalasi

```bash
# 1. Ekstrak ZIP proyek, lalu masuk ke foldernya
cd burnbliss-laravel

# 2. Pasang dependensi, buat .env, buat application key,
#    buat database SQLite, jalankan migration dan seeder
composer setup

# 3. Jalankan server pengembangan
php artisan serve
```

Buka **http://localhost:8000** (katalog pelanggan) dan **http://localhost:8000/login** (panel internal).

`composer setup` menjalankan: `composer install`, menyalin `.env.example` ke `.env`, `key:generate`, membuat file
`database/database.sqlite`, lalu `migrate:fresh --seed`. Foto produk contoh sudah ada di `public/storage/products`,
sehingga **tidak perlu** `storage:link`.

> **Tips**
> - Reset database ke kondisi awal: `php artisan migrate:fresh --seed`.
> - Email (mis. tautan reset kata sandi) tidak benar-benar terkirim: `MAIL_MAILER=log`, jadi isi email ditulis ke
>   `storage/logs/laravel.log`. Salin tautan dari log tersebut untuk mencoba fitur lupa kata sandi.
> - Jika port 8000 terpakai: `php artisan serve --port=8080`.

### Alternatif: Laravel Sail (Docker + MySQL)

Opsional. Ubah `.env` menjadi `DB_CONNECTION=mysql`, `DB_HOST=mysql`, `DB_PORT=3306`, `DB_DATABASE=laravel`,
`DB_USERNAME=sail`, `DB_PASSWORD=password`, lalu jalankan `./vendor/bin/sail up -d` dan
`./vendor/bin/sail artisan migrate --seed`. Aplikasi tersedia di http://localhost dan Mailpit di http://localhost:8025
(set `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`).

### Deploy online

Panduan menaruh aplikasi secara online (Render, gratis, memakai Docker) ada di [`DEPLOY.md`](DEPLOY.md).
Netlify tidak dapat dipakai karena tidak menjalankan PHP.

### Konfigurasi toko (opsional)

Nilai berikut ada di `.env` (lihat `config/burnbliss.php`):

| Variabel | Default | Keterangan |
|---|---|---|
| `BB_BANK_NAMA`, `BB_BANK_NOREK`, `BB_BANK_ATAS_NAMA` | `BCA`, `0000000000`, `Burn & Bliss Bakery` | Rekening tujuan transfer (nomor rekening masih **contoh**). |
| `BB_KUOTA_DEFAULT` | `30` | Nilai awal kuota produksi harian (pcs) untuk varian baru. Setelah itu kuota diatur per varian di form produk dan per tanggal di halaman Kuota. |
| `BB_BATAS_BUKTI_JAM` | `24` | Batas waktu unggah bukti pembayaran sebelum pesanan dibatalkan otomatis. |
| `BB_BATAL_OTOMATIS_SAAT_REQUEST` | `true` | Pembatalan otomatis dijalankan oleh middleware (maksimal sekali per menit), tanpa cron. |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu tanggal pre-order dan laporan. |

---

## Akun Demo

Panel internal: **http://localhost:8000/login** (tidak ada registrasi publik untuk tim internal).

| Peran | Email | Kata sandi | Halaman awal setelah login |
|---|---|---|---|
| Admin | `admin@burnbliss.com` | `password` | `/admin/dashboard` |
| Koordinator | `koordinator@burnbliss.com` | `password` | `/internal/dashboard` |
| Staf | `staf@burnbliss.com` | `password` | `/staf/dashboard` |

Akun **pelanggan** contoh: `siti@email.com` / `Siti12345` (halaman masuk: `/masuk`). Pelanggan baru dapat mendaftar di `/daftar`,
atau memesan sebagai tamu tanpa akun.

Kupon contoh: `MANIS10` (diskon 10%, min. belanja Rp50.000), `HEMAT15K` (potongan Rp15.000, min. belanja Rp100.000).
Kupon hanya dapat dipakai pelanggan yang sudah masuk.

> Kata sandi demo hanya untuk lingkungan lokal. Ganti lewat menu **Kelola → Pengguna** sebelum dipakai sungguhan.

---

## Fitur Utama

### Pelanggan (tamu atau akun)
- **Beranda** dengan banner, **Menu** per kategori dengan pencarian, detail produk dan varian, **Promo & Paket bundling**,
  serta halaman info toko (lokasi, tentang kami, FAQ).
- **Keranjang** berbasis session dengan AJAX (tambah, ubah jumlah, hapus) dan pilihan **tanggal ambil/kirim**
  (H+1 sampai H+14, Minggu tutup). Ketersediaan stok dan **kuota harian per varian** ditampilkan per tanggal; paket yang
  salah satu variannya habis berlabel **Habis hari ini**.
- **Kupon** (wajib masuk): validasi kode, masa berlaku, minimal belanja, batas pemakaian, dan satu kali pakai per pelanggan.
- **Checkout pre-order**: nama, nomor HP, ambil sendiri atau diantar (alamat), metode bayar **Transfer / QRIS / Tunai**
  (tunai hanya untuk ambil sendiri). Stok dan kuota dicek dan dikurangi secara atomik dalam transaksi database.
- **Pembayaran**: instruksi rekening atau QRIS, **unggah bukti** (JPG/PNG maksimal 2 MB). Bila bukti ditolak, alasan penolakan
  tampil di halaman pembayaran dan pelanggan dapat mengunggah ulang. Pesanan Transfer/QRIS yang tidak dibayar dalam
  **24 jam dibatalkan otomatis** dan stok serta kuota dikembalikan. Pesanan tunai langsung dikonfirmasi.
- **Lacak pesanan** dengan kode pesanan + nomor HP (`/lacak`), menampilkan linimasa status.
- **Akun pelanggan**: daftar, masuk, lupa/reset kata sandi, riwayat pesanan, kupon saya, dan profil.

### Staf
- **Antrean produksi** (Dikonfirmasi → Diproses → Siap → Selesai) dengan chip tanggal, pencarian, dan tombol ubah status — `/internal/pesanan`.
- **Tandai lunas** pembayaran tunai saat pesanan Siap atau Selesai.
- Tidak dapat melihat data keuangan maupun bukti transfer.

### Koordinator — semua akses Staf, ditambah:
- **Semua pesanan** dengan filter status, rentang tanggal, dan pencarian; detail pesanan; **batalkan pesanan** yang belum dibayar.
- **Verifikasi pembayaran**: lihat bukti, **Terima** atau **Tolak** (dengan alasan wajib).
- **Dashboard** dan **laporan penjualan** per periode dan varian + **ekspor CSV** — `/internal/dashboard`, `/internal/laporan`.
- **Kelola katalog dan promosi**: produk & varian (stok, kuota harian, foto), kuota per tanggal, paket bundling, kupon,
  kategori, dan banner.

### Admin
- **Dashboard admin** dan **CRUD pengguna internal** beserta peran (tidak bisa mengubah peran atau menghapus akun sendiri) — `/internal/pengguna`.
- Admin tidak memiliki akses ke data pesanan dan keuangan.

### Alur status pesanan

```
Transfer/QRIS : Menunggu Pembayaran → Menunggu Verifikasi → Dikonfirmasi → Diproses → Siap Diambil/Dikirim → Selesai
                 │  └─(24 jam tanpa bukti / dibatalkan Koordinator)→ Dibatalkan
                 └─(bukti ditolak)→ kembali ke Menunggu Pembayaran
Tunai         : Dikonfirmasi → Diproses → Siap Diambil/Dikirim → Selesai   (dibayar saat serah terima)
```

Status tidak bisa loncat atau mundur (aturan di `App\Enums\OrderStatus::nextAllowed()`). Kode pesanan berbentuk `BNB-2026-XXXXXX` (acak).

---

## Arsitektur & Teknologi

Proyek mengikuti pola **MVC** Laravel:

| Lapisan | Lokasi | Isi |
|---|---|---|
| **Model** | `app/Models` | Eloquent: `Category`, `Product`, `ProductVariant`, `DailyQuota`, `Package`, `Coupon`, `Banner`, `Customer`, `User`, `Order`, `OrderItem`, `Payment`, `OrderStatusLog` beserta relasi, *cast* enum, dan *soft delete*. |
| **View** | `resources/views` | Blade (`layouts/` untuk toko dan panel internal). |
| **Controller** | `app/Http/Controllers` (`Admin/`, `Customer/`) | Menerima request dan mengembalikan view/JSON; logika bisnis didelegasikan ke service. |
| Validasi | `app/Http/Requests`, `app/Rules`, `app/Support/Aturan.php` | *Form Request* dengan pesan Indonesia (`lang/id`), aturan regex per input, dan `TanpaInjeksi` untuk menolak pola injeksi SQL/skrip. |
| Otorisasi | `app/Policies`, `app/Http/Middleware` | *Policy* per entitas, `RoleMiddleware`, `EnsureOrderAccess`, `BatalkanPesananKedaluwarsa`. |
| Logika bisnis | `app/Services` | `CartService`, `CheckoutService`, `CouponService`, `OrderWorkflow`, `PackageAvailability`, `OrderAccess`, `OrderTimeline`, `SalesReport`, `ProductManager`, `PackageManager`, `BannerManager`. |
| Enum | `app/Enums` | `UserRole`, `OrderStatus`, `PaymentStatus`, `PaymentMethod`, `ShippingMethod`, `CouponType`. |
| Frontend | `public/css`, `public/js` | CSS kustom + jQuery per halaman (AJAX/JSON). |

| Teknologi | Keterangan |
|---|---|
| Laravel 13 | PHP 8.3 atau lebih baru |
| SQLite | Bawaan (`database/database.sqlite`); MySQL 8.4 lewat Sail bersifat opsional |
| Bootstrap, Bootstrap Icons, jQuery | Dimuat dari CDN |
| PHPUnit | `php artisan test` |

### Keamanan yang diterapkan
- Kata sandi di-*hash* dengan **bcrypt**; CSRF di semua form; validasi server di setiap input, termasuk filter regex dan penolakan pola injeksi SQL.
- *Rate limit*: login 5/menit (per email + IP), checkout 5/menit, lacak pesanan 10/menit, keranjang dan menu 60/menit.
- Bukti transfer disimpan di **disk privat** (`storage/app/private`) dan hanya bisa dibuka Koordinator.
- Halaman pesanan tamu hanya bisa dibuka oleh session pemesan atau setelah verifikasi nomor HP; data publik disamarkan.
- Transaksi database dan *row lock* pada checkout, verifikasi, dan perubahan status (aman dari klik bersamaan).
- Ekspor CSV dilindungi dari *formula injection*.
- **Cloudflare Turnstile** (CAPTCHA) aktif di form **login**, **checkout**, dan **lacak pesanan**; token diverifikasi server ke Cloudflare. `.env.example` memakai kunci uji resmi Cloudflare (selalu lolos), jadi tidak perlu akun Cloudflare. Ganti `TURNSTILE_SITE_KEY` dan `TURNSTILE_SECRET_KEY` dengan kunci sendiri bila dipakai sungguhan.

---

## Struktur Folder

```
burnbliss-laravel/
├── app/
│   ├── Enums/           # UserRole, OrderStatus, PaymentStatus, PaymentMethod, ShippingMethod, CouponType
│   ├── Http/            # Controllers (Admin/, Customer/), Middleware, Requests
│   ├── Models/          # Model Eloquent
│   ├── Notifications/   # Email reset kata sandi
│   ├── Policies/        # Otorisasi per entitas
│   ├── Rules/, Support/ # Aturan validasi dan helper (Rupiah, NomorHp, PreOrder, Csv, Pencarian)
│   └── Services/        # Logika bisnis
├── bootstrap/           # app.php (registrasi middleware dan alias)
├── config/              # Termasuk burnbliss.php (pengaturan toko)
├── database/
│   ├── migrations/
│   └── seeders/         # Akun demo, kategori, produk, paket, kupon, banner, pelanggan contoh
├── deploy/, Dockerfile, render.yaml, DEPLOY.md   # Berkas deploy online (opsional)
├── docs/                # Buku panduan (PDF dan Word) dan diagram (.drawio)
├── lang/                # Terjemahan Indonesia (validasi dan pesan sistem)
├── public/
│   ├── css/, js/        # Aset frontend
│   ├── images/          # QRIS
│   └── storage/         # Foto produk
├── resources/views/     # Blade: home, catalog, cart, checkout, customer, track, pages, admin, auth, layouts
├── routes/web.php       # Semua route web
├── storage/
├── tests/               # Feature dan Unit
├── .env.example         # Konfigurasi siap pakai (SQLite)
└── README.md
```

---

## Pengujian

```bash
php artisan test
```

**362 test lulus** (2202 assertion). Cakupan meliputi verifikasi Turnstile (dengan Cloudflare di-*mock*), autentikasi dan hak akses per peran, keranjang, checkout (stok, kuota, kupon, paket),
unggah dan verifikasi bukti, alur status, pembatalan otomatis, akun pelanggan, laporan dan ekspor CSV, serta CRUD
produk, kuota, kategori, banner, paket, kupon, dan pengguna. Test memakai database SQLite di memori.

---

## Dokumentasi

Folder `docs/` berisi:

- `Buku-Panduan-Burn-and-Bliss.pdf` / `.docx` — kebutuhan, spesifikasi, use case, rancangan basis data, flowchart,
  cara penggunaan, dan potongan source code.
- `diagram/` — file draw.io: `burnbliss-use-case.drawio`, `burnbliss-erd.drawio`, `burnbliss-flowchart.drawio`,
  `burnbliss-class-diagram.drawio`.

---

## Catatan & Batasan

- **Rekening tujuan** (`BB_BANK_NOREK`) masih contoh; isi dengan rekening asli sebelum digunakan sungguhan.
- Belum ada notifikasi email/WhatsApp otomatis untuk status pesanan. Satu-satunya email yang dikirim adalah reset kata sandi,
  dan pada konfigurasi bawaan isinya hanya ditulis ke log.
- Pembatalan otomatis pesanan kedaluwarsa dijalankan saat ada request ke aplikasi (maksimal sekali per menit), bukan lewat
  penjadwal/cron. Perintah manualnya: `php artisan pesanan:batalkan-kedaluwarsa`.
- Halaman yang memakai AJAX (keranjang, panel pesanan, laporan, lacak) membutuhkan JavaScript aktif dan koneksi internet (CDN).
- Form login, checkout, dan lacak pesanan memuat widget Turnstile dari Cloudflare, sehingga butuh internet. Tanpa internet, form tidak dapat dikirim.
- `APP_DEBUG` bernilai `false` pada `.env.example`. Ubah menjadi `true` hanya saat pengembangan.
