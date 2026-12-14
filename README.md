# Sistem Informasi Data Perumahan

Aplikasi web untuk pendataan perumahan dan sarana-prasarana (PSU), visualisasi lokasi berbasis GIS, serta pengelolaan laporan warga. Aplikasi dibangun dengan Laravel 12, Blade, Tailwind CSS 4, Leaflet, dan OpenStreetMap.

Panduan lengkap deploy dan serah-terima hosting tersedia di [`HOSTING.md`](HOSTING.md).

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Persyaratan](#persyaratan)
- [Instalasi](#instalasi)
- [Konfigurasi](#konfigurasi)
- [Akun dan Hak Akses](#akun-dan-hak-akses)
- [Modul Aplikasi](#modul-aplikasi)
- [Keamanan akun](#keamanan-akun)
- [Endpoint Utama](#endpoint-utama)
- [Struktur Data](#struktur-data)
- [Struktur Direktori](#struktur-direktori)
- [Pengujian](#pengujian)
- [Operasional dan Deployment](#operasional-dan-deployment)
- [Catatan Teknis](#catatan-teknis)
- [Panduan hosting](HOSTING.md) — deploy dan serah-terima hosting

## Fitur

### Portal publik

- Beranda dengan statistik, pencarian, perumahan terbaru, dan ringkasan wilayah.
- Daftar dan detail perumahan dengan filter kata kunci, kecamatan, status, dan tahun selesai.
- Peta sebaran perumahan menggunakan Leaflet dan OpenStreetMap.
- Endpoint GeoJSON untuk integrasi WebGIS atau QGIS.
- Form laporan warga tanpa login untuk kerusakan PSU, pengaduan, dan bangunan liar.

### Area admin

- Dashboard statistik perumahan, unit, luas lahan, RTH, PSU, dan laporan.
- CRUD data perumahan, termasuk koordinat, PSU, dan tipe unit.
- Peta admin dengan pemilih titik koordinat dan geolokasi browser.
- Pengelolaan master kecamatan dan kelurahan.
- Pengelolaan laporan: filter, detail, perubahan status, foto hasil perbaikan, dan cetak.
- Cetak laporan detail dan rekap dengan pilihan cetak/simpan PDF atau unduh Word.
- Manajemen pengguna (khusus administrator): melihat daftar admin/petugas, tambah, ubah, nonaktifkan, dan hapus akun.
- Cache statistik dan cache data peta dibersihkan otomatis setelah perubahan data terkait.

### Keamanan akun

- Password baru minimal 12 karakter dan wajib memuat huruf besar, huruf kecil, serta angka.
- Pesan validasi password tersedia dalam Bahasa Indonesia dengan fallback ke Bahasa Inggris.
- Permintaan lupa password tidak membocorkan apakah alamat email terdaftar.
- Sesi pengguna dicabut saat password diganti atau akun dinonaktifkan; sesi admin saat mengganti password sendiri tetap dipertahankan.
- Header keamanan global diterapkan pada halaman normal, error, dan 404.
- Halaman cek status publik tidak menampilkan foto bukti maupun foto hasil perbaikan.

### Pemeliharaan dan Keamanan Tambahan

- Aksi admin berbahaya meminta konfirmasi password dan konfirmasi berlaku terbatas.
- Area admin dan halaman autentikasi memakai `Cache-Control: no-store` agar tidak tampil dari cache setelah logout.
- Halaman publik memiliki batas laju untuk mengurangi penyalahgunaan pencarian dan GeoJSON.
- Periksa file foto yatim terlebih dahulu dengan `php artisan storage:bersihkan-yatim`.
- Jika hasil simulasi sudah sesuai, jalankan `php artisan storage:bersihkan-yatim --hapus`.
- Berkas tak dikenal di luar folder foto hanya dilaporkan dan tidak pernah dihapus.

## Teknologi

| Komponen | Teknologi |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Tampilan | Blade, Tailwind CSS 4, Vite |
| Database | MySQL (default) |
| Peta | Leaflet 1.9.4, OpenStreetMap |
| Grafik | Chart.js 4 melalui CDN |
| Autentikasi | Laravel session authentication |
| Upload | Laravel Filesystem disk `public` |
| Pengujian | PHPUnit melalui Laravel Test Runner |

## Persyaratan

- PHP `8.2` atau lebih baru dengan ekstensi Laravel yang diperlukan.
- Composer.
- Node.js dan npm.
- MySQL/MariaDB.
- Ekstensi GD PHP untuk pemrosesan foto laporan.
- Ekstensi `exif`, `curl`, dan `bcmath`.
- Nilai PHP yang disarankan: `upload_max_filesize=10M`, `post_max_size=12M`, dan `memory_limit=256M`.
- Akses internet pada browser untuk tile OpenStreetMap dan library CDN.
- Untuk produksi, HTTPS dan cron diperlukan.

## Instalasi

1. Clone atau salin project, lalu masuk ke direktori project.

2. Install dependency backend dan frontend:

   ```bash
   composer install
   npm install
   ```

3. Buat file environment dan application key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Pada Windows, file `.env.example` dapat disalin manual menjadi `.env`.

4. Buat database, kemudian sesuaikan nilai `DB_*` pada `.env`.

5. Jalankan migration dan data contoh:

   ```bash
   php artisan migrate --seed
   ```

6. Hubungkan storage publik agar foto dapat diakses browser:

   ```bash
   php artisan storage:link
   ```

7. Build asset frontend dan jalankan server:

   ```bash
   npm run build
   php artisan serve
   ```

   Buka `http://localhost:8000` untuk portal publik dan `http://localhost:8000/admin` untuk area admin.

### Mode development

Untuk menjalankan server Laravel, log viewer, dan Vite secara bersamaan:

```bash
npm run dev
# atau script Composer:
composer run dev
```

### Foto tidak muncul?

Pastikan tautan storage sudah dibuat:

```bash
php artisan storage:link
```

Di Windows, jika symlink tidak dapat dibuat, gunakan junction dari folder project:

```text
mklink /J "public\storage" "storage\app\public"
```

Nilai `STORAGE_URL` bergantung pada cara menjalankan aplikasi:

- XAMPP subfolder: `/perumahan-backend/public/storage`
- `php artisan serve` atau virtual host: `/storage`
- Untuk akses HP/ngrok/HTTPS, gunakan URL relatif tersebut agar host dan protokol mengikuti halaman.

Jika unggahan gagal, sesuaikan `php.ini`, lalu restart Apache:

```ini
upload_max_filesize=10M
post_max_size=12M
```

## Konfigurasi

Konfigurasi penting pada `.env`:

```dotenv
APP_NAME="Sistem Data Perumahan"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sistem_perumahan
DB_USERNAME=root
DB_PASSWORD=

PETA_WILAYAH="Kota Cirebon"
PETA_LATITUDE=-6.7320
PETA_LONGITUDE=108.5523
PETA_ZOOM=13

# Opsional: mengaktifkan verifikasi Cloudflare Turnstile pada form laporan
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
```

Pengaturan peta lengkap tersedia pada `config/peta.php`, termasuk zoom detail, batas koordinat, URL tile, dan atribusi peta. Setelah mengubah konfigurasi pada environment production, jalankan:

```bash
php artisan config:clear
php artisan config:cache
```

Mail default menggunakan driver `log`. Untuk mengaktifkan reset password melalui email, isi konfigurasi mail pada `.env`.

## Akun dan Hak Akses

Seeder membuat akun berikut:

| Username (lokal) | Email reset password | Password awal | Role | Hak akses |
| --- | --- | --- | --- | --- |
| `admin` | `admin@perumahan.test` | `password` | `admin` | Semua modul, termasuk seluruh penghapusan dan pengguna |
| `petugas` | `petugas@perumahan.test` | `password` | `petugas` | Melihat, menambah, mengubah data, dan mengunggah foto perbaikan; tidak dapat menghapus, kecuali foto perbaikan yang diunggah sendiri |

Semua akun admin harus aktif (`is_active = true`). Middleware `active` menolak akun nonaktif, sedangkan middleware `role:admin` membatasi menu manajemen pengguna. Segera ganti password bawaan setelah instalasi.

> **Peringatan produksi:** akun yang dibuat oleh seeder (`*@perumahan.test` dengan password `password`) hanya untuk pengembangan **lokal** dan dilarang digunakan di produksi. Pembuatan admin produksi dijelaskan pada [`HOSTING.md`](HOSTING.md), bagian **7. Akun Admin**.

### Catatan keamanan deployment

- Buat admin produksi dengan `php artisan admin:buat <username> <email>`; password diminta secara tersembunyi. Username dipakai untuk login, sedangkan email dipakai untuk reset password.
- Pada produksi, `APP_URL` wajib menggunakan origin HTTPS asli.
- `TRUSTED_HOSTS` berisi host tambahan yang diizinkan, dipisahkan dengan koma.
- Host pada `APP_URL` selalu diizinkan; `TRUSTED_HOSTS` kosong berarti hanya host tersebut.
- `X-Forwarded-Host` dan `X-Forwarded-Prefix` tidak dipercaya aplikasi.
- Nilai `*` pada `TRUSTED_PROXIES` diabaikan pada produksi.
- Seeder akun dan data contoh hanya berjalan pada lingkungan non-produksi.

## Modul Aplikasi

### Data perumahan

Data utama perumahan meliputi identitas, pengembang, alamat, RT/RW, kelurahan, koordinat, luas lahan, jumlah unit, status subsidi/komersil/campuran, tahun pembangunan/selesai, RTH, KDB/KDH, lahan pemakaman, PSU, dan tipe unit.

Penghapusan perumahan bersifat **permanen**. Detail PSU dan tipe unit ikut terhapus melalui foreign key cascade. Satuan luas yang digunakan adalah meter persegi (`m²`).

### Laporan warga

Form `/lapor` dapat digunakan tanpa login untuk tiga jenis laporan:

| Jenis | Kode tiket | Keterangan |
| --- | --- | --- |
| Kerusakan sarana-prasarana | `LPR-YYYYMMDD-XXXX` | Dapat dikaitkan dengan perumahan dan PSU |
| Pengaduan | `PGN-YYYYMMDD-XXXX` | Pengaduan umum terkait lokasi |
| Bangunan liar | `BLR-YYYYMMDD-XXXX` | Dapat dilaporkan di luar area perumahan |

Laporan baru berstatus `baru`, kemudian dapat diproses menjadi `diproses`, `selesai`, atau `ditolak` oleh petugas/admin. Upload laporan dibatasi maksimal tiga foto; foto diproses ulang untuk menghapus metadata EXIF sebelum disimpan. Foto hasil perbaikan disimpan terpisah dari foto bukti warga.

### Penghapusan Otomatis Laporan & Cek Status

Warga dapat memeriksa laporan tanpa login melalui **Cek Status Laporan** menggunakan kode tiket. Laporan berstatus selesai dihapus permanen bersama seluruh fotonya sesuai nilai `LAPORAN_HAPUS_OTOMATIS_HARI`, kecuali petugas mencentang **Simpan permanen (jangan hapus otomatis)**. Pencarian publik berhenti tepat saat jatuh tempo meskipun scheduler belum berjalan.

Gunakan konfigurasi berikut:

```dotenv
LAPORAN_HAPUS_OTOMATIS=true
LAPORAN_HAPUS_OTOMATIS_HARI=3
LAPORAN_HAPUS_OTOMATIS_SEJAK=2026-10-21
```

`LAPORAN_HAPUS_OTOMATIS_HARI` bawaan **3 hari** (nilai tidak valid juga jatuh ke 3). `LAPORAN_HAPUS_OTOMATIS_SEJAK` adalah tanggal deploy (`YYYY-MM-DD`); di server **wajib diisi** agar laporan lama tidak ikut terhapus. Bila `LAPORAN_HAPUS_OTOMATIS_SEJAK` kosong, penghapusan otomatis **dibatalkan** (fail-closed): perintah mengembalikan status gagal, mencatat `Log::error`, dan tidak menghapus laporan apa pun. Mode `--dry-run` tetap menampilkan peringatan beserta daftar kandidat tanpa mengubah data. Periksa dahulu dengan `php artisan laporan:hapus-kedaluwarsa --dry-run`. Pada Windows, Task Scheduler setiap 1 menit harus menjalankan `C:\xampp\php\php.exe artisan schedule:run` dengan **Start in** folder project. Untuk pengembangan dapat memakai `php artisan schedule:work`. Jalankan `--dry-run` dan cadangkan database serta `storage/app/public` sebelum mengaktifkan pertama kali.

### Cetak dan ekspor laporan

Pada halaman cetak laporan, admin dapat memilih:

- **Cetak / Simpan PDF** untuk membuka dialog cetak browser dan memilih printer atau *Save as PDF*.
- **Unduh Word** untuk mengunduh file `.doc` yang dapat dibuka di Microsoft Word.

File Word memakai template khusus berbasis tabel agar kompatibel dengan Word. Foto laporan disematkan langsung ke file sehingga tidak bergantung pada URL `/storage/` saat dokumen dibuka.

### Peta dan GeoJSON

Hanya perumahan dengan koordinat valid yang ditampilkan sebagai titik pada peta. GeoJSON memakai format `FeatureCollection`, dengan koordinat GeoJSON `[longitude, latitude]`.

### Manajemen pengguna

Halaman `/admin/pengguna` hanya dapat diakses administrator. Admin dapat melihat daftar akun beserta role dan statusnya, menambah akun baru, mengubah data atau password, menonaktifkan akun, serta menghapus akun petugas. Sistem mencegah admin menghapus akun sendiri dan mencegah administrator terakhir kehilangan hak administrator.

## Endpoint Utama

Semua endpoint berikut menggunakan method HTTP yang tercantum. Endpoint admin membutuhkan login dan akun aktif.

### Publik

| Method | URL | Fungsi |
| --- | --- | --- |
| GET | `/` | Beranda |
| GET | `/perumahan` | Daftar perumahan dan filter |
| GET | `/perumahan/{perumahan}` | Detail perumahan |
| GET | `/peta` | Peta sebaran publik |
| GET | `/peta/geojson` | GeoJSON perumahan |
| GET | `/lapor` | Form laporan |
| POST | `/lapor` | Menyimpan laporan, dilindungi rate limit |
| GET/POST | `/login` | Login |
| GET/POST | `/lupa-password` | Meminta reset password |

### Admin

| Method | URL | Fungsi |
| --- | --- | --- |
| GET | `/admin/dashboard` | Dashboard |
| GET/POST/PUT/DELETE | `/admin/perumahan` | CRUD perumahan |
| GET | `/admin/perumahan/peta` | Peta admin |
| GET | `/admin/perumahan/geojson` | GeoJSON admin |
| GET/PUT/DELETE | `/admin/laporan/{laporan}` | Detail, update, dan hapus laporan |
| GET | `/admin/laporan/cetak-rekap` | Cetak rekap laporan |
| GET | `/admin/laporan/{laporan}/cetak` | Cetak satu laporan |
| GET | `/admin/laporan/cetak-rekap/word` | Unduh rekap laporan dalam format Word |
| GET | `/admin/laporan/{laporan}/word` | Unduh satu laporan dalam format Word |
| POST/DELETE | `/admin/laporan/{laporan}/foto-perbaikan` | Kelola foto hasil perbaikan |
| GET/POST/PUT/DELETE | `/admin/wilayah` | Kelola kecamatan dan kelurahan |
| GET/POST/PUT/DELETE | `/admin/pengguna` | Kelola pengguna, khusus admin |

Petugas dapat melihat, menambah, mengubah data, dan mengunggah foto perbaikan, tetapi tidak dapat menghapus data. Petugas hanya dapat menghapus foto perbaikan yang diunggahnya sendiri; seluruh penghapusan data lainnya khusus admin.

Detail seluruh route dapat dilihat pada `routes/web.php`. Endpoint GeoJSON cocok digunakan untuk frontend peta atau diimpor ke aplikasi GIS.

## Struktur Data

- `users` — akun, role, jabatan, dan status aktif.
- `kecamatans` — kode, nama, dan kabupaten/kota.
- `kelurahans` — kecamatan, kode, nama, dan kode pos.
- `perumahans` — data identitas, lokasi, luasan, unit, status, dan atribut lingkungan.
- `psu_perumahans` — jenis PSU, jumlah, satuan, kondisi, dan keterangan.
- `tipe_units` — tipe unit, jumlah, luas tanah, luas bangunan, dan keterangan.
- `laporans` — tiket laporan warga, lokasi, status penanganan, dan catatan petugas.
- `laporan_fotos` — foto bukti warga dan foto hasil perbaikan petugas.

Seeder utama berada di `database/seeders/DatabaseSeeder.php` dan menjalankan `UserSeeder`, `WilayahSeeder`, serta `PerumahanSeeder`. Untuk mengulang database beserta data contoh:

```bash
php artisan migrate:fresh --seed
```

> Perintah tersebut menghapus seluruh data pada database yang dikonfigurasi. Jangan jalankan di production tanpa backup.

## Struktur Direktori

```text
app/
├── Http/Controllers/          # Controller Publik/ (portal publik) dan Admin/ (area admin + auth)
├── Http/Middleware/           # SecurityHeaders (global) dan middleware Admin/
├── Http/Requests/             # Validasi form publik (Publik/) dan admin (Admin/)
├── Models/                    # Model Eloquent dan relasi (dipakai bersama)
├── Services/                  # Statistik dashboard dan layanan peta (dipakai bersama)
└── Support/                   # Utility pemrosesan file/foto (dipakai bersama)
database/
├── migrations/                # Skema dan perubahan database
└── seeders/                   # Data awal/contoh
resources/views/               # layouts/publik + publik/* (portal) dan layouts/admin + admin/* (area admin)
resources/js/                  # publik.js + admin.js (dua entri), umum/ modul bersama
routes/                        # web.php (pemuat) + publik.php, auth.php, admin.php
config/peta.php                # Konfigurasi wilayah dan peta
public/                        # Entry point, asset hasil build, dan storage link
tests/                         # Feature/{Publik,Admin,Konsol,Konfigurasi,Keamanan} + Unit
```

## Struktur Proyek: Publik vs Admin

Kode aplikasi dipisah secara arsitektural menjadi dua area tanpa mengubah perilaku:

- **Rute**: `routes/web.php` adalah pemuat tipis yang me-require `publik.php` (portal tanpa login), `auth.php` (login admin), dan `admin.php` (area admin) secara berurutan; urutan registrasi rute tetap identik.
- **Controller & Request**: portal publik di `App\Http\Controllers\Publik` (`PublikController`, `LaporanController`, `CekLaporanController`) dengan request di `App\Http\Requests\Publik`; seluruh area admin (termasuk `Admin\Auth\*` untuk login/konfirmasi password) di `App\Http\Controllers\Admin` dengan request di `App\Http\Requests\Admin`.
- **Middleware**: `SecurityHeaders` global; middleware area admin (`role`, `active`, `tanpa-cache`, `simpan-tujuan-konfirmasi`) berada di `App\Http\Middleware\Admin` dan di-alias dengan nama yang sama di `bootstrap/app.php`.
- **View**: halaman publik memakai `layouts.publik` + `views/publik/**`; area admin memakai `layouts.admin` + `views/admin/**`, sedangkan halaman autentikasi berdiri sendiri di `views/login/**`; `components/`, `partials/`, dan `vendor/pagination/` dipakai kedua area.
- **JavaScript**: `npm run build` menghasilkan **dua entri** — `resources/js/publik.js` untuk seluruh halaman publik dan `resources/js/admin.js` untuk `layouts.admin` beserta `login/*`. Modul yang dipakai kedua area ada di `resources/js/umum/`; modul khusus area masing-masing di `resources/js/publik/` dan `resources/js/admin/`, sehingga halaman publik tidak memuat JavaScript khusus admin (dipantau oleh `tests/Feature/CakupanJsTest.php`).
- **Tests**: `tests/Feature/{Publik,Admin,Konsol,Konfigurasi,Keamanan}/` dengan namespace `Tests\Feature\*` masing-masing.

## Pengujian

Jalankan seluruh test dengan:

```bash
php artisan test
```

Atau melalui script Composer:

```bash
composer test
```

Test feature mencakup portal publik, login dan throttling, role, akun nonaktif, CRUD perumahan, validasi, laporan warga, foto perbaikan, GeoJSON, dashboard, dan render halaman.

### Regresi SQL injection

`tests/Feature/Keamanan/SqlInjectionTest.php` mengunci hasil audit injeksi SQL pada seluruh parameter filter/pencarian dan impor. Test ini tidak mengubah kode aplikasi; ia mengirim payload ke endpoint dan menegaskan tidak ada jalur yang menjadi error server atau mengubah data.

- **Payload**: `' OR 1=1 --`, `" OR "1"="1`, `%`, `_`, `\`, `'; DROP TABLE users; --`, dan string unicode.
- **Filter publik**: `/perumahan` dan `/peta` (`q`, `status`, `kecamatan_id`), serta `POST /cek-laporan` (`kode`).
- **Filter admin**: daftar perumahan (`q`, `status`, `kecamatan_id`, `tahun`), daftar laporan (`q`, `jenis`, `status`, `tingkat`, `perumahan_id`), dan rekap cetak/Word (`q`, `jenis`, `status`, `tingkat`, `perumahan_id`, `dari`, `sampai`).
- **Impor CSV/Excel**: payload pada sel `nama` harus tersimpan sebagai data biasa (bukan dieksekusi), sedangkan payload pada sel `kelurahan`/`kecamatan` harus ditolak all-or-nothing tanpa menyimpan baris apa pun.
- **Tegasan tiap kasus**: respons 200/302/303/422 (bukan 500), `Schema::hasTable` untuk tabel penting (`perumahans`, `kelurahans`, `kecamatans`, `laporans`, `psu_perumahans`, `users`), jumlah record tidak berubah, dan hasil filter tidak melebihi hasil tanpa filter. Khusus `q`, `%` dan `_` harus diperlakukan sebagai teks biasa (bukan wildcard yang mencocokkan semua baris).
- **Catatan lingkungan**: test berjalan pada sqlite `:memory:` (lihat `phpunit.xml`), sehingga escape LIKE diuji sesuai perilaku sqlite; di produksi (MySQL) nilai tetap dikirim sebagai binding.

Menjalankan hanya test ini:

```bash
php artisan test --filter=SqlInjectionTest
```

## Operasional dan Deployment

Panduan lengkap deploy dan serah-terima ada di [`HOSTING.md`](HOSTING.md). Bagian ini adalah ringkasan untuk VPS, shared hosting, atau cPanel.

### Menjalankan dengan PHP 8.4 di Windows

Jika PHP XAMPP pada PATH menggunakan versi lain, gunakan wrapper berikut agar
Composer, Artisan, dan test memakai PHP 8.4.25. Wrapper mengaktifkan ekstensi
hanya untuk proses tersebut; `php.ini` dan PATH global tidak diubah:

```powershell
.\scripts\php84.ps1 composer validate --check-lock --no-check-publish
.\scripts\php84.ps1 artisan about
.\scripts\php84.ps1 test
```

Jika PowerShell memblokir script lokal, izinkan hanya pada proses terminal saat
ini dengan `Set-ExecutionPolicy -Scope Process Bypass`.

### 1. Siapkan server

Pastikan hosting menyediakan:

- PHP 8.2 atau lebih baru beserta ekstensi `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `json`, dan `gd`.
- Composer 2.x.
- MySQL/MariaDB.
- Node.js/npm untuk build asset. Jika tidak tersedia di hosting, jalankan `npm install` dan `npm run build` di komputer lokal, lalu unggah folder `public/build`.
- HTTPS dan kemampuan membuat symbolic link untuk foto upload.

### 2. Upload source code

Letakkan seluruh project di folder aplikasi yang **tidak dapat diakses langsung dari web**, misalnya:

```text
/home/username/apps/perumahan-backend/
```

Jangan mengarahkan domain ke root project. Document root harus menunjuk ke:

```text
/home/username/apps/perumahan-backend/public
```

Dengan begitu file `.env`, `app`, `config`, dan `storage` tidak menjadi file publik. Apache memakai aturan rewrite dari `public/.htaccess` yang sudah tersedia.

### 3. Install dependency

Jalankan dari root project:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Jika hosting tidak menyediakan Node.js, lakukan dua perintah npm tersebut secara lokal menggunakan versi Node.js yang kompatibel, lalu upload `public/build` ke server.

### 4. Buat dan isi `.env`

```bash
cp .env.example .env
php artisan key:generate --force
```

Minimal sesuaikan nilai berikut:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=nama_user_database
DB_PASSWORD=password_database

FILESYSTEM_DISK=local
STORAGE_URL=/storage
SESSION_SECURE_COOKIE=true
# Kosong bila HTTPS dilayani langsung; isi IP/CIDR proxy bila ada proxy di depan.
TRUSTED_PROXIES=
# Produksi: gunakan SMTP agar email reset password terkirim.
MAIL_MAILER=smtp
```

`SESSION_SECURE_COOKIE=true` dipakai bila situs menggunakan HTTPS. Jangan memakai `TRUSTED_PROXIES=*`; isi hanya IP/CIDR proxy yang benar-benar berada di depan web server.

Gunakan `APP_KEY` baru dan rahasiakan file `.env`. Jangan commit `.env` ke repository publik.

Untuk mengaktifkan Cloudflare Turnstile di production, isi `TURNSTILE_SITE_KEY` dan `TURNSTILE_SECRET_KEY` dengan kunci asli dari dashboard Cloudflare. Jangan gunakan kunci uji. Jika kunci uji terdeteksi di production, widget akan disembunyikan, CAPTCHA dinonaktifkan agar form tidak rusak, peringatan critical dicatat tanpa nilai kunci, dan administrator melihat banner peringatan. Kunci kosong juga menonaktifkan CAPTCHA dan harus diperbaiki sebelum serah-terima.

### 5. Database dan storage foto

Buat database serta user MySQL terlebih dahulu, kemudian jalankan migration production:

```bash
php artisan migrate --force
php artisan db:seed --class=WilayahSeeder --force
php artisan storage:link
```

Seeder produksi yang dibutuhkan hanya `WilayahSeeder`. **JANGAN** menjalankan `php artisan db:seed` tanpa `--class` karena akan membuat akun dan data contoh development. Perintah `migrate --seed` hanya untuk instalasi awal/development. Jangan menjalankan `migrate:fresh` di production karena akan menghapus data.

Foto perumahan, foto bukti laporan, dan foto hasil perbaikan disimpan pada `storage/app/public`. Pastikan symbolic link berikut tersedia:

```text
public/storage -> storage/app/public
```

Jika shared hosting tidak mengizinkan `php artisan storage:link`, buat symbolic link melalui SSH/cPanel Terminal. Jangan memindahkan folder `storage/app/public` ke `public/images`.

### 6. Cache, permission, dan akses aplikasi

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

User web server harus dapat menulis ke:

```text
storage/
bootstrap/cache/
```

Contoh pada Linux:

```bash
chmod -R ug+rwX storage bootstrap/cache
```

Setelah deploy atau mengubah `.env`, ulangi `php artisan optimize:clear` lalu cache kembali.

Sebelum serah-terima, jalankan pemeriksaan read-only berikut dari root project:

```bash
php artisan produksi:periksa
```

Perintah harus selesai tanpa temuan `KRITIS`. Temuan `PERINGATAN` perlu ditinjau, terutama HTTPS, mailer SMTP, batas penghapusan otomatis, dan konfigurasi Turnstile.

### 7. Akun admin awal

Jangan menjalankan `DatabaseSeeder` di production. Buat akun admin secara eksplisit melalui Tinker:

```bash
php artisan tinker
```

```php
\App\Models\User::create([
    'name' => 'Administrator',
    'email' => 'admin@domain-anda.example',
    'role' => 'admin',
    'is_active' => true,
    'password' => '<password-kuat>',
]);
```

Cast `password` akan melakukan hash otomatis. Aplikasi baru memaksa password minimal 6 karakter; jaga password kuat (disarankan **≥12 karakter**) melalui prosedur pembuatan akun. Setelah selesai, hapus riwayat Tinker dengan `rm ~/.config/psysh/psysh_history` (atau hapus file riwayat PsySH sesuai sistem operasi). Jika akun `admin@perumahan.test` atau `petugas@perumahan.test` sudah telanjur ada, hapus atau nonaktifkan akun tersebut sebelum production.

### 8. Queue, scheduler, dan backup

Aplikasi tidak memakai antrean pekerjaan. Gunakan `QUEUE_CONNECTION=sync`; worker queue tidak diperlukan.

Jika penghapusan otomatis laporan aktif, cron `schedule:run` **WAJIB** dijalankan setiap menit:

```cron
* * * * * cd /home/username/apps/perumahan-backend && php artisan schedule:run >> /dev/null 2>&1
```

Buat backup rutin database dan folder `storage/app/public`, karena data foto tidak tersimpan di database. Batasi masa simpan backup karena berisi data pribadi pelapor.

### 9. Checklist setelah deploy

- Buka `https://domain-anda.example` dan `/admin`.
- Pastikan login admin berhasil.
- Pastikan daftar perumahan, peta, dan GeoJSON dapat dibuka.
- Upload satu foto perumahan dan satu foto laporan, lalu pastikan URL fotonya dapat diakses.
- Pastikan form `/lapor` dapat mengirim laporan.
- Periksa `storage/logs/laravel.log` jika terjadi error.
- Pastikan `APP_DEBUG=false` dan `.env` tidak dapat diunduh dari browser.
- Pastikan Turnstile memakai kunci asli dari dashboard Cloudflare.
- Pastikan `public/build` tersedia di server.
- Pastikan akun `*@perumahan.test` tidak ada.
- Pastikan `php artisan produksi:periksa` tidak menghasilkan temuan KRITIS ([panduan hosting](HOSTING.md)).
- Baca hasil `php artisan laporan:hapus-kedaluwarsa --dry-run` sebelum mengaktifkan penghapusan otomatis.

## Catatan Teknis

- Leaflet dan Chart.js dimuat dari CDN dengan Subresource Integrity (SRI). Saat menaikkan versi library, hash integrity pada view terkait harus diperbarui.
- Tile OpenStreetMap membutuhkan akses internet dan tetap harus menampilkan atribusi OpenStreetMap.
- Pencarian perumahan publik dan admin menggunakan scope filter yang sama pada `App\Models\Perumahan`.
- Statistik dashboard dan data peta menggunakan cache; perubahan melalui controller akan menghapus cache yang relevan.
- Form laporan memakai honeypot, rate limit, validasi kondisional, dan opsional Cloudflare Turnstile untuk mengurangi spam.
- Data laporan dan foto dihapus permanen ketika laporan dihapus dari admin.
