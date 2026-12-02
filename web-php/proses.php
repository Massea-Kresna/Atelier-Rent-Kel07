<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if (!in_array($contentType, ['application/json', 'application/x-www-form-urlencoded', 'multipart/form-data'], true)) {
    http_response_code(415);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Gunakan formulir atau Content-Type: application/json untuk aksi akun.']);
    exit;
}

// Account API accepts JSON only, with the session token in a non-simple header.
if ($contentType === 'application/json') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || array_is_list($data)) {
            throw new InvalidArgumentException('Data akun harus berupa objek JSON.');
        }
        $accountAction = $data['action'] ?? '';
        $user = currentUser();
        if ($accountAction === 'update_profile' && $user === null) {
            http_response_code(401);
            echo json_encode(['error' => 'Login diperlukan untuk memperbarui profil.']);
            exit;
        }
        if (!validCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            http_response_code(403);
            echo json_encode(['error' => 'Token CSRF tidak valid.']);
            exit;
        }
        if ($accountAction === 'login') {
            $user = authenticateUser($data['email'] ?? null, $data['password'] ?? null, $data['role'] ?? null);
            if ($user === null) {
                http_response_code(401);
                echo json_encode(['error' => 'Email atau kata sandi salah.']);
                exit;
            }
        } elseif ($accountAction === 'update_profile') {
            unset($data['action']);
            $user->updateProfile($data);
        } else {
            throw new InvalidArgumentException('Aksi akun tidak valid.');
        }
        echo json_encode([
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'phone' => $user->getPhone(),
            'address' => $user->getAddress(),
            'role' => $user->getRole(),
        ], JSON_UNESCAPED_UNICODE);
    } catch (JsonException | InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$action = $_POST['action'] ?? '';
if (in_array($action, ['login', 'update_profile'], true)) {
    http_response_code(415);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Aksi akun memerlukan Content-Type: application/json.']);
    exit;
}
$returnTo = match ($action) {
    'sewa_baru' => 'sewa.php' . ((int)($_POST['clothing_id'] ?? 0) > 0 ? '?clothing_id=' . (int)$_POST['clothing_id'] : ''),
    'proses_bayar' => 'pembayaran.php',
    'proses_pengembalian' => 'pengembalian.php',
    'tambah_stok' => 'admin.php',
    default => 'index.php',
};
$requiredRole = match ($action) {
    'sewa_baru' => 'customer',
    'tambah_stok' => 'admin',
    default => null,
};
requireAuth($requiredRole, $returnTo);
requireCsrf();

if ($action === 'logout') {
    logoutUser();
    setFlash('Kamu sudah keluar. Riwayat sewa dan stok demo tetap tersimpan.', 'info');
    header('Location: index.php', true, 303);
    exit;
}

if ($action === 'sewa_baru') {
    $clothingId = (int)($_POST['clothing_id'] ?? 0);
    $days = (int)($_POST['rental_days'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 0);

    $baju = temukanBajuById($catalog, $clothingId);

    if ($baju === null) {
        setFlash("Pakaian yang dipilih tidak ditemukan dalam katalog.", "danger");
        header("Location: sewa.php");
        exit;
    }

    if ($days <= 0 || $qty <= 0) {
        setFlash("Durasi peminjaman dan jumlah baju harus lebih besar dari nol.", "danger");
        header("Location: sewa.php?clothing_id=" . $clothingId);
        exit;
    }

    if (!$baju->isAvailable($qty)) {
        setFlash("Stok tidak mencukupi untuk " . $baju->getClothingName() . ". Stok tersedia: " . $baju->getStock() . " unit.", "warning");
        header("Location: sewa.php?clothing_id=" . $clothingId);
        exit;
    }

    try {
        $rental = $customer->createRental($baju, $days, $qty);

        $_SESSION['activity_logs'][] = "Pesanan sewa #" . $rental->getRentalId() . " dibuat: " . $baju->getClothingName() . " (" . $qty . " unit, " . $days . " hari).";

        setFlash("Pesanan sewa #" . $rental->getRentalId() . " berhasil dibuat. Periksa rincian biaya dan selesaikan pembayaran di bawah ini.", "success");
        header("Location: pembayaran.php?rental_id=" . $rental->getRentalId());
        exit;
    } catch (Exception $e) {
        setFlash("Gagal memproses pemesanan sewa: " . $e->getMessage(), "danger");
        header("Location: sewa.php?clothing_id=" . $clothingId);
        exit;
    }

} elseif ($action === 'proses_bayar') {
    $rentalId = (int)($_POST['rental_id'] ?? 0);
    $metode = $_POST['metode_pembayaran'] ?? '';
    $rental = temukanRentalById($rentals, $rentalId);

    if (!$rental) {
        setFlash("Transaksi sewa tidak ditemukan.", "danger");
        header("Location: pembayaran.php");
        exit;
    }

    $tagihan = $rental->getOutstandingAmount();
    if ($tagihan <= 0) {
        setFlash("Tagihan untuk transaksi sewa #" . $rentalId . " sudah lunas.", "info");
        header("Location: invoice.php?rental_id=" . $rentalId);
        exit;
    }

    try {
        $pembayaranBerhasil = false;
        $detailPesan = "";

        ob_start();
        if ($metode === 'tunai') {
            $uangDiterima = (float)($_POST['uang_tunai'] ?? 0);
            $payment = new CashPayment($rental, $tagihan, $uangDiterima);
            if ($uangDiterima < $tagihan) {
                ob_end_clean();
                throw new InvalidArgumentException("Uang tunai kurang. Total tagihan: " . formatRupiah($tagihan) . ", diterima: " . formatRupiah($uangDiterima));
            }
            $pembayaranBerhasil = $payment->processPayment();
            $kembalian = $uangDiterima - $tagihan;
            $detailPesan = "Pembayaran tunai diterima " . formatRupiah($uangDiterima) . ". Kembalian: " . formatRupiah($kembalian);
        } elseif ($metode === 'transfer') {
            $bank = bersihkan($_POST['bank_nama'] ?? 'BCA');
            $payment = new TransferPayment($rental, $tagihan, $bank);
            $pembayaranBerhasil = $payment->processPayment();
            $detailPesan = "Transfer bank " . $bank . " berhasil diverifikasi sebesar " . formatRupiah($tagihan);
        } elseif ($metode === 'ewallet') {
            $provider = bersihkan($_POST['ewallet_provider'] ?? 'QRIS');
            $payment = new EWalletPayment($rental, $tagihan, $provider);
            $pembayaranBerhasil = $payment->processPayment();
            $detailPesan = "Pembayaran via " . $provider . " sukses diterima sebesar " . formatRupiah($tagihan);
        } else {
            ob_end_clean();
            throw new InvalidArgumentException("Metode pembayaran tidak valid.");
        }
        ob_end_clean();

        if ($pembayaranBerhasil) {
            $_SESSION['activity_logs'][] = "Pembayaran sewa #" . $rental->getRentalId() . " lunas via " . $payment->getPaymentMethod() . " (" . formatRupiah($tagihan) . ").";

            setFlash("Pembayaran berhasil diselesaikan (" . $detailPesan . "). Faktur resmi sewa telah diterbitkan.", "success");
            header("Location: invoice.php?rental_id=" . $rental->getRentalId());
            exit;
        } else {
            setFlash("Pembayaran gagal diproses oleh sistem.", "danger");
            header("Location: pembayaran.php?rental_id=" . $rentalId);
            exit;
        }
    } catch (Exception $e) {
        setFlash("Kesalahan pembayaran: " . $e->getMessage(), "danger");
        header("Location: pembayaran.php?rental_id=" . $rentalId);
        exit;
    }

} elseif ($action === 'proses_pengembalian') {
    $rentalId = (int)($_POST['rental_id'] ?? 0);
    $tglKembaliInput = $_POST['tanggal_kembali'] ?? date('Y-m-d');
    $kondisi = bersihkan($_POST['kondisi_baju'] ?? 'Baik');
    $catatan = bersihkan($_POST['catatan_pengembalian'] ?? 'Semua busana lengkap');

    $rental = temukanRentalById($rentals, $rentalId);

    if (!$rental) {
        setFlash("Data sewa tidak ditemukan.", "danger");
        header("Location: pengembalian.php");
        exit;
    }

    if ($rental->getStatus() === 'RETURNED') {
        setFlash("Penyewaan ini sudah selesai dan busana telah dikembalikan sebelumnya.", "warning");
        header("Location: pengembalian.php");
        exit;
    }

    try {
        $returnDate = new DateTimeImmutable($tglKembaliInput);
        ob_start();
        $rentalReturn = new RentalReturn($rental, $returnDate, $kondisi, $catatan);
        $admin->processReturn($rentalReturn);
        ob_end_clean();

        $denda = $rentalReturn->calculateTotalFee();

        $_SESSION['activity_logs'][] = "Pengembalian sewa #" . $rental->getRentalId() . " diproses. Kondisi: " . $kondisi . ". Denda: " . formatRupiah($denda);

        $pesanSukses = "Pengembalian busana sewa #" . $rental->getRentalId() . " berhasil dicatat. Seluruh stok pakaian telah dikembalikan ke inventaris toko.";
        if ($denda > 0) {
            $pesanSukses .= " Terdapat denda keterlambatan sebesar " . formatRupiah($denda) . ".";
        }

        setFlash($pesanSukses, "success");
        header("Location: pengembalian.php?rental_id=" . $rentalId);
        exit;
    } catch (Exception $e) {
        setFlash("Gagal memproses pengembalian: " . $e->getMessage(), "danger");
        header("Location: pengembalian.php?rental_id=" . $rentalId);
        exit;
    }

} elseif ($action === 'tambah_stok') {
    $clothingId = (int)($_POST['clothing_id'] ?? 0);
    $tambahQty = (int)($_POST['jumlah_stok'] ?? 0);
    $alasan = bersihkan($_POST['alasan_penyesuaian'] ?? 'Restok inventaris atelier');

    $baju = temukanBajuById($catalog, $clothingId);

    if (!$baju) {
        setFlash("Pakaian tidak ditemukan dalam sistem.", "danger");
        header("Location: admin.php");
        exit;
    }

    if ($tambahQty <= 0) {
        setFlash("Jumlah penambahan stok harus lebih dari nol.", "danger");
        header("Location: admin.php");
        exit;
    }

    try {
        ob_start();
        $admin->adjustStock($baju, $tambahQty, $alasan);
        ob_end_clean();

        $_SESSION['activity_logs'][] = "Admin restok " . $baju->getClothingName() . " (+" . $tambahQty . " unit). Catatan: " . $alasan;

        setFlash("Stok " . $baju->getClothingName() . " berhasil ditambah sebanyak " . $tambahQty . " unit.", "success");
        header("Location: admin.php");
        exit;
    } catch (Exception $e) {
        setFlash("Gagal memperbarui stok: " . $e->getMessage(), "danger");
        header("Location: admin.php");
        exit;
    }

} elseif ($action === 'reset_sistem') {
    $_SESSION = [];
    session_regenerate_id(true);
    setFlash("Semua data sesi demo berhasil diatur ulang ke kondisi awal katalog.", "info");
    header("Location: index.php");
    exit;
} else {
    header("Location: index.php");
    exit;
}
