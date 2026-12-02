<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
requireAuth();

$currentPage = 'pembayaran';
$pageTitle = 'Kasir & Pembayaran Sewa | Atelier Rent';

$selectedRentalId = (int)($_GET['rental_id'] ?? 0);
$rentalBayar = $selectedRentalId > 0 ? temukanRentalById($rentals, $selectedRentalId) : null;

if (!$rentalBayar || $rentalBayar->getOutstandingAmount() <= 0) {
    foreach ($rentals as $r) {
        if ($r->getOutstandingAmount() > 0) {
            $rentalBayar = $r;
            $selectedRentalId = $r->getRentalId();
            break;
        }
    }
}

$daftarBelumLunas = array_filter($rentals, fn(Rental $r) => $r->getOutstandingAmount() > 0);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-intro">
  <h1>Pembayaran sewa</h1>
  <p>Periksa rincian pesanan dan selesaikan tagihan dengan tunai, transfer bank, atau dompet digital.</p>
</div>

<?php if (!empty($daftarBelumLunas) && $rentalBayar && $rentalBayar->getOutstandingAmount() > 0): ?>
  <?php if (count($daftarBelumLunas) > 1): ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
      <span class="small fw-semibold text-muted">Pilih Transaksi:</span>
      <?php foreach ($daftarBelumLunas as $r): ?>
        <a href="pembayaran.php?rental_id=<?= $r->getRentalId(); ?>" class="btn btn-sm <?= ($r->getRentalId() === $rentalBayar->getRentalId()) ? 'btn-atelier' : 'btn-atelier-outline'; ?>">
          Sewa #<?= $r->getRentalId(); ?> (<?= formatRupiah($r->getOutstandingAmount()); ?>)
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="row g-4 align-items-start">
    <div class="col-lg-7">
      <div class="atelier-panel">
        <h2 class="h4 mb-3">Pembayaran Transaksi <span class="font-code">#<?= $rentalBayar->getRentalId(); ?></span></h2>
        <form method="POST" action="proses.php">
          <?= csrfField(); ?>
          <input type="hidden" name="action" value="proses_bayar">
          <input type="hidden" name="rental_id" value="<?= $rentalBayar->getRentalId(); ?>">

          <div class="mb-3">
            <label for="metode_pembayaran_select" class="form-label">Metode Pembayaran</label>
            <select name="metode_pembayaran" id="metode_pembayaran_select" class="form-select" required onchange="toggleMetodeInput(this.value)">
              <option value="tunai">Uang Tunai</option>
              <option value="transfer">Transfer Bank</option>
              <option value="ewallet">Dompet Digital / QRIS</option>
            </select>
            <div class="form-text">Pilih metode pembayaran yang ingin digunakan untuk transaksi ini.</div>
          </div>

          <div id="field_tunai" class="mb-3">
            <label for="input_uang_tunai" class="form-label">Nominal Uang Tunai Diterima (Rp)</label>
            <input
              type="number"
              name="uang_tunai"
              id="input_uang_tunai"
              class="form-control"
              min="<?= (int)$rentalBayar->getOutstandingAmount(); ?>"
              value="<?= (int)$rentalBayar->getOutstandingAmount(); ?>"
              step="5000"
              oninput="hitungKembalian(this.value)"
            >
            <div class="form-text" id="help_kembalian">Minimal sama dengan sisa tagihan: <?= formatRupiah($rentalBayar->getOutstandingAmount()); ?>.</div>
          </div>

          <div id="field_transfer" class="mb-3 d-none">
            <label for="input_bank_nama" class="form-label">Rekening Bank Tujuan</label>
            <select name="bank_nama" id="input_bank_nama" class="form-select">
              <option value="BCA">Bank BCA (8820-192-801 a.n. Atelier Rent)</option>
              <option value="Mandiri">Bank Mandiri (137-00-1928-111 a.n. Atelier Rent)</option>
              <option value="BNI">Bank BNI (082-192-3490 a.n. Atelier Rent)</option>
              <option value="BRI">Bank BRI (0206-01-002931-50 a.n. Atelier Rent)</option>
            </select>
            <div class="form-text">Simulasi transfer otomatis memverifikasi sebesar sisa tagihan.</div>
          </div>

          <div id="field_ewallet" class="mb-3 d-none">
            <label for="input_ewallet_provider" class="form-label">Penyedia Dompet Digital</label>
            <select name="ewallet_provider" id="input_ewallet_provider" class="form-select">
              <option value="QRIS Standar">QRIS Merchant Nasional</option>
              <option value="GoPay">GoPay</option>
              <option value="OVO">OVO</option>
              <option value="DANA">DANA</option>
            </select>
            <div class="form-text">Simulasi pembayaran digital tercatat langsung ke transaksi.</div>
          </div>

          <button type="submit" class="btn btn-atelier w-100 mt-2">
            Proses Pembayaran &amp; Terbitkan Invoice
          </button>
        </form>
      </div>
    </div>

    <div class="col-lg-5">
      <aside class="atelier-summary">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h5 mb-0">Rincian Sewa <span class="font-code">#<?= $rentalBayar->getRentalId(); ?></span></h2>
          <span class="stock-pill rented"><?= bersihkan($rentalBayar->getStatus()); ?></span>
        </div>

        <div class="spec-row"><span class="spec-label">Penyewa</span><span class="spec-val"><?= bersihkan($rentalBayar->getCustomer()->getName()); ?></span></div>
        <div class="spec-row"><span class="spec-label">Tanggal Sewa</span><span class="spec-val"><?= formatTanggal($rentalBayar->getRentalDate()); ?></span></div>
        <div class="spec-row"><span class="spec-label">Jadwal Kembali</span><span class="spec-val"><?= formatTanggal($rentalBayar->getPlannedReturnDate()); ?></span></div>

        <div class="mt-3 pt-3 border-top">
          <div class="small fw-semibold text-muted mb-2">Daftar Busana</div>
          <?php foreach ($rentalBayar->getItems() as $item):
            $b = $item->getClothing();
            $m = getMediaBusana($b);
            $fb = getFallbackSvgDataUri($b);
          ?>
            <div class="d-flex gap-3 p-2 mb-2 rounded border">
              <img src="<?= bersihkan($m['url']); ?>" alt="<?= bersihkan($m['alt']); ?>" width="64" height="80" class="thumb-mini" onerror="this.onerror=null;this.src='<?= $fb; ?>';">
              <div class="flex-grow-1 small">
                <div class="fw-semibold text-dark"><?= bersihkan($b->getClothingName()); ?></div>
                <div class="text-muted">
                  <?= $item->getQuantity(); ?> unit x <?= $item->getRentalDays(); ?> hari x <?= formatRupiah($item->getPricePerDay()); ?>
                  <?php if ($item->getAdditionalFee() > 0): ?>
                    <br>Biaya tambahan: <?= formatRupiah($item->getAdditionalFee()); ?>
                  <?php endif; ?>
                </div>
                <div class="fw-bold text-dark mt-1">Subtotal: <?= formatRupiah($item->calculateSubtotal()); ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="mt-3 pt-3 border-top">
          <div class="spec-row"><span class="spec-label">Total Sewa</span><span class="spec-val"><?= formatRupiah($rentalBayar->calculateTotal()); ?></span></div>
          <div class="spec-row"><span class="spec-label">Sudah Dibayar</span><span class="spec-val"><?= formatRupiah($rentalBayar->getPaidAmount()); ?></span></div>
          <?php if ($rentalBayar->getReturnFee() > 0): ?>
            <div class="spec-row"><span class="spec-label">Denda Pengembalian</span><span class="spec-val"><?= formatRupiah($rentalBayar->getReturnFee()); ?></span></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between align-items-baseline mt-3 pt-2 border-top">
            <span class="fw-semibold">Sisa Tagihan</span>
            <span class="price-figure"><?= formatRupiah($rentalBayar->getOutstandingAmount()); ?></span>
          </div>
        </div>
      </aside>
    </div>
  </div>

  <script>
  const sisaTagihan = <?= (float)$rentalBayar->getOutstandingAmount(); ?>;

  function toggleMetodeInput(val) {
    document.getElementById('field_tunai').classList.toggle('d-none', val !== 'tunai');
    document.getElementById('field_transfer').classList.toggle('d-none', val !== 'transfer');
    document.getElementById('field_ewallet').classList.toggle('d-none', val !== 'ewallet');
  }

  function hitungKembalian(val) {
    const diterima = parseFloat(val) || 0;
    const helpEl = document.getElementById('help_kembalian');
    if (diterima >= sisaTagihan) {
      const kembalian = diterima - sisaTagihan;
      const formatted = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
      }).format(kembalian);
      helpEl.innerHTML = 'Uang cukup. Kembalian: <strong>' + formatted + '</strong>';
      helpEl.style.color = '#2b6e4e';
    } else {
      helpEl.textContent = 'Uang tunai masih kurang dari total tagihan.';
      helpEl.style.color = '#92400e';
    }
  }
  </script>
<?php else: ?>
  <div class="atelier-empty">
    <h2 class="h5 mb-2">Tidak Ada Tagihan Menunggu Pembayaran</h2>
    <p class="text-muted mb-3">Seluruh pesanan sewa yang ada saat ini sudah lunas atau kamu belum membuat pesanan baru.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
      <a href="sewa.php" class="btn btn-atelier">Buat Pesanan Sewa Baru</a>
      <a href="invoice.php" class="btn btn-atelier-outline">Lihat Daftar Invoice</a>
    </div>
  </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
