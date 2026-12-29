<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/riwayat.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa. Silakan coba lagi.');
    redirect('pages/riwayat.php');
}

$u = current_user();
$penyewaanId = (int)($_POST['penyewaan_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$komentar = trim($_POST['komentar'] ?? '');

if ($penyewaanId <= 0 || !ulasan_valid($rating, $komentar)) {
    set_flash('danger', 'Pilih rating 1–5 bintang dan tulis komentar minimal 3 karakter (maksimal 1000 karakter).');
    redirect('pages/riwayat.php');
}

// Pastikan transaksi milik user ini dan berstatus selesai
$stmt = $pdo->prepare("SELECT id, kode, status FROM penyewaan WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->execute([$penyewaanId, $u['id']]);
$sewa = $stmt->fetch();

if (!$sewa) {
    set_flash('danger', 'Data penyewaan tidak ditemukan.');
    redirect('pages/riwayat.php');
}

if ($sewa['status'] !== 'selesai') {
    set_flash('danger', 'Rating dan komentar hanya dapat diberikan setelah penyewaan selesai.');
    redirect('pages/riwayat.php');
}

try {
    $cek = $pdo->prepare("SELECT id FROM ulasan WHERE penyewaan_id = ? LIMIT 1");
    $cek->execute([$penyewaanId]);
    if ($cek->fetch()) {
        set_flash('info', "Ulasan untuk transaksi {$sewa['kode']} sudah pernah dikirim.");
        redirect('pages/riwayat.php');
    }

    db_insert_returning_id(
        $pdo,
        "INSERT INTO ulasan (penyewaan_id, user_id, rating, komentar) VALUES (?, ?, ?, ?)",
        [$penyewaanId, $u['id'], $rating, $komentar]
    );

    set_flash('success', "Terima kasih! Rating & ulasan untuk {$sewa['kode']} berhasil disimpan.");
} catch (PDOException $e) {
    $sqlState = $e->getCode();
    if ($sqlState === '23000' || $sqlState === '23505') {
        set_flash('info', "Ulasan untuk transaksi {$sewa['kode']} sudah pernah dikirim.");
    } else {
        set_flash('danger', 'Gagal menyimpan ulasan: ' . $e->getMessage());
    }
}

redirect('pages/riwayat.php');
