<?php
require_once __DIR__ . '/../config.php';

// 1. Hanya staff & admin
cekRole(['staff', 'admin']);

// 2. Hanya boleh lewat POST (link GET biasa tidak boleh menghapus data)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('405 Method Not Allowed: Penghapusan hanya lewat form POST.');
}

// 3. Validasi id
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'ID buku tidak valid.'];
    header('Location: ' . BASE_URL . '/books/index.php');
    exit;
}

// 4. Hapus (reviews & borrowings ikut terhapus karena ON DELETE CASCADE)
$stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Buku berhasil dihapus.'];
} else {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Buku tidak ditemukan atau sudah dihapus.'];
}

header('Location: ' . BASE_URL . '/books/index.php');
exit;
