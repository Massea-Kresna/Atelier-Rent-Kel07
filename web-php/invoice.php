<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
requireAuth();

$currentPage = 'invoice';
$pageTitle = 'Faktur & Invoice Resmi | Atelier Rent';

$selectedRentalId = (int)($_GET['rental_id'] ?? 0);
$viewRentalId = $selectedRentalId;
if ($viewRentalId === 0 && !empty($invoices)) {
    $viewRentalId = (int)array_key_first($invoices);
}

/** @var Invoice|null $selectedInvoice */
$selectedInvoice = $invoices[$viewRentalId] ?? null;

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-intro no-print">
  <h1>Invoice sewa</h1>
  <p>Lembar bukti transaksi penyewaan busana yang terbit otomatis setelah pembayaran lunas melalui menu Kasir.</p>
</div>

<?php if (!empty($invoices)): ?>
  <div class="d-flex flex-wrap align-items-center gap-2 mb-4 no-print">
    <span class="small fw-semibold text-muted">Pilih Faktur:</span>
    <?php foreach ($invoices as $id => $inv): ?>
      <a href="invoice.php?rental_id=<?= $id; ?>" class="btn btn-sm <?= ($id === $viewRentalId) ? 'btn-atelier' : 'btn-atelier-outline'; ?>">
        <span class="font-code"><?= bersihkan($inv->getInvoiceNumber()); ?></span> (Sewa #<?= $id; ?>)
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($selectedInvoice):
    $invRental = $selectedInvoice->getRental();
  ?>
    <article class="invoice-sheet">
      <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3">
        <div>
          <div class="font-editorial h3 mb-1">Atelier Rent</div>
          <div class="small text-muted">
            Penyewaan busana formal, gaun &amp; kostum
          </div>
        </div>
        <div class="text-sm-end">
          <div class="font-code h4 fw-bold mb-1"><?= bersihkan($selectedInvoice->getInvoiceNumber()); ?></div>
          <div class="small text-muted mb-2">Terbit: <?= formatTanggal($selectedInvoice->getIssueDate()); ?></div>
          <span class="stock-pill ready">Lunas Terbayar</span>
        </div>
      </div>

      <div class="invoice-divider"></div>

      <div class="row g-3 mb-4">
        <div class="col-sm-6">
          <div class="small text-muted">Diterbitkan Untuk</div>
          <div class="fw-bold"><?= bersihkan($invRental->getCustomer()->getName()); ?></div>
          <div class="small text-muted"><?= bersihkan($invRental->getCustomer()->getEmail()); ?></div>
        </div>
        <div class="col-sm-6 text-sm-end">
          <div class="small text-muted">Periode Peminjaman</div>
          <div class="fw-bold"><?= formatTanggal($invRental->getRentalDate()); ?> s.d. <?= formatTanggal($invRental->getPlannedReturnDate()); ?></div>
          <div class="small text-muted">Status: <?= bersihkan($invRental->getStatus()); ?></div>
        </div>
      </div>

      <div class="table-responsive mb-4">
        <table class="table atelier-table border">
          <thead>
            <tr>
              <th>Deskripsi Busana</th>
              <th>Qty</th>
              <th>Durasi</th>
              <th>Tarif / Hari</th>
              <th>Biaya Khusus</th>
              <th class="text-end">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($invRental->getItems() as $item): ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?= bersihkan($item->getClothing()->getClothingName()); ?></div>
                  <div class="small text-muted">Ukuran <?= bersihkan($item->getClothing()->getSize()); ?> &bull; Warna <?= bersihkan($item->getClothing()->getColor()); ?></div>
                </td>
                <td><?= $item->getQuantity(); ?> unit</td>
                <td><?= $item->getRentalDays(); ?> hari</td>
                <td><?= formatRupiah($item->getPricePerDay()); ?></td>
                <td><?= formatRupiah($item->getAdditionalFee()); ?></td>
                <td class="text-end fw-semibold"><?= formatRupiah($item->calculateSubtotal()); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="row justify-content-end">
        <div class="col-md-5">
          <div class="spec-row"><span class="spec-label">Subtotal Sewa</span><span class="spec-val"><?= formatRupiah($invRental->calculateTotal()); ?></span></div>
          <?php if ($invRental->getReturnFee() > 0): ?>
            <div class="spec-row"><span class="spec-label">Denda Pengembalian</span><span class="spec-val"><?= formatRupiah($invRental->getReturnFee()); ?></span></div>
          <?php endif; ?>
          <div class="spec-row"><span class="spec-label">Pembayaran Terverifikasi</span><span class="spec-val"><?= formatRupiah($invRental->getPaidAmount()); ?></span></div>
          <div class="d-flex justify-content-between align-items-baseline mt-3 pt-2 border-top">
            <span class="fw-bold">Total Pembayaran</span>
            <span class="price-figure"><?= formatRupiah($invRental->calculateTotal()); ?></span>
          </div>
        </div>
      </div>

      <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mt-4 pt-3 border-top no-print">
        <span class="small text-muted">Denda pengembalian, jika ada, dicatat terpisah saat barang dikembalikan.</span>
        <button type="button" class="btn btn-atelier-outline" onclick="window.print()">Cetak Faktur</button>
      </div>
    </article>
  <?php endif; ?>
<?php else: ?>
  <div class="atelier-empty">
    <h2 class="h5 mb-2">Belum Ada Invoice Terbit</h2>
    <p class="text-muted mb-3">Faktur otomatis muncul setelah kamu menyelesaikan pembayaran pesanan di halaman Kasir.</p>
    <a href="sewa.php" class="btn btn-atelier">Mulai Sewa Busana</a>
  </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
