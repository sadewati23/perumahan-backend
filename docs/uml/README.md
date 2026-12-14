# Diagram UML — Sistem Informasi Data Perumahan

Kumpulan diagram UML yang diturunkan langsung dari kode project ini
(Laravel 12): `routes/`, `app/Http/`, `app/Models/`, `app/Services/`,
`app/Console/Commands/`, dan `database/migrations/`.

Sumber kebenaran ada di file `.puml` (PlantUML). Pratinjau Mermaid tersedia di
[`pratinjau-mermaid.md`](pratinjau-mermaid.md) agar bisa langsung dirender di
GitHub/VS Code tanpa tool tambahan.

## Daftar Diagram

| No | File PlantUML | Hasil render (SVG) | Jenis UML | Isi |
| --- | --- | --- | --- | --- |
| 01a | [`01a-use-case-user.puml`](01a-use-case-user.puml) | [SVG](svg/01a-use-case-user.svg) | Use Case | Aktor User (warga/publik) & use case portal publik |
| 01b | [`01b-use-case-admin.puml`](01b-use-case-admin.puml) | [SVG](svg/01b-use-case-admin.svg) | Use Case | Aktor Admin (Administrator & Petugas), Scheduler & use case area admin |
| 02 | [`02-activity-alur-utama.puml`](02-activity-alur-utama.puml) | [SVG](svg/02-activity-alur-utama.svg) | Activity (flowchart) | Alur utama: portal publik vs area admin |
| 03 | [`03-activity-siklus-laporan.puml`](03-activity-siklus-laporan.puml) | [SVG](svg/03-activity-siklus-laporan.svg) | Activity (flowchart) | Siklus laporan warga: kirim → tangani → cek → hapus otomatis |
| 04 | [`04-state-laporan.puml`](04-state-laporan.puml) | [SVG](svg/04-state-laporan.svg) | State Machine | Perpindahan status laporan `baru → diproses → selesai/ditolak` |
| 05 | [`05-class-domain.puml`](05-class-domain.puml) | [SVG](svg/05-class-domain.svg) | Class | 9 model Eloquent, atribut, method kunci, dan relasi |
| 06 | [`06-component-arsitektur.puml`](06-component-arsitektur.puml) | [SVG](svg/06-component-arsitektur.svg) | Component | Lapisan rute → middleware → controller → service → model → storage |
| 07 | [`07-sequence-kirim-laporan.puml`](07-sequence-kirim-laporan.puml) | [SVG](svg/07-sequence-kirim-laporan.svg) | Sequence | Warga mengirim laporan + foto (honeypot, validasi, transaksi) |
| 08 | [`08-sequence-login.puml`](08-sequence-login.puml) | [SVG](svg/08-sequence-login.svg) | Sequence | Login admin/petugas + dua lapis rate limit + sesi |
| 09 | [`09-sequence-impor-perumahan.puml`](09-sequence-impor-perumahan.puml) | [SVG](svg/09-sequence-impor-perumahan.svg) | Sequence | Impor CSV/Excel all-or-nothing + invalidasi cache |
| 10 | [`10-deployment.puml`](10-deployment.puml) | [SVG](svg/10-deployment.svg) | Deployment | Topologi produksi: web server, PHP, MySQL, storage, cron, layanan luar |

Hasil render SVG tersimpan di folder [`svg/`](svg/) dan bisa langsung dibuka di
browser. File SVG dihasilkan dari `.puml`; bila diagram diubah, render ulang agar
keduanya tetap sinkron.

## Cara Melihat

**VS Code** — pasang ekstensi *PlantUML* (`jebbs.plantuml`), buka file `.puml`,
lalu `Alt+D` untuk pratinjau.

**Online** — buka <https://www.plantuml.com/plantuml/uml/>, tempel isi file.

**CLI** — bila Java + PlantUML tersedia:

```bash
java -jar plantuml.jar docs/uml/*.puml -tsvg
```

**Tanpa tool** — buka [`pratinjau-mermaid.md`](pratinjau-mermaid.md) di GitHub
atau markdown preview VS Code.

## Konvensi

- Nama kelas, atribut, dan istilah mengikuti kode asli (Bahasa Indonesia).
- `*--` pada diagram kelas = komposisi yang ditegakkan foreign key
  `cascadeOnDelete`; `-->` = relasi biasa.
- Tanda `?` pada atribut berarti nullable.
- Diagram state menampilkan alur yang wajar; controller secara teknis menerima
  semua kombinasi status, tetapi setiap perubahan dicatat di `laporan_riwayats`.
- Aktor `Scheduler (cron)` mewakili `schedule:run` yang menjalankan
  `laporan:hapus-kedaluwarsa` setiap jam.
