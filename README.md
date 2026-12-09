# Sistem Informasi Keuangan — Trihita Alam Eco School

Aplikasi web untuk mengelola data siswa, orang tua, tagihan, pembayaran, pengeluaran, mutasi bank
dan laporan keuangan Trihita Alam Eco School. Dibangun dengan Laravel 13 (PHP 8.3) dan berjalan
di komputer lokal tanpa internet. Semua aset tampilan (Bootstrap, Chart.js, dll.) sudah disertakan.

## Fitur

| Menu | Isi |
|---|---|
| **Dashboard** | Ringkasan pemasukan/pengeluaran bulan ini, total tunggakan, grafik 12 bulan, siswa dengan tunggakan terbesar, tagihan jatuh tempo |
| **Siswa** | NIS, NIK, nama, panggilan, jenis kelamin, tempat/tgl lahir, **umur otomatis**, kewarganegaraan, agama, anak ke-, alergi/kesehatan, tinggi/berat, kontak darurat, kelas, orang tua, status (aktif / lulus / tamat / pindah / keluar) **beserta tanggal & keterangan**, riwayat kelas. Impor & ekspor Excel |
| **Orang Tua** | Data ayah & ibu (nama, HP, email, pekerjaan, NIK/paspor, pendidikan, tahun lahir) + kontak penagihan. Kakak-adik satu data orang tua; email pengingat dikirim ke ayah & ibu |
| **Tagihan** | Tagihan per siswa dengan banyak item biaya, diskon persen (boleh gabungan, mis. 35% dengan keterangan "25% + 10%") atau nominal, **cicilan bebas berapa kali**, cetak tagihan |
| **Tagihan Massal** | Untuk biaya harian/insidental (catering, field trip, dll.): pilih kelas → centang siswa yang ikut → simpan sekaligus. Bisa digabung ke tagihan dengan judul sama (mis. "Catering Desember 2026") |
| **Pembayaran** | Bayar per siswa, per orang tua (beberapa anak sekaligus) atau pemasukan lain. Alokasi otomatis ke item tertunggak, **nomor kwitansi otomatis** (format diatur sendiri), cetak kwitansi + terbilang, kirim kwitansi via email, pembatalan (void) dengan alasan |
| **Pengeluaran** | Pencatatan pengeluaran per kategori, lampiran bukti, nomor otomatis |
| **Mutasi Bank** | Input manual atau **impor CSV/Excel** dari internet banking (pemetaan kolom, deteksi duplikat), pencocokan ke pembayaran/pengeluaran, cocokkan otomatis |
| **Laporan** | Rekap pemasukan per bulan × jenis biaya, rekap pengeluaran, arus kas, tunggakan, rekap per siswa, kartu pembayaran siswa — semua bisa diekspor ke Excel |
| **Pengingat** | Kirim pengingat tagihan ke orang tua via **email** dan **WhatsApp** (link wa.me atau API WhatsApp seperti Fonnte), riwayat pengiriman |
| **Kenaikan Kelas** | Pilih kelas asal → **centang siswa** → naik kelas / tinggal kelas / pindah kelas / lulus / tamat, tercatat di riwayat kelas |
| **Referensi** | Tahun ajaran, kelas, jenis biaya (dengan nominal default), metode bayar, rekening bank, kategori pengeluaran |
| **Pengaturan** | Identitas & logo sekolah (logo Trihita Alam sudah terpasang; bisa diganti dengan unggah gambar lain), format nomor kwitansi/tagihan/pengeluaran, SMTP email, WhatsApp API, template pengingat |
| **Pengguna & Log** | Hak akses per peran, log aktivitas setiap perubahan data |
| **Impor Data & Backup** | Impor file Excel lama (Payment Summary + Monitoring Pemasukan), unduh backup database |
| **Di semua daftar** | Kotak pencarian dengan tombol **Cari** & **Reset**, dan pilihan **Tampilkan 10 / 25 / 50 / 100 / 250 / 500 baris / Semua** (pilihan diingat selama login) |

### Peran pengguna

| Peran | Akses |
|---|---|
| Super Admin | Semua menu, termasuk pengaturan & pengguna |
| Admin Keuangan | Semua kecuali pengaturan sistem & pengguna |
| Admin Sekolah | Data siswa/orang tua, referensi, kenaikan kelas, melihat laporan |
| Pimpinan (Viewer) | Hanya melihat dashboard & laporan |

Peran baru bisa ditambahkan di `config/permissions.php` (daftar izin per peran).

## Cara paling mudah (MacBook)

1. Unduh kode sekali saja (Terminal):
   ```bash
   cd ~/Documents && git clone https://github.com/Sugandiganting/SI-Academy.git
   ```
2. Buka Finder → **Documents → SI-Academy** → klik dua kali **`Jalankan-Sekolah.command`**.
   (Bila muncul peringatan keamanan: klik kanan file → **Open** → **Open**.)
3. Browser terbuka otomatis ke sistem. Jangan tutup jendela Terminal selama dipakai.

File tersebut otomatis: memasang PHP & Composer bila belum ada, menyiapkan database pada pemakaian pertama,
mengambil versi terbaru dari GitHub, **membuat backup data setiap kali dijalankan** (30 terakhir di `database/backups`),
lalu membuka website. Agar lebih praktis, seret file itu ke Dock atau buat alias di Desktop.

## Instalasi di komputer lokal

### Pilihan 1 — Windows dengan Laragon (paling mudah)

1. Unduh & pasang **Laragon Full** (sudah berisi PHP, Composer, MySQL): https://laragon.org/download
   Pastikan versi PHP **8.3 atau lebih baru** (Menu Laragon → PHP → Version).
2. Salin folder proyek ini ke `C:\laragon\www\si-academy`.
3. Buka **Terminal** Laragon, lalu jalankan:
   ```bash
   cd C:\laragon\www\si-academy
   composer run setup
   ```
   Perintah ini memasang dependensi, membuat file `.env`, database SQLite, dan data awal.
4. Jalankan aplikasi:
   ```bash
   php artisan serve
   ```
5. Buka browser ke **http://127.0.0.1:8000**

### Pilihan 2 — PHP + Composer biasa (Windows/Mac/Linux)

Butuh PHP 8.3+ dengan ekstensi `pdo_sqlite` (atau `pdo_mysql`), `mbstring`, `zip`, `gd`, `intl`, `fileinfo`, serta Composer.

```bash
composer run setup
```

```bash
php artisan serve
```

### Pilihan 3 — MacBook (macOS)

1. Buka **Terminal** (Cmd + Spasi → ketik "Terminal").
2. Pasang Homebrew (lewati bila sudah ada), ikuti petunjuknya sampai selesai:
   ```bash
   /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
   ```
   Untuk Mac chip Apple (M1/M2/M3/M4), aktifkan perintah `brew`:
   ```bash
   echo 'eval "$(/opt/homebrew/bin/brew shellenv)"' >> ~/.zprofile && eval "$(/opt/homebrew/bin/brew shellenv)"
   ```
3. Pasang PHP, Composer dan Git:
   ```bash
   brew install php composer git
   ```
4. Unduh kode dari GitHub & pasang:
   ```bash
   cd ~/Documents && git clone https://github.com/Sugandiganting/SI-Academy.git && cd SI-Academy
   ```
   ```bash
   composer run setup
   ```
5. Jalankan, lalu buka **http://127.0.0.1:8000**:
   ```bash
   php artisan serve
   ```
   Hentikan dengan **Ctrl + C**. Untuk memakai lagi esok hari: buka Terminal → `cd ~/Documents/SI-Academy` → `php artisan serve`.

### Memperbarui ke versi terbaru

Data tidak hilang saat memperbarui (database ada di `database/database.sqlite` dan tidak ikut GitHub).

```bash
git pull
```
```bash
composer install && php artisan migrate --force
```

### Login awal

| Email | Password |
|---|---|
| `admin@trihitaalam.sch.id` | `admin12345` |

**Segera ganti password** lewat menu nama di pojok kanan atas → *Ubah password*, lalu buat akun untuk staf lain di menu **Pengguna**.

## Menggunakan MySQL / MariaDB (opsional)

Secara bawaan data disimpan di file SQLite `database/database.sqlite` — cukup untuk satu sekolah dan mudah di-backup.
Untuk MySQL (mis. bila nanti dipasang online):

1. Buat database kosong, mis. `si_academy`.
2. Ubah `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=si_academy
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Buat tabel & data awal:
   ```bash
   php artisan migrate --seed
   ```

## Impor data Excel lama

Menu **Impor Data & Backup** → pilih file `Pembayaran Uang Sekolah` (sheet *Payment Summary*) dan
(opsional) `Monitoring Pemasukan` (sheet *Pemasukan* dan *Data Siswa*) → **Impor**.

Atau lewat terminal:

```bash
php artisan sekolah:import-legacy "C:\path\2026-2027_Pembayaran_Uang_Sekolah.xlsx" "C:\path\Monitoring_Pemasukan_Uang_Sekolah_2026-2027.xlsx"
```

Yang dibuat oleh importer:

- Siswa & kelas dari *Payment Summary*, orang tua dan tanggal lahir dari *Data Siswa* (bila ada).
- Satu tagihan "Biaya Sekolah 2026-2027" per siswa. Rumus diskon di Excel (mis. `=9000000-(9000000*25%)`) dibaca menjadi harga asli + persen diskon.
- Setiap baris *Pemasukan* menjadi pembayaran dengan nomor kwitansi aslinya.
- Selisih antara kolom *Paid* dan pembayaran yang tercatat di log menjadi **saldo awal** (kwitansi `SA-…`).

Catatan:

- Saldo awal dialokasikan berurutan (Registration → Matriculation → Building → Annual → Tuition → Uniform), karena Excel tidak mencatat komponen mana yang sudah dibayar. Total per siswa sudah benar; rincian per komponen hanya perkiraan dan bisa disesuaikan.
- Impor hanya bisa dilakukan sekali (pada database baru) agar data tidak dobel.

## Melengkapi data siswa & orang tua dari file master siswa

File master siswa sekolah (mis. `STUDENTS 2026.xlsx`, kolom Full Name, DOB, Father's Name, Mother's Phone Number, dst.)
bisa dipakai untuk melengkapi data siswa dan orang tua:

```bash
php artisan sekolah:lengkapi-siswa "/path/ke/STUDENTS 2026.xlsx" --dry-run
```
```bash
php artisan sekolah:lengkapi-siswa "/path/ke/STUDENTS 2026.xlsx"
```

- `--dry-run` hanya menguji dan menampilkan hal yang perlu dicek, tanpa menyimpan.
- Kolom dikenali dari judulnya, urutan kolom boleh berbeda.
- Baris dengan **nama berlatar merah** dianggap siswa **pindah**.
- Siswa dicocokkan dengan nama (nama di sistem yang lebih pendek dicocokkan dalam kelas yang sama); yang belum ada ditambahkan.
- Kakak-adik dengan no. HP / email / nama ayah & ibu yang sama digabung menjadi satu data orang tua.
- Aman dijalankan ulang; data orang tua yang sudah diubah manual tidak ditimpa.

## Backup

- Menu **Impor Data & Backup** → **Unduh Backup** (untuk SQLite), atau
- salin file `database/database.sqlite` dan folder `public/uploads` (logo & lampiran) secara berkala ke flashdisk/Google Drive.
- Untuk MySQL gunakan `mysqldump` atau fitur export di HeidiSQL/phpMyAdmin.

## Email & WhatsApp

Diatur di menu **Pengaturan**:

- **Email (SMTP)** — contoh Gmail: host `smtp.gmail.com`, port `587`, enkripsi `tls`, username alamat Gmail, password **App Password** (bukan password biasa; buat di Akun Google → Keamanan → Sandi Aplikasi). Gunakan kotak *Tes Email* di bawah halaman untuk mencoba.
- **WhatsApp**
  - *Link wa.me* (gratis): tombol WA membuka WhatsApp Web/Desktop dengan pesan yang sudah terisi, lalu staf menekan Kirim.
  - *API* (mis. Fonnte, Wablas): isi URL API dan token, pesan terkirim otomatis dari sistem.
- Template pesan pengingat bisa diubah. Penanda yang tersedia: `{nama_orang_tua}`, `{nama_siswa}`, `{rincian}`, `{total}`, `{nama_sekolah}`.

## Format nomor otomatis

Format nomor kwitansi, tagihan, dan pengeluaran diatur di **Pengaturan**. Penanda:

| Penanda | Arti | Contoh |
|---|---|---|
| `{YYYY}` / `{YY}` | Tahun | 2026 / 26 |
| `{MM}` / `{DD}` | Bulan / tanggal | 12 / 09 |
| `{ROM}` | Bulan romawi | XII |
| `{TA}` | Tahun ajaran aktif | 2026-2027 |
| `{SEQ:4}` | Nomor urut 4 digit | 0001 |

Contoh `KW/{YYYY}/{MM}/{SEQ:4}` → `KW/2026/12/0001`. Nomor urut bisa direset tiap tahun, tiap bulan, atau tidak pernah.

## Untuk pengembang

```bash
php artisan test
```

Tes otomatis mencakup perhitungan tagihan & diskon, cicilan, alokasi & pembatalan pembayaran, tagihan massal,
hak akses, kenaikan kelas, format nomor, pembacaan rumus Excel lama, dan impor mutasi bank.
Sudah diuji pada SQLite dan MariaDB.

Struktur utama:

- `app/Services` — logika bisnis (BillingService, PaymentService, ReportService, ReminderService, NumberGenerator, LegacyImporter)
- `app/Http/Controllers` — satu controller per menu
- `resources/views` — tampilan Blade (Bootstrap 5 + Alpine.js)
- `config/permissions.php` — peran & izin
- `database/seeders/DatabaseSeeder.php` — data awal (kelas, jenis biaya, metode bayar, rekening, kategori pengeluaran)
