# StreamTrack: Pelacak Penghasilan Streaming

> **Catatan Sesi Chat (Untuk Dosen):** Seluruh riwayat percakapan pembangunan aplikasi ini terdokumentasi di [SESI-CHAT.md](SESI-CHAT.md).
>
> **Link Website:** https://streamtrack.free.je/

## Identitas Pembuat Sistem

- **Nama:** Ikhsan
- **NIM:** 531424016
- **Kelas:** A - Sistem Informasi

StreamTrack membantu streamer harian merekap penghasilan donasi dari **Saweria** dan **SociaBuzz** secara otomatis. Unggah file ekspor laporan transaksi untuk langsung melihat rekap penghasilan bersih harian, mingguan, bulanan, dan riwayat transaksi terurut.

## 1. Latar Belakang & Pernyataan Masalah

- **Pengguna Sasaran:** *Streamer* harian (seperti siaran langsung game di TikTok/YouTube) yang menerima donasi dari penonton melalui platform **Saweria** dan **SociaBuzz**.
- **Masalah Nyata:** Pendapatan dari *live streaming* masuk secara terpisah di dua platform berbeda dengan nominal yang bervariasi setiap hari. Akibatnya, *streamer* kesulitan mengetahui total penghasilan bersih secara pasti per hari, per minggu, maupun per bulan tanpa harus menghitung manual satu per satu.
- **Solusi yang Diinginkan:** Aplikasi web yang memungkinkan *streamer* cukup mengunggah (*import*) file laporan hasil ekspor dari Saweria atau SociaBuzz, lalu sistem secara otomatis membaca data, menyimpannya ke database, dan langsung menampilkan rekapitulasi penghasilan harian, mingguan, serta bulanan.

## Fitur Utama

- Dashboard ringkasan langsung tanpa login: total keseluruhan tercatat (bersih, kotor, dan potongan), penghasilan hari ini, minggu ini, dan bulan ini.
- Import laporan **Saweria** (`.csv`) dengan perhitungan otomatis nominal bersih (`amount - |cut| - |vendor_cut|`) serta penyaringan baris pencairan (`disbursement`).
- Import laporan **SociaBuzz** (`.xls` HTML table, `.xlsx`, dan `.csv`) dengan dukungan tanggal berbahasa Indonesia (`WIB`/`WITA`/`WIT`) dan format angka `2,000.00`.
- Pencegahan duplikat otomatis saat mengimpor ulang file yang sama.
- Tombol **Muat Data Contoh** dan **Reset Data**, pencarian donatur/pesan, filter platform, serta mode warna terang dan gelap.

## Langkah Instalasi

1. Pasang dependensi PHP dan aset frontend:
   ```sh
   composer install
   npm install
   npm run build
   ```
2. Salin konfigurasi environment dan sesuaikan database (SQLite `streamdb` atau MySQL):
   ```sh
   cp .env.example .env
   php artisan key:generate
   ```
   Jika menggunakan MySQL (misalnya di Laragon atau InfinityFree), atur `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `.env`.
3. Jalankan migrasi dan seeder contoh data:
   ```sh
   php artisan migrate --seed
   ```
4. Jalankan server pengembangan:
   ```sh
   php artisan serve
   ```

## Contoh File Impor

Contoh file laporan ringan tersedia pada folder `samples/`:
- `samples/saweria_sample.csv`
- `samples/sociabuzz_sample.csv`
