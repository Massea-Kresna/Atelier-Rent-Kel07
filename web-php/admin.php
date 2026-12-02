<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
requireAuth('admin');

$currentPage = 'admin';
$pageTitle = 'Inventaris & Log Admin | Atelier Rent';

$totalKoleksi = count($catalog);
$totalStokSiap = 0;
foreach ($catalog as $b) {
    $totalStokSiap += $b->getStock();
}
$totalSewaAktif = count(array_filter($rentals, fn(Rental $r) => $r->getStatus() === 'RENTED'));
$totalInvoiceLunas = count($invoices);

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-workspace">
  <nav class="admin-sidebar" aria-label="Navigasi pengelolaan">
    <span class="small text-muted">Atelier Rent</span>
    <a class="admin-side-link" href="#inventaris">Inventaris</a>
    <a class="admin-side-link" href="#restok">Tambah stok</a>
    <a class="admin-side-link" href="#aktivitas">Aktivitas</a>
  </nav>
  <div class="admin-content">
<div class="page-intro">
  <h1>Kelola atelier</h1>
  <p>Pantau koleksi dan ketersediaan busana, tambahkan stok, serta tinjau aktivitas penyewaan.</p>
</div>

<div class="admin-kpis">
  <div class="admin-kpi"><span class="small text-muted">Koleksi busana</span><strong class="h3 mb-0"><?= $totalKoleksi; ?> <small class="fs-6">model</small></strong></div>
  <div class="admin-kpi"><span class="small text-muted">Stok siap sewa</span><strong class="h3 mb-0"><?= $totalStokSiap; ?> <small class="fs-6">unit</small></strong></div>
  <div class="admin-kpi"><span class="small text-muted">Sewa aktif</span><strong class="h3 mb-0"><?= $totalSewaAktif; ?> <small class="fs-6">transaksi</small></strong></div>
  <div class="admin-kpi"><span class="small text-muted">Invoice terbit</span><strong class="h3 mb-0"><?= $totalInvoiceLunas; ?> <small class="fs-6">lembar</small></strong></div>
</div>

<section id="inventaris" class="admin-section mb-5" aria-labelledby="heading-stok-admin">
  <h2 id="heading-stok-admin" class="h4 mb-3">Inventaris busana</h2>
  <div class="atelier-table-wrap">
    <div class="table-responsive">
      <table class="table atelier-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Busana</th>
            <th>Kategori</th>
            <th>Ukuran</th>
            <th>Warna</th>
            <th>Tarif / Hari</th>
            <th>Stok</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($catalog as $b):
            $m = getMediaBusana($b);
            $fb = getFallbackSvgDataUri($b);
          ?>
            <tr>
              <td class="font-code">#<?= $b->getClothingId(); ?></td>
              <td>
                <div class="d-flex align-items-center gap-3">
                  <img src="<?= bersihkan($m['url']); ?>" alt="<?= bersihkan($m['alt']); ?>" width="64" height="80" class="thumb-mini" onerror="this.onerror=null;this.src='<?= $fb; ?>';">
                  <strong><?= bersihkan($b->getClothingName()); ?></strong>
                </div>
              </td>
              <td><?= bersihkan($b->getCategory()->getCategoryName()); ?></td>
              <td><?= bersihkan($b->getSize()); ?></td>
              <td><?= bersihkan($b->getColor()); ?></td>
              <td><?= formatRupiah($b->getRentalPrice()); ?></td>
              <td class="fw-bold"><?= $b->getStock(); ?> unit</td>
              <td>
                <?php if ($b->getStock() > 0): ?>
                  <span class="stock-pill ready">Siap Sewa</span>
                <?php else: ?>
                  <span class="stock-pill empty">Habis</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<div class="row g-4 align-items-start">
  <div class="col-lg-6">
    <div id="restok" class="atelier-panel admin-section">
      <h2 class="h4 mb-3">Tambah Stok Busana</h2>
      <form method="POST" action="proses.php">
        <?= csrfField(); ?>
        <input type="hidden" name="action" value="tambah_stok">

        <div class="mb-3">
          <label for="select_restock_baju" class="form-label">Pilih Busana</label>
          <select name="clothing_id" id="select_restock_baju" class="form-select" required>
            <?php foreach ($catalog as $b): ?>
              <option value="<?= $b->getClothingId(); ?>">
                <?= bersihkan($b->getClothingName()); ?> (Stok: <?= $b->getStock(); ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label for="input_jumlah_stok" class="form-label">Jumlah Unit Tambahan</label>
          <input type="number" name="jumlah_stok" id="input_jumlah_stok" class="form-control" min="1" max="50" value="1" required>
          <div class="form-text">Tambahkan 1–50 unit ke stok yang tersedia.</div>
        </div>

        <div class="mb-4">
          <label for="input_alasan_stok" class="form-label">Catatan Penyesuaian</label>
          <input type="text" name="alasan_penyesuaian" id="input_alasan_stok" class="form-control" value="Pengadaan pakaian baru atelier" required>
        </div>

        <button type="submit" class="btn btn-atelier w-100">Simpan Penyesuaian Stok</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div id="aktivitas" class="atelier-panel admin-section">
      <h2 class="h4 mb-2">Aktivitas atelier</h2>
      <p class="small text-muted mb-3">Riwayat pendaftaran koleksi, pesanan sewa, pembayaran, pengembalian, dan restok.</p>
      <div class="log-panel" aria-label="Daftar log aktivitas sistem">
        <?php
          $logs = array_reverse($_SESSION['activity_logs'] ?? []);
          foreach ($logs as $l):
        ?>
          <div class="log-entry"><?= bersihkan($l); ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
  </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
