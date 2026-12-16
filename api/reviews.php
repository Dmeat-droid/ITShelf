<?php
// api/reviews.php
require_once __DIR__ . '/../config.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

function sendReviewResponse(int $bookId, string $type, string $msg): void {
    $_SESSION['review_flash'] = ['type' => $type, 'msg' => $msg];
    $target = $bookId > 0
        ? BASE_URL . '/books/detail.php?id=' . $bookId . '#reviews-section'
        : BASE_URL . '/books/index.php';
    header('Location: ' . $target);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('405 Method Not Allowed');
}

$action = $_POST['action'] ?? '';
$bookId = (int)($_POST['book_id'] ?? 0);

if ($bookId <= 0) {
    sendReviewResponse(0, 'danger', 'ID buku tidak valid.');
}

// 1. CREATE
if ($action === 'create') {
    cekRole(['customer', 'staff', 'admin']);

    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    $userId  = currentUserId();

    if ($rating < 1 || $rating > 5 || $comment === '') {
        sendReviewResponse($bookId, 'danger', 'Rating (1–5) dan komentar wajib diisi.');
    }

    $checkStmt = $pdo->prepare('SELECT id FROM reviews WHERE book_id = ? AND user_id = ?');
    $checkStmt->execute([$bookId, $userId]);

    if ($checkStmt->fetch()) {
        sendReviewResponse($bookId, 'warning', 'Anda sudah memberikan review untuk buku ini. Silakan edit review Anda.');
    }

    $stmt = $pdo->prepare('INSERT INTO reviews (book_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');
    $stmt->execute([$bookId, $userId, $rating, $comment]);

    sendReviewResponse($bookId, 'success', 'Review berhasil ditambahkan.');
}

// 2. UPDATE
if ($action === 'update') {
    cekRole(['customer', 'staff', 'admin']);

    $reviewId = (int)($_POST['review_id'] ?? 0);
    $rating   = (int)($_POST['rating'] ?? 0);
    $comment  = trim($_POST['comment'] ?? '');

    $stmt = $pdo->prepare('SELECT user_id FROM reviews WHERE id = ? AND book_id = ?');
    $stmt->execute([$reviewId, $bookId]);
    $review = $stmt->fetch();

    if (!$review) {
        sendReviewResponse($bookId, 'danger', 'Review tidak ditemukan.');
    }

    cekOwner((int)$review['user_id']);

    if ($rating < 1 || $rating > 5 || $comment === '') {
        sendReviewResponse($bookId, 'danger', 'Rating (1–5) dan komentar wajib diisi.');
    }

    $updateStmt = $pdo->prepare('UPDATE reviews SET rating = ?, comment = ? WHERE id = ?');
    $updateStmt->execute([$rating, $comment, $reviewId]);

    sendReviewResponse($bookId, 'success', 'Review berhasil diperbarui.');
}

// 3. DELETE
if ($action === 'delete') {
    cekRole(['customer', 'staff', 'admin']);

    $reviewId = (int)($_POST['review_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT user_id FROM reviews WHERE id = ? AND book_id = ?');
    $stmt->execute([$reviewId, $bookId]);
    $review = $stmt->fetch();

    if (!$review) {
        sendReviewResponse($bookId, 'danger', 'Review tidak ditemukan.');
    }

    cekOwner((int)$review['user_id']);

    $delStmt = $pdo->prepare('DELETE FROM reviews WHERE id = ?');
    $delStmt->execute([$reviewId]);

    sendReviewResponse($bookId, 'success', 'Review berhasil dihapus.');
}

sendReviewResponse($bookId, 'danger', 'Action tidak dikenali.');