<?php
$flash = getFlash();
$signedInUser = currentUser();
$pendingPayCount = $signedInUser ? count(array_filter($rentals, fn(Rental $r) => $r->getOutstandingAmount() > 0)) : 0;
$activeRentCount = $signedInUser ? count(array_filter($rentals, fn(Rental $r) => $r->getStatus() === 'RENTED')) : 0;
$navItems = ['katalog' => ['index.php', 'Koleksi']];
if (!$signedInUser || $signedInUser instanceof Customer) {
    $navItems['sewa'] = ['sewa.php', 'Sewa busana'];
}
if ($signedInUser) {
    $navItems += [
        'pembayaran' => ['pembayaran.php', 'Kasir'],
        'pengembalian' => ['pengembalian.php', 'Pengembalian'],
        'invoice' => ['invoice.php', 'Invoice'],
    ];
    if ($signedInUser instanceof Admin) $navItems['admin'] = ['admin.php', 'Admin'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= bersihkan($pageTitle ?? 'Atelier Rent'); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 view-<?= bersihkan($currentPage ?? 'katalog'); ?>">
<a href="#konten-utama" class="skip-link">Langsung ke konten</a>
<header class="atelier-navbar no-print">
  <nav class="navbar navbar-expand-lg" aria-label="Navigasi utama Atelier Rent">
    <div class="container">
      <a class="atelier-brand" href="index.php" aria-label="Atelier Rent, koleksi">atelier rent<span class="brand-dot">.</span></a>
      <button class="navbar-toggler atelier-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#atelierNavMenu" aria-controls="atelierNavMenu" aria-expanded="false" aria-label="Buka menu navigasi">Menu</button>
      <div class="collapse navbar-collapse" id="atelierNavMenu">
        <ul class="navbar-nav atelier-nav-list ms-auto">
          <?php foreach ($navItems as $page => [$url, $label]):
              $isActive = ($currentPage ?? '') === $page;
              $badgeCount = match ($page) {
                  'pembayaran' => $pendingPayCount,
                  'pengembalian' => $activeRentCount,
                  default => 0,
              };
          ?>
            <li class="nav-item">
              <a class="atelier-nav-link<?= $isActive ? ' active' : ''; ?>" href="<?= $url; ?>"<?= $isActive ? ' aria-current="page"' : ''; ?>>
                <?= $label; ?>
                <?php if ($badgeCount > 0): ?>
                  <span class="nav-count-badge" aria-label="<?= $badgeCount; ?> <?= $page === 'pembayaran' ? 'tagihan menunggu' : 'sewa aktif'; ?>"><?= $badgeCount; ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="nav-auth">
          <div class="nav-identity"><small><?= $signedInUser ? bersihkan($signedInUser->getRole()) : 'Tamu'; ?></small><?php if ($signedInUser): ?><strong><?= bersihkan($signedInUser->getName()); ?></strong><?php endif; ?></div>
          <?php if ($signedInUser): ?>
            <form method="POST" action="proses.php">
              <?= csrfField(); ?>
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="btn btn-sm btn-atelier-outline">Keluar</button>
            </form>
          <?php else: ?>
            <a class="btn btn-sm btn-atelier" href="<?= bersihkan(loginUrl()); ?>"<?= ($currentPage ?? '') === 'login' ? ' aria-current="page"' : ''; ?>>Masuk</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>
</header>

<main class="container atelier-main flex-grow-1" id="konten-utama" tabindex="-1">
  <?php if ($flash):
    $bsType = match ($flash['tipe']) {
        'success' => 'alert-success',
        'danger' => 'alert-danger',
        'warning' => 'alert-warning',
        default => 'alert-secondary',
    };
  ?>
    <div class="alert <?= $bsType; ?> alert-dismissible fade show no-print mb-4" role="alert">
      <?= bersihkan($flash['pesan']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
    </div>
  <?php endif; ?>
