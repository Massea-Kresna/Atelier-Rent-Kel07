<?php
declare(strict_types=1);

require_once __DIR__ . '/Main.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
    header('Cache-Control: no-store');
}

date_default_timezone_set('Asia/Jakarta');

function formatRupiah(float $nominal): string {
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

function formatTanggal(?DateTimeInterface $dt): string {
    if (!$dt) return '-';
    return $dt->format('d M Y');
}

function bersihkan(string $data): string {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function setFlash(string $pesan, string $tipe = 'info'): void {
    $_SESSION['flash_message'] = [
        'pesan' => $pesan,
        'tipe' => $tipe
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

// Catalog photo metadata stays outside Main.php so the OOP domain classes remain unchanged.
function getMediaBusana(Clothing $baju): array {
    $map = [
        1 => [
            'url' => 'assets/images/tuxedo.webp',
            'alt' => 'Jas Tuxedo Standar Hitam potongan formal',
            'material' => 'Wol semi-matte dengan kerah satin',
            'cocok' => 'Wisuda, resepsi formal, dan jamuan resmi',
            'swatch' => '#1c1917'
        ],
        2 => [
            'url' => 'assets/images/jas-premium.webp',
            'alt' => 'Jas Formal Midnight Navy potongan tailored',
            'material' => 'Tropical wool navy tua',
            'cocok' => 'Jamuan bisnis, akad, dan pesta malam',
            'swatch' => '#1e293b'
        ],
        3 => [
            'url' => 'assets/images/dress.webp',
            'alt' => 'Gaun Malam A-Line Sutra warna merah marun',
            'material' => 'Sutra satin jatuh lembut',
            'cocok' => 'Pesta malam, gala dinner, dan kondangan',
            'swatch' => '#7f1d1d'
        ],
        4 => [
            'url' => 'assets/images/gaun-kerajaan.webp',
            'alt' => 'Gaun Ballgown Glamour warna emerald green',
            'material' => 'Satin duchess dan lapisan tulle halus',
            'cocok' => 'Prom night, resepsi malam, dan sesi foto',
            'swatch' => '#065f46'
        ],
        5 => [
            'url' => 'assets/images/costume.webp',
            'alt' => 'Kostum Bajak Laut Petualang bernuansa cokelat kulit',
            'material' => 'Kulit sintetis lembut dan katun tebal',
            'cocok' => 'Pentas drama, karnaval, dan acara tematik',
            'swatch' => '#78350f'
        ],
        6 => [
            'url' => 'assets/images/pangeran.webp',
            'alt' => 'Kostum Ksatria Tradisional warna hitam emas',
            'material' => 'Beludru tebal dengan aksen sulam emas',
            'cocok' => 'Pertunjukan panggung, festival budaya, dan teater',
            'swatch' => '#44403c'
        ],
    ];

    $id = $baju->getClothingId();
    if (isset($map[$id])) {
        return $map[$id];
    }

    return [
        'url' => '',
        'alt' => $baju->getClothingName(),
        'material' => 'Koleksi standar Atelier Rent',
        'cocok' => 'Berbagai acara resmi dan tematik',
        'swatch' => '#57534e'
    ];
}

// Inline SVG fallback ensures cards never break when opened offline.
function getFallbackSvgDataUri(Clothing $baju): string {
    $nama = htmlspecialchars($baju->getClothingName(), ENT_QUOTES, 'UTF-8');
    $kat = htmlspecialchars($baju->getCategory()->getCategoryName(), ENT_QUOTES, 'UTF-8');
    $warna = htmlspecialchars($baju->getColor(), ENT_QUOTES, 'UTF-8');
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="750" viewBox="0 0 600 750">'
         . '<rect width="600" height="750" fill="#efeae1"/>'
         . '<rect x="36" y="36" width="528" height="678" fill="none" stroke="#d6d0c4" stroke-width="2"/>'
         . '<text x="300" y="310" text-anchor="middle" font-family="Georgia, serif" font-size="22" fill="#57534e">' . $kat . '</text>'
         . '<text x="300" y="365" text-anchor="middle" font-family="Georgia, serif" font-size="28" font-weight="bold" fill="#1c1917">' . $nama . '</text>'
         . '<text x="300" y="410" text-anchor="middle" font-family="sans-serif" font-size="18" fill="#a84b2c">Warna: ' . $warna . '</text>'
         . '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

if (!isset($_SESSION['atelier_init'])) {
    ob_start();
    $admin = new Admin("Admin Reka", "admin@atelier-rent.id", "admin123");
    $customer = new Customer("Reka Wardhana", "reka@wardhana.id", "customer123");

    $katFormal = new ClothingCategory(1, "Formal", "Busana resmi untuk wisuda, jamuan bisnis, dan resepsi.");
    $katPesta = new ClothingCategory(2, "Pesta & Gaun", "Gaun malam dan gaun pesta dengan material istimewa.");
    $katKostum = new ClothingCategory(3, "Kostum Tematik", "Kostum karakter untuk pertunjukan panggung, festival, dan drama.");

    $baju1 = new Suit(1, "Jas Tuxedo Standar Hitam", "L", "Hitam Arang", 100000, 4, $katFormal, 25000);
    $baju2 = new Suit(2, "Jas Formal Midnight Navy", "XL", "Navy Tua", 220000, 3, $katFormal, 35000);
    $baju3 = new Dress(3, "Gaun Malam A-Line Sutra", "M", "Merah Marun", 175000, 3, $katPesta, "A-Line Klasik");
    $baju4 = new Dress(4, "Gaun Ballgown Glamour", "S", "Emerald Green", 320000, 2, $katPesta, "Ballgown Satin");
    $baju5 = new Costume(5, "Kostum Bajak Laut Petualang", "L", "Cokelat Kulit", 95000, 3, $katKostum, "Bajak Laut Karibia", 20000);
    $baju6 = new Costume(6, "Kostum Ksatria Tradisional", "M", "Hitam Emas", 130000, 2, $katKostum, "Ksatria Kerajaan", 30000);

    $admin->addClothing($baju1);
    $admin->addClothing($baju2);
    $admin->addClothing($baju3);
    $admin->addClothing($baju4);
    $admin->addClothing($baju5);
    $admin->addClothing($baju6);
    ob_end_clean();

    $_SESSION['admin'] = $admin;
    $_SESSION['customer'] = $customer;
    $_SESSION['categories'] = [$katFormal, $katPesta, $katKostum];
    $_SESSION['catalog'] = [$baju1, $baju2, $baju3, $baju4, $baju5, $baju6];
    $_SESSION['activity_logs'] = [
        "Sistem siap: 6 koleksi busana awal berhasil didaftarkan ke inventaris atelier."
    ];
    $_SESSION['atelier_init'] = true;
}

/** @var Admin $admin */
$admin = $_SESSION['admin'];
/** @var Customer $customer */
$customer = $_SESSION['customer'];
/** @var ClothingCategory[] $categories */
$categories = $_SESSION['categories'];
/** @var Clothing[] $catalog */
$catalog = $_SESSION['catalog'];
// Adopt old session associations once; the domain graph is the source of truth.
foreach ($_SESSION['invoices'] ?? [] as $invoice) {
    $invoice->getRental()->registerInvoice($invoice);
}
foreach ($_SESSION['returns'] ?? [] as $rentalReturn) {
    $rentalReturn->getRental()->restoreReturn($rentalReturn);
}
unset($_SESSION['rentals'], $_SESSION['returns'], $_SESSION['invoices']);

/** @var Rental[] $rentals */
$rentals = $customer->viewRentalHistory();
/** @var RentalReturn[] $returns */
$returns = [];
/** @var Invoice[] $invoices */
$invoices = [];
foreach ($rentals as $rental) {
    $rentalReturn = $rental->getReturn();
    if ($rentalReturn !== null) {
        $returns[$rental->getRentalId()] = $rentalReturn;
    }
    // Keep the existing screen behavior: publish the sole invoice after rent is paid.
    if ($rental->getPaidAmount() > 0 && $rental->getPaidAmount() >= $rental->calculateTotal()) {
        $invoices[$rental->getRentalId()] = $rental->getInvoice();
    }
}

function temukanBajuById(array $daftarBaju, int $id): ?Clothing {
    foreach ($daftarBaju as $baju) {
        if ($baju->getClothingId() === $id) {
            return $baju;
        }
    }
    return null;
}

function temukanRentalById(array $daftarRental, int $id): ?Rental {
    foreach ($daftarRental as $rental) {
        if ($rental->getRentalId() === $id) {
            return $rental;
        }
    }
    return null;
}

// Authentication is separate from the seeded domain objects and their rental history.
function currentUser(): ?User {
    return match ($_SESSION['authenticated_role'] ?? null) {
        'customer' => $_SESSION['customer'],
        'admin' => $_SESSION['admin'],
        default => null,
    };
}

function authenticateUser(mixed $email, mixed $password, mixed $role = null): ?User {
    if (!is_string($email) || !is_string($password) || $email === '' || $password === '') {
        throw new InvalidArgumentException('Email dan kata sandi wajib diisi.');
    }
    if ($role !== null && !in_array($role, ['customer', 'admin'], true)) {
        throw new InvalidArgumentException('Peran akun tidak valid.');
    }
    foreach (['customer', 'admin'] as $candidateRole) {
        if ($role !== null && $role !== $candidateRole) continue;
        $user = $_SESSION[$candidateRole];
        if ($user->login($email, $password)) {
            session_regenerate_id(true);
            $_SESSION['authenticated_role'] = strtolower($user->getRole());
            return $user;
        }
    }
    return null;
}

function logoutUser(): void {
    unset($_SESSION['authenticated_role']);
    session_regenerate_id(true);
}

function csrfToken(): string {
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function validCsrf(mixed $token): bool {
    return is_string($token) && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Only local GET screens and their single numeric selection can be resumed.
function safeReturnPath(mixed $next): string {
    if (!is_string($next) || !preg_match(
        '/\A(index|sewa|pembayaran|pengembalian|invoice|admin)\.php(?:\?([a-z_]+)=([1-9][0-9]*))?\z/D',
        $next,
        $parts
    )) return 'index.php';
    if (!isset($parts[2])) return $next;
    $key = match ($parts[1]) {
        'sewa' => 'clothing_id',
        'pembayaran', 'pengembalian', 'invoice' => 'rental_id',
        'index' => 'kategori',
        default => null,
    };
    return $parts[2] === $key ? $next : 'index.php';
}

function loginUrl(string $next = 'index.php'): string {
    return 'login.php?next=' . rawurlencode(safeReturnPath($next));
}

function denyAccess(string $message, string $next = 'index.php'): never {
    global $rentals, $customer, $admin;
    http_response_code(403);
    $pageTitle = 'Akses terbatas | Atelier Rent';
    $currentPage = 'login';
    require __DIR__ . '/includes/header.php';
    echo '<section class="atelier-empty"><h1 class="h3">Akses terbatas</h1><p>'
        . bersihkan($message) . '</p><a class="btn btn-atelier" href="'
        . bersihkan(loginUrl($next)) . '">Masuk dengan akun yang sesuai</a>'
        . ' <a class="btn btn-atelier-outline" href="index.php">Kembali ke koleksi</a></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

function requireAuth(?string $role = null, ?string $next = null): User {
    $next ??= safeReturnPath(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php')
        . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']));
    $user = currentUser();
    if ($user === null) {
        header('Location: ' . loginUrl($next), true, 303);
        exit;
    }
    if ($role !== null && strtolower($user->getRole()) !== $role) {
        denyAccess($role === 'customer'
            ? 'Pemesanan sewa memerlukan akun Customer. Masuk sebagai Customer untuk melanjutkan pilihan busana.'
            : 'Halaman dan tindakan ini hanya tersedia untuk Admin.', $next);
    }
    return $user;
}

function requireCsrf(): void {
    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        denyAccess('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
