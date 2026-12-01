# LaptopMatch — Sistem Rekomendasi Pemilihan Laptop dengan Metode TOPSIS

Aplikasi web Sistem Pendukung Keputusan pemilihan laptop yang dibangun menggunakan **PHP Native**, **MySQL / MariaDB**, **Bootstrap 5**, dan metode matematis **TOPSIS** (*Technique for Order of Preference by Similarity to Ideal Solution*).

Aplikasi dirancang secara modular, transparan, dan responsif (desktop, tablet, smartphone) dengan perpaduan warna navy (`#0f172a`), putih, dan aksen biru (`#2563eb`).

---

## Fitur Utama

### 1. Halaman Publik
- **Beranda (`index.php`)**: Hero section modern, metrik ringkas, alur 3 langkah rekomendasi, kartu laptop unggulan, dan pengantar metode TOPSIS.
- **Katalog Laptop (`laptops.php`)**: Daftar alternatif laptop lengkap dengan pencarian teks fleksibel (nama, merek, prosesor, kode), filter merek dinamis, pengurutan (nama, harga termurah/termahal, RAM terbesar, storage terbesar), dan kartu spesifikasi visual.
- **Detail Laptop (`detail.php`)**: Spesifikasi lengkap (CPU, GPU, RAM, SSD, Layar, skor benchmark) dan bar visual posisi nilai terhadap seluruh alternatif di katalog.
- **Formulir Rekomendasi (`recommend.php`)**:
  - Input nama pengguna dan tujuan/keperluan.
  - Preset bobot siap pakai (*Mahasiswa/Office*, *Gaming Berat*, *Desain/Video Editing*, *Prioritas Murah*).
  - Slider dan input angka yang tersinkronisasi otomatis dua arah dengan penghitung total bobot langsung.
  - Pemilihan alternatif laptop yang akan diikutsertakan (fitur *Pilih Semua* / *Kosongkan*, minimal 2 laptop).
- **Hasil Perhitungan TOPSIS (`result.php`)**:
  - Kartu rekomendasi juara #1 lengkap dengan narasi mengapa laptop tersebut terpilih.
  - Tabel peringkat lengkap seluruh alternatif beserta nilai preferensi ($C_i$) dan jarak Euclidean ($D^+$ & $D^-$).
  - **Transparansi Matematis 5 Tab**:
    1. Matriks Keputusan ($X$) beserta norma pembagi kolom.
    2. Matriks Normalisasi ($R$).
    3. Matriks Normalisasi Terbobot ($Y$) dan bobot relatif ternormalisasi ($w_j$).
    4. Solusi Ideal Positif ($A^+$) dan Solusi Ideal Negatif ($A^-$).
    5. Jarak Solusi Euclidean ($D_i^+$, $D_i^-$) dan Nilai Preferensi ($C_i$).
  - Fitur cetak halaman hasil (*print-ready*).

### 2. Panel Administrator (`/admin/`)
- **Autentikasi Aman (`admin/login.php`, `admin/logout.php`)**: Password di-hash menggunakan algoritma `PASSWORD_BCRYPT`, proteksi session hijacking (`session_regenerate_id`), dan CSRF token pada setiap form POST.
- **Dashboard (`admin/dashboard.php`)**: Statistik total laptop, kriteria, riwayat rekomendasi, laptop unggulan, serta tabel aktivitas rekomendasi terbaru dan laptop terkini.
- **CRUD Laptop (`admin/laptops.php`)**: Tambah, edit, hapus alternatif laptop, spesifikasi teknis, harga, skor CPU & GPU, upload URL foto, dan flag laptop unggulan.
- **Manajemen Kriteria & Bobot (`admin/criteria.php`)**:
  - Edit bobot default kriteria secara serentak.
  - Tambah / ubah kriteria, penentuan atribut (`cost` vs `benefit`), urutan, serta pemetaan kolom data numerik laptop (`harga`, `ram`, `storage`, `layar`, `processor_score`, `gpu_score`).
- **Riwayat Rekomendasi (`admin/results.php`)**: Pemantauan sesi rekomendasi pengunjung lengkap dengan bobot yang dipakai, daftar ranking alternatif, dan tombol hapus riwayat.

---

## Formulasi Matematis TOPSIS

Algoritma TOPSIS pada aplikasi ini diimplementasikan secara murni matematis pada fungsi `calculateTopsis()` di `includes/functions.php`:

1. **Normalisasi Bobot Kriteria**:
   $$w_j = \frac{W_j}{\sum_{k=1}^{n} W_k}, \quad \text{sehingga } \sum_{j=1}^{n} w_j = 1$$

2. **Pembentukan & Normalisasi Matriks Keputusan ($R$)**:
   Norma vektor kolom Euclidean:
   $$r_{ij} = \frac{x_{ij}}{\sqrt{\sum_{i=1}^{m} x_{ij}^2}}$$

3. **Matriks Keputusan Ternormalisasi Terbobot ($Y$)**:
   $$y_{ij} = w_j \times r_{ij}$$

4. **Solusi Ideal Positif ($A^+$) dan Solusi Ideal Negatif ($A^-$)**:
   - Untuk kriteria **Benefit**:
     $$y_j^+ = \max_i(y_{ij}), \quad y_j^- = \min_i(y_{ij})$$
   - Untuk kriteria **Cost**:
     $$y_j^+ = \min_i(y_{ij}), \quad y_j^- = \max_i(y_{ij})$$

5. **Jarak Euclidean ke Solusi Ideal**:
   $$D_i^+ = \sqrt{\sum_{j=1}^{n} (y_{ij} - y_j^+)^2}, \quad D_i^- = \sqrt{\sum_{j=1}^{n} (y_{ij} - y_j^-)^2}$$

6. **Nilai Preferensi Relatif ($C_i$)**:
   $$C_i = \frac{D_i^-}{D_i^+ + D_i^-}, \quad 0 \le C_i \le 1$$
   Alternatif diurutkan berdasarkan nilai $C_i$ secara menurun (peringkat 1 = nilai $C_i$ tertinggi).

---

## Kebutuhan Sistem

- **PHP**: Versi 8.1 atau lebih baru (ekstensi `pdo_mysql`, `mbstring`, `session`, `json` aktif).
- **Database**: MySQL 8.0+ atau MariaDB 10.4+.
- **Web Server**: Apache / Nginx / PHP Built-in Server.
- **Koneksi Internet**: Diperlukan saat rendering pertama untuk memuat CDN Bootstrap 5, Bootstrap Icons, dan MathJax (atau dapat diunduh lokal jika diperlukan lingkungan luring total).

---

## Panduan Instalasi Lokal

### 1. Impor Database
Buat database dan impor berkas skema serta seed data:
```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS laptop_topsis CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p laptop_topsis < database/schema.sql
```

Berkas `database/schema.sql` sudah mencakup:
- Tabel `admins`, `laptops`, `criteria`, `recommendations`, dan `recommendation_details`.
- Akun admin default.
- 5 kriteria baku (Harga, RAM, Penyimpanan, CPU, GPU).
- 12 data alternatif laptop nyata terkini lintas merek (ASUS, Lenovo, Acer, HP, Apple, MSI, Axioo).

### 2. Konfigurasi Koneksi Database
Salin berkas `config.example.php` menjadi `config.php`:
```bash
cp config.example.php config.php
```
Sesuaikan konstanta database di `config.php` (atau atur via environment variable):
```php
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int) (getenv('DB_PORT') ?: 3306));
define('DB_NAME', getenv('DB_NAME') ?: 'laptop_topsis');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
```

### 3. Menjalankan Server Lokal
Dari direktori proyek, jalankan built-in web server PHP:
```bash
php -S 127.0.0.1:8000
```

Jika MySQL/MariaDB berjalan di port non-standar, set environment variable, misalnya:
```bash
DB_PORT=33306 php -S 127.0.0.1:8000
```

> Pada lingkungan pengembangan saat ini, MariaDB terisolasi memakai port `33306` dan socket `/tmp/opencode/mysql.sock`, sedangkan server PHP berjalan di `http://127.0.0.1:8080`. Untuk instalasi pengguna biasa, port default tetap `3306`.

Buka browser dan akses:
- **Halaman Pengunjung**: `http://127.0.0.1:8000/`
- **Halaman Login Admin**: `http://127.0.0.1:8000/admin/login.php`

---

## Kredensial Administrator Default

| Parameter | Nilai Default |
|---|---|
| **URL Login** | `/admin/login.php` |
| **Username** | `admin` *(atau email: `admin@laptop.test`)* |
| **Password** | `admin123` |

> **Catatan Keamanan:** Segera ubah kata sandi administrator jika sistem digunakan pada server produksi.

---

## Struktur Direktori

```text
METOPEN/
├── admin/                     # Panel Pengelolaan Administrator
│   ├── _header.php            # Sidebar & header dashboard admin
│   ├── _footer.php            # Footer panel admin
│   ├── criteria.php           # CRUD & pengaturan bobot kriteria TOPSIS
│   ├── dashboard.php          # Ringkasan analitik SPK
│   ├── laptops.php            # CRUD data alternatif laptop
│   ├── login.php              # Autentikasi masuk administrator
│   ├── logout.php             # Pembersihan session admin
│   └── results.php            # Pemantauan riwayat rekomendasi
├── assets/
│   ├── css/
│   │   └── style.css          # Tema warna navy (#0f172a) & styling responsif
│   └── js/
│       └── app.js             # Slider-number sync, live totalizer, form validation
├── database/
│   └── schema.sql             # DDL tabel relasional, akun admin, & 12 seed laptop
├── includes/
│   ├── footer.php             # Footer publik & script loader
│   ├── functions.php          # Engine TOPSIS matematis, DB helper, CSRF, auth
│   ├── header.php             # Navbar publik, Bootstrap, MathJax, flash message
│   └── laptop-card.php        # Komponen kartu reusable alternatif laptop
├── config.example.php         # Template konfigurasi koneksi database
├── config.php                 # Konfigurasi aktif (PDO MySQL)
├── detail.php                 # Halaman rincian spesifikasi laptop
├── index.php                  # Halaman beranda SPK
├── laptops.php                # Katalog & filter pencarian laptop
├── recommend.php              # Formulir penentuan bobot & pemilihan alternatif
├── result.php                 # Halaman rekomendasi #1 & transparansi matematis TOPSIS
└── README.md                  # Dokumentasi teknis proyek
```

---

## Pengujian dan Verifikasi

Aplikasi telah melalui pengujian otomatis menyeluruh:
1. **Sintaks & Linter**: Seluruh berkas PHP lulus `php -l` tanpa kesalahan sintaks.
2. **Konektivitas HTTP**: Seluruh endpoint publik dan admin mengembalikan status `HTTP 200 OK`.
3. **Autentikasi & Keamanan**:
   - Proteksi akses admin tanpa login otomatis dialihkan ke `/admin/login.php`.
   - Validasi CSRF aktif pada formulir publik dan panel admin.
   - Password terverifikasi menggunakan `password_verify()`.
4. **Validasi Matematis Algoritma TOPSIS**:
   - Skrip simulasi menguji sensitivitas bobot: saat bobot harga diutamakan, laptop berbiaya terjangkau menempati peringkat teratas; saat bobot prosesor dan grafis diutamakan, laptop performa tinggi (*flagship gaming*) otomatis menempati peringkat #1.
   - Seluruh nilai preferensi $C_i$ terbukti konsisten berada dalam interval tertutup $[0, 1]$.
   - Hasil antara (matriks ternormalisasi, matriks terbobot, $A^+$, $A^-$, $D^+$, $D^-$) ditampilkan secara transparan di antarmuka pengguna.
