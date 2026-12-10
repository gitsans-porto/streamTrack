# Product Requirements Document (PRD)

**Nama Aplikasi (Sementara):** StreamTrack — Pelacak Penghasilan Streaming

**Tahap:** Versi 1.0 (Fokus Tugas 1: Satu Fitur Utama)

**Tech Stack:** Laravel (PHP) + MySQL

---

## 1. Latar Belakang & Pernyataan Masalah

* **Pengguna Sasaran:** *Streamer* harian (seperti siaran langsung game di TikTok/YouTube) yang menerima donasi dari penonton melalui platform **Saweria** dan **SociaBuzz**.
* **Masalah Nyata:** Pendapatan dari *live streaming* masuk secara terpisah di dua platform berbeda dengan nominal yang bervariasi setiap hari. Akibatnya, *streamer* kesulitan mengetahui total penghasilan bersih secara pasti per hari, per minggu, maupun per bulan tanpa harus menghitung manual satu per satu.
* **Solusi yang Diinginkan:** Aplikasi web yang memungkinkan *streamer* cukup mengunggah (*import*) file laporan hasil ekspor dari Saweria atau SociaBuzz, lalu sistem secara otomatis membaca data, menyimpannya ke database, dan langsung menampilkan rekapitulasi penghasilan harian, mingguan, serta bulanan.

---

## 2. Tujuan & Ruang Lingkup (Scope)

### In-Scope (Versi 1.0 — Tugas 1)

* **Satu Fitur Utama:** *Import* laporan transaksi (Saweria/SociaBuzz) dan rekap otomatis penghasilan (Harian, Mingguan, Bulanan).
* **Tanpa Login:** Aplikasi dan fitur utama harus bisa langsung dibuka dan dicoba oleh penguji/dosen tanpa halaman autentikasi.
* **Data Contoh (*Sample Data*):** Tersedia data bawaan (melalui *Database Seeder* dan/atau tombol **"Muat Data Contoh"**) agar ringkasan penghasilan langsung terlihat saat aplikasi pertama kali dijalankan.

### Out-of-Scope (Dicatat untuk Tahap Berikutnya)

* Sistem *login* / multi-user.
* Fitur **Target Pembelian & Dana Cadangan (*Backup Money*)** *(dicatat di bagian Roadmap di bawah untuk pengembangan UTS/UAS)*.
* Integrasi API *real-time* langsung ke Saweria/SociaBuzz.

---

## 3. Kebutuhan Fungsional (Functional Requirements)

### FR-01: Dashboard Rekap Penghasilan (Tanpa Login)

* Saat halaman utama (`/`) dibuka, pengguna langsung melihat 4 kartu ringkasan:
1. **Penghasilan Hari Ini**
2. **Penghasilan Minggu Ini**
3. **Penghasilan Bulan Ini**
4. **Total Keseluruhan Tercatat**


* Tersedia tombol **"Muat Data Contoh"** (dan tombol **"Reset Data"** opsional) agar penguji bisa langsung menyimulasikan data tanpa harus mengunggah file asli terlebih dahulu.

### FR-02: Import Laporan Saweria & SociaBuzz

* Pengguna dapat memilih sumber platform (**Saweria** atau **SociaBuzz**) dan mengunggah file laporan (format `.csv` sebagai prioritas utama, bisa dikembangkan ke `.xlsx`).
* Sistem melakukan *parsing* otomatis sesuai struktur kolom masing-masing platform (tanggal transaksi, nama donatur/pengirim, nominal, dan pesan/keterangan).
* Sistem membersihkan format nominal (misalnya menghapus simbol `Rp`, titik, atau koma) menjadi angka murni sebelum disimpan ke MySQL.
* Menampilkan pesan notifikasi sukses (jumlah baris yang berhasil diimpor) atau pesan gagal jika format file tidak sesuai.

### FR-03: Daftar Riwayat Transaksi Terimpor

* Menampilkan tabel daftar transaksi yang sudah masuk ke database, diurutkan dari tanggal terbaru.
* Kolom yang ditampilkan: **Tanggal**, **Platform** (badge Saweria/SociaBuzz), **Donatur**, dan **Nominal (Rp)**.

---

## 4. Alur Pengguna (User Flow)

1. Pengguna membuka aplikasi langsung ke halaman **Dashboard** (tanpa login).
2. Jika database masih kosong, pengguna bisa klik **"Muat Data Contoh"** untuk langsung melihat simulasi rekap.
3. Untuk data asli, pengguna mengunduh laporan transaksi dari dashboard Saweria atau SociaBuzz.
4. Pengguna memilih platform di form *Import*, memilih file laporan, lalu klik **"Import Laporan"**.
5. Sistem memvalidasi file, mem-parsing isi tabel, dan menyimpan baris transaksi ke MySQL.
6. Halaman otomatis diperbarui dengan angka rekap **Harian**, **Mingguan**, **Bulanan**, dan daftar riwayat transaksi terbaru.

---

## 5. Rancangan Awal Database (MySQL)

Untuk Versi 1.0, cukup menggunakan satu tabel utama (`streaming_incomes`) agar struktur tetap ringkas dan mudah di-migrate di Laravel:

| Kolom | Tipe Data | Keterangan |
| --- | --- | --- |
| `id` | `BIGINT` (PK) | Auto increment |
| `platform` | `ENUM` | `'saweria'`, `'sociabuzz'` |
| `transaction_date` | `DATETIME` | Tanggal & waktu donasi |
| `donor_name` | `VARCHAR(100)` | Nama donatur (nullable) |
| `amount` | `BIGINT` | Nominal bersih (Rupiah) |
| `note` | `TEXT` | Pesan donasi (nullable) |
| `created_at` | `TIMESTAMP` | Waktu data diimpor |

*(Catatan: Struktur ini nanti akan disesuaikan kembali begitu kamu sudah mengunduh sampel file asli dari Saweria dan SociaBuzz untuk memastikan semua kolom penting terakomodasi.)*

---

## 6. Kebutuhan Non-Fungsional & Catatan Teknis

* **Kompatibilitas Hosting:** Karena pada tahap UAS aplikasi perlu di-*deploy* ke [InfinityFree](https://www.infinityfree.com), hindari penggunaan *package* yang butuh *queue worker* atau konfigurasi server rumit. Untuk membaca CSV di Laravel, gunakan fungsi bawaan PHP (`fgetcsv`) agar ringan dan bebas masalah *dependency*.
* **Validasi Dasar:** Validasi ekstensi file (`csv`, `txt`) dan batas ukuran file (misalnya maksimal `2 MB`) menggunakan Laravel Form Request.
* **Dokumentasi GitHub:** Menyertakan file `README.md` berisi langkah instalasi (`composer install`, setup `.env` MySQL, `php artisan migrate --seed`, `php artisan serve`) serta contoh file CSV dummy di folder `samples/`.

---