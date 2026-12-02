</main>

<footer class="atelier-footer mt-auto no-print">
  <div class="container footer-inner">
    <a class="atelier-brand" href="index.php" aria-label="Atelier Rent, koleksi">atelier rent<span class="brand-dot">.</span></a>
    <nav class="footer-links" aria-label="Navigasi bawah">
      <a href="index.php#daftar-koleksi">Koleksi</a>
      <a href="index.php#cara-sewa">Cara sewa</a>
      <a href="sewa.php">Mulai sewa</a>
      <a class="photo-credit" href="https://unsplash.com/license" target="_blank" rel="noopener noreferrer">Foto referensi: Unsplash</a>
    </nav>
    <div class="footer-session">
      <?php if ($signedInUser): ?>
        <span><?= bersihkan($signedInUser->getRole()); ?>: <strong><?= bersihkan($signedInUser->getName()); ?></strong></span>
        <form method="POST" action="proses.php" class="d-inline" onsubmit="return confirm('Atur ulang semua transaksi dan kembalikan stok katalog ke kondisi awal?');">
          <?= csrfField(); ?>
          <input type="hidden" name="action" value="reset_sistem">
          <button type="submit" class="btn btn-sm btn-atelier-outline">Reset Sesi Demo</button>
        </form>
      <?php else: ?>
        <span>Tamu · <a href="<?= bersihkan(loginUrl()); ?>">Masuk untuk menyewa</a></span>
      <?php endif; ?>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous" defer></script>
</body>
</html>
