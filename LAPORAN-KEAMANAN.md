# Laporan Audit Keamanan — Sistem Data Perumahan

| | |
|---|---|
| **Aplikasi** | Sistem Data Perumahan (Laravel 12) |
| **Repositori** | `perumahan-backend` |
| **Commit yang diaudit** | `db44feb` — *backup: kondisi beranda sebelum redesign* |
| **Tanggal audit** | 1 Desember 2026 |
| **Lingkungan uji** | Instance lokal XAMPP (`http://localhost/perumahan-backend/public`), PHP 8.5.12, Laravel 12.69.2 |
| **Metode** | Review kode sumber, pengujian HTTP pada instance lokal, `composer audit`, penelusuran test regresi keamanan |
| **Status perubahan** | **Dokumen ini tidak mengubah kode/logika aplikasi.** Hanya menambahkan file laporan ini. |

---

## 1. Ringkasan Eksekutif

Aplikasi sudah menerapkan praktik keamanan di atas rata-rata: otorisasi berlapis, proteksi CSRF, escaping Blade menyeluruh, foto laporan disimpan di disk privat dengan pengecekan kepemilikan, sanitasi upload, rate limiting, serta konfigurasi trusted host/proxy yang ketat.

Dari audit ini ditemukan **4 isu**: 1 berprioritas **Sedang**, 2 **Rendah**, dan 1 **Informasi**. Tidak ada temuan Kritis atau Tinggi, dan tidak ditemukan kerentanan injeksi (SQLi/XSS/RCE) yang dapat dieksploitasi.

| ID | Temuan | Tingkat | Komponen |
|---|---|---|---|
| F-01 | DoS penguncian akun via rate limit login per-username | **Sedang** (5.3) | Autentikasi |
| F-02 | Foto laporan lama/orphan di disk publik masih dapat diakses tanpa login | **Rendah** (3.7) | Penyimpanan foto |
| F-03 | 6 advisory CVE pada dependensi belum ditambal | **Rendah** (3.1) | Dependensi |
| F-04 | Catatan pengerasan konfigurasi produksi | **Informasi** | Konfigurasi |

**Prioritas perbaikan yang disarankan:** F-01 → F-02 → F-03 → F-04.

---

## 2. Lingkup dan Metodologi

### 2.1 Lingkup

- Seluruh rute publik (`routes/publik.php`), autentikasi (`routes/auth.php`), dan area admin (`routes/admin.php`).
- Middleware: `SecurityHeaders`, `EnsureUserHasRole`, `EnsureUserIsActive`, `SimpanTujuanKonfirmasiPassword`, `TanpaCache`.
- Controller, Form Request, Model, dan Support class terkait laporan, perumahan, pengguna, dan autentikasi.
- Seluruh Blade view (konteks output/escaping) dan aset JS.
- Konfigurasi: `bootstrap/app.php`, `config/*`, `.env.example`, `.htaccess`, symlink storage.
- Dependensi runtime (`composer audit`).

### 2.2 Metode

1. **Static review** — penelusuran alur data dari input → validasi → query → output.
2. **Dynamic testing** — pengujian HTTP terhadap instance lokal untuk membuktikan temuan (login, akses file statis, dll.).
3. **Regression check** — membaca test keamanan yang sudah ada agar tidak melaporkan hal yang memang sudah disengaja/diuji.
4. **Dependency audit** — `composer audit` terhadap `composer.lock`.

### 2.3 Prinsip pelaporan

Hanya temuan yang dapat dibuktikan (atau yang risikonya nyata dan dapat dihitung) yang dilaporkan. Item yang bersifat teoretis, sudah dimitigasi, atau merupakan "best practice tanpa dampak" tidak dimasukkan sebagai temuan.

---

## 3. Temuan

### F-01 — DoS: Akun Dapat Dikunci oleh Penyerang Tanpa Login

**Tingkat:** Sedang
**CVSS 3.1:** `AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:L` → **5.3**
**CWE:** CWE-307 (Improper Restriction of Excessive Authentication Attempts), CWE-799
**Kategori:** Availability / Authentication

#### Deskripsi

Login memiliki dua pembatas:

1. Pembatas pertama: maksimal 5 percobaan gagal per **username + IP**.
2. Pembatas kedua: maksimal 5 percobaan gagal per **username saja** (tanpa IP).

Pembatas kedua sengaja dibuat untuk menahan brute force yang memutar IP. Namun konsekuensinya: **siapa pun tanpa kredensial dapat menaikkan counter sebuah username**, dan counter itu memblokir *semua* orang — termasuk pemilik akun dengan password benar — sampai jendela 60 detik berakhir.

Karena pemeriksaan dilakukan **sebelum** autentikasi, password yang benar pun tetap ditolak saat counter penuh.

#### Lokasi kode

| File | Baris | Keterangan |
|---|---|---|
| `app/Http/Controllers/Admin/Auth/AuthController.php` | 48 | `batasiPercobaanPerUsername()` dipanggil sebelum `Auth::attempt()` |
| `app/Http/Controllers/Admin/Auth/AuthController.php` | 59 | Setiap kegagalan menambah `RateLimiter::hit()` ke key username |
| `app/Http/Controllers/Admin/Auth/AuthController.php` | 131–138 | Ambang 5 percobaan, key tanpa IP |
| `app/Http/Controllers/Admin/Auth/AuthController.php` | 157 | Key: `login-username:<username>` |

#### Bukti / PoC

Diuji pada instance lokal. Lima percobaan gagal dikirim dari lima alamat sumber berbeda (meniru penyerang memutar IP), lalu percobaan ke-6 dikirim dengan **password yang benar** dari IP lain:

```
percobaan 1 : Username atau password yang Anda masukkan salah, atau akun dinonaktifkan.
percobaan 2 : Username atau password yang Anda masukkan salah, atau akun dinonaktifkan.
percobaan 3 : Username atau password yang Anda masukkan salah, atau akun dinonaktifkan.
percobaan 4 : Username atau password yang Anda masukkan salah, atau akun dinonaktifkan.
percobaan 5 : Username atau password yang Anda masukkan salah, atau akun dinonaktifkan.
PERCOBAAN KE-6 (password BENAR, IP berbeda):
  Terlalu banyak percobaan login untuk akun ini. Silakan coba lagi 57 detik lagi.
```

Hasil: akun terkunci meskipun kredensial benar. Counter kedaluwarsa ±60 detik, tetapi penyerang cukup mengulang 5 request per menit (atau memakai beberapa IP) untuk memblokir login hampir terus-menerus.

#### Dampak

- Panel admin tidak dapat dimasuki oleh administrator/petugas selama serangan berlangsung.
- Hanya dibutuhkan **username** yang diketahui; password tidak diperlukan.
- Username `admin` dan `petugas` adalah akun contoh yang didokumentasikan di `README.md` dan seeder, sehingga sangat mudah ditebak.
- Tidak ada CAPTCHA pada halaman login.
- Sesi yang sudah aktif tidak terpengaruh — dampak terbatas pada login baru dan operasional admin.

#### Catatan Triase

Perilaku ini **disengaja** dan dikunci oleh test regresi:

- `tests/Feature/Admin/LoginThrottleTest.php::test_login_diblokir_setelah_lima_percobaan_gagal_beruntun`
- `tests/Feature/Admin/LoginThrottleTest.php::test_throttle_per_username_menahan_brute_force_dari_ip_yang_berganti`

Jadi ini bukan bug implementasi, melainkan *trade-off* proteksi brute force yang menghasilkan DoS. Pada platform bug bounty murni, laporan serupa sering dinilai "working as intended"; dalam konteks audit klien, temuan ini tetap valid karena berdampak langsung pada ketersediaan layanan dan murah diperbaiki.

#### Rekomendasi

1. Ubah **hard-lock** menjadi **soft-lock**: lakukan autentikasi lebih dulu; bila password benar, selalu izinkan masuk dan reset counter. Bila password salah dan ambang terlampaui, terapkan penundaan progresif + CAPTCHA (Turnstile sudah tersedia di aplikasi).
2. Bila tetap memakai hard-lock per username, naikkan ambang (mis. 20 gagal / 10 menit) dan jangan menghitung username yang belum terverifikasi ada.
3. Tambahkan notifikasi/log alert ke administrator ketika counter per username terlampaui.
4. Pertimbangkan CAPTCHA setelah 3 kegagalan berturut-turut.

---

### F-02 — Foto Laporan Lama di Disk Publik Masih Dapat Diakses Tanpa Login

**Tingkat:** Rendah
**CVSS 3.1:** `AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N` → **5.3** (dinilai 3.7 karena nama file acak dan tidak dapat dienumerasi)
**CWE:** CWE-552 (Files or Directories Accessible to External Parties), CWE-200
**Kategori:** Confidentiality

#### Deskripsi

Model keamanan aplikasi saat ini menetapkan bahwa seluruh foto laporan disimpan di **disk privat** (`LaporanFoto::DISK = 'local'`) dan hanya disajikan melalui rute admin ber-middleware `auth` + `active` dengan pengecekan kepemilikan.

Namun di instance yang diaudit, folder disk publik `storage/app/public/laporan/` masih berisi file foto laporan lama, dan `public/storage` adalah junction ke folder tersebut. File-file itu dapat diunduh **tanpa autentikasi**.

#### Lokasi / Bukti

| Item | Keterangan |
|---|---|
| `app/Models/LaporanFoto.php:20` | `public const DISK = 'local';` — foto laporan seharusnya privat |
| `storage/app/public/laporan/` | Berisi 3 file `.jpg` sisa migrasi (mis. `5C2TnFLjjlvFV6qOEOCEnCOFmuRLNUbfEroOifzl.jpg`) |
| `public/storage` | Junction menuju `storage/app/public` |
| Database `laporan_fotos` | Hanya 1 baris (`laporan/Wl3KPSXv0eJsxI1IaJSJhzFMJJhLKdo5AstlCNZp.png`) — ketiga file publik di atas **tidak dirujuk** DB (orphan) |

Verifikasi akses tanpa sesi:

```
HEAD http://localhost/perumahan-backend/public/storage/laporan/5C2TnFLjjlvFV6qOEOCEnCOFmuRLNUbfEroOifzl.jpg
HTTP 200
Content-Type: image/jpeg
```

#### Celah Pembersihan

- `php artisan foto:pindahkan-ke-privat --jalankan` hanya memindahkan file yang **dirujuk** tabel `laporan_fotos`; file orphan tidak ikut dipindahkan.
- `php artisan storage:bersihkan-yatim --hapus` hanya menghapus pada target:
  - `disk=local, folder=laporan`
  - `disk=public, folder=perumahan`

  (lihat `app/Console/Commands/BersihkanFileYatim.php:34–36`)

  Folder `public/laporan` hanya **dilaporkan**, tidak pernah dihapus (`BersihkanFileYatim.php:155–174`, dengan komentar eksplisit "Sisa foto laporan di disk publik (tidak dihapus otomatis)").

Akibatnya, file orphan di `public/laporan` akan tetap tersaji publik tanpa batas waktu dan tidak dibersihkan oleh perintah maintenance yang ada.

#### Dampak

- Pada instalasi yang pernah memakai versi lama (foto di disk publik), foto bukti laporan warga — termasuk foto bangunan liar dan kerusakan — tetap dapat diunduh siapa pun yang memiliki URL-nya, permanen dan tanpa kedaluwarsa.
- Nama file acak (32 karakter) membuat enumerasi tidak praktis, sehingga dampak dibatasi pada kebocoran URL (link lama, cache, referrer, atau arsip).
- Pada instance ini dampaknya kecil (3 file orphan), tetapi mekanismenya akan berulang di setiap upgrade dari versi lama.

#### Rekomendasi

1. Jalankan `php artisan foto:pindahkan-ke-privat --jalankan`, verifikasi, lalu hapus isi `storage/app/public/laporan/` (termasuk subfolder `perbaikan/`).
2. Tambahkan opsi pada `storage:bersihkan-yatim` untuk menghapus orphan di `public/laporan` setelah masa tenggang, atau tambahkan aturan Apache/nginx yang mengembalikan 404 untuk `/storage/laporan/*`.
3. Jalankan `php artisan produksi:periksa` setiap selesai deploy untuk memastikan konfigurasi penyimpanan sesuai.
4. Pertahankan `LaporanFoto::DISK = 'local'` dan pengecekan kepemilikan pada rute penyaji foto.

---

### F-03 — Dependensi dengan 6 Advisory CVE Belum Ditambal

**Tingkat:** Rendah
**CVSS 3.1:** `AV:N/AC:H/PR:N/UI:N/S:U/C:L/I:N/A:N` → **3.1** (bergantung konfigurasi produksi)
**Kategori:** Vulnerable Dependency

#### Hasil `composer audit`

```
Found 6 security vulnerability advisories affecting 4 packages.
```

| Paket | Versi terpasang | Diperbaiki di | CVE | Ringkas |
|---|---|---|---|---|
| `laravel/framework` | 12.69.2 | ≥ 12.71.0 | CVE-2026-128083 | Task Output Injection — Concurrency Process (low) |
| `symfony/http-kernel` | 7.4.23 | 7.4.24 | CVE-2026-133743 | Forwarded header memengaruhi URL `asset()`/`absolute_url()` |
| `symfony/routing` | 7.4.23 | 7.4.24 | CVE-2026-133746 | UrlGenerator dapat menghasilkan URL ke host lain |
| `symfony/routing` | 7.4.23 | 7.4.24 | CVE-2026-133754 | Host placeholder dapat mengarahkan URL ke host lain |
| `symfony/mailer` | 7.4.22 | 7.4.24 | CVE-2026-133751 | `require_tls` dapat dilewati lewat MITM |
| `symfony/mailer` | 7.4.22 | 7.4.24 | CVE-2026-133755 | Mailer mempercayai balasan yang disuntikkan setelah STARTTLS |

#### Analisis Keterpaparan

- **`symfony/routing`** — aplikasi tidak memakai placeholder `{host}` pada definisi rute, sehingga kedua CVE ini tidak terjangkau.
- **`symfony/http-kernel`** — `bootstrap/app.php` hanya mempercayai header `X-Forwarded-For`, `X-Forwarded-Port`, dan `X-Forwarded-Proto` (bukan `X-Forwarded-Host`), dan `TrustHosts` aktif di produksi melalui `app/Support/HostTepercaya.php`. Pembelokan host untuk URL generation karenanya sudah dimitigasi. CVE ini tetap relevan sebagai defense-in-depth karena menyangkut pembentukan URL absolut (mis. tautan reset password).
- **`symfony/mailer`** — saat ini `MAIL_MAILER=log`, sehingga jalur SMTP tidak aktif. Begitu SMTP + STARTTLS diaktifkan untuk reset password, kedua CVE ini menjadi relevan (penyerang pada jalur jaringan dapat melakukan MITM).
- **`laravel/framework`** — fitur `Concurrency` tidak digunakan aplikasi.

Kesimpulan: **belum ada bukti exploitasi pada konfigurasi saat ini**, tetapi paket yang rentan sebaiknya tetap diperbarui.

#### Rekomendasi

1. Perbarui dependensi:
   ```
   composer update laravel/framework symfony/* --with-dependencies
   php artisan test
   ```
2. Target minimal: `laravel/framework` ≥ 12.71.0 dan `symfony/*` ≥ 7.4.24.
3. Tambahkan `composer audit` ke pipeline CI agar advisory baru terdeteksi otomatis.

---

### F-04 — Catatan Pengerasan Konfigurasi Produksi

**Tingkat:** Informasi

Temuan-temuan di bawah ini bukan kerentanan yang dapat dieksploitasi saat ini, tetapi perlu dipastikan sebelum/selama produksi. Sebagian sudah tercakup oleh perintah `php artisan produksi:periksa`.

| # | Item | Lokasi | Risiko | Tindakan |
|---|---|---|---|---|
| 1 | Cookie sesi tanpa flag `Secure` secara default | `config/session.php:172` | Sesi dapat terkirim lewat HTTP bila situs juga dapat diakses via HTTP | Set `SESSION_SECURE_COOKIE=true` saat `APP_URL` sudah `https://` |
| 2 | Tidak ada Content-Security-Policy | `app/Http/Middleware/SecurityHeaders.php:32` | Tidak ada lapisan mitigasi tambahan bila XSS muncul | Disengaja karena masih ada script/style inline; aktifkan setelah refaktor |
| 3 | Turnstile opsional | `config/services.php`, `app/Support/TurnstileKonfigurasi.php` | Tanpa CAPTCHA, `/lapor` hanya dijaga honeypot + throttle `10/menit`, `30/hari` per IP; spam foto dapat membebani disk | Isi kunci Turnstile di produksi |
| 4 | Pencabutan sesi hanya bekerja pada driver `database` | `app/Support/SesiPengguna.php` | Bila `SESSION_DRIVER` diubah, sesi lama tidak tercabut saat password berubah/nonaktif | Pertahankan `SESSION_DRIVER=database` |
| 5 | `APP_DEBUG=true` pada `.env.example` | `.env.example` | Stack trace + variabel environment bocor bila produksi lupa dikonfigurasi | Jalankan `produksi:periksa`; pastikan `APP_DEBUG=false` |
| 6 | `TRUSTED_PROXIES=127.0.0.1,::1` | `.env` / `.env.example` | Bila proxy di host yang sama meneruskan XFF dari klien apa adanya, IP dapat dipalsukan untuk melewati throttle | Pastikan proxy meng-*append* `X-Forwarded-For`, bukan meneruskan nilai klien |

Catatan tambahan: header `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, dan HSTS (saat HTTPS + produksi) sudah diterapkan dengan benar.

---

## 4. Kontrol Keamanan yang Sudah Baik

Bagian ini dicatat agar tidak "diperbaiki" tanpa alasan dan agar menjadi baseline saat ada perubahan kode.

### 4.1 Otorisasi

- Area admin dilindungi `auth` + `active` + `tanpa-cache`.
- Aksi destruktif (hapus laporan, hapus perumahan, hapus wilayah, kelola pengguna) memakai `role:admin` + `simpan-tujuan-konfirmasi` + `password.confirm` (timeout 900 detik).
- `tests/Feature/Keamanan/OtorisasiRouteAdminTest.php` memaksa setiap rute admin baru diklasifikasikan (daftar putih petugas atau `role:admin`), sehingga mencegah *vertical privilege escalation* akibat rute baru yang lupa diberi middleware.
- `EnsureUserHasRole` memakai perbandingan ketat (`in_array(..., true)`).
- Admin terakhir tidak dapat dihapus atau diturunkan rolenya; admin tidak dapat menonaktifkan/menghapus akunnya sendiri.

### 4.2 Foto & Upload

- `LaporanFoto::DISK = 'local'` — foto laporan privat.
- Rute penyaji foto memeriksa `$foto->laporan_id === $laporan->id` dan menolak path yang mengandung `..`, serta mengirim `Cache-Control: private, no-store` + `nosniff`.
- Hapus foto perbaikan memeriksa kepemilikan laporan **dan** tipe foto, sehingga foto bukti warga tidak dapat dihapus lewat rute tersebut.
- Validasi upload: `image`, `mimes:jpg,jpeg,png,webp`, `max:5120`, `dimensions:max_width=6000,max_height=6000`.
- `FotoBersih` melakukan re-encode (membuang EXIF dan mencegah polyglot/webshell).
- File yatim dibersihkan saat transaksi gagal.

### 4.3 Autentikasi & Sesi

- `session()->regenerate()` setelah login berhasil (anti session fixation).
- Pesan gagal login generik; akun nonaktif diperlakukan sama dengan kredensial salah.
- Akun bawaan `@perumahan.test` diblokir di produksi.
- Kebijakan password: minimal 12 karakter, huruf besar/kecil, dan angka.
- Reset password: pesan generik (tidak membocorkan email terdaftar), throttled 5/menit, token sekali pakai, notifikasi kustom memakai origin dari `APP_URL` (bukan Host header).
- Sesi dicabut saat password diganti atau akun dinonaktifkan (`SesiPengguna::cabut`), dengan pengecualian sesi admin yang sedang mengganti password sendiri.
- `logout` memakai POST + CSRF dan menginvalidasi sesi.

### 4.4 Input & Output

- Seluruh output Blade memakai escaping otomatis; satu-satunya `{!! !!}` adalah `$spinner` pada `resources/views/components/button.blade.php` yang bukan input pengguna.
- Query memakai query builder/binding; `LIKE` di-escape melalui `FilterQuery::likeAman`; filter kolom memakai whitelist.
- Mass assignment dicegah dengan hanya menyimpan array hasil `validated()`.
- Ekspor Word/cetak meng-escape konten dan memakai `Content-Disposition: attachment`.

### 4.5 Infrastruktur & Header

- `TrustHosts` aktif di produksi (hanya host dari `APP_URL` + `TRUSTED_HOSTS`).
- `TrustProxies` **tidak** mempercayai `X-Forwarded-Host`.
- Header keamanan konsisten pada halaman normal, error, dan 404.
- Throttle publik: `lapor` 10/menit + 30/hari, `cek-laporan` 10/menit + 100/hari, `publik` 120/menit, `geojson` 60/menit.
- Honeypot pada form laporan dan pencarian tiket.
- Kode tiket: prefix + tanggal + 8 karakter acak dari alfabet 29 karakter (± 2^39 kombinasi) — tidak dapat dienumerasi.
- `public/robots.txt` tidak membocorkan path sensitif; halaman status tiket memakai `noindex` + `no-store`.

---

## 5. Pengujian yang Tidak Menemukan Masalah

| Kategori | Hasil |
|---|---|
| SQL Injection | Tidak ditemukan — seluruh input memakai binding; `LIKE` di-escape; tidak ada `whereRaw` dengan input pengguna |
| Stored/Reflected XSS | Tidak ditemukan — escaping Blade menyeluruh, termasuk halaman cetak dan ekspor Word |
| IDOR foto laporan | Tidak ditemukan — guard kepemilikan dan tipe foto berfungsi |
| Mass assignment | Tidak ditemukan — hanya field tervalidasi yang disimpan |
| Open redirect | Tidak ditemukan — `intended` selalu same-host; tujuan konfirmasi password memakai `fullUrl()` yang tervalidasi TrustHosts |
| CSRF | Tidak ditemukan — seluruh aksi state-changing memakai POST/PUT/DELETE + token |
| Session fixation | Tidak ditemukan — sesi diregenerasi saat login |
| Enumerasi user via reset password | Tidak terbukti — pesan generik; selisih waktu hanya ±10 ms setelah warm-up (tidak reliabel) |
| CSV/formula injection | Tidak berlaku — tidak ada ekspor data pengguna; template statis |
| RCE via upload | Tidak ditemukan — validasi MIME + re-encode GD + disk privat |
| SSRF | Tidak ditemukan — satu-satunya outbound request adalah verifikasi Turnstile |
| Deserialisasi | Tidak ditemukan — tidak ada `unserialize` pada input |
| Brute force login | Dibatasi (namun lihat F-01 untuk efek sampingnya) |

---

## 6. Batasan Audit

1. Pengujian dilakukan pada instance lokal (`APP_ENV=local`, `MAIL_MAILER=log`, database pengembangan), bukan produksi. Konfigurasi produksi (HTTPS, SMTP, Turnstile, reverse proxy) hanya dianalisis dari kode dan dokumentasi.
2. F-02 bergantung pada kondisi disk instalasi. Pada instance ini dampaknya kecil (3 file orphan), tetapi mekanismenya nyata untuk instalasi hasil upgrade.
3. Audit ini bersifat *grey-box*: kode sumber tersedia, tetapi tidak ada akses ke server produksi, log, atau konfigurasi infrastruktur.
4. Tidak dilakukan pengujian beban/DoS berskala besar; F-01 dibuktikan secara fungsional (5 + 1 request).
5. Tidak ada file kode aplikasi yang diubah selama audit. Satu-satunya file baru adalah dokumen ini.

---

## 7. Lampiran — Perintah Verifikasi

```bash
# 1. Audit dependensi
composer audit --format=plain

# 2. Jalankan seluruh test (termasuk test keamanan)
php artisan test

# 3. Checklist konfigurasi produksi
php artisan produksi:periksa

# 4. Migrasi foto lama ke disk privat (simulasi, lalu eksekusi)
php artisan foto:pindahkan-ke-privat
php artisan foto:pindahkan-ke-privat --jalankan

# 5. Deteksi file yatim (tidak menghapus tanpa --hapus)
php artisan storage:bersihkan-yatim
php artisan storage:bersihkan-yatim --hapus

# 6. Cek duplikat data perumahan
php artisan perumahan:cek-duplikat
```

### Checklist rilis produksi

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `SESSION_DRIVER=database`
- [ ] `TRUSTED_PROXIES` hanya berisi IP proxy sebenarnya (bukan `*`)
- [ ] `TRUSTED_HOSTS` diisi bila ada domain tambahan
- [ ] Kunci Turnstile terisi (site key + secret)
- [ ] `MAIL_MAILER` terkonfigurasi (bukan `log`)
- [ ] `php artisan produksi:periksa` tanpa status KRITIS
- [ ] `storage/app/public/laporan/` kosong; foto lama sudah dipindah ke disk privat
- [ ] `composer audit` bersih atau setiap advisory sudah ditriase

---

## 8. Referensi

- OWASP Top 10 2021 — A01 Broken Access Control, A04 Insecure Design, A05 Security Misconfiguration, A06 Vulnerable and Outdated Components
- OWASP Authentication Cheat Sheet — *Account Lockout* dan *Rate Limiting*
- CWE-307, CWE-799, CWE-552, CWE-200
- CVSS v3.1 Specification

---

*Dokumen ini dihasilkan dari audit keamanan dan tidak mengubah kode maupun logika aplikasi.*
