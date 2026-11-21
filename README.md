# Barber App — Sistem POS, Inventori, HR Scan Wajah & SaaS Multi-Tenant Barbershop

Aplikasi manajemen operasional barbershop berbasis web (**CodeIgniter 4 + PHP 8.4 + MySQL 8.0 + Docker**) yang mencakup **Kasir (POS) terintegrasi Buka/Tutup Shift**, **Antrean & Booking**, **Inventori Batch FEFO & Kartu Stok**, **CRM Member & Voucher Promo**, **HR Absensi Scan Wajah & Penggajian**, **Laporan Keuangan Lengkap**, serta arsitektur **SaaS Multi-Tenant & Multi-Database**.

---

## Fitur Utama

### 1. Operasional Harian & Kasir (POS)
- **Kasir (POS) Terintegrasi Shift**:
  - Saat membuka menu **Kasir (POS)** tanpa shift aktif, kasir wajib membuka shift terlebih dahulu (input modal awal laci kasir).
  - Bar status shift real-time menampilkan kode shift, modal awal, penjualan tunai, non-tunai, dan ekspektasi kas laci.
  - Tombol **Tutup Kasir & Keluar** dilengkapi perhitungan selisih kas fisik secara live serta opsi **Tutup & Logout**.
  - Proteksi saat **Logout**: jika shift kasir masih terbuka, sistem memunculkan konfirmasi untuk tutup kasir & rekonsiliasi sebelum keluar.
  - Mendukung pembayaran **Tunai (Cash)**, **QRIS**, dan **Transfer Bank**, kalkulasi PPN otomatis, diskon, kode voucher, member poin, dan cetak struk.
- **Antrean & Booking Layanan**: Kelola status antrean pelanggan (*Menunggu → Dikerjakan → Selesai*) dengan tombol proses langsung ke POS.
- **Pelanggan / Member (CRM)**: Manajemen data member, preferensi gaya rambut, akumulasi poin loyalitas otomatis, dan penukaran poin.
- **Performa & Komisi Kapster**: Perhitungan komisi layanan otomatis per kapster, pencairan komisi (*payout*), dan ekspor CSV.

### 2. Manajemen Pegawai (HR), Absensi Scan Wajah & Payroll
- **Data Pegawai & Biometrik Wajah**: Kelola profil pegawai, tautkan ke akun login, atur gaji pokok, tunjangan, jadwal masuk/pulang, tarif lembur, potongan telat/alpha, serta pendaftaran wajah biometrik 128-dimensi (`@vladmandic/face-api` dengan 3 sampel rata-rata).
- **Absensi Scan Wajah (Tanpa Input Manual)**:
  - Verifikasi wajah real-time melalui kamera dengan pencocokan vektor 128-D di sisi server (*Euclidean Distance*) dan penyimpanan foto bukti masuk & pulang.
  - Mendukung mode **Otomatis (Masuk/Pulang)**, **Absen Masuk**, **Absen Pulang**, dan **Auto-Scan Kiosk** (Admin/HR dapat memindai seluruh pegawai dari satu perangkat).
  - Perhitungan keterlambatan otomatis berdasarkan `shift_start` pegawai.
- **Rekap Keterlambatan**: Ringkasan KPI kehadiran, frekuensi telat, akumulasi menit telat, estimasi potongan telat, persentase ketepatan waktu, rincian kejadian telat beserta bukti foto scan, cetak laporan, dan ekspor CSV.
- **Lembur (Overtime)** & **Penggajian (Payroll)**: Persetujuan lembur, generate gaji bulanan otomatis (gaji pokok + tunjangan + komisi kapster + lembur − potongan telat/alpha), cetak slip gaji, dan ekspor CSV.

### 3. Master Data & Inventori FEFO
- **Layanan Cukur**: Manajemen daftar layanan, kategori layanan, dan tarif komisi per layanan.
- **Produk & Stok (Batch FEFO)**:
  - Tambah produk manual tanpa input stok awal (penambahan stok wajib melalui **Penerimaan / Restock** atau **Import CSV Master Produk**).
  - Import massal produk via **CSV** (tersedia template siap pakai) yang otomatis tercatat sebagai barang masuk di **Kartu Stok**.
  - Pengurangan stok otomatis di POS menggunakan metode **FEFO (*First Expired, First Out*)**.
- **Kartu Stok Real-Time**: Pelacakan seluruh mutasi stok masuk & keluar (Import CSV, Penerimaan/Restock, Penjualan POS, Pembatalan Transaksi, Stok Opname, dan Waste) lengkap dengan filter & ekspor CSV.
- **Master Supplier**, **Penerimaan (Restock)**, **Stok Opname**, **Produk Rusak / Waste**, **Pengeluaran Operasional**, dan **Voucher & Promo Diskon**.

### 4. Laporan Bisnis & Keuangan
- **Riwayat Shift Kasir** (rekonsiliasi kas & selisih)
- **Riwayat Transaksi & Pembatalan (Void)** (otomatis mengembalikan stok & batch)
- **Laporan Laba Rugi (P&L)**
- **Neraca Keuangan (*Balance Sheet*)**
- **Laporan Pengeluaran**, **Laporan Stok Opname**, dan **Laporan Waste**
- Seluruh laporan utama mendukung **Cetak** dan **Ekspor CSV**.

### 5. Arsitektur SaaS Multi-Tenant & Multi-Database
- **Database Terisolasi per Tenant**: Database pusat (*Landlord*: `db_barber`) mengelola daftar tenant, sedangkan setiap tenant baru otomatis membuat database terpisah (`barber_tenant_<slug>`) lengkap dengan migrasi skema & akun admin awal.
- **Panel Manajemen Tenant SaaS** (*Superadmin Only*): Tambah tenant baru otomatis buat DB, kelola paket/status tenant, *switch workspace* untuk inspeksi langsung tenant, migrasi massal (`php spark tenants:migrate`), serta hapus tenant beserta database-nya.
- **RBAC (24 Hak Akses Granular)**, proteksi CSRF global, hashing password `bcrypt`, dan **Log Aktivitas (Audit Trail)**.

---

## Teknologi yang Digunakan

- **Backend**: PHP 8.4, CodeIgniter 4.7
- **Database**: MySQL 8.0 (Multi-Database SaaS)
- **Frontend**: Bootstrap 5.3, Bootstrap Icons, Chart.js, Plus Jakarta Sans
- **AI Face Recognition**: `@vladmandic/face-api` (TinyFaceDetector, FaceLandmark68TinyNet, FaceRecognitionNet)
- **Infrastruktur**: Docker & Docker Compose (Apache + PHP 8.4, MySQL 8.0, phpMyAdmin)

---

## Struktur Direktori Utama

```text
barber_app/
├── app/
│   ├── Commands/            # CLI Spark (tenants:migrate)
│   ├── Config/              # Routes, Filters, Database (default + landlord)
│   ├── Controllers/Admin/
│   │   ├── Auth/            # Profil & Ubah Password
│   │   ├── HR/              # Pegawai, Absensi Scan Wajah, Lembur, Payroll
│   │   ├── Master/          # Layanan, Produk/CSV/Kartu Stok, Restock, Opname, Waste, Expense, Supplier, Member, Voucher
│   │   ├── Reports/         # P&L, Neraca, Pengeluaran, Opname, Waste
│   │   ├── Saas/            # Manajemen Tenant Multi-Database (Superadmin)
│   │   ├── Transaksi/       # Dashboard, Antrean, POS, Shift Kasir, Komisi, Riwayat Transaksi
│   │   └── User/            # Pengguna, Role & Hak Akses, Audit Log, Pengaturan Toko
│   ├── Database/Migrations/ # 25 file migrasi skema lengkap
│   ├── Filters/             # RoleFilter (RBAC) & TenantFilter (Multi-DB switching)
│   ├── Libraries/           # TenantManager (Provisioning & migrasi DB tenant)
│   ├── Models/              # Model seluruh modul
│   └── Views/               # Tampilan UI tema Dark & Gold responsif
├── public/                  # DocumentRoot (index.php, uploads/, favicon-scissors.svg)
├── docker-compose.yml       # Service app (:8080), db (:3307), phpmyadmin (:8081)
└── Dockerfile               # Image PHP 8.4 Apache + ekstensi CI4
```

---

## Cara Menjalankan dengan Docker

### 1. Prasyarat
- Docker Desktop / Docker Engine + Docker Compose terpasang dan aktif.

### 2. Konfigurasi `.env`
Pastikan koneksi database di file `.env` sesuai dengan container Docker:
```env
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = db
database.default.database = db_barber
database.default.username = barber_user
database.default.password = BarberApp!!
database.default.DBDriver = MySQLi
database.default.port = 3306
```

### 3. Build & Jalankan Container
```bash
docker compose up -d --build
```

### 4. Jalankan Migrasi Database
Untuk database utama (*Landlord*):
```bash
docker exec barber_app_container php spark migrate
```
Untuk menyinkronkan migrasi ke seluruh database tenant SaaS:
```bash
docker exec barber_app_container php spark tenants:migrate
```

### 5. Akses Aplikasi
- **Aplikasi Web**: `http://localhost:8080`
- **phpMyAdmin**: `http://localhost:8081` (Host: `db`)
- **MySQL Host Port**: `localhost:3307`

> **Catatan Kamera Absensi Scan Wajah**: Akses melalui `http://localhost:8080` (atau HTTPS saat production) agar browser mengizinkan akses webcam (`navigator.mediaDevices.getUserMedia`).

---

## Panduan Singkat Alur Kerja

1. **Kasir (POS) & Shift**: Buka menu **Kasir (POS)** → isi modal awal laci → klik **Buka Kasir & Mulai Transaksi** → proses transaksi → saat selesai, klik **Tutup Kasir & Keluar** (atau **Keluar** di pojok kanan atas) untuk rekonsiliasi uang fisik di laci.
2. **Absensi Scan Wajah**: Buka **Pegawai & Gaji → Data Pegawai** → klik **Daftar Wajah** untuk mendaftarkan wajah pegawai → buka **Pegawai & Gaji → Absensi Scan Wajah** untuk absen masuk/pulang via kamera → pantau keterlambatan di **Pegawai & Gaji → Rekap Keterlambatan**.
3. **Tambah Cabang / Tenant SaaS**: Login sebagai Superadmin di workspace pusat → buka **Manajemen Tenant SaaS** → klik **Tambah Tenant Baru** (database baru, seluruh tabel, dan akun admin tenant otomatis terbentuk).

---

## Role & Hak Akses Default

Hak akses tiap role dapat dikustomisasi secara granular (24 izin) melalui menu **Pengaturan & Akses → Role & Hak Akses**:

| Role | Akses Utama |
| :--- | :--- |
| **Owner / Admin** | Akses penuh ke seluruh modul operasional, HR, inventori, laporan keuangan, pengaturan toko, dan pengguna (+ Manajemen Tenant khusus Superadmin). |
| **Kasir (`cashier`)** | Dashboard, Antrean & Booking, Kasir (POS) & Shift Kasir, Pelanggan/Member, Riwayat Transaksi, serta Absensi/Slip Gaji pribadi. |
| **Barber / Kapster (`barber`)** | Dashboard, Antrean & Booking, Performa & Komisi pribadi, serta Absensi/Lembur/Slip Gaji pribadi. |
