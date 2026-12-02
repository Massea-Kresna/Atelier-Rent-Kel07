# Atelier Rent — Sistem Penyewaan Pakaian (Kelompok 07)

Repositori ini berisi dua implementasi sistem penyewaan pakaian berbasis Pemrograman Berorientasi Objek (PBO):

- `java/` — Aplikasi konsol (CLI) menggunakan Java OOP.
- `web-php/` — Aplikasi web menggunakan PHP OOP dan Bootstrap 5.3.

---

## Struktur Direktori

```text
.
├── java/       # Implementasi Java CLI (src/ dan hasil kompilasi bin/)
└── web-php/    # Implementasi Web PHP OOP + pratinjau standalone HTML
```

---

## 1. Menjalankan Program Java (`java/`)

### Prasyarat
- **JDK (Java Development Kit)** sudah terpasang (`java` dan `javac` tersedia di terminal).

### Langkah Menjalankan

Masuk ke direktori `java/`:

```bash
cd java
```

#### Opsi A — Compile Ulang dan Jalankan

**Windows (PowerShell):**
```powershell
$files = Get-ChildItem -Path src -Recurse -Filter *.java | ForEach-Object { $_.FullName }
javac -d bin $files
java -cp bin com.rental.Main
```

**Linux / macOS / Git Bash:**
```bash
javac -d bin $(find src -name "*.java")
java -cp bin com.rental.Main
```

#### Opsi B — Langsung Jalankan dari Folder `bin/`
Jika file `.class` di folder `java/bin/` sudah tersedia:

```bash
java -cp bin com.rental.Main
```

> **Catatan:** Anda juga bisa membuka folder `java/` di VS Code (dengan Extension Pack for Java) lalu menjalankan kelas `com.rental.Main`.

### Akun Bawaan (Java CLI)
- **Admin:** email/username `admin`, password `admin123`
- **Customer:** pilih menu **`2. Registrasi Customer Baru`** di menu awal untuk membuat akun customer baru.

---

## 2. Menjalankan Program Web PHP (`web-php/`)

### Prasyarat
- **PHP** (CLI / XAMPP / Laragon). Tidak memerlukan database eksternal maupun ekstensi `mbstring` (data sesi disimpan di PHP session).

### Langkah Menjalankan

#### Opsi A — PHP Built-in Server (Disarankan)
Masuk ke direktori `web-php/` dan jalankan server lokal:

```bash
cd web-php
php -S localhost:8000
```

Buka `http://localhost:8000` di browser.

#### Opsi B — XAMPP / Laragon
1. Salin folder `web-php/` ke dalam `htdocs/` (XAMPP) atau `www/` (Laragon).
2. Nyalakan service **Apache**.
3. Akses melalui browser (misalnya `http://localhost/web-php`).

#### Opsi C — Pratinjau Tanpa Server PHP
Buka file `web-php/preview-standalone.html` langsung di browser untuk mencoba seluruh alur (Katalog, Sewa, Kasir, Pengembalian, Invoice, dan Admin) menggunakan `localStorage`.

### Akun Demo Bawaan (Web PHP)
- **Customer:** `reka@wardhana.id` / `customer123`
- **Admin:** `admin@atelier-rent.id` / `admin123`

### Menjalankan Pengujian Model (`web-php/`)
Dari dalam folder `web-php/`:

```bash
php tests/domain.php
php -n tests/catalog.php
```

Jika Node.js terpasang, pengujian versi standalone juga dapat dijalankan:

```bash
node tests/standalone.cjs
```
