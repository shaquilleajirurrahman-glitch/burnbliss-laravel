# Panduan Deploy Online (Render)

Aplikasi ini adalah Laravel (PHP), jadi **tidak bisa dijalankan di Netlify**. Netlify hanya melayani situs statis dan fungsi
JavaScript/Go. Panduan ini memakai **Render** (gratis, tanpa kartu kredit) dengan Docker. File yang sudah disiapkan:

| File | Fungsi |
|---|---|
| `Dockerfile` | Membangun image PHP 8.4 + dependensi Composer. |
| `deploy/start.sh` | Menyiapkan database SQLite, mengisi data awal, lalu menjalankan server di `$PORT`. |
| `render.yaml` | Blueprint Render (layanan web, paket gratis, health check `/up`). |
| `.dockerignore` | Mengecualikan file yang tidak perlu masuk image. |

## Langkah

1. **Unggah proyek ke GitHub** (repository milik sendiri). Jangan unggah file `.env`.
2. **Buat application key.** Di komputer yang sudah menjalankan `composer setup`:
   ```bash
   php artisan key:generate --show
   ```
   Salin hasilnya (diawali `base64:`).
3. Buka https://dashboard.render.com, daftar dengan akun GitHub.
4. Klik **New +** → **Blueprint**, pilih repository proyek ini, lalu **Apply**.
5. Saat diminta, isi variabel **`APP_KEY`** dengan hasil langkah 2.
6. Tunggu build selesai (±5 menit pertama kali). Alamat aplikasi: `https://burnbliss-xxxx.onrender.com`.
7. Buka `/login` untuk panel internal. Akun demo sama dengan di README.

Tanpa Blueprint: **New +** → **Web Service** → pilih repository → **Runtime: Docker** → **Instance Type: Free** →
tambahkan environment variable `APP_KEY` → **Create Web Service**.

## Yang perlu diketahui

- **Data tidak permanen.** Disk paket gratis hilang saat layanan restart, deploy ulang, atau tidur. Setiap container menyala,
  database dibuat ulang dari seeder: pesanan, akun pelanggan baru, dan foto yang diunggah hilang. Cukup untuk demo.
  Untuk data permanen, pakai paket berbayar dengan *persistent disk* atau database terpisah (MySQL/PostgreSQL).
- **Layanan tidur** setelah 15 menit tanpa kunjungan. Akses berikutnya butuh sekitar satu menit untuk menyala.
- **Turnstile** memakai kunci uji Cloudflare (selalu lolos) yang sudah diset di `Dockerfile`. Untuk kunci sendiri, isi
  `TURNSTILE_SITE_KEY` dan `TURNSTILE_SECRET_KEY` di tab **Environment**; daftarkan domain Render di dashboard Cloudflare.
- **Email reset kata sandi** hanya ditulis ke log (tab **Logs** di Render), karena `MAIL_MAILER=log`.
- Variabel lain yang bisa diubah di tab **Environment**: `BB_BANK_NAMA`, `BB_BANK_NOREK`, `BB_BANK_ATAS_NAMA`, `APP_URL`
  (otomatis memakai alamat Render bila kosong).

## Mencoba image secara lokal

```bash
docker build -t burnbliss .
docker run --rm -e FORCE_HTTPS=false -p 8080:10000 burnbliss
```

Buka http://localhost:8080.
