<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
requireAuth();

$currentPage = 'pengembalian';
$pageTitle = 'Pengembalian Busana & Denda | Atelier Rent';

$selectedRentalId = (int)($_GET['rental_id'] ?? 0);
$rentalsSedangDipinjam = array_filter($rentals, fn(Rental $r) => $r->getStatus() === 'RENTED');

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-intro">
  <h1>Pengembalian busana</h1>
  <p>Catat tanggal pengembalian nyata dan kondisi fisik busana. Keterlambatan melewati jadwal rencana otomatis dikenakan denda Rp 10.000 per hari.</p>
</div>

<?php if (!empty($rentalsSedangDipinjam)): ?>
  <div class="row g-4 align-items-start mb-5">
    <div class="col-lg-7">
      <div class="atelier-panel">
        <h2 class="h4 mb-3">Formulir Pengembalian</h2>
        <form method="POST" action="proses.php">
          <?= csrfField(); ?>
          <input type="hidden" name="action" value="proses_pengembalian">

          <div class="mb-3">
            <label for="select_rental_return" class="form-label">Transaksi Sewa Aktif</label>
            <select name="rental_id" id="select_rental_return" class="form-select" required onchange="hitungDendaPreview()">
              <?php foreach ($rentalsSedangDipinjam as $r): ?>
                <option
                  value="<?= $r->getRentalId(); ?>"
                  data-planned="<?= $r->getPlannedReturnDate()->format('Y-m-d'); ?>"
                  <?= ($selectedRentalId === $r->getRentalId()) ? 'selected' : ''; ?>
                >
                  Sewa #<?= $r->getRentalId(); ?> | <?= bersihkan($r->getCustomer()->getName()); ?> (Jadwal Kembali: <?= formatTanggal($r->getPlannedReturnDate()); ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Pilih pesanan yang busananya masih dipinjam.</div>
          </div>

          <div class="mb-3">
            <label for="input_tanggal_kembali" class="form-label">Tanggal Pengembalian Nyata</label>
            <input type="date" name="tanggal_kembali" id="input_tanggal_kembali" class="form-control" value="<?= date('Y-m-d'); ?>" required onchange="hitungDendaPreview()">
            <div class="form-text" id="preview_denda_text">Pilih tanggal pengembalian untuk melihat estimasi denda keterlambatan.</div>
          </div>

          <div class="mb-3">
            <label for="input_kondisi_baju" class="form-label">Kondisi Busana Saat Diserahkan</label>
            <select name="kondisi_baju" id="input_kondisi_baju" class="form-select" required>
              <option value="Baik &amp; Lengkap">Baik, Bersih, dan Lengkap</option>
              <option value="Baik (Perlu Cuci Standar)">Baik (Perlu cuci kering berkala)</option>
              <option value="Noda Ringan">Ada Noda Ringan</option>
              <option value="Aksesori Kurang">Aksesori Karakter Kurang Lengkap</option>
            </select>
          </div>

          <div class="mb-4">
            <label for="input_catatan_kembali" class="form-label">Catatan Pemeriksaan Admin</label>
            <textarea name="catatan_pengembalian" id="input_catatan_kembali" class="form-control" rows="3">Semua kelengkapan busana telah diperiksa dan diserahterimakan.</textarea>
          </div>

          <button type="submit" class="btn btn-atelier w-100">
            Simpan Pengembalian &amp; Kembalikan Stok
          </button>
        </form>
      </div>
    </div>

    <div class="col-lg-5">
      <aside class="atelier-summary">
        <h2 class="h5 mb-3">Aturan Pengembalian</h2>
        <ul class="small text-muted ps-3 mb-0 d-flex flex-column gap-2">
          <li>Keterlambatan melewati jadwal kembali dikenakan denda <strong class="text-dark">Rp 10.000 per hari per transaksi</strong>.</li>
          <li>Setelah pengembalian disimpan, stok setiap busana langsung tersedia kembali di katalog.</li>
          <li>Jika muncul denda keterlambatan, sisa tagihan denda bisa langsung diselesaikan melalui halaman Kasir.</li>
        </ul>
      </aside>
    </div>
  </div>

  <script>
  function hitungDendaPreview() {
    const selectEl = document.getElementById('select_rental_return');
    const dateEl = document.getElementById('input_tanggal_kembali');
    const outEl = document.getElementById('preview_denda_text');
    if (!selectEl || !dateEl || !outEl) return;
    const plannedStr = selectEl.options[selectEl.selectedIndex].dataset.planned;
    const actualStr = dateEl.value;
    if (!plannedStr || !actualStr) return;

    const planned = new Date(plannedStr + 'T00:00:00');
    const actual = new Date(actualStr + 'T00:00:00');
    const diffDays = Math.round((actual - planned) / (1000 * 60 * 60 * 24));
    if (diffDays > 0) {
      const denda = diffDays * 10000;
      const fmt = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(denda);
      outEl.innerHTML = 'Terlambat <strong>' + diffDays + ' hari</strong>. Estimasi denda: <strong>' + fmt + '</strong>.';
      outEl.style.color = '#92400e';
    } else {
      outEl.textContent = 'Tepat waktu. Tidak ada denda keterlambatan.';
      outEl.style.color = '#2b6e4e';
    }
  }
  document.addEventListener('DOMContentLoaded', hitungDendaPreview);
  </script>
<?php else: ?>
  <div class="atelier-empty mb-5">
    <h2 class="h5 mb-2">Tidak Ada Busana yang Sedang Disewa</h2>
    <p class="text-muted mb-3">Semua pesanan sewa sudah dikembalikan atau kamu belum membuat penyewaan aktif.</p>
    <a href="sewa.php" class="btn btn-atelier">Mulai Sewa Busana</a>
  </div>
<?php endif; ?>

<?php if (!empty($returns)): ?>
  <section aria-labelledby="heading-riwayat-kembali">
    <h2 id="heading-riwayat-kembali" class="h4 mb-3">Riwayat Pengembalian Selesai</h2>
    <div class="atelier-table-wrap">
      <div class="table-responsive">
        <table class="table atelier-table">
          <thead>
            <tr>
              <th>No. Sewa</th>
              <th>Penyewa</th>
              <th>Jadwal Kembali</th>
              <th>Tanggal Riil</th>
              <th>Kondisi</th>
              <th>Denda</th>
              <th>Catatan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($returns as $rentId => $ret): ?>
              <tr>
                <td class="font-code fw-bold">#<?= $rentId; ?></td>
                <td><?= bersihkan($ret->getRental()->getCustomer()->getName()); ?></td>
                <td><?= formatTanggal($ret->getRental()->getPlannedReturnDate()); ?></td>
                <td><?= formatTanggal($ret->getReturnDate()); ?></td>
                <td><?= bersihkan($ret->getConditionOnReturn()); ?></td>
                <td class="fw-bold">
                  <?= formatRupiah($ret->getTotalFee()); ?>
                </td>
                <td><?= bersihkan($ret->getNotes()); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
