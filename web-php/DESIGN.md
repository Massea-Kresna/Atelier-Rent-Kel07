# Atelier Rent — Desain Acuan Rentique

## Arah Visual
- Mengikuti storefront, formulir akun, dan inventaris pada proyek `Rentique-PHP`, dengan nama aplikasi tetap Atelier Rent.
- Yang dipindahkan hanya bahasa visual dan aset foto/font. Kelas UML, penyimpanan sesi, pembayaran, denda, dan alur pengembalian tetap milik proyek ini.

## Palet
- Canvas putih: `#ffffff`.
- Teks utama dan tombol utama: `#191919`.
- Teks pendukung: `#68685f`.
- Garis pembatas: `#e5e3df`.
- Olive untuk fokus, penanda merek, dan status: `#536451`.
- Latar hero ecru: `#eae4d9`; latar inventaris: `#f8f7f4`.

## Tipografi dan Aset
- Inter Variable untuk navigasi, formulir, harga, dan inventaris.
- Playfair Display Variable regular/italic untuk wordmark, hero, serta judul storefront.
- Font disimpan di `assets/fonts/` beserta lisensinya; foto Rentique yang digunakan disalin ke `assets/images/`.
- Foto utama memakai `hero.webp`; foto produk dipetakan di `bootstrap.php` dan metadata pratinjau standalone. Nama, tarif, ukuran, dan stok domain tidak diganti.

## Tata Letak
- Frame desktop maksimum 1376px dengan lebar 91,7%; mobile menyisakan margin 16px.
- Header putih dengan wordmark serif, navigasi bergaris bawah, dan menu collapse pada layar kecil.
- Hero dua kolom 46%/54%, tiga kategori bergambar, lalu katalog tanpa bingkai kartu berat.
- Katalog empat kolom desktop, tiga pada tablet, dan dua pada mobile. Pencarian/filter aktif langsung menampilkan koleksi tanpa hero.
- Formulir dan ringkasan memakai panel putih sederhana. Inventaris memakai sidebar anchor, nilai ringkasan nyata, tabel stok, dan aktivitas.
- Panduan cara sewa menjelaskan tiga langkah yang memang ada; tidak menambah tas sewa, autentikasi visual, atau fitur dari backend Rentique.

## Interaksi dan Aksesibilitas
- Tombol hitam, outline netral, radius kecil 2–5px, tanpa bayangan dekoratif.
- Label input eksplisit, target sentuh memadai, skip link, dan fokus keyboard olive.
- Animasi hanya untuk respons interaksi; `prefers-reduced-motion` dihormati.
- Modal detail, seluruh aksi form, badge tagihan, reset demo, serta cetak invoice tetap berfungsi.
- Tampilan cetak menyembunyikan navigasi/footer dan mempertahankan rincian invoice.
