# Atelier Rent (Bootstrap 5.3 + PHP OOP)

Aplikasi web penyewaan jas, gaun pesta, dan kostum tematik berbasis Bootstrap 5.3. Desain mengikuti Rentique, sementara fungsi dan seluruh kelas OOP PHP tetap berasal dari proyek Atelier Rent di `Main.php`.

## Struktur File

- `Main.php`: Kelas OOP inti (`User`, `Customer`, `Admin`, `Clothing`, `ClothingCategory`, `Suit`, `Dress`, `Costume`, `Rental`, `RentalItem`, `InventoryLog`, `Payment`, `CashPayment`, `TransferPayment`, `EWalletPayment`, `Invoice`, `RentalReturn`).
- `bootstrap.php`: Inisialisasi sesi, 6 koleksi awal, helper rupiah/tanggal, dan pemetaan foto busana. Daftar sewa berasal dari `Customer`; invoice dan pengembalian berasal dari relasi pada `Rental`.
- `proses.php`: Pemroses aksi form (`sewa_baru`, `proses_bayar`, `proses_pengembalian`, `tambah_stok`, `reset_sistem`) serta aksi akun JSON (`login`, `update_profile`).
- `index.php`: Katalog bergambar dengan filter kategori, pencarian, dan modal detail busana.
- `sewa.php`: Form penyewaan dua kolom dengan estimasi biaya otomatis.
- `pembayaran.php`: Kasir polimorfik Tunai, Transfer Bank, dan E-Wallet.
- `pengembalian.php`: Form pengembalian busana dengan denda otomatis Rp 10.000 per hari keterlambatan.
- `invoice.php`: Lembar faktur resmi siap cetak (`window.print()`).
- `admin.php`: Ringkasan inventaris real-time, form tambah stok, dan log aktivitas.
- `includes/header.php` & `includes/footer.php`: Tata letak navigasi responsif dan footer Bootstrap 5.3.
- `assets/css/style.css`: Token warna, tipografi, dan gaya komponen sesuai `DESIGN.md`.
- `preview-standalone.html`: Pratinjau tanpa server PHP dengan 17 kelas JavaScript, pewarisan yang sama, dan penyimpanan graph objek melalui record JSON di `localStorage`.
- `assets/images/` & `assets/fonts/`: Foto dan font lokal dari desain Rentique; tidak bergantung pada URL foto Unsplash atau Google Fonts.

## Cara Menjalankan

### 1. Menjalankan Versi PHP (Disarankan)
Jalankan PHP built-in server dari dalam folder ini:

```bash
php -S localhost:8000
```

Buka `http://localhost:8000` di browser. Kamu juga dapat menyalin folder ini ke `htdocs` (XAMPP) atau `www` (Laragon).

### 2. Pratinjau Tanpa Server PHP
Klik dua kali file `preview-standalone.html` untuk mencoba seluruh alur (Katalog, Sewa, Kasir, Pengembalian, Invoice, dan Admin) langsung di browser.

## Kesesuaian Model dengan Diagram

- Atribut harga memakai nama `Clothing.rentalPrice`, dengan `getRentalPrice()` dan `setRentalPrice()`. Tarif pada `RentalItem` tetap merupakan snapshot saat pemesanan.
- `Customer::createRental($clothing, $days, $qty = 1)` menerima item pertama agar rental kosong tidak masuk riwayat dan kegagalan pemesanan tidak mengurangi stok.
- Setiap rental memiliki satu objek `Invoice` yang digunakan ulang, termasuk ketika denda dibayar. Tampilan invoice tetap muncul setelah biaya sewa lunas.
- Objek turunan `Payment`, termasuk percobaan yang masih `PENDING`, tersimpan pada rental. Memproses ulang pembayaran yang sama tidak menambah saldo lagi. Sebelum pelanggan memilih metode di kasir, rental belum memiliki pembayaran; relasi `1..*` berlaku setelah pembayaran dimulai.
- Pengembalian hanya dapat diselesaikan sekali; objek `RentalReturn` tersimpan pada rental dan stok dikembalikan sekali.
- Getter/setter data busana tersedia; ID tetap hanya-baca supaya referensi riwayat tidak berubah. `float`, `array`, dan `DateTimeImmutable` merupakan padanan tipe diagram di PHP.
- Sesi lama dimigrasikan tanpa menghapus transaksi. Nominal lunas dari versi yang belum menyimpan objek pembayaran dipertahankan sebagai saldo awal migrasi, bukan dibuatkan riwayat pembayaran palsu.
- Pratinjau standalone memulihkan subclass dan referensi objek setelah reload. Data lama yang tidak memiliki detail pembayaran tetap diberi keterangan asal saldo, tanpa merekayasa objek pembayaran historis.

## Backend Akun Tanpa Mengubah Tampilan

Kirim `POST proses.php` dengan `Content-Type: application/json`, menggunakan cookie sesi yang sama:

```json
{"action":"login","role":"customer","email":"reka@wardhana.id","password":"customer123"}
```

Setelah login, profil dapat diperbarui melalui:

```json
{"action":"update_profile","name":"Nama Pelanggan","phone":"08123456789","address":"Jakarta"}
```

`role` menerima `customer` atau `admin`. Perubahan profil juga mendukung `email` dan `password`. Respons berupa JSON; tidak ada halaman, tombol, atau gaya baru. Aplikasi tetap demo dengan akun bawaan, bukan sistem otorisasi produksi.

## Pemeriksaan Regresi Model

```bash
php tests/domain.php
php -n tests/catalog.php
node tests/standalone.cjs
```

Pemeriksaan mencakup stok dan pemesanan gagal, snapshot tarif, identitas invoice, pembayaran polimorfik, denda, pengembalian ganda, serta migrasi dan identitas objek setelah serialisasi sesi. Pemeriksaan standalone juga mencakup pembayaran gagal/pending setelah pemulihan, jadwal item yang konsisten, dan penolakan overflow tanpa perubahan stok parsial. Node.js hanya diperlukan untuk pemeriksaan ini, bukan untuk menjalankan aplikasi.

## Desain Rentique, Fungsi Atelier

Header, hero, kategori bergambar, kartu koleksi, formulir, inventaris, dan invoice mengikuti gaya putih/hitam/olive Rentique. Versi PHP dan pratinjau standalone memakai stylesheet yang sama; tata letak menyesuaikan desktop dan mobile.

Tidak ada backend, database, tas sewa, atau aturan harga Rentique yang dipindahkan. Biaya sewa, dry cleaning/aksesori, tiga metode pembayaran, denda, pengembalian stok, serta penyimpanan riwayat tetap mengikuti model proyek ini.

Pencarian katalog memakai PCRE bawaan PHP untuk pencocokan tanpa membedakan kapital, sehingga tidak memerlukan ekstensi `mbstring`. Detail token dan aset ada di `DESIGN.md`.
