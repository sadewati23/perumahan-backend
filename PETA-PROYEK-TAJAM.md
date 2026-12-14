# Peta Proyek (Tajam) — Sistem Informasi Data Perumahan

> Dokumen hasil pembacaan langsung kode: rute, controller, model, migrasi, service, middleware, konfigurasi, dan test.
> Versi ringkas/naratif ada di `PETA-PROYEK.md`; versi ini memuat detail teknis yang diverifikasi (skema kolom final, nilai throttle, cache key, header keamanan).

- **Nama aplikasi:** Sistem Informasi Data Perumahan (DPRKP — Kota Cirebon)
- **Jenis:** Aplikasi web pendataan perumahan & PSU + WebGIS + pengaduan warga
- **Basis:** PHP 8.2+ · Laravel 12 · Blade · Tailwind CSS 4 · Vite · MySQL · Leaflet 1.9.4 (OSM) · Chart.js 4 · PhpSpreadsheet 5
- **Pemisahan arsitektural:** **Portal Publik** vs **Area Admin** (rute, controller, request, view, JS, test dipisah tegas)
- **Dua entri JS:** `resources/js/publik.js` dan `resources/js/admin.js`

---

## 1. Ringkasan dalam 30 detik

Aplikasi punya dua wajah:

| | Portal Publik | Area Admin |
|---|---|---|
| Login | Tidak perlu | Wajib (role `admin` / `petugas`) |
| Tujuan | Lihat perumahan, peta, kirim & cek laporan | Kelola perumahan, laporan, wilayah, pengguna |
| Rute | `routes/publik.php` | `routes/admin.php` (`/admin`) |
| Controller | `App\Http\Controllers\Publik\*` | `App\Http\Controllers\Admin\*` |
| JS | `publik.js` | `admin.js` |

Autentikasi (login + reset password) ada di `routes/auth.php`, memakai guard `guest`.

---

## 2. Arsitektur & siklus request

```text
Request
  │
  ├─ Bootstrap (bootstrap/app.php)
  │    ├─ SecurityHeaders          (global, semua respons termasuk 404/error)
  │    ├─ TrustHosts / TrustProxies (host & proxy terbatas)
  │    ├─ alias middleware: role / active / tanpa-cache / simpan-tujuan-konfirmasi
  │    └─ exception: PostTooLargeException → pesan ramah
  │
  ├─ routes/web.php (pemuat tipis)
  │    ├─ require publik.php   → throttle:publik / geojson / lapor / cek-laporan
  │    ├─ require auth.php     → guest + tanpa-cache (login, reset password)
  │    └─ require admin.php    → auth + active + tanpa-cache (prefix /admin)
  │
  ├─ Controller
  │    ├─ Request (validasi) → Rule (Username / TurnstileTerverifikasi)
  │    ├─ Service (statistik / impor / peta — sebagian ter-cache)
  │    └─ Model (Eloquent + scope filter)
  │
  └─ View (Blade) + Vite assets
```

Katalog alias middleware & routing didaftarkan di **`bootstrap/app.php`** (`withRouting`, `withMiddleware`, `withExceptions`).

---

## 3. Pohon direktori (beranotasi)

```text
perumahan-backend/
├── app/
│   ├── Console/Commands/          # 6 perintah artisan (lihat §10)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Publik/            # PublikController, LaporanController, CekLaporanController
│   │   │   ├── Admin/             # Dashboard, Perumahan, Laporan, LaporanPerbaikan,
│   │   │   │                      #   Kecamatan, Kelurahan, User
│   │   │   │   └── Auth/          # AuthController, KonfirmasiPasswordController
│   │   │   └── Controller.php
│   │   ├── Middleware/
│   │   │   ├── SecurityHeaders.php        # header keamanan global
│   │   │   └── Admin/                     # EnsureUserHasRole, EnsureUserIsActive,
│   │   │                                  #   TanpaCache, SimpanTujuanKonfirmasiPassword
│   │   └── Requests/
│   │       ├── Admin/             # StorePerumahanRequest, ImportPerumahanRequest
│   │       └── Publik/            # StoreLaporanRequest, CariLaporanRequest
│   ├── Models/                    # 9 model (lihat §6)
│   ├── Notifications/             # ResetPasswordNotification
│   ├── Providers/                 # AppServiceProvider (throttle, password, composer)
│   ├── Rules/                     # Username, TurnstileTerverifikasi
│   ├── Services/                  # DashboardStatistikService, PerumahanImportService,
│   │                              #   PerumahanPetaService
│   └── Support/                   # 9 utilitas (lihat §8)
├── bootstrap/app.php              # registrasi middleware/alias + exception
├── config/                        # 16 file konfigurasi (lihat §12)
├── database/
│   ├── factories/                 # UserFactory
│   ├── migrations/                # 31 migrasi (lihat §5)
│   └── seeders/                   # DatabaseSeeder → User, Wilayah, Perumahan
├── lang/id/validation.php         # pesan validasi Bahasa Indonesia
├── public/                        # index.php, build assets, storage link, robots.txt
├── resources/
│   ├── css/app.css
│   ├── js/                        # publik.js, admin.js, umum/, publik/, admin/
│   └── views/                     # admin/, publik/, components/, layouts/, partials/, vendor/
├── routes/                        # web.php (pemuat) + publik/auth/admin/console.php
├── storage/                       # app/private (foto laporan), app/public (foto perumahan), logs
├── tests/Feature/                 # 41 file test (lihat §13)
├── .env.example
├── composer.json / package.json / vite.config.js
├── phpunit.xml
├── PETA-PROYEK.md · README.md · HOSTING.md · HOSTING-DPRKP.md · CHANGELOG.md
└── LAPORAN-KEAMANAN.md
```

---

## 4. Rute lengkap

### 4.1 Portal Publik — `routes/publik.php`

| Method | URI | Controller@method | Middleware | Nama rute |
|---|---|---|---|---|
| GET | `/` | `PublikController@beranda` | `throttle:publik` | `publik.beranda` |
| GET | `/perumahan` | `PublikController@index` | `throttle:publik` | `publik.perumahan.index` |
| GET | `/perumahan/{perumahan}` | `PublikController@show` | `throttle:publik` | `publik.perumahan.show` |
| GET | `/peta` | `PublikController@peta` | `throttle:publik` | `publik.peta` |
| GET | `/peta/geojson` | `PublikController@geojson` | `throttle:geojson` | `publik.peta.geojson` |
| GET | `/lapor` | `LaporanController@create` | `throttle:publik` | `lapor.create` |
| POST | `/lapor` | `LaporanController@store` | `throttle:lapor` | `lapor.store` |
| GET | `/cek-laporan` | `CekLaporanController@index` | `throttle:publik` | `cek-laporan.index` |
| POST | `/cek-laporan` | `CekLaporanController@cari` | `throttle:cek-laporan` | `cek-laporan.cari` |

### 4.2 Autentikasi — `routes/auth.php` (grup `guest` + `tanpa-cache`)

| Method | URI | Controller@method | Middleware | Nama rute |
|---|---|---|---|---|
| GET | `/login` | `Auth\AuthController@showLogin` | `guest` | `login` |
| POST | `/login` | `Auth\AuthController@login` | `guest` | `login.attempt` |
| GET | `/lupa-password` | `showForgotPassword` | `guest` | `password.request` |
| POST | `/lupa-password` | `sendResetLink` | `throttle:5,1` | `password.email` |
| GET | `/reset-password/{token}` | `showResetPassword` | `guest` | `password.reset` |
| POST | `/reset-password` | `resetPassword` | `throttle:5,1` | `password.update` |

### 4.3 Area Admin — `routes/admin.php` (grup `auth` + `active` + `tanpa-cache`, prefix `/admin`)

| Method | URI | Controller@method | Catatan |
|---|---|---|---|
| GET | `/admin/` | redirect | → `dashboard` |
| POST | `/admin/logout` | `Auth\AuthController@logout` | |
| GET/POST | `/admin/konfirmasi-password` | `KonfirmasiPasswordController` | POST `throttle:6,1` |
| GET | `/admin/dashboard` | `DashboardController@index` | statistik ter-cache |
| GET | `/admin/perumahan/peta` | `PerumahanController@peta` | didaftar sebelum resource |
| GET | `/admin/perumahan/geojson` | `@geojson` | |
| GET | `/admin/perumahan/impor` | `@import` | |
| GET | `/admin/perumahan/impor/template.csv` | `@templateCsv` | |
| GET | `/admin/perumahan/impor/template.xlsx` | `@templateXlsx` | |
| POST | `/admin/perumahan/impor` | `@simpanImport` | `ImportPerumahanRequest` |
| — | `/admin/perumahan` (resource) | `index/create/store/show/edit/update` | `except('destroy')` |
| DELETE | `/admin/perumahan/{perumahan}` | `@destroy` | `role:admin` + `password.confirm` |
| GET | `/admin/laporan` | `LaporanController@index` | |
| GET | `/admin/laporan/cetak-rekap` | `@cetakRekap` | didaftar sebelum `{laporan}` |
| GET | `/admin/laporan/cetak-rekap/word` | `@wordRekap` | |
| GET | `/admin/laporan/{laporan}/cetak` | `@cetak` | |
| GET | `/admin/laporan/{laporan}/word` | `@word` | |
| POST | `/admin/laporan/{laporan}/foto-perbaikan` | `LaporanPerbaikanController@store` | |
| DELETE | `/admin/laporan/{laporan}/foto-perbaikan/{foto}` | `@destroy` | |
| GET | `/admin/laporan/{laporan}/foto/{foto}` | `LaporanController@foto` | sajikan dari disk privat |
| GET | `/admin/laporan/{laporan}` | `@show` | |
| PUT | `/admin/laporan/{laporan}` | `@update` | status/penanganan |
| DELETE | `/admin/laporan/{laporan}` | `@destroy` | `role:admin` + `password.confirm` |
| GET | `/admin/wilayah` | `KecamatanController@index` | |
| POST/PUT/DELETE | `/admin/wilayah/kecamatan/...` | `KecamatanController` | DELETE: `role:admin` + confirm |
| POST/PUT/DELETE | `/admin/wilayah/kelurahan/...` | `KelurahanController` | DELETE: `role:admin` + confirm |
| GET/POST | `/admin/pengguna` | `UserController` | grup `role:admin` |
| PUT/DELETE | `/admin/pengguna/{user}` | `UserController` | `password.confirm` |

> **Catatan urutan rute:** semua rute statis (`/peta`, `/geojson`, `/impor`, `/cetak-rekap`) didaftarkan **sebelum** rute parametrik agar tidak tertangkap sebagai `{perumahan}` / `{laporan}`.

---

## 5. Skema database final (per tabel)

> Disusun dari migrasi pembuatan + migrasi alterasi. Nama kolom & tipe sudah final.

### `users`
`id`, `name`, `username` varchar(30) **unique** (lowercase otomatis), `email` unique, `email_verified_at`,
`role` enum(`admin`,`petugas`) default `petugas`, `is_active` bool default true, `jabatan` nullable,
`password`, `remember_token`, `timestamps`.

### `kecamatans`
`id`, `kode` varchar(20) nullable unique, `nama`, `kabupaten_kota` nullable, `timestamps`.

### `kelurahans`
`id`, `kecamatan_id` FK→kecamatans (cascade), `kode` varchar(20) nullable unique, `nama`, `kode_pos` varchar(10) nullable, `timestamps`.
Index: `(kecamatan_id, nama)`.

### `perumahans`
`id`, `nama`, `foto_path` nullable, `pengembang` nullable,
`kelurahan_id` FK→kelurahans (restrict on delete), `alamat` nullable, `rt` varchar(5), `rw` varchar(5),
`latitude` decimal(10,7), `longitude` decimal(10,7),
`luas_lahan` decimal(12,2) default 0 (m²), `jumlah_unit` int default 0,
`status` enum(`subsidi`,`komersil`,`campuran`) default `komersil`,
`tahun_pembuatan` year, `tahun_selesai` year,
`jumlah_rth` int default 0, `luas_rth` decimal(12,2) default 0,
`kdb` decimal(5,2) nullable (%), `kdh` decimal(5,2) nullable (%),
`ada_lahan_pemakaman` bool default false, `luas_lahan_pemakaman` decimal(12,2) nullable, `lokasi_lahan_pemakaman` nullable,
`keterangan` text, `timestamps`.
Index: `(status, tahun_selesai)`; **unique `(nama, kelurahan_id)`** (cegah duplikat; normalisasi NBSP/spasi/kapital).
> Catatan evolusi: `softDeletes` sudah **dihapus**; `batas_polygon` sempat ada lalu **dihapus**.

### `psu_perumahans`
`id`, `perumahan_id` FK→perumahans (cascade), `jenis`, `jumlah` decimal(12,2) default 0,
`satuan` varchar(30) nullable, `kondisi` enum(`baik`,`rusak_ringan`,`rusak_berat`) nullable, `keterangan` text, `timestamps`.

### `tipe_units`
`id`, `perumahan_id` FK→perumahans (cascade), `tipe` varchar(50), `jumlah_unit` int default 0,
`luas_tanah` decimal(10,2) nullable, `luas_bangunan` decimal(10,2) nullable,
`harga` decimal(15,2) nullable, `keterangan` text, `timestamps`.
> `harga` pernah di-drop via migrasi terpisah — cek apakah kolom masih dipakai sebelum menambah fitur harga.

### `laporans`
`id`, `kode` varchar(24) unique (tiket), `jenis` enum(`kerusakan`,`pengaduan`,`bangunan_liar`) default `kerusakan`,
`perumahan_id` FK nullable (cascade), `kelurahan_id` FK nullable (null on delete), `lokasi_teks` varchar(255) nullable,
`latitude` decimal(10,7) nullable, `longitude` decimal(10,7) nullable,
`psu_perumahan_id` FK nullable (null on delete),
`nama_pelapor` varchar(100), `kontak_pelapor` varchar(100) **nullable**,
`judul` varchar(150), `deskripsi` text,
`tingkat` enum(`rusak_ringan`,`rusak_berat`) nullable,
`persentase_kerusakan` decimal(5,2) nullable, `panjang_kerusakan` decimal(12,2) nullable (m),
`tanggal_kejadian` date nullable,
`status` enum(`baru`,`diproses`,`selesai`,`ditolak`) default `baru`,
`catatan_petugas` text, `deskripsi_aksi_selesai` text, `selesai_pada` timestamp nullable,
`jangan_hapus_otomatis` bool default false,
`ditangani_oleh` FK→users nullable (null on delete), `ditangani_pada` timestamp nullable,
`timestamps`.
Index: `(status, created_at)`, `jenis`, `perumahan_id`.

**Format tiket:** `LPR-YYYYMMDD-XXXXXXXX` (kerusakan), `PGN-...` (pengaduan), `BLR-...` (bangunan liar).
Alfabet acak tanpa karakter ambigu: `ABCDEFGHJKMNPQRSTVWXYZ23456789`.

### `laporan_fotos`
`id`, `laporan_id` FK→laporans (cascade), `path`,
`tipe` varchar(20) default `laporan` (`laporan` | `perbaikan`), `keterangan` nullable,
`diunggah_oleh` FK→users nullable (null on delete), `deskripsi_aksi_selesai` text, `timestamps`.
> **Disk = `local` (privat, `storage/app/private`)**, bukan `public`. Akses hanya lewat rute admin ber-`auth`.

### `laporan_riwayats`
`id`, `laporan_id` FK→laporans (cascade), `user_id` FK→users nullable (null on delete),
`status_lama` varchar(20), `status_baru` varchar(20), `catatan` text nullable, `created_at`.
Index: `(laporan_id, created_at)`.

### Tabel framework
`password_reset_tokens`, `personal_access_tokens`, `sessions`, `cache`, `jobs`, `job_batches`, `failed_jobs`.
Tabel framework lain yang tak terpakai sudah di-drop.

---

## 6. Relasi (ERD ringkas)

```text
Kecamatan 1──N Kelurahan 1──N Perumahan 1──N PsuPerumahan
                                   │
                                   ├──N TipeUnit
                                   └──N Laporan 1──N LaporanFoto
                                                  └──1──N LaporanRiwayat

User (role admin|petugas, is_active) ── ditangani_oleh ──▶ Laporan
User ── diunggah_oleh ──▶ LaporanFoto
User ── user_id ──▶ LaporanRiwayat
```

**Model & peran (`app/Models/`)**

| Model | Peran kunci |
|---|---|
| `User` | Role, `isAdmin()`, username lowercase, notifikasi reset password |
| `Perumahan` | Konstanta status/PSU/kondisi, `scopeFilter()`, `featureCollection()`, `titikPeta()`, aksesor warna/tema |
| `PsuPerumahan` | PSU per perumahan |
| `TipeUnit` | Tipe unit per perumahan |
| `Kecamatan` / `Kelurahan` | Master wilayah |
| `Laporan` | Jenis/tiket/status, `scopeJatuhTempoHapus()`, `buatKode()`, `hapusPermanen()`, aksesor label & tautan WA/peta |
| `LaporanFoto` | Foto `laporan` vs `perbaikan`, disk privat, `url` via route |
| `LaporanRiwayat` | Audit perubahan status |

---

## 7. Controller — peta method

| Controller | Method |
|---|---|
| `Publik\PublikController` | `beranda`, `index`, `show`, `peta`, `geojson` |
| `Publik\LaporanController` | `create`, `store` |
| `Publik\CekLaporanController` | `index`, `cari` |
| `Admin\DashboardController` | `index` |
| `Admin\PerumahanController` | `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`, `peta`, `geojson`, `import`, `simpanImport`, `templateCsv`, `templateXlsx` |
| `Admin\LaporanController` | `index`, `show`, `update`, `cetak`, `word`, `cetakRekap`, `wordRekap`, `foto`, `destroy` |
| `Admin\LaporanPerbaikanController` | `store`, `simpanDenganKuota`, `destroy` |
| `Admin\KecamatanController` | `index`, `store`, `update`, `destroy` |
| `Admin\KelurahanController` | `store`, `update`, `destroy` |
| `Admin\UserController` | `index`, `store`, `update`, `destroy` |
| `Admin\Auth\AuthController` | `showLogin`, `login`, `logout`, `showForgotPassword`, `sendResetLink`, `showResetPassword`, `resetPassword` |
| `Admin\Auth\KonfirmasiPasswordController` | `create`, `store` |

---

## 8. Services & Support

### `app/Services/`

| Kelas | Fungsi | Cache |
|---|---|---|
| `DashboardStatistikService` | Statistik dashboard via agregasi kondisional (1 query per grup) | key `dashboard.statistik`, 5 menit |
| `PerumahanPetaService` | Sumber data tunggal titik peta / GeoJSON / ringkasan | key `peta.perumahan`, `peta.geojson`, 5 menit |
| `PerumahanImportService` | Impor CSV/Excel (PhpSpreadsheet), validasi all-or-nothing | — |

### `app/Support/`

| Kelas | Fungsi |
|---|---|
| `FilterQuery` | `ambil()` validasi query filter; `likeAman()` escape `% _ \` (anti SQLi LIKE) |
| `FotoBersih` | Hapus metadata EXIF + kompresi foto |
| `KuotaFotoTerlewati` | Penanganan batas kuota foto |
| `HostTepercaya` | Daftar host yang diizinkan (TrustHosts) |
| `NamaPerumahan` | Normalisasi nama perumahan |
| `OriginAplikasi` | `URL::forceRootUrl()` untuk URL/asset |
| `SesiPengguna` | Cabut sesi DB + reset `remember_token` saat password berubah / akun dinonaktifkan |
| `TurnstileKonfigurasi` | Deteksi kunci Turnstile (uji vs produksi) |
| `UsernameBackfill` | Backfill username dari email |

**Cache key penting**

- `dashboard.statistik` — dihapus saat data perumahan/PSU/laporan berubah.
- `peta.perumahan`, `peta.geojson` — dihapus via `PerumahanPetaService::hapusCache()`.
- `laporan.baru` (`Laporan::CACHE_BAIK_BARU`) — badge sidebar, 5 menit, di-reset saat status laporan berubah.

---

## 9. Middleware & keamanan (nilai aktual)

### Header keamanan global (`SecurityHeaders`)
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(), microphone=(), payment=()`
- `Strict-Transport-Security: max-age=31536000` (hanya jika HTTPS **dan** `APP_ENV=production`)
- **CSP sengaja tidak dipasang** karena halaman memakai skrip/gaya sebaris.

### Middleware admin
| Alias | Kelas | Fungsi |
|---|---|---|
| `role:admin` | `EnsureUserHasRole` | Hanya role tertentu (selain itu 403) |
| `active` | `EnsureUserIsActive` | Akun nonaktif → logout + redirect login |
| `tanpa-cache` | `TanpaCache` | `Cache-Control: no-store` |
| `simpan-tujuan-konfirmasi` | `SimpanTujuanKonfirmasiPassword` | Simpan tujuan aksi sebelum konfirmasi password |

### Throttle (`AppServiceProvider` + rute)
| Nama | Batas |
|---|---|
| `publik` | 120 / menit per IP |
| `geojson` | 60 / menit per IP |
| `lapor` | 10 / menit **dan** 30 / hari per IP |
| `cek-laporan` | 10 / menit **dan** 100 / hari per IP |
| reset password | `throttle:5,1` |
| konfirmasi password | `throttle:6,1` |

### Aturan password
`Password::min(12)->mixedCase()->numbers()` (didefinisikan sebagai default global).

### Aksi berbahaya
Hapus perumahan / laporan / kecamatan / kelurahan / pengguna → `role:admin` + `simpan-tujuan-konfirmasi` + `password.confirm` (timeout `AUTH_PASSWORD_TIMEOUT`, default 900 dtk).

### Trust host & proxy
- `TRUSTED_PROXIES` kosong = tidak ada proxy dipercaya (cegah spoof `X-Forwarded-*`).
- `TRUSTED_HOSTS` kosong = hanya host `APP_URL`.
- Header forwarded yang dipercaya: `X-Forwarded-For`, `X-Forwarded-Port`, `X-Forwarded-Proto` (bukan Host/prefix).

### Foto
- Foto **laporan** → disk privat `local` (`storage/app/private`), disajikan lewat route `laporan.foto` (butuh login).
- Foto **perumahan** → disk `public`, URL relatif dari `STORAGE_URL` (default `/storage`).
- `FotoBersih` membersihkan EXIF agar tidak membocorkan GPS metadata.

---

## 10. Console commands & scheduler

| File | Perintah | Fungsi |
|---|---|---|
| `BuatAdmin` | `admin:buat <username> <email>` | Buat admin produksi (password tersembunyi) |
| `HapusLaporanKedaluwarsa` | `laporan:hapus-kedaluwarsa` | Hapus laporan selesai lewat batas hari; **fail-closed** bila `..._SEJAK` kosong; `--dry-run` |
| `BersihkanFileYatim` | `storage:bersihkan-yatim` | Deteksi/hapus file foto tanpa record (default simulasi, `--hapus` eksekusi) |
| `CekDuplikatPerumahan` | `perumahan:cek-duplikat` | Audit duplikasi `(nama, kelurahan_id)` |
| `PeriksaProduksi` | `produksi:periksa` | Pemeriksaan read-only kesiapan produksi (KRITIS/PERINGATAN/INFO) |
| `PindahkanFotoKePrivat` | (pindah foto) | Migrasi foto ke disk privat |

**Scheduler** (`routes/console.php`): `Schedule::command('laporan:hapus-kedaluwarsa')->hourly()->withoutOverlapping();`

**Logika hapus otomatis (`Laporan`)**:
- `scopeJatuhTempoHapus()` = status `selesai` + `!jangan_hapus_otomatis` + `selesai_pada <= now - hari` + (opsional) `>= sejak`.
- `scopeDapatDicari()` = kecualikan laporan yang sudah jatuh tempo (agar hilang dari pencarian).
- `hapusPermanen()` = hapus DB + file foto di transaksi terpisah (file gagal dicatat `laporan.file_yatim`).

---

## 11. Frontend / build

```text
resources/js/
├── publik.js          # entri 1: seluruh halaman publik
├── admin.js           # entri 2: layouts/admin + admin/auth/*
├── bootstrap.js
├── umum/              # flash, form-fields, form-submit, foto-upload, kompres-gambar
├── publik/            # copy-ticket, filter-lipat, kembali-atas, lightbox, nav-bagian, peta-detail
└── admin/             # baris-dinamis, confirm-dialog, grafik-dashboard, sidebar
```

- Vite input: `resources/css/app.css`, `resources/js/publik.js`, `resources/js/admin.js`.
- `npm run build` → `public/build/`; `npm run dev` untuk HMR.
- Leaflet & Chart.js dari CDN **dengan SRI** — perbarui hash integrity saat naik versi.
- Pemisahan JS publik/admin dipantau `tests/Feature/CakupanJsTest.php`.
- `config/filesystems.php` `public.url` **harus relatif** (`/storage`) — jangan pakai `ASSET_URL` (merusak CSS Vite).

---

## 12. Konfigurasi & env penting

| File | Catatan |
|---|---|
| `app.php` | `Asia/Jakarta`, locale `id`, fallback `en` |
| `auth.php` / `sanctum.php` | Guard session + token |
| `database.php` | MySQL default; test sqlite `:memory:` |
| `filesystems.php` | `local` (privat, `serve`), `public` (URL relatif) |
| `peta.php` ★ | Wilayah default (`Kota Cirebon`), zoom, batas koordinat, tile OSM |
| `laporan.php` ★ | `hapus_otomatis`, `hapus_otomatis_hari` (min 1), `hapus_otomatis_sejak` |
| `trustedproxy.php` | `TRUSTED_PROXIES` |
| `logging.php` / `mail.php` / `services.php` | Mail default `log`; SMTP di produksi; Turnstile |
| `session.php` / `cache.php` / `queue.php` | Driver `database`; produksi `QUEUE_CONNECTION=sync` |

**Env penting:**
`APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL`, `STORAGE_URL`, `TRUSTED_HOSTS`, `TRUSTED_PROXIES`,
`AUTH_PASSWORD_TIMEOUT`, `DB_*`, `SESSION_DRIVER`, `SESSION_SECURE_COOKIE`, `QUEUE_CONNECTION`, `CACHE_STORE`,
`LAPORAN_HAPUS_OTOMATIS*`, `PETA_*`, `MAIL_*`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`.

> **Fail-closed:** bila `LAPORAN_HAPUS_OTOMATIS_SEJAK` kosong, perintah hapus otomatis menolak menghapus (aman dari penghapusan massal saat deploy).
> **Turnstile:** kosong = CAPTCHA nonaktif; kunci uji Cloudflare **selalu lolos** → jangan di produksi.

---

## 13. Peta test (41 file, `tests/Feature/`)

Jalankan: `php artisan test` atau `composer test` (sqlite `:memory:`).

| Folder | Jumlah | File |
|---|---|---|
| `Publik/` | 8 | AksesDasar, FilterAman, KeamananLaporan, Laporan, Publik, TampilanFotoPerumahan, ThrottlePublik, TurnstileKonfigurasi |
| `Admin/` | 21 | AkunNonaktif, CacheAdmin, FotoPerumahan, FotoPrivat, HakAksesHapus, Halaman, KonfirmasiPassword, LaporanPerbaikan, LaporanRiwayat, LaporanWord, LoginThrottle, LoginUsername, PasswordReset, PatchKeamanan, PerumahanCampuran, PerumahanDuplikat, PerumahanImportDuplikat, PerumahanImport, Perumahan, StatusPerumahanTampilan, UploadGagal |
| `Keamanan/` | 2 | OtorisasiRouteAdmin, SqlInjection |
| `Konsol/` | 4 | BersihkanYatim, CekDuplikatPerumahan, HapusOtomatisLaporan, PeriksaProduksi |
| `Konfigurasi/` | 4 | Animasi, KonfigurasiContoh, PatchAudit, ZonaWaktu |
| `Database/` | 1 | MigrasiUniquePerumahan |
| Root | 1 | CakupanJsTest |

---

## 14. Alur end-to-end (dua contoh)

### A. Laporan warga (publik → admin)
```text
GET /lapor            → LaporanController@create  (form + peta pemilih titik + Turnstile opsional)
POST /lapor           → StoreLaporanRequest (validasi + honeypot + throttle:lapor + Turnstile)
                      → LaporanController@store
                          ├─ Laporan::buatKode(jenis)      # LPR-/PGN-/BLR-
                          ├─ simpan laporan (+ koordinat opsional)
                          └─ simpan foto ke disk privat (FotoBersih: hapus EXIF + kompres)
                      → redirect + tampilkan kode tiket
GET /cek-laporan      → CekLaporanController@index (form kode)
POST /cek-laporan     → CariLaporanRequest → cari via kode (tanpa foto bukti)
ADMIN: /admin/laporan → ubah status (simpan LaporanRiwayat) → foto perbaikan → cetak/Word
       scheduler tiap jam → laporan:hapus-kedaluwarsa (kill selesai > N hari, fail-closed)
```

### B. Impor perumahan (admin)
```text
GET  /admin/perumahan/impor           → form + unduh template (CSV/XLSX)
POST /admin/perumahan/impor           → ImportPerumahanRequest
                                     → PerumahanImportService (PhpSpreadsheet, validasi all-or-nothing)
                                     → simpan + hapus cache peta/statistik
GET  /admin/perumahan/peta            → pilih titik / geolokasi → geojson
```

---

## 15. Quirk & catatan penting (jangan sampai terlewat)

1. **Urutan rute** statis wajib sebelum parametrik (`/peta`, `/geojson`, `/impor`, `/cetak-rekap`).
2. **`publik.php` di-require dulu**, lalu auth, lalu admin — jangan ubah urutan tanpa alasan.
3. **Foto laporan = disk privat**; jangan sajikan via URL publik.
4. **`STORAGE_URL` relatif**; jangan set `ASSET_URL`.
5. **Unique `(nama, kelurahan_id)`** — migrasi berhenti bila data duplikat; rapikan via `perumahan:cek-duplikat` dulu.
6. **`status` enum perumahan** kini 3 nilai (subsidi/komersil/campuran); down migration-nya no-op.
7. **Hapus otomatis fail-closed** — isi `LAPORAN_HAPUS_OTOMATIS_SEJAK` saat deploy produksi.
8. **Sesi database dicabut** saat ganti password/nonaktif — bergantung `SESSION_DRIVER=database`.
9. **CSP tidak dipasang** (butuh refactor inline script bila ingin menambah).
10. **Tidak pakai queue worker** di produksi (cukup `sync`).

---

## 16. Cara menjalankan

```bash
# Pertama kali
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan storage:link

# Development (server + queue + log + vite sekaligus)
composer dev

# Test
composer test        # atau: php artisan test

# Produksi
php artisan produksi:periksa
php artisan admin:buat <username> <email>
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Akun seed (non-produksi): `UserSeeder` membuat admin & petugas. Untuk produksi gunakan `admin:buat`.

---

## 17. "Kalau mau ubah X, buka Y"

| Ingin mengubah | Buka |
|---|---|
| Endpoint / rute | `routes/publik.php`, `routes/auth.php`, `routes/admin.php` |
| Logika halaman publik | `app/Http/Controllers/Publik/*` |
| CRUD & aturan admin | `app/Http/Controllers/Admin/*` |
| Validasi form | `app/Http/Requests/**` |
| Bentuk data / relasi | `app/Models/*` |
| Skema DB | `database/migrations/*` |
| Statistik dashboard | `app/Services/DashboardStatistikService.php` |
| Peta / GeoJSON | `app/Services/PerumahanPetaService.php` + `config/peta.php` |
| Impor Excel/CSV | `app/Services/PerumahanImportService.php` |
| Keamanan header / throttle | `app/Http/Middleware/SecurityHeaders.php`, `app/Providers/AppServiceProvider.php` |
| UI | `resources/views/**` + `resources/js/**` |
| Penghapusan otomatis laporan | `config/laporan.php` + `app/Console/Commands/HapusLaporanKedaluwarsa.php` |
| Deploy | `HOSTING.md` / `HOSTING-DPRKP.md` + `produksi:periksa` |

---

*Dokumen ini dibuat dari pembacaan langsung source code. Versi naratif: `PETA-PROYEK.md`. Panduan deploy: `HOSTING.md`.*
