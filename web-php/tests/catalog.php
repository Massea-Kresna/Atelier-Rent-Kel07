<?php
declare(strict_types=1);

// Exercise the rendered catalog in an isolated demo session, including without mbstring.
session_save_path(sys_get_temp_dir());
session_id('atelier-catalog-' . bin2hex(random_bytes(8)));
$_GET = ['kategori' => '1', 'q' => 'NAVY'];
ob_start();
try {
    require __DIR__ . '/../index.php';
    $html = ob_get_contents();
} finally {
    ob_end_clean();
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}

if (!preg_match('/<div class="catalog-grid">([\s\S]*?)<\/section>/', $html, $matches)
        || !str_contains($matches[1], 'Jas Formal Midnight Navy')
        || str_contains($matches[1], 'Jas Tuxedo Standar Hitam')
        || substr_count($matches[1], 'class="garment-card"') !== 1) {
    throw new RuntimeException('Kategori dan pencarian tanpa membedakan kapital harus menampilkan hanya jas Navy.');
}
echo "Catalog query regression checks passed.\n";
