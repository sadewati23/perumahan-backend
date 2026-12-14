# Peta Proyek — Sistem Informasi Data Perumahan

Dokumen ini memetakan seluruh file dan modul dalam project sebagai peta navigasi cepat.
Panduan instalasi, endpoint, dan deployment ada di [`README.md`](README.md); panduan deploy lengkap di [`HOSTING.md`](HOSTING.md).

- **Stack:** PHP 8.2+ · Laravel 12 · Blade · Tailwind CSS 4 · Vite · MySQL · Leaflet 1.9.4 (OpenStreetMap) · Chart.js 4
- **Prinsip arsitektural:** pemisahan tegas **Portal Publik** vs **Area Admin** pada rute, controller, request, view, JavaScript, dan test.
- **Dua entri build JS:** `resources/js/publik.js` (portal) dan `resources/js/admin.js` (area admin + auth).

## Daftar Isi

1. [Peta Direktori](#1-peta-direktori)
2. [Alur Rute](#2-alur-rute)
3. [Modul: Portal Publik](#3-modul-portal-publik)
4. [Modul: Autentikasi](#4-modul-autentikasi)
5. [Modul: Admin](#5-modul-admin)
6. [Console Commands & Scheduler](#6-console-commands--scheduler)
7. [Models & Struktur Data](#7-models--struktur-data)
8. [Middleware & Keamanan](#8-middleware--keamanan)
9. [Services & Support](#9-services--support)
10. [Konfigurasi](#10-konfigurasi)
11. [Frontend / Build](#11-frontend--build)
12. [Peta Tests](#12-peta-tests)
13. [Navigasi Dokumen Lain](#13-navigasi-dokumen-lain)

---

## 1. Peta Direktori

```text
perumahan-backend/
├── app/
│   ├── Console/Commands/          # 6 perintah artisan (lihat bagian 6)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/             # Area admin + Auth (lihat bagian 5)
│   │   │   ├── Publik/            # Portal tanpa login (lihat bagian 3)
│   │   │   └── Controller.php     # Kelas dasar controller
│   │   ├── Middleware/
│   │   │   ├── Admin/             # role, active, tanpa-cache, simpan-tujuan-konfirmasi
│   │   │   └── SecurityHeaders.php  # Header keamanan global
│   │   └── Requests/
│   │       ├── Admin/             # ImportPerumahanRequest, StorePerumahanRequest
│   │       └── Publik/            # StoreLaporanRequest, CariLaporanRequest
│   ├── Models/                    # 9 model Eloquent (lihat bagian 7)
│   ├── Notifications/             # ResetPasswordNotification
│   ├── Providers/                 # AppServiceProvider
│   ├── Rules/                     # Username, TurnstileTerverifikasi
│   ├── Services/                  # DashboardStatistikService, PerumahanImportService, PerumahanPetaService
│   └── Support/                   # 9 kelas utilitas (lihat bagian 9)
├── bootstrap/                     # app.php (registrasi middleware/alias), providers.php
├── config/                        # 16 file konfigurasi (lihat bagian 10)
├── database/
│   ├── factories/                 # UserFactory
│   ├── migrations/                # 31 file migrasi (lihat bagian 7)
│   └── seeders/                   # DatabaseSeeder → UserSeeder, WilayahSeeder, PerumahanSeeder
├── lang/id/                       # validation.php (Bahasa Indonesia)
├── public/                        # index.php, asset build, storage link, .htaccess
├── resources/
│   ├── js/                        # publik.js, admin.js, umum/, publik/, admin/ (lihat bagian 11)
│   └── views/
│       ├── admin/                 # layouts/admin + admin/* (lihat bagian 5)
│       ├── publik/                # layouts/publik + publik/* (lihat bagian 3)
│       ├── components/            # badge, button, card, empty-state, field, flash-message,
│       │                          # foto-perumahan, icon, logo, page-header, stat
│       ├── layouts/               # admin.blade.php, publik.blade.php
│       ├── partials/              # favicon.blade.php
│       └── vendor/                # vendor/pagination
├── routes/                        # web.php (pemuat) + publik.php, auth.php, admin.php, console.php
├── storage/                       # app/public (foto), logs, framework cache
├── tests/                         # Feature/{Publik,Admin,Konsol,Konfigurasi,Keamanan,Database} (lihat bagian 12)
├── .env.example                   # Template environment
├── composer.json                  # Dependency + script (setup, dev, test)
├── package.json / vite.config.js  # Build frontend (2 entri)
├── phpunit.xml                    # Konfigurasi test (sqlite :memory:)
├── README.md                      # Dokumentasi utama
├── HOSTING.md                     # Panduan deploy & serah-terima hosting
├── HOSTING-DPRKP.md               # Panduan hosting khusus DPRKP
└── CHANGELOG.md                   # Riwayat perubahan
```

---

## 2. Alur Rute

`routes/web.php` adalah pemuat tipis yang me-require tiga file rute secara berurutan:

```text
routes/web.php
├── require publik.php   # Portal tanpa login  (throttle:publik, geojson, lapor, cek-laporan)
├── require auth.php     # Login & reset password (middleware guest + tanpa-cache)
└── require admin.php    # Area admin (middleware auth + active + tanpa-cache, prefix /admin)
```

`routes/console.php` mendaftarkan scheduler: `laporan:hapus-kedaluwarsa` per jam, tanpa overlap.

---

## 3. Modul: Portal Publik

**Rute:** `routes/publik.php` → **Controller:** `App\Http\Controllers\Publik\` → **View:** `resources/views/publik/` → **JS:** `resources/js/publik.js`

| Route | Controller@method | View | Keterangan |
| --- | --- | --- | --- |
| GET `/` | `PublikController@beranda` | `publik/beranda` | Statistik, pencarian, perumahan terbaru |
| GET `/perumahan` | `PublikController@index` | `publik/index` | Daftar + filter (q, status, kecamatan, tahun) |
| GET `/perumahan/{perumahan}` | `PublikController@show` | `publik/show` | Detail perumahan, PSU, tipe unit |
| GET `/peta` | `PublikController@peta` | `publik/peta` | Peta sebaran Leaflet |
| GET `/peta/geojson` | `PublikController@geojson` | (JSON) | FeatureCollection untuk WebGIS/QGIS |
| GET `/lapor` | `LaporanController@create` | `publik/lapor/form` | Form laporan tanpa login |
| POST `/lapor` | `LaporanController@store` | — | Simpan laporan (honeypot + throttle + Turnstile opsional) |
| GET `/cek-laporan` | `CekLaporanController@index` | `publik/lapor/cek` | Form cek status |
| POST `/cek-laporan` | `CekLaporanController@cari` | `publik/lapor/status` | Cari laporan via kode tiket |

- **Request:** `App\Http\Requests\Publik\{StoreLaporanRequest, CariLaporanRequest}`
- **JS khusus publik** (`resources/js/publik/`): `copy-ticket`, `filter-lipat`, `kembali-atas`, `lightbox`, `nav-bagian`, `peta-detail`
- **Throttle:** `throttle:publik`, `throttle:geojson`, `throttle:lapor`, `throttle:cek-laporan`

---

## 4. Modul: Autentikasi

**Rute:** `routes/auth.php` (middleware `guest` + `tanpa-cache`) → **Controller:** `Admin\Auth\AuthController` → **View:** `resources/views/login/`

| Route | Method | Fungsi |
| --- | --- | --- |
| GET/POST `/login` | `showLogin` / `login` | Login (username atau email) |
| GET/POST `/lupa-password` | `showForgotPassword` / `sendResetLink` | Minta reset (throttle 5/menit, tidak bocorkan status email) |
| GET `/reset-password/{token}` | `showResetPassword` | Form reset |
| POST `/reset-password` | `resetPassword` | Simpan password baru (throttle 5/menit) |
| POST `/admin/logout` | `AuthController@logout` | Keluar (ada di `admin.php`) |
| GET/POST `/admin/konfirmasi-password` | `KonfirmasiPasswordController` | Konfirmasi password untuk aksi berbahaya (throttle 6/menit) |

- **View:** `login`, `forgot-password`, `reset-password`, `konfirmasi-password` (di `views/login/`)
- **Notification:** `app/Notifications/ResetPasswordNotification.php`

---

## 5. Modul: Admin

**Rute:** `routes/admin.php` (prefix `/admin`, middleware `auth` + `active` + `tanpa-cache`) → **Controller:** `App\Http\Controllers\Admin\` → **View:** `resources/views/admin/` → **JS:** `resources/js/admin.js`

### 5.1 Dashboard

| Route | Controller | View | Keterangan |
| --- | --- | --- | --- |
| GET `/admin/dashboard` | `DashboardController@index` | `admin/dashboard` | Statistik perumahan, unit, luas, RTH, PSU, laporan |

Menggunakan `DashboardStatistikService` (tercache; dihapus saat data berubah). JS: `admin/grafik-dashboard.js`.

### 5.2 Data Perumahan

| Route | Controller@method | View | Keterangan |
| --- | --- | --- | --- |
| GET `/admin/perumahan` | `PerumahanController@index` | `admin/perumahan/index` | Daftar + filter (q, status, kecamatan, tahun) |
| GET `/admin/perumahan/create` | `@create` | `admin/perumahan/create` | Form tambah |
| POST `/admin/perumahan` | `@store` | — | Simpan (via `StorePerumahanRequest`) |
| GET `/admin/perumahan/{id}` | `@show` | `admin/perumahan/show` | Detail + PSU + tipe unit |
| GET/PUT `/admin/perumahan/{id}/edit` | `@edit`/`@update` | `admin/perumahan/edit` | Ubah |
| DELETE `/admin/perumahan/{id}` | `@destroy` | — | Hapus permanen — **`role:admin` + konfirmasi password** |
| GET `/admin/perumahan/peta` | `@peta` | `admin/perumahan/peta` | Peta admin + pemilih titik |
| GET `/admin/perumahan/geojson` | `@geojson` | (JSON) | GeoJSON admin |
| GET/POST `/admin/perumahan/impor` | `@import`/`@simpanImport` | `admin/perumahan/import` | Impor CSV/Excel (`ImportPerumahanRequest` + `PerumahanImportService`) |
| GET `/admin/perumahan/impor/template.csv` | `@templateCsv` | — | Template impor |
| GET `/admin/perumahan/impor/template.xlsx` | `@templateXlsx` | — | Template impor |

- **View bersama:** `_form.blade.php`, `_form-scripts.blade.php`
- **Catatan urutan rute:** rute statis (`/peta`, `/geojson`, `/impor`) didaftarkan **sebelum** `Route::resource` agar tidak tertangkap sebagai `{perumahan}`.

### 5.3 Laporan Warga

| Route | Controller@method | View | Keterangan |
| --- | --- | --- | --- |
| GET `/admin/laporan` | `LaporanController@index` | `admin/laporan/index` | Daftar + filter |
| GET `/admin/laporan/{laporan}` | `@show` | `admin/laporan/show` | Detail, ubah status, catatan |
| PUT `/admin/laporan/{laporan}` | `@update` | — | Update status/penanganan |
| DELETE `/admin/laporan/{laporan}` | `@destroy` | — | Hapus permanen — **`role:admin` + konfirmasi password** |
| GET `/admin/laporan/{laporan}/foto/{foto}` | `@foto` | (file) | Sajikan foto dari **disk privat** (butuh login) |
| GET `/admin/laporan/cetak-rekap` | `@cetakRekap` | `admin/laporan/cetak-rekap` | Cetak/simpan PDF rekap |
| GET `/admin/laporan/cetak-rekap/word` | `@wordRekap` | `admin/laporan/word-rekap` | Unduh rekap `.doc` |
| GET `/admin/laporan/{laporan}/cetak` | `@cetak` | `admin/laporan/cetak` | Cetak satu laporan |
| GET `/admin/laporan/{laporan}/word` | `@word` | `admin/laporan/word` | Unduh satu laporan `.doc` |
| POST `/admin/laporan/{laporan}/foto-perbaikan` | `LaporanPerbaikanController@store` | — | Upload foto hasil perbaikan |
| DELETE `/admin/laporan/{laporan}/foto-perbaikan/{foto}` | `LaporanPerbaikanController@destroy` | — | Hapus foto perbaikan |

### 5.4 Master Wilayah

| Route | Controller | View |
| --- | --- | --- |
| GET `/admin/wilayah` | `KecamatanController@index` | `admin/wilayah/index` |
| POST/PUT/DELETE `/admin/wilayah/kecamatan/{kecamatan}` | `KecamatanController` | — (DELETE: `role:admin` + konfirmasi) |
| POST/PUT/DELETE `/admin/wilayah/kelurahan/{kelurahan}` | `KelurahanController` | — (DELETE: `role:admin` + konfirmasi) |

### 5.5 Manajemen Pengguna (khusus administrator)

Prefix `/admin/pengguna`, middleware `role:admin`, view `admin/users/index.blade.php`:

| Route | Method | Keterangan |
| --- | --- | --- |
| GET `/admin/pengguna` | `UserController@index` | Daftar akun + role + status |
| POST `/admin/pengguna` | `@store` | Tambah akun (konfirmasi password) |
| PUT `/admin/pengguna/{user}` | `@update` | Ubah data/password (konfirmasi password) |
| DELETE `/admin/pengguna/{user}` | `@destroy` | Hapus akun (konfirmasi password; cegah hapus diri & admin terakhir) |

---

## 6. Console Commands & Scheduler

Berada di `app/Console/Commands/`:

| File | Perintah | Fungsi |
| --- | --- | --- |
| `BuatAdmin.php` | `admin:buat <username> <email>` | Buat akun admin produksi (password input tersembunyi) |
| `HapusLaporanKedaluwarsa.php` | `laporan:hapus-kedaluwarsa` | Hapus permanen laporan selesai yang lewat `LAPORAN_HAPUS_OTOMATIS_HARI`; **fail-closed** bila `..._SEJAK` kosong; mendukung `--dry-run` |
| `BersihkanFileYatim.php` | `storage:bersihkan-yatim` | Deteksi/hapus file foto tanpa record (default simulasi, `--hapus` untuk eksekusi) |
| `CekDuplikatPerumahan.php` | (cek duplikat) | Audit duplikasi data perumahan |
| `PeriksaProduksi.php` | `produksi:periksa` | Pemeriksaan read-only sebelum serah-terima (temuan KRITIS/PERINGATAN) |
| `PindahkanFotoKePrivat.php` | (pindah foto) | Migrasi foto ke disk privat |

**Scheduler** (`routes/console.php`): `laporan:hapus-kedaluwarsa` → `hourly()->withoutOverlapping()`.

---

## 7. Models & Struktur Data

### Model (`app/Models/`)

| Model | Tabel | Relasi / Catatan |
| --- | --- | --- |
| `User` | `users` | Role `admin`/`petugas`, `is_active`, username untuk login, cast password hash |
| `Perumahan` | `perumahans` | Banyak `PsuPerumahan` & `TipeUnit` (cascade), terkait `Kelurahan`; scope filter pencarian dipakai publik & admin |
| `PsuPerumahan` | `psu_perumahans` | FK `perumahan_id`, ikut terhapus |
| `TipeUnit` | `tipe_units` | FK `perumahan_id`, ikut terhapus |
| `Kecamatan` | `kecamatans` | Master wilayah |
| `Kelurahan` | `kelurahans` | FK `kecamatan_id` |
| `Laporan` | `laporans` | Tiket `LPR-`/`PGN-`/`BLR-YYYYMMDD-XXXX`, status `baru→diproses→selesai/ditolak`, flag `jangan_hapus_otomatis` |
| `LaporanFoto` | `laporan_fotos` | Foto bukti warga & foto perbaikan (disk privat) |
| `LaporanRiwayat` | `laporan_riwayats` | Riwayat perubahan status laporan |

### Migrasi penting (`database/migrations/`, 31 file)

- **Skema awal:** `0001_01_01_*` (users, cache, jobs), `2026_09_22_*` (personal_access_tokens, role users, kecamatans, kelurahans, perumahans, psu_perumahans, tipe_units)
- **Evolusi skema:** `add_batas_polygon` → lalu `drop_batas_polygon`, `drop_deleted_at`, `drop_harga` (riwayat perubahan desain)
- **Laporan:** `create_laporans`, `create_laporan_fotos`, tambah `ukuran`, `jenis`+`lokasi`, `kontak_pelapor nullable`, index, `titik_koordinat`, `penanganan`, `tipe` foto, `jangan_hapus_otomatis`
- **Foto perumahan:** `add_foto_path_to_perumahans`, `add_campuran_to_perumahans_status`
- **Lainnya:** `add_username_to_users` (login via username), `create_laporan_riwayats`, `add_unique_nama_kelurahan_to_perumahans` (unique gabungan), restore `password_reset_tokens`, drop framework tables tak terpakai

### Seeder

- `DatabaseSeeder` → `UserSeeder` (admin & petugas — **hanya non-produksi**), `WilayahSeeder` (**aman untuk produksi**), `PerumahanSeeder` (data contoh)
- `database/factories/UserFactory.php`

---

## 8. Middleware & Keamanan

| Middleware | Alias | Lokasi | Fungsi |
| --- | --- | --- | --- |
| `SecurityHeaders` | (global) | `Http/Middleware/SecurityHeaders.php` | Header keamanan di semua halaman, error, dan 404 |
| `EnsureUserHasRole` | `role:admin` | `Http/Middleware/Admin/` | Batasi aksi ke administrator |
| `EnsureUserIsActive` | `active` | `Http/Middleware/Admin/` | Tolak akun nonaktif |
| `TanpaCache` | `tanpa-cache` | `Http/Middleware/Admin/` | `Cache-Control: no-store` (admin & auth) |
| `SimpanTujuanKonfirmasiPassword` | `simpan-tujuan-konfirmasi` | `Http/Middleware/Admin/` | Simpan tujuan aksi sebelum konfirmasi password |

- Alias didaftarkan di `bootstrap/app.php`.
- **Rules:** `app/Rules/Username.php`, `app/Rules/TurnstileTerverifikasi.php` (Cloudflare Turnstile pada form laporan).
- **Throttle:** `publik`, `geojson`, `lapor`, `cek-laporan`, `5,1` (reset password), `6,1` (konfirmasi password).
- **Aksi berbahaya** (hapus perumahan/laporan/wilayah/pengguna) selalu butuh `role:admin` + `password.confirm`.

---

## 9. Services & Support

### `app/Services/`

| Kelas | Fungsi |
| --- | --- |
| `DashboardStatistikService` | Statistik dashboard (tercache, di-invalidasi oleh controller) |
| `PerumahanImportService` | Impor CSV/Excel via PhpSpreadsheet, validasi all-or-nothing |
| `PerumahanPetaService` | Data peta/GeoJSON (tercache) |

### `app/Support/`

| Kelas | Fungsi |
| --- | --- |
| `FilterQuery` | Scope filter pencarian bersama (publik & admin) |
| `FotoBersih` | Pemrosesan foto: hapus metadata EXIF, kompresi |
| `KuotaFotoTerlewati` | Penanganan batas kuota foto |
| `HostTepercaya` | Validasi host tepercaya |
| `NamaPerumahan` | Normalisasi nama perumahan |
| `OriginAplikasi` | Origin aplikasi untuk URL |
| `SesiPengguna` | Manajemen sesi (dicabut saat ganti password/nonaktif) |
| `TurnstileKonfigurasi` | Deteksi/penanganan kunci Turnstile (uji vs produksi) |
| `UsernameBackfill` | Backfill kolom username |

---

## 10. Konfigurasi

16 file di `config/` (standar Laravel kecuali yang ditandai ★):

| File | Catatan |
| --- | --- |
| `app.php` | Nama, zona waktu (`Asia/Jakarta`), locale `id` |
| `auth.php`, `sanctum.php` | Autentikasi & guard |
| `cache.php`, `queue.php`, `session.php` | `QUEUE_CONNECTION=sync` di produksi |
| `database.php` | MySQL default; test pakai sqlite `:memory:` |
| `filesystems.php` | Disk `public` (foto) & disk privat (foto laporan) |
| `logging.php`, `mail.php`, `services.php` | Log, mail (default `log`; SMTP di produksi) |
| ★ `peta.php` | Wilayah, zoom, batas koordinat, URL tile, atribusi OSM |
| ★ `laporan.php` | Penghapusan otomatis laporan (`LAPORAN_HAPUS_OTOMATIS_*`) |
| `trustedproxy.php` | `TRUSTED_PROXIES` / `TRUSTED_HOSTS` |

**Env penting:** `APP_URL`, `TRUSTED_HOSTS`, `STORAGE_URL`, `PETA_*`, `LAPORAN_HAPUS_OTOMATIS*`, `TURNSTILE_*`, `SESSION_SECURE_COOKIE`.

---

## 11. Frontend / Build

```text
resources/js/
├── publik.js          # Entri 1: seluruh halaman publik
├── admin.js           # Entri 2: layouts/admin + login/*
├── umum/              # Dipakai kedua area
│   ├── flash.js, form-fields.js, form-submit.js
│   └── foto-upload.js, kompres-gambar.js
├── publik/            # Khusus portal
│   ├── copy-ticket.js, filter-lipat.js, kembali-atas.js
│   └── lightbox.js, nav-bagian.js, peta-detail.js
└── admin/             # Khusus admin
    ├── baris-dinamis.js, confirm-dialog.js
    └── grafik-dashboard.js, sidebar.js
```

- Dibangun via Vite (`vite.config.js`, dua input) — `npm run build`.
- Kepatuhan pemisahan JS dipantau `tests/Feature/CakupanJsTest.php`.
- Leaflet 1.9.4 & Chart.js 4 dimuat dari CDN dengan **SRI** — perbarui hash integrity saat naik versi.

Sumber kebenaran route: `php artisan route:list --except-vendor`.
Audit terakhir mencatat **55 route web aktif** dan tidak ada route `/api/*`.

---

## 12. Peta Tests

Semua test di `tests/Feature/` (PHPUnit, sqlite `:memory:` — lihat `phpunit.xml`). Jalankan: `php artisan test` atau `composer test`.

| Folder | Cakupan | Contoh file |
| --- | --- | --- |
| `Publik/` (8) | Halaman portal, filter, laporan warga, throttle, Turnstile, foto | `PublikTest`, `LaporanTest`, `FilterAmanTest`, `ThrottlePublikTest` |
| `Admin/` (21) | CRUD perumahan, impor & duplikat, laporan + Word + riwayat, foto, login/username/throttle, hak akses, konfirmasi password, cache, akun nonaktif, patch keamanan | `PerumahanTest`, `PerumahanImportTest`, `LaporanWordTest`, `HakAksesHapusTest`, `LoginUsernameTest` |
| `Keamanan/` (2) | Regresi SQL injection (semua filter + impor), otorisasi rute admin | `SqlInjectionTest`, `OtorisasiRouteAdminTest` |
| `Konsol/` (4) | Perintah artisan: hapus otomatis, cek duplikat, bersihkan yatim, periksa produksi | `HapusOtomatisLaporanTest`, `PeriksaProduksiTest` |
| `Konfigurasi/` (4) | Zona waktu, patch audit, konfigurasi contoh, animasi | `ZonaWaktuTest`, `AnimasiTest` |
| `Database/` (1) | Migrasi unique perumahan | `MigrasiUniquePerumahanTest` |
| Root (1) | Cakupan pemisahan JS publik/admin | `CakupanJsTest.php` |

---

## 13. Navigasi Dokumen Lain

| Dokumen | Isi |
| --- | --- |
| [`README.md`](README.md) | Fitur, instalasi, konfigurasi, akun & hak akses, endpoint utama, struktur data, pengujian, deployment |
| [`HOSTING.md`](HOSTING.md) | Panduan lengkap deploy & serah-terima hosting (VPS/shared/cPanel) |
| [`HOSTING-DPRKP.md`](HOSTING-DPRKP.md) | Panduan hosting khusus DPRKP |
| [`CHANGELOG.md`](CHANGELOG.md) | Riwayat perubahan versi |
