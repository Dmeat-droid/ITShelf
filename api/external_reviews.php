<?php
// api/external_reviews.php
require_once __DIR__ . '/../config.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

function sendExternalReviewResponse(int $bookId, string $type, string $msg): void {
    $_SESSION['review_flash'] = ['type' => $type, 'msg' => $msg];
    $target = $bookId > 0
        ? BASE_URL . '/books/detail.php?id=' . $bookId . '#reviews-section'
        : BASE_URL . '/books/index.php';
    header('Location: ' . $target);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// 1. GET: membaca daftar review & rata-rata rating
if ($method === 'GET') {
    cekRole(['customer', 'staff', 'admin']);

    header('Content-Type: application/json; charset=utf-8');

    $bookId = (int)($_GET['book_id'] ?? 0);
    if ($bookId <= 0) {
        http_response_code(400);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Parameter book_id wajib diisi dan harus berupa angka positif.'
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    $stmt = $pdo->prepare('
        SELECT r.id, r.book_id, r.rating, r.comment, r.created_at, u.username, u.role
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.book_id = ?
        ORDER BY r.created_at DESC
    ');
    $stmt->execute([$bookId]);
    $reviews = $stmt->fetchAll();

    $total = count($reviews);
    $avg   = $total > 0
        ? round(array_sum(array_column($reviews, 'rating')) / $total, 1)
        : 0;

    http_response_code(200);
    echo json_encode([
        'status'         => 'success',
        'book_id'        => $bookId,
        'total_reviews'  => $total,
        'average_rating' => $avg,
        'data'           => $reviews
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// 2. POST: Read External API (DummyJSON)
if ($method === 'POST') {
    cekRole(['admin']);

    $bookId = (int)($_POST['book_id'] ?? 0);
    $limit  = min(max((int)($_POST['limit'] ?? 3), 1), 10);

    if ($bookId <= 0) {
        sendExternalReviewResponse(0, 'danger', 'ID buku tidak valid.');
    }

    // Pastikan buku ada di database
    $bookStmt = $pdo->prepare('SELECT id FROM books WHERE id = ?');
    $bookStmt->execute([$bookId]);
    if (!$bookStmt->fetch()) {
        sendExternalReviewResponse(0, 'danger', 'Buku tidak ditemukan.');
    }

    // Ambil daftar customer dari database lokal agar FK user_id valid
    $customerStmt = $pdo->query("SELECT id FROM users WHERE role = 'customer'");
    $customerIds  = $customerStmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($customerIds)) {
        sendExternalReviewResponse($bookId, 'warning', 'Belum ada akun customer di database untuk dipetakan sebagai pengulas.');
    }

    // Panggil External API DummyJSON via cURL
    $skip = random_int(0, 100);
    $url  = "https://dummyjson.com/comments?limit={$limit}&skip={$skip}";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        sendExternalReviewResponse($bookId, 'danger', 'Gagal mengambil data dari External API DummyJSON.');
    }

    $externalData = json_decode($response, true);
    $comments     = $externalData['comments'] ?? [];

    $checkDupStmt = $pdo->prepare('SELECT id FROM reviews WHERE book_id = ? AND user_id = ?');
    $insertStmt   = $pdo->prepare('INSERT INTO reviews (book_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');

    $insertedCount = 0;
    foreach ($comments as $item) {
        $randomUserId = (int)$customerIds[array_rand($customerIds)];

        // Lewati jika customer ini sudah pernah mengulas buku tersebut
        $checkDupStmt->execute([$bookId, $randomUserId]);
        if ($checkDupStmt->fetch()) {
            continue;
        }

        $rating  = random_int(3, 5);
        $comment = trim((string)($item['body'] ?? ''));
        if ($comment === '') {
            continue;
        }

        $insertStmt->execute([$bookId, $randomUserId, $rating, $comment]);
        $insertedCount++;
    }

    if ($insertedCount === 0) {
        sendExternalReviewResponse($bookId, 'warning', 'Semua customer yang terpilih sudah pernah mengulas buku ini. Coba lagi atau tambah akun customer.');
    }

    sendExternalReviewResponse($bookId, 'success', "Generate {$insertedCount} review berhasil.");
}

http_response_code(405);
die('405 Method Not Allowed');