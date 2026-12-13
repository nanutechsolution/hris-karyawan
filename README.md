# HRIS Karyawan

> Kelola karyawan, absensi, cuti, dan penggajian

HRIS Karyawan adalah aplikasi pengelolaan SDM untuk perusahaan kecil-menengah: data karyawan per departemen dan jabatan, absensi check-in harian, pengajuan dan persetujuan cuti, serta pembuatan slip gaji per periode.

## Latar belakang & tujuan

Mengelola kehadiran, cuti, dan gaji lewat spreadsheet terpisah membuat rekap payroll rawan salah hitung dan persetujuan cuti tidak terdokumentasi. HRIS menyatukan ketiganya: gaji pokok dan tunjangan berasal dari jabatan, check-in tercatat sekali per hari, cuti berstatus jelas (Menunggu/Disetujui/Ditolak), dan slip gaji satu periode dibuat massal tanpa menggandakan data yang sudah ada.

## Target pengguna

Pemilik dan staf HR perusahaan/organisasi skala kecil-menengah, serta karyawan yang mengajukan cuti.

## Fitur utama

- Struktur organisasi sederhana: departemen dan jabatan dengan gaji pokok serta tunjangan per jabatan.
- Absensi check-in harian satu klik per karyawan dengan perlindungan anti check-in ganda pada hari yang sama.
- Pengajuan cuti (tahunan/sakit/penting/darurat) dengan alur persetujuan: Menunggu → Disetujui/Ditolak oleh HR.
- Pembuatan penggajian massal per periode dari gaji pokok + tunjangan jabatan; potongan dapat disesuaikan per slip.
- Dashboard HR: karyawan aktif, kehadiran hari ini, cuti menunggu persetujuan, dan total payroll bulan berjalan.
- Laporan kehadiran bulan berjalan dan payroll per departemen yang dapat dicetak.
- Modul Departemen: tambah, tampil daftar, cari, ubah, hapus data departemen. Unit kerja dalam perusahaan.
- Modul Jabatan: tambah, tampil daftar, cari, ubah, hapus data jabatan. Posisi beserta struktur gaji pokok dan tunjangan.
- Modul Karyawan: tambah, tampil daftar, cari, ubah, hapus data karyawan. Data pegawai aktif, cuti, dan keluar.
- Modul Absensi: tambah, tampil daftar, cari, ubah, hapus data absensi. Catatan kehadiran harian (check-in).
- Modul Cuti: tambah, tampil daftar, cari, ubah, hapus data pengajuan cuti. Pengajuan cuti karyawan dan status persetujuannya.
- Modul Penggajian: tambah, tampil daftar, cari, ubah, hapus data slip gaji. Slip gaji per karyawan per periode.
- Menu Absensi / Check-in (`?r=custom&c=absen`).
- Menu Persetujuan Cuti (`?r=custom&c=cuti`).
- Menu Penggajian (`?r=custom&c=gaji`).
- Laporan ringkasan semua data yang dapat dicetak dari browser (Ctrl+P).

## Teknologi

- PHP 8.4 (server aplikasi dan server bawaan `php -S`)
- PDO + SQLite (basis data lokal satu berkas, tanpa server basis data terpisah)
- HTML/CSS responsif (desktop & mobile), bahasa Indonesia.
- Pengujian otomatis: smoke test HTTP (`tests/smoke_test.py`) + screenshot browser asli (Playwright).

## Arsitektur

Aplikasi memakai pola MVC ringan: `public/index.php` adalah front controller/router, `modules/` berisi controller+view per domain (CRUD generik dan alur khusus), `core/` berisi layanan bersama (koneksi DB, keamanan, layout), dan data disimpan di SQLite melalui PDO. Pola ini sengaja dibuat tanpa dependensi eksternal agar instalasi sesederhana menjalankan `php -S`.

## Persyaratan sistem

- PHP 8.4+ dengan ekstensi PDO SQLite (`pdo_sqlite`) — atau Node.js 26+ untuk aplikasi Node.
- Browser modern (Chrome/Edge/Firefox). Tidak memerlukan server basis data terpisah dan tidak wajib memakai internet.

## Instalasi & menjalankan

```bash
php seed.php --force   # opsional: buat ulang database + data demo dari nol
php -S 127.0.0.1:8791 -t public
# buka http://127.0.0.1:8791
```
Database `database/app.sqlite` juga dibuat otomatis saat aplikasi pertama kali dibuka; `seed.php` dipakai bila ingin mengatur ulang ke data demo awal dari nol. Tidak ada `composer install` karena aplikasi tidak memakai dependensi eksternal.

## Akun demo awal

| Username | Kata sandi awal | Peran | Nama |
|---|---|---|---|
| `admin` | `admin123` | HR / Admin | Rina HRD |
| `staff` | `staff123` | Karyawan | Dedi Karyawan |

> Kata sandi di atas adalah kata sandi demo awal. Ganti sebelum dipakai dengan data nyata.

## Konfigurasi environment

Lihat `.env.example`. Aplikasi SQLite berjalan tanpa konfigurasi wajib; berkas `.env` tidak diperlukan untuk menjalankan demo. Jangan pernah meng-commit berkas `.env` atau kredensial nyata.

## Database setup

Skema dibuat otomatis saat pertama kali aplikasi dibuka (atau jalankan `php seed.php --force`). Struktur tabel:

Tabel `users`: `id`, `username` (unik), `password_hash`, `name`, `role`, `created_at`.
- `departemen` — Departemen: `id`, `nama` (text), `kepala` (text), `created_at`, `updated_at`.
- `jabatan` — Jabatan: `id`, `nama` (text), `gaji_pokok` (money), `tunjangan` (money), `created_at`, `updated_at`.
- `karyawan` — Karyawan: `id`, `nama` (text), `departemen_id` (ref), `jabatan_id` (ref), `tanggal_masuk` (date), `telepon` (text), `status` (options), `created_at`, `updated_at`.
- `absensi` — Absensi: `id`, `karyawan_id` (ref), `tanggal` (date), `jam_masuk` (text), `keterangan` (text), `created_at`, `updated_at`.
- `cuti` — Cuti: `id`, `karyawan_id` (ref), `jenis` (options), `tanggal_mulai` (date), `tanggal_selesai` (date), `alasan` (textarea), `status` (options), `created_at`, `updated_at`.
- `penggajian` — Penggajian: `id`, `karyawan_id` (ref), `periode` (text), `gaji_pokok` (money), `tunjangan` (money), `potongan` (money), `total` (money), `created_at`, `updated_at`.

Relasi antar tabel memakai foreign key logis pada field bertipe `ref` (mis. produk → kategori). Detail skema lengkap ada di `docs/Technical-Documentation.pdf`.

## Cara menggunakan (ringkas)

1. Buka aplikasi, masuk dengan akun demo di atas.
2. Mulai dari Dashboard untuk melihat ringkasan.
3. Kelola data lewat menu modul di sidebar; gunakan kotak pencarian untuk menyaring daftar.
4. Cetak laporan dari menu Laporan dengan tombol Cetak / Ctrl+P pada browser.

Panduan lengkap per fitur ada di `docs/User-Manual.pdf`.

## Testing

```bash
# terminal 1: jalankan server (sesuai bagian Instalasi)
# terminal 2:
python tests/smoke_test.py 8791
```

Smoke test memeriksa: akses tanpa login ditolak, kata sandi salah ditolak, login berhasil, dashboard tampil, tambah/ubah/hapus data pada modul utama, dan logout mengakhiri sesi. Hasil terakhir tersimpan di `tests/results.json`.

## Struktur direktori

```
public/index.php      front controller (router + halaman login)
public/assets/style.css  tema tampilan (warna utama per aplikasi)
core/db.php           koneksi PDO SQLite, skema, dan seed awal
core/config.php       konfigurasi aplikasi & definisi modul
core/helpers.php      escaping, CSRF, flash message, format Rupiah/tanggal
core/layout.php       sidebar, topbar, kartu statistik
modules/generic.php   CRUD generik (daftar/cari/tambah/ubah/hapus + laporan)
modules/dashboard.php dashboard khusus aplikasi ini
modules/custom.php    alur bisnis khusus aplikasi ini (bila ada)
seed.php              buat ulang database demo (CLI)
tests/                smoke_test.py + config.json + results.json
docs/screenshots/     screenshot aplikasi yang benar-benar berjalan
docs/*.pdf            user manual & dokumentasi teknis
spec.json             definisi produk (modul, field, pengguna demo)
database/             app.sqlite (dibuat otomatis, tidak di-commit)
```

## Screenshot

![01-login.png](docs/screenshots/01-login.png)
![02-dashboard.png](docs/screenshots/02-dashboard.png)
![03-departemen.png](docs/screenshots/03-departemen.png)
![04-jabatan.png](docs/screenshots/04-jabatan.png)
![05-karyawan.png](docs/screenshots/05-karyawan.png)
![06-absensi.png](docs/screenshots/06-absensi.png)
![07-cuti.png](docs/screenshots/07-cuti.png)
![08-penggajian.png](docs/screenshots/08-penggajian.png)
![09-absen.png](docs/screenshots/09-absen.png)
![10-cuti.png](docs/screenshots/10-cuti.png)
![11-gaji.png](docs/screenshots/11-gaji.png)
![12-form-tambah.png](docs/screenshots/12-form-tambah.png)
![13-laporan.png](docs/screenshots/13-laporan.png)
![99-mobile-dashboard.png](docs/screenshots/99-mobile-dashboard.png)

## Batasan yang diketahui

- P
- e
- r
- h
- i
- t
- u
- n
- g
- a
- n
-  
- p
- a
- y
- r
- o
- l
- l
-  
- b
- e
- r
- s
- i
- f
- a
- t
-  
- d
- a
- s
- a
- r
-  
- (
- g
- a
- j
- i
-  
- p
- o
- k
- o
- k
-  
- +
-  
- t
- u
- n
- j
- a
- n
- g
- a
- n
-  
- −
-  
- p
- o
- t
- o
- n
- g
- a
- n
-  
- m
- a
- n
- u
- a
- l
- )
-  
- d
- a
- n
-  
- b
- e
- l
- u
- m
-  
- m
- e
- n
- c
- a
- k
- u
- p
-  
- p
- a
- j
- a
- k
-  
- p
- e
- n
- g
- h
- a
- s
- i
- l
- a
- n
- ,
-  
- l
- e
- m
- b
- u
- r
-  
- o
- t
- o
- m
- a
- t
- i
- s
- ,
-  
- a
- t
- a
- u
-  
- B
- P
- J
- S
- .
-  
- P
- e
- r
- h
- i
- t
- u
- n
- g
- a
- n
-  
- f
- i
- n
- a
- l
-  
- t
- e
- t
- a
- p
-  
- m
- e
- n
- g
- i
- k
- u
- t
- i
-  
- k
- e
- b
- i
- j
- a
- k
- a
- n
-  
- p
- e
- r
- u
- s
- a
- h
- a
- a
- n
- .

## Status proyek

- Status: **berfungsi penuh untuk skala kecil-menengah** (MVP produksi ringan). Teruji dengan smoke test otomatis dan diverifikasi lewat screenshot aplikasi yang benar-benar berjalan.
- Dokumentasi: `docs/User-Manual.pdf` dan `docs/Technical-Documentation.pdf`.

## Lisensi

Penggunaan dan modifikasi bebas untuk keperluan internal dan pengembangan lanjutan. Sertakan atribusi bila didistribusikan ulang.
