<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$currentPage = 'login';
$pageTitle = 'Masuk | Atelier Rent';
$next = safeReturnPath($_POST['next'] ?? $_GET['next'] ?? 'index.php');
$error = null;
$email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'Sesi formulir tidak valid. Coba masuk kembali melalui formulir ini.';
    } else {
        try {
            $user = authenticateUser($_POST['email'] ?? null, $_POST['password'] ?? null);
            if ($user === null) {
                http_response_code(401);
                $error = 'Email atau kata sandi salah. Periksa kembali akun demo yang digunakan.';
            } else {
                header('Location: ' . $next, true, 303);
                exit;
            }
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $error = $e->getMessage();
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout" aria-labelledby="login-title">
  <div class="auth-visual">
    <img src="assets/images/hero.webp" alt="Busana pilihan Atelier Rent" width="1200" height="1000">
  </div>
  <div class="auth-panel atelier-panel">
    <div class="page-intro">
      <h1 id="login-title">Masuk</h1>
      <p>Koleksi bisa dijelajahi tanpa akun. Masuk untuk menyewa dan mengelola transaksi busanamu.</p>
    </div>
    <?php if (currentUser()): ?>
      <p class="form-text mb-3">Kamu sedang masuk sebagai <?= bersihkan(currentUser()->getRole()); ?>. Gunakan kredensial akun lain untuk berganti peran. Pemesanan sewa hanya tersedia untuk Customer.</p>
    <?php endif; ?>
    <?php if ($error): ?>
      <div id="login-error" class="auth-error" role="alert"><?= bersihkan($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="login.php">
      <?= csrfField(); ?>
      <input type="hidden" name="next" value="<?= bersihkan($next); ?>">
      <div class="mb-3">
        <label for="login-email" class="form-label">Email</label>
        <input id="login-email" name="email" type="email" class="form-control" autocomplete="username" required value="<?= bersihkan($email); ?>"<?= $error ? ' aria-describedby="login-error"' : ''; ?>>
      </div>
      <div class="mb-4">
        <label for="login-password" class="form-label">Kata sandi</label>
        <input id="login-password" name="password" type="password" class="form-control" autocomplete="current-password" required<?= $error ? ' aria-describedby="login-error"' : ''; ?>>
      </div>
      <button class="btn btn-atelier w-100" type="submit">Masuk</button>
    </form>
    <p class="mt-3"><a class="text-link" href="index.php#daftar-koleksi">Kembali ke koleksi</a></p>
    <aside class="auth-demo" aria-label="Petunjuk akun demo">
      <p>Demo akademik lokal. Gunakan salah satu akun berikut; tidak perlu membuat akun baru.</p>
      <p><strong>Customer</strong><br>Email: reka@wardhana.id<br>Kata sandi: <code>customer123</code></p>
      <p><strong>Admin</strong><br>Email: admin@atelier-rent.id<br>Kata sandi: <code>admin123</code></p>
      <p class="mb-0">Setelah masuk, pilihan busanamu tetap tersedia. Masuk tidak langsung membuat pesanan.</p>
    </aside>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
