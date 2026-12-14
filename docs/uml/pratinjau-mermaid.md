# Pratinjau Diagram (Mermaid)

Pratinjau cepat agar diagram langsung terlihat di GitHub / markdown preview.
Versi UML lengkap ada di file `.puml` pada folder ini.

---

## 1a. Use Case — User

```mermaid
flowchart LR
  W["User (Warga / Publik)"]

  subgraph SYS["Sistem Informasi Data Perumahan"]
    direction TB

    subgraph PUB["Portal Publik (tanpa login)"]
      U1["Lihat beranda & statistik"]
      U2["Cari & filter perumahan"]
      U3["Lihat detail perumahan"]
      U4["Lihat peta sebaran"]
      U5["Akses GeoJSON"]
      U6["Kirim laporan warga"]
      U6A["Lampirkan foto bukti"]
      U7["Cek status laporan"]
    end
  end

  W --> U1
  W --> U2
  W --> U3
  W --> U4
  W --> U5
  W --> U6
  W --> U7

  U6 -. include .-> U6A
```

---

## 1b. Use Case — Admin

```mermaid
flowchart LR
  A["Admin (Administrator & Petugas)"]
  C["Scheduler (cron)"]

  subgraph SYS["Sistem Informasi Data Perumahan"]
    direction TB

    subgraph AUTH["Autentikasi"]
      U10["Login"]
      U11["Lupa / reset password"]
      U12["Konfirmasi password"]
      U13["Logout"]
    end

    subgraph ADM["Area Admin"]
      U20["Dashboard statistik"]
      U21["Kelola perumahan"]
      U22["Impor CSV / Excel"]
      U23["Peta & koordinat"]
      U24["Kelola master wilayah"]
      U25["Kelola laporan warga"]
      U26["Unggah foto perbaikan"]
      U27["Cetak / unduh Word"]
      U28["Lihat foto laporan privat"]
      U29["Kelola pengguna"]
      U30["Hapus data"]
    end

    subgraph OPS["Pemeliharaan"]
      U40["Hapus laporan kedaluwarsa"]
      U41["Periksa produksi / bersihkan file yatim"]
    end
  end

  A --> U10
  A --> U20
  A --> U21
  A --> U22
  A --> U23
  A --> U24
  A --> U25
  A --> U26
  A --> U27
  A --> U28
  A --> U29
  A --> U13

  C --> U40

  U21 -. extend .-> U23
  U25 -. extend .-> U26
  U25 -. extend .-> U27
  U21 -. extend .-> U30
  U25 -. extend .-> U30
  U24 -. extend .-> U30

  U30 -. include .-> U12
  U29 -. include .-> U12
  U13 -. include .-> U10
```

> Admin mencakup Administrator dan Petugas. Petugas dapat menambah/mengubah
> data dan mengunggah foto perbaikan, tetapi tidak dapat menghapus data.

---

## 2. Activity — Alur Utama

```mermaid
flowchart TD
  S([Mulai]) --> B[Buka aplikasi]
  B --> C{Sudah login?}

  C -- Tidak --> D[Portal Publik]
  D --> D1[Beranda, cari & filter perumahan]
  D --> D2[Peta sebaran / GeoJSON]
  D --> D3[Isi form laporan warga]
  D3 --> D4[Kirim laporan + foto]
  D4 --> D5[Terima kode tiket]
  D --> D6[Cek status via kode tiket]

  C -- Ya --> E[Dashboard Admin]
  E --> E1[Kelola data perumahan]
  E --> E2[Kelola laporan warga]
  E --> E3[Kelola master wilayah]
  E --> E4[Kelola pengguna - admin saja]

  D1 --> F([Selesai])
  D2 --> F
  D5 --> F
  D6 --> F
  E1 --> F
  E2 --> F
  E3 --> F
  E4 --> F
```

---

## 3. Activity — Siklus Laporan Warga

```mermaid
flowchart TD
  A([Warga isi form /lapor]) --> B[Kirim laporan + maks. 3 foto]
  B --> C{Honeypot terisi?}
  C -- Ya --> C1[Balas sukses palsu<br/>tanpa menyimpan] --> Z([Selesai])
  C -- Tidak --> D{Validasi + Turnstile valid?}
  D -- Tidak --> D1[Tampilkan error] --> Z
  D -- Ya --> E[Re-encode foto + hapus EXIF]
  E --> F[Transaksi DB:<br/>simpan laporan + foto]
  F --> G{Transaksi gagal?}
  G -- Ya --> G1[Hapus file yatim + error] --> Z
  G -- Tidak --> H[Buat kode tiket<br/>LPR / PGN / BLR]
  H --> I[Petugas login & buka laporan]
  I --> J[Ubah status + catatan]
  J --> K[Catat LaporanRiwayat]
  K --> L{Status selesai?}
  L -- Ya --> L1[Set selesai_pada]
  L -- Tidak --> L2[Kosongkan selesai_pada]
  L1 --> M[Hapus cache dashboard]
  L2 --> M
  M --> N{Warga cek kode tiket?}
  N -- Ya --> N1[Tampilkan status & riwayat<br/>tanpa foto] --> Z
  N -- Tidak --> O[Scheduler tiap jam]
  O --> P{LAPORAN_HAPUS_OTOMATIS_SEJAK kosong?}
  P -- Ya --> P1[Fail-closed: batalkan] --> Z
  P -- Tidak --> Q[Hapus laporan selesai kedaluwarsa<br/>kecuali jangan_hapus_otomatis]
  Q --> R[Hapus file foto privat] --> Z
```

---

## 4. State Machine — Status Laporan

```mermaid
stateDiagram-v2
  [*] --> Baru : laporan dibuat
  Baru --> Diproses : mulai ditangani
  Baru --> Ditolak : tidak valid
  Diproses --> Selesai : penanganan selesai
  Diproses --> Ditolak : tidak dapat ditangani
  Selesai --> Diproses : dibuka kembali
  Ditolak --> Diproses : ditinjau ulang
  Selesai --> [*] : hapus otomatis / manual
  Ditolak --> [*] : hapus manual
  Baru --> [*] : hapus manual
  Diproses --> [*] : hapus manual

  note right of Selesai
    selesai_pada diisi sekali.
    Auto-delete setelah N hari bila
    jangan_hapus_otomatis = false.
  end note
```

---

## 5. Class Diagram — Model Domain

```mermaid
classDiagram
  direction LR

  class User {
    +bigint id
    +string name
    +string username
    +string email
    +string role
    +boolean is_active
    +string jabatan
    +string password
    +isAdmin() bool
  }

  class Kecamatan {
    +bigint id
    +string kode
    +string nama
    +string kabupaten_kota
    +kelurahans() HasMany
    +perumahans() HasManyThrough
  }

  class Kelurahan {
    +bigint id
    +bigint kecamatan_id
    +string kode
    +string nama
    +string kode_pos
    +kecamatan() BelongsTo
    +perumahans() HasMany
  }

  class Perumahan {
    +bigint id
    +string nama
    +string pengembang
    +bigint kelurahan_id
    +string status
    +decimal luas_lahan
    +int jumlah_unit
    +decimal latitude
    +decimal longitude
    +int tahun_selesai
    +string foto_path
    +kelurahan() BelongsTo
    +psu() HasMany
    +tipeUnits() HasMany
    +laporans() HasMany
    +scopeFilter(filters) Builder
    +featureCollection() array
  }

  class PsuPerumahan {
    +bigint id
    +bigint perumahan_id
    +string jenis
    +decimal jumlah
    +string satuan
    +string kondisi
    +perumahan() BelongsTo
  }

  class TipeUnit {
    +bigint id
    +bigint perumahan_id
    +string tipe
    +int jumlah_unit
    +decimal luas_tanah
    +decimal luas_bangunan
    +perumahan() BelongsTo
  }

  class Laporan {
    +bigint id
    +string kode
    +string jenis
    +bigint perumahan_id
    +bigint kelurahan_id
    +bigint psu_perumahan_id
    +string nama_pelapor
    +string judul
    +string status
    +string tingkat
    +datetime selesai_pada
    +boolean jangan_hapus_otomatis
    +bigint ditangani_oleh
    +fotos() HasMany
    +riwayats() HasMany
    +scopeJatuhTempoHapus() Builder
    +buatKode(jenis) string
    +hapusPermanen() void
  }

  class LaporanFoto {
    +bigint id
    +bigint laporan_id
    +string path
    +string tipe
    +string keterangan
    +bigint diunggah_oleh
    +laporan() BelongsTo
    +pengunggah() BelongsTo
  }

  class LaporanRiwayat {
    +bigint id
    +bigint laporan_id
    +bigint user_id
    +string status_lama
    +string status_baru
    +string catatan
    +created_at datetime
  }

  Kecamatan "1" --> "1..*" Kelurahan : memiliki
  Kelurahan "1" --> "0..*" Perumahan : menaungi
  Perumahan "1" *-- "0..*" PsuPerumahan : memiliki
  Perumahan "1" *-- "0..*" TipeUnit : memiliki
  Perumahan "1" *-- "0..*" Laporan : dilaporkan
  Kelurahan "1" --> "0..*" Laporan : lokasi
  PsuPerumahan "1" --> "0..*" Laporan : objek rusak
  Laporan "1" *-- "0..*" LaporanFoto : memiliki
  Laporan "1" *-- "0..*" LaporanRiwayat : mencatat
  User "1" --> "0..*" Laporan : menangani
  User "1" --> "0..*" LaporanFoto : mengunggah
  User "1" --> "0..*" LaporanRiwayat : mengubah status
```

---

## 6. Sequence — Warga Mengirim Laporan

```mermaid
sequenceDiagram
  autonumber
  actor W as Warga
  participant B as Browser
  participant R as Route + throttle
  participant Q as StoreLaporanRequest
  participant C as LaporanController
  participant F as FotoBersih
  participant D as Disk privat
  participant DB as Database

  W->>B: GET /lapor
  B->>R: request
  R->>C: create()
  C-->>B: form laporan
  B-->>W: tampilkan form

  W->>B: isi data + foto + kirim
  B->>R: POST /lapor
  R->>Q: validasi (honeypot, Turnstile, aturan per jenis)
  alt data tidak valid
    Q-->>B: 422 + pesan error
  else data valid
    Q->>C: store()
    alt field honeypot terisi
      C-->>B: redirect "sukses" (tanpa simpan)
    else bukan bot
      loop setiap foto
        C->>F: simpan(file)
        F->>D: re-encode + hapus EXIF + put
        D-->>C: path
      end
      C->>DB: BEGIN
      C->>DB: INSERT laporan (kode, status baru)
      C->>DB: INSERT laporan_fotos
      alt gagal
        DB-->>C: exception
        C->>D: hapus file yatim
        C-->>B: error
      else sukses
        C->>DB: COMMIT
        C-->>B: redirect + kode tiket
        B-->>W: tampilkan kode LPR / PGN / BLR
      end
    end
  end
```

---

## 7. Sequence — Login Admin

```mermaid
sequenceDiagram
  autonumber
  actor U as Petugas / Admin
  participant B as Browser
  participant C as AuthController
  participant RL as RateLimiter
  participant G as Auth Guard
  participant S as Session
  participant DB as Database

  U->>B: GET /login
  B->>C: showLogin()
  C-->>B: form login

  U->>B: username + password
  B->>C: POST /login
  C->>C: normalisasi username + validasi
  C->>RL: cek 5 percobaan / menit (username + IP)
  alt kena batas
    RL-->>C: tooManyAttempts
    C-->>B: 422 "Terlalu banyak percobaan"
  else lanjut
    C->>RL: cek 5 percobaan / menit (username saja)
    C->>G: attempt(username, password, is_active)
    G->>DB: SELECT user
    alt kredensial salah / nonaktif
      G-->>C: false
      C->>RL: hit(kunci)
      C-->>B: 422 pesan generik
    else benar
      G-->>C: true
      alt akun bawaan @perumahan.test di produksi
        C->>G: logout()
        C->>S: invalidate + regenerate token
        C-->>B: 422 pesan generik
      else akun valid
        C->>RL: clear(kunci)
        C->>S: regenerate()
        C-->>B: redirect /admin/dashboard
      end
    end
  end
```

---

## 8. Component — Arsitektur

```mermaid
flowchart LR
  subgraph BR["Browser"]
    WP["Portal Publik<br/>Blade + publik.js"]
    WA["Area Admin<br/>Blade + admin.js"]
  end

  subgraph LV["Laravel 12"]
    RT["Routes<br/>web + publik + auth + admin"]
    MW["Middleware<br/>SecurityHeaders, auth, active,<br/>role, tanpa-cache, throttle"]
    CP["Controllers Publik"]
    CA["Controllers Admin"]
    RQ["Form Requests + Rules"]
    SV["Services<br/>Dashboard, Import, Peta"]
    MD["Eloquent Models"]
    SP["Support<br/>FilterQuery, FotoBersih, dll"]
    VW["Blade Views"]
    CM["Console Commands + Scheduler"]
  end

  DB[("MySQL")]
  DP[("Disk publik<br/>foto perumahan")]
  DR[("Disk privat<br/>foto laporan")]
  TS["Cloudflare Turnstile"]
  CDN["OSM Tiles / CDN"]

  WP --> RT
  WA --> RT
  RT --> MW
  MW --> CP
  MW --> CA
  CP --> RQ
  CA --> RQ
  CP --> MD
  CA --> MD
  CP --> SV
  CA --> SV
  SV --> MD
  CP --> SP
  CA --> SP
  CP --> VW
  CA --> VW
  MD --> DB
  CP --> DR
  CA --> DR
  CA --> DP
  CM --> MD
  CP -.-> TS
  WP -.-> CDN
```
