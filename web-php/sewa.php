<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
requireAuth('customer');

$currentPage = 'sewa';
$pageTitle = 'Formulir Pemesanan Sewa | Atelier Rent';

$selectedId = (int)($_GET['clothing_id'] ?? 0);
$selectedClothing = temukanBajuById($catalog, $selectedId);

if (!$selectedClothing && !empty($catalog)) {
    foreach ($catalog as $b) {
        if ($b->getStock() > 0) {
            $selectedClothing = $b;
            $selectedId = $b->getClothingId();
            break;
        }
    }
}

$biayaKhusus = 0.0;
$labelBiayaKhusus = '';
if ($selectedClothing instanceof Suit) {
    $biayaKhusus = $selectedClothing->getDryCleaningFee();
    $labelBiayaKhusus = 'Biaya Dry Cleaning';
} elseif ($selectedClothing instanceof Costume) {
    $biayaKhusus = $selectedClothing->getAccessoryFee();
    $labelBiayaKhusus = 'Biaya Aksesori';
}

$mediaTerpilih = $selectedClothing ? getMediaBusana($selectedClothing) : null;
$fallbackTerpilih = $selectedClothing ? getFallbackSvgDataUri($selectedClothing) : '';

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-intro">
  <h1>Sewa busana</h1>
  <p>Pilih busana, tentukan durasi dan jumlah unit, lalu periksa estimasi biaya sebelum melanjutkan pembayaran.</p>
</div>

<div class="row g-4 align-items-start">
  <div class="col-lg-7">
    <div class="atelier-panel">
      <h2 class="h4 mb-3">Rincian Reservasi</h2>
      <form method="POST" action="proses.php">
        <?= csrfField(); ?>
        <input type="hidden" name="action" value="sewa_baru">

        <div class="mb-3">
          <label for="input_clothing_id" class="form-label">Pilih Busana</label>
          <select name="clothing_id" id="input_clothing_id" class="form-select" required onchange="location.href='sewa.php?clothing_id=' + this.value">
            <option value="">Pilih salah satu koleksi busana</option>
            <?php foreach ($catalog as $item): ?>
              <option value="<?= $item->getClothingId(); ?>" <?= ($selectedId === $item->getClothingId()) ? 'selected' : ''; ?>>
                <?= bersihkan($item->getClothingName()); ?> (Stok: <?= $item->getStock(); ?> unit) | <?= formatRupiah($item->getRentalPrice()); ?>/hari
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Mengganti pilihan akan memperbarui foto pratinjau dan estimasi biaya di samping.</div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-sm-6">
            <label for="input_rental_days" class="form-label">Durasi Sewa (Hari)</label>
            <input type="number" name="rental_days" id="input_rental_days" class="form-control" min="1" max="30" value="2" required oninput="hitungEstimasi()">
            <div class="form-text">Minimal 1 hari, maksimal 30 hari.</div>
          </div>
          <div class="col-sm-6">
            <label for="input_quantity" class="form-label">Jumlah Unit (Qty)</label>
            <input type="number" name="quantity" id="input_quantity" class="form-control" min="1" max="<?= $selectedClothing ? max(1, $selectedClothing->getStock()) : 1; ?>" value="1" required oninput="hitungEstimasi()">
            <div class="form-text">Maksimal sesuai sisa stok tersedia.</div>
          </div>
        </div>

        <div class="mb-4">
          <label for="input_customer_name" class="form-label">Pelanggan Peminjam</label>
          <input type="text" id="input_customer_name" class="form-control" value="<?= bersihkan($customer->getName()); ?> (<?= bersihkan($customer->getEmail()); ?>)" readonly>
          <div class="form-text">Pesanan menggunakan data pelanggan yang aktif pada sesi ini.</div>
        </div>

        <div class="d-grid gap-2 d-sm-flex">
          <button type="submit" class="btn btn-atelier flex-grow-1" <?= ($selectedClothing && $selectedClothing->getStock() <= 0) ? 'disabled' : ''; ?>>
            <?= ($selectedClothing && $selectedClothing->getStock() <= 0) ? 'Stok Busana Habis' : 'Konfirmasi & Lanjut ke Pembayaran'; ?>
          </button>
          <a href="index.php" class="btn btn-atelier-outline">Kembali ke Katalog</a>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-5">
    <?php if ($selectedClothing && $mediaTerpilih): ?>
      <aside class="atelier-summary">
        <h2 class="h5 mb-3">Pratinjau &amp; Estimasi Biaya</h2>
        <img
          src="<?= bersihkan($mediaTerpilih['url']); ?>"
          alt="<?= bersihkan($mediaTerpilih['alt']); ?>"
          width="600"
          height="450"
          class="thumb-preview-wide mb-3"
          onerror="this.onerror=null;this.src='<?= $fallbackTerpilih; ?>';"
        >
        <div class="spec-row">
          <span class="spec-label">Busana</span>
          <span class="spec-val"><?= bersihkan($selectedClothing->getClothingName()); ?></span>
        </div>
        <div class="spec-row">
          <span class="spec-label">Kategori</span>
          <span class="spec-val"><?= bersihkan($selectedClothing->getCategory()->getCategoryName()); ?></span>
        </div>
        <div class="spec-row">
          <span class="spec-label">Ukuran &amp; Warna</span>
          <span class="spec-val"><?= bersihkan($selectedClothing->getSize()); ?> / <?= bersihkan($selectedClothing->getColor()); ?></span>
        </div>
        <div class="spec-row">
          <span class="spec-label">Sisa Stok</span>
          <span class="spec-val"><?= $selectedClothing->getStock(); ?> unit</span>
        </div>
        <div class="spec-row">
          <span class="spec-label">Tarif per Hari</span>
          <span class="spec-val"><?= formatRupiah($selectedClothing->getRentalPrice()); ?></span>
        </div>
        <?php if ($biayaKhusus > 0): ?>
          <div class="spec-row">
            <span class="spec-label"><?= bersihkan($labelBiayaKhusus); ?></span>
            <span class="spec-val"><?= formatRupiah($biayaKhusus); ?> / baju</span>
          </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-baseline mt-3 pt-3 border-top">
          <span class="fw-semibold">Perkiraan Total</span>
          <span class="price-figure" id="display_estimasi_total">
            <?= formatRupiah(($selectedClothing->getRentalPrice() * 2) + $biayaKhusus); ?>
          </span>
        </div>
        <p class="small text-muted mt-2 mb-0">
          Harga sewa dihitung per hari untuk setiap unit. Biaya tambahan, jika ada, dikenakan satu kali per baju.
        </p>
      </aside>

      <script>
      const tarifHarian = <?= (float)$selectedClothing->getRentalPrice(); ?>;
      const tarifKhusus = <?= (float)$biayaKhusus; ?>;

      function hitungEstimasi() {
        const days = Math.max(1, parseInt(document.getElementById('input_rental_days').value, 10) || 1);
        const qty = Math.max(1, parseInt(document.getElementById('input_quantity').value, 10) || 1);
        const total = (tarifHarian * days * qty) + (tarifKhusus * qty);
        document.getElementById('display_estimasi_total').textContent = new Intl.NumberFormat('id-ID', {
          style: 'currency',
          currency: 'IDR',
          minimumFractionDigits: 0
        }).format(total);
      }
      </script>
    <?php else: ?>
      <div class="atelier-empty">
        <h2 class="h5 mb-2">Belum Ada Busana Tersedia</h2>
        <p class="text-muted mb-3">Semua koleksi sedang kosong atau belum dipilih. Tambahkan stok di panel Admin atau kembali ke katalog.</p>
        <a href="admin.php" class="btn btn-atelier-outline">Buka Panel Admin</a>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
