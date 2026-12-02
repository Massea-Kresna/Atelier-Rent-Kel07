<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$currentPage = 'katalog';
$pageTitle = 'Katalog Koleksi Busana | Atelier Rent';

$filterKategoriId = (int)($_GET['kategori'] ?? 0);
$keyword = trim((string)($_GET['q'] ?? ''));

$filteredCatalog = $catalog;
if ($filterKategoriId > 0) {
    $filteredCatalog = array_filter($filteredCatalog, function(Clothing $baju) use ($filterKategoriId) {
        return $baju->getCategory()->getCategoryId() === $filterKategoriId;
    });
}
if ($keyword !== '') {
    $searchPattern = '/' . preg_quote($keyword, '/') . '/iu';
    $filteredCatalog = array_filter($filteredCatalog, function(Clothing $baju) use ($searchPattern) {
        $haystack = $baju->getClothingName() . ' ' . $baju->getColor() . ' ' . $baju->getCategory()->getCategoryName();
        return preg_match($searchPattern, $haystack) === 1;
    });
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($filterKategoriId === 0 && $keyword === ''): ?>
<section class="rentique-hero">
  <div class="rentique-hero-copy">
    <h1 class="hero-title">Dress for<br><em>the moment.</em></h1>
    <p class="hero-lead">Sewa gaun, jas, dan kostum pilihan untuk setiap momen istimewamu.</p>
    <div class="hero-actions">
      <a href="#daftar-koleksi" class="btn btn-atelier">Jelajahi koleksi</a>
      <a href="sewa.php" class="btn btn-atelier-outline">Mulai sewa</a>
    </div>
  </div>
  <div class="rentique-hero-visual">
    <img src="assets/images/hero.webp" alt="Pilihan busana untuk momen istimewa" width="1200" height="1000" fetchpriority="high">
  </div>
</section>
<section class="rentique-section" aria-labelledby="heading-kategori">
  <div class="section-heading">
    <h2 id="heading-kategori">Temukan gayamu</h2>
    <a class="text-link" href="#daftar-koleksi">Lihat semua koleksi</a>
  </div>
  <div class="category-grid">
    <?php foreach ($categories as $kat):
      $categoryImage = match ($kat->getCategoryId()) {
          1 => 'suit.webp',
          2 => 'dress.webp',
          default => 'costume.webp',
      };
      $categoryLabel = match ($kat->getCategoryId()) {
          1 => 'Jas',
          2 => 'Gaun',
          default => 'Kostum',
      };
    ?>
      <a class="category-card" href="index.php?kategori=<?= $kat->getCategoryId(); ?>#daftar-koleksi">
        <img src="assets/images/<?= $categoryImage; ?>" alt="<?= bersihkan($kat->getCategoryName()); ?>" width="600" height="750" loading="lazy">
        <div class="category-caption"><h3><?= $categoryLabel; ?></h3><span aria-hidden="true">↗</span></div>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section id="daftar-koleksi" class="rentique-section" aria-labelledby="heading-katalog">
  <div class="section-heading">
    <h2 id="heading-katalog">Koleksi Atelier</h2>
    <a class="text-link" href="#cara-sewa">Cara sewa</a>
  </div>
  <div class="catalog-toolbar">
    <form method="GET" action="index.php" class="d-flex gap-2" role="search">
      <?php if ($filterKategoriId > 0): ?>
        <input type="hidden" name="kategori" value="<?= $filterKategoriId; ?>">
      <?php endif; ?>
      <label for="input-cari-busana" class="visually-hidden">Cari nama atau warna busana</label>
      <input
        type="search"
        id="input-cari-busana"
        name="q"
        value="<?= bersihkan($keyword); ?>"
        class="form-control"
        placeholder="Cari gaun, jas, atau warna..."
      >
      <button type="submit" class="btn btn-atelier-outline">Cari</button>
    </form>

  <nav class="d-flex flex-wrap gap-2" aria-label="Filter kategori busana">
    <a href="index.php<?= $keyword !== '' ? '?q=' . urlencode($keyword) : ''; ?>" class="filter-chip <?= ($filterKategoriId === 0) ? 'active' : ''; ?>">
      Semua Koleksi (<?= count($catalog); ?>)
    </a>
    <?php foreach ($categories as $kat):
      $qs = '?kategori=' . $kat->getCategoryId() . ($keyword !== '' ? '&q=' . urlencode($keyword) : '');
    ?>
      <a href="index.php<?= $qs; ?>" class="filter-chip <?= ($filterKategoriId === $kat->getCategoryId()) ? 'active' : ''; ?>">
        <?= bersihkan($kat->getCategoryName()); ?>
      </a>
    <?php endforeach; ?>
  </nav>
  </div>
  <p class="catalog-results">Menampilkan <?= count($filteredCatalog); ?> dari <?= count($catalog); ?> busana<?= $keyword !== '' ? ' untuk “' . bersihkan($keyword) . '”' : ''; ?>.</p>

  <?php if (empty($filteredCatalog)): ?>
    <div class="atelier-empty">
      <h3 class="h5 mb-2">Busana tidak ditemukan</h3>
      <p class="text-muted mb-3">Tidak ada koleksi yang cocok dengan filter kategori atau kata kunci pencarian saat ini.</p>
      <a href="index.php" class="btn btn-atelier">Tampilkan Semua Koleksi</a>
    </div>
  <?php else: ?>
    <div class="catalog-grid">
      <?php foreach ($filteredCatalog as $idx => $baju):
        $media = getMediaBusana($baju);
        $fallbackSvg = getFallbackSvgDataUri($baju);
        $biayaKhususLabel = 'Tidak ada biaya tambahan';
        $biayaKhususNilai = 0.0;
        $detailKhususLabel = '';
        $detailKhususNilai = '';

        if ($baju instanceof Suit) {
            $biayaKhususLabel = 'Biaya Dry Cleaning';
            $biayaKhususNilai = $baju->getDryCleaningFee();
        } elseif ($baju instanceof Dress) {
            $detailKhususLabel = 'Gaya Gaun';
            $detailKhususNilai = $baju->getDressStyle();
        } elseif ($baju instanceof Costume) {
            $detailKhususLabel = 'Tema Karakter';
            $detailKhususNilai = $baju->getTheme();
            $biayaKhususLabel = 'Biaya Aksesori';
            $biayaKhususNilai = $baju->getAccessoryFee();
        }
      ?>
          <article class="garment-card">
            <div class="garment-media-wrap">
              <img
                src="<?= bersihkan($media['url']); ?>"
                alt="<?= bersihkan($media['alt']); ?>"
                width="600"
                height="750"
                loading="<?= $idx < 3 ? 'eager' : 'lazy'; ?>"
                class="garment-img"
                onerror="this.onerror=null;this.src='<?= $fallbackSvg; ?>';"
              >
            </div>

            <div class="garment-body">
              <div class="garment-meta">
                <span><?= bersihkan($baju->getCategory()->getCategoryName()); ?> / <?= bersihkan($baju->getSize()); ?></span>
                <?php if ($baju->getStock() > 0): ?>
                  <span class="stock-pill ready">Tersedia <?= $baju->getStock(); ?> unit</span>
                <?php else: ?>
                  <span class="stock-pill empty">Stok Habis</span>
                <?php endif; ?>
              </div>

              <h3 class="garment-title"><?= bersihkan($baju->getClothingName()); ?></h3>
              <?php if ($detailKhususLabel !== ''): ?>
                <p class="garment-surcharge"><?= bersihkan($detailKhususLabel); ?>: <?= bersihkan($detailKhususNilai); ?></p>
              <?php endif; ?>


              <?php if ($biayaKhususNilai > 0): ?>
                <p class="garment-surcharge"><?= bersihkan($biayaKhususLabel); ?>: <?= formatRupiah($biayaKhususNilai); ?> / baju</p>
              <?php endif; ?>
              <div class="mt-auto">
                <p class="mb-3"><span class="price-figure"><?= formatRupiah($baju->getRentalPrice()); ?></span> <span class="price-unit">/ hari</span></p>
                <div class="garment-actions">
                  <?php if ($baju->getStock() > 0): ?>
                    <a href="sewa.php?clothing_id=<?= $baju->getClothingId(); ?>" class="btn btn-atelier">
                      Sewa
                    </a>
                  <?php else: ?>
                    <button type="button" class="btn btn-atelier" disabled>
                      Sedang Tidak Tersedia
                    </button>
                  <?php endif; ?>
                  <button
                    type="button"
                    class="btn btn-atelier-outline"
                    data-bs-toggle="modal"
                    data-bs-target="#detailBusanaModal"
                    data-nama="<?= bersihkan($baju->getClothingName()); ?>"
                    data-kategori="<?= bersihkan($baju->getCategory()->getCategoryName()); ?>"
                    data-ukuran="<?= bersihkan($baju->getSize()); ?>"
                    data-warna="<?= bersihkan($baju->getColor()); ?>"
                    data-kondisi="<?= bersihkan($baju->getCondition()); ?>"
                    data-stok="<?= $baju->getStock(); ?>"
                    data-tarif="<?= formatRupiah($baju->getRentalPrice()); ?>"
                    data-khusus-label="<?= bersihkan($biayaKhususLabel); ?>"
                    data-khusus-nilai="<?= $biayaKhususNilai > 0 ? formatRupiah($biayaKhususNilai) . ' / baju' : 'Gratis'; ?>"
                    data-material="<?= bersihkan($media['material']); ?>"
                    data-cocok="<?= bersihkan($media['cocok']); ?>"
                    data-foto="<?= bersihkan($media['url']); ?>"
                    data-fallback="<?= $fallbackSvg; ?>"
                    data-sewa-url="sewa.php?clothing_id=<?= $baju->getClothingId(); ?>"
                  >
                    Lihat detail
                  </button>
                </div>
              </div>
            </div>
          </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section id="cara-sewa" class="rentique-section" aria-labelledby="heading-cara-sewa">
  <div class="section-heading"><h2 id="heading-cara-sewa">Busana istimewa, tanpa repot.</h2></div>
  <ol class="rental-progress">
    <li><h3 class="h5">Pilih busana</h3><p class="text-muted">Jelajahi koleksi, periksa ukuran dan stok, lalu tentukan durasi serta jumlah unit.</p></li>
    <li><h3 class="h5">Selesaikan pembayaran</h3><p class="text-muted">Periksa rincian biaya dan pilih tunai, transfer bank, atau dompet digital. Invoice tersedia setelah lunas.</p></li>
    <li><h3 class="h5">Kenakan dan kembalikan</h3><p class="text-muted">Kembalikan busana sesuai jadwal. Keterlambatan dikenakan denda Rp 10.000 per hari per transaksi.</p></li>
  </ol>
</section>

<div class="modal fade" id="detailBusanaModal" tabindex="-1" aria-labelledby="modalBusanaTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h2 class="modal-title h4" id="modalBusanaTitle">Detail Busana</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup jendela detail"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row g-4 align-items-start">
          <div class="col-md-5">
            <img id="modalBusanaImg" src="" alt="" width="600" height="750" class="garment-img">
          </div>
          <div class="col-md-7">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span id="modalBusanaKat" class="badge text-bg-light border"></span>
              <span id="modalBusanaStok" class="stock-pill ready"></span>
            </div>
            <p class="price-figure mb-3"><span id="modalBusanaTarif"></span> <span class="price-unit">/ hari</span></p>
            <div class="mb-3">
              <div class="spec-row"><span class="spec-label">Ukuran</span><span id="modalBusanaUkuran" class="spec-val"></span></div>
              <div class="spec-row"><span class="spec-label">Warna</span><span id="modalBusanaWarna" class="spec-val"></span></div>
              <div class="spec-row"><span class="spec-label">Kondisi</span><span id="modalBusanaKondisi" class="spec-val"></span></div>
              <div class="spec-row"><span id="modalBusanaKhususLabel" class="spec-label"></span><span id="modalBusanaKhususNilai" class="spec-val"></span></div>
              <div class="spec-row"><span class="spec-label">Bahan</span><span id="modalBusanaMaterial" class="spec-val"></span></div>
              <div class="spec-row"><span class="spec-label">Rekomendasi Acara</span><span id="modalBusanaCocok" class="spec-val"></span></div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
              <a id="modalBusanaSewaBtn" href="sewa.php" class="btn btn-atelier flex-grow-1">Sewa Busana Ini</a>
              <button type="button" class="btn btn-atelier-outline" data-bs-dismiss="modal">Tutup</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEl = document.getElementById('detailBusanaModal');
  if (!modalEl) return;
  modalEl.addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    if (!btn) return;
    document.getElementById('modalBusanaTitle').textContent = btn.dataset.nama;
    document.getElementById('modalBusanaKat').textContent = btn.dataset.kategori;
    document.getElementById('modalBusanaTarif').textContent = btn.dataset.tarif;
    document.getElementById('modalBusanaUkuran').textContent = btn.dataset.ukuran;
    document.getElementById('modalBusanaWarna').textContent = btn.dataset.warna;
    document.getElementById('modalBusanaKondisi').textContent = btn.dataset.kondisi;
    document.getElementById('modalBusanaKhususLabel').textContent = btn.dataset.khususLabel;
    document.getElementById('modalBusanaKhususNilai').textContent = btn.dataset.khususNilai;
    document.getElementById('modalBusanaMaterial').textContent = btn.dataset.material;
    document.getElementById('modalBusanaCocok').textContent = btn.dataset.cocok;

    const imgEl = document.getElementById('modalBusanaImg');
    imgEl.onerror = function () {
      this.onerror = null;
      this.src = btn.dataset.fallback;
    };
    imgEl.src = btn.dataset.foto;
    imgEl.alt = btn.dataset.nama;

    const stok = parseInt(btn.dataset.stok, 10) || 0;
    const stokBadge = document.getElementById('modalBusanaStok');
    const sewaBtn = document.getElementById('modalBusanaSewaBtn');
    if (stok > 0) {
      stokBadge.textContent = 'Tersedia ' + stok + ' unit';
      stokBadge.className = 'stock-pill ready';
      sewaBtn.href = btn.dataset.sewaUrl;
      sewaBtn.classList.remove('disabled');
      sewaBtn.removeAttribute('aria-disabled');
      sewaBtn.textContent = 'Sewa Busana Ini';
    } else {
      stokBadge.textContent = 'Stok Habis';
      stokBadge.className = 'stock-pill empty';
      sewaBtn.href = '#';
      sewaBtn.classList.add('disabled');
      sewaBtn.setAttribute('aria-disabled', 'true');
      sewaBtn.textContent = 'Stok Sedang Habis';
    }
  });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
