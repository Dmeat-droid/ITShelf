<?php
// interactions/review.php
require_once __DIR__ . '/../config.php';

// Backend Review CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && basename($_SERVER['SCRIPT_FILENAME']) === 'review.php') {
    $action = $_POST['action'] ?? '';
    $bookId = (int)($_POST['book_id'] ?? 0);

    if ($bookId <= 0) {
        header('Location: ' . BASE_URL . '/books/index.php');
        exit;
    }

    if ($action === 'create') {
        cekRole(['customer']);

        $rating  = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        $userId  = currentUserId();

        if ($rating < 1 || $rating > 5 || $comment === '') {
            $_SESSION['review_flash'] = [
                'type' => 'danger',
                'msg'  => 'Rating (1–5) dan komentar wajib diisi.'
            ];
        } else {
            // Cek apakah customer sudah pernah memberi review pada buku ini
            $checkStmt = $pdo->prepare('SELECT id FROM reviews WHERE book_id = ? AND user_id = ?');
            $checkStmt->execute([$bookId, $userId]);

            if ($checkStmt->fetch()) {
                $_SESSION['review_flash'] = [
                    'type' => 'warning',
                    'msg'  => 'Anda sudah memberikan review untuk buku ini. Silakan edit review Anda.'
                ];
            } else {
                $stmt = $pdo->prepare('INSERT INTO reviews (book_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');
                $stmt->execute([$bookId, $userId, $rating, $comment]);

                $_SESSION['review_flash'] = [
                    'type' => 'success',
                    'msg'  => 'Review berhasil ditambahkan.'
                ];
            }
        }
    } elseif ($action === 'update') {
        cekRole(['customer']);

        $reviewId = (int)($_POST['review_id'] ?? 0);
        $rating   = (int)($_POST['rating'] ?? 0);
        $comment  = trim($_POST['comment'] ?? '');

        $stmt = $pdo->prepare('SELECT user_id FROM reviews WHERE id = ? AND book_id = ?');
        $stmt->execute([$reviewId, $bookId]);
        $review = $stmt->fetch();

        if (!$review) {
            $_SESSION['review_flash'] = [
                'type' => 'danger',
                'msg'  => 'Review tidak ditemukan.'
            ];
        } else {
            // Pastikan hanya pemilik review (atau staff/admin via cekOwner) yang bisa mengedit
            cekOwner((int)$review['user_id']);

            if ($rating < 1 || $rating > 5 || $comment === '') {
                $_SESSION['review_flash'] = [
                    'type' => 'danger',
                    'msg'  => 'Rating (1–5) dan komentar wajib diisi.'
                ];
            } else {
                $updateStmt = $pdo->prepare('UPDATE reviews SET rating = ?, comment = ? WHERE id = ?');
                $updateStmt->execute([$rating, $comment, $reviewId]);

                $_SESSION['review_flash'] = [
                    'type' => 'success',
                    'msg'  => 'Review berhasil diperbarui.'
                ];
            }
        }
    } elseif ($action === 'delete') {
        cekRole(['customer', 'staff', 'admin']);

        $reviewId = (int)($_POST['review_id'] ?? 0);

        $stmt = $pdo->prepare('SELECT user_id FROM reviews WHERE id = ? AND book_id = ?');
        $stmt->execute([$reviewId, $bookId]);
        $review = $stmt->fetch();

        if (!$review) {
            $_SESSION['review_flash'] = [
                'type' => 'danger',
                'msg'  => 'Review tidak ditemukan.'
            ];
        } else {
            // Customer hanya bisa hapus milik sendiri; staff & admin bisa hapus semua
            cekOwner((int)$review['user_id']);

            $delStmt = $pdo->prepare('DELETE FROM reviews WHERE id = ?');
            $delStmt->execute([$reviewId]);

            $_SESSION['review_flash'] = [
                'type' => 'success',
                'msg'  => 'Review berhasil dihapus.'
            ];
        }
    }

    header('Location: ' . BASE_URL . '/books/detail.php?id=' . $bookId . '#reviews-section');
    exit;
}

// Review UI function
function renderReviewSection(PDO $pdo, int $bookId): void {
    $role   = currentRole();
    $userId = currentUserId();

    $flash = $_SESSION['review_flash'] ?? null;
    unset($_SESSION['review_flash']);

    // Ambil semua review untuk buku ini beserta username penulisnya
    $stmt = $pdo->prepare('
        SELECT r.id, r.user_id, r.rating, r.comment, r.created_at, u.username
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.book_id = ?
        ORDER BY r.created_at DESC
    ');
    $stmt->execute([$bookId]);
    $reviews = $stmt->fetchAll();

    // Hitung rata-rata rating & cek apakah user saat ini sudah memberi review
    $totalReviews  = count($reviews);
    $averageRating = 0;
    $hasReviewed   = false;

    if ($totalReviews > 0) {
        $sumRating = 0;
        foreach ($reviews as $rev) {
            $sumRating += (int)$rev['rating'];
            if ($userId !== null && (int)$rev['user_id'] === $userId) {
                $hasReviewed = true;
            }
        }
        $averageRating = round($sumRating / $totalReviews, 1);
    }
?>
<div id="reviews-section" class="mt-4 mb-5">
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Review Pembaca</h5>
            <span class="badge bg-warning text-dark">
                <?= $totalReviews > 0 ? "★ {$averageRating} / 5 ({$totalReviews} Review)" : 'Belum ada Review' ?>
            </span>
        </div>

        <div class="card-body">
            <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($flash['msg']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Add Review Form -->
            <?php if ($role === 'customer' && !$hasReviewed): ?>
                <form action="<?= BASE_URL ?>/interactions/review.php" method="POST" class="border rounded p-3 bg-light mb-4">
                    <h6 class="mb-3">Tulis Review Anda</h6>
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="book_id" value="<?= $bookId ?>">

                    <div class="mb-3">
                        <label for="rating" class="form-label">Rating</label>
                        <select name="rating" id="rating" class="form-select" required>
                            <option value="" selected disabled>Pilih rating...</option>
                            <option value="5">★★★★★ (5 - Sangat Bagus)</option>
                            <option value="4">★★★★☆ (4 - Bagus)</option>
                            <option value="3">★★★☆☆ (3 - Cukup)</option>
                            <option value="2">★★☆☆☆ (2 - Kurang)</option>
                            <option value="1">★☆☆☆☆ (1 - Buruk)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="comment" class="form-label">Komentar</label>
                        <textarea name="comment" id="comment" rows="3" class="form-control" placeholder="Bagikan pendapat Anda tentang buku ini..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">Kirim Review</button>
                </form>
            <?php elseif ($role === 'anonymous'): ?>
                <div class="alert alert-secondary py-2 mb-4">
                    <small>Ingin memberikan review? Silakan <a href="<?= BASE_URL ?>/auth/login.php">Login</a> terlebih dahulu.</small>
                </div>
            <?php endif; ?>

            <!-- Review List -->
            <?php if ($totalReviews === 0): ?>
                <p class="text-muted mb-0">Jadilah yang pertama memberikan review untuk buku ini.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($reviews as $rev): ?>
                        <?php
                        $isOwner      = ($role === 'customer' && $userId === (int)$rev['user_id']);
                        $canModerate  = in_array($role, ['staff', 'admin'], true);
                        $filledStars  = str_repeat('★', (int)$rev['rating']);
                        $emptyStars   = str_repeat('☆', 5 - (int)$rev['rating']);
                        ?>
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?= htmlspecialchars($rev['username']) ?></strong>
                                    <?php if ($isOwner): ?>
                                        <span class="badge bg-info text-dark ms-1">Review Anda</span>
                                    <?php endif; ?>
                                    <div class="text-warning small">
                                        <?= $filledStars . $emptyStars ?>
                                        <span class="text-muted ms-2"><?= htmlspecialchars(date('d M Y, H:i', strtotime($rev['created_at']))) ?></span>
                                    </div>
                                </div>

                                <?php if ($isOwner || $canModerate): ?>
                                    <div class="d-flex gap-1">
                                        <?php if ($isOwner): ?>
                                            <button type="button"
                                                    class="btn btn-outline-secondary btn-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editReviewModal<?= (int)$rev['id'] ?>">
                                                Edit
                                            </button>
                                        <?php endif; ?>
                                        
                                        <!-- Review Delete -->
                                        <form action="<?= BASE_URL ?>/interactions/review.php" method="POST" class="d-inline"
                                              onsubmit="return confirm('Yakin ingin menghapus review ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="book_id" value="<?= $bookId ?>">
                                            <input type="hidden" name="review_id" value="<?= (int)$rev['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <p class="mt-2 mb-0"><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                        </div>

                        <!-- Edit Review -->
                        <?php if ($isOwner): ?>
                            <div class="modal fade" id="editReviewModal<?= (int)$rev['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="<?= BASE_URL ?>/interactions/review.php" method="POST">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Review</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="book_id" value="<?= $bookId ?>">
                                                <input type="hidden" name="review_id" value="<?= (int)$rev['id'] ?>">

                                                <div class="mb-3">
                                                    <label class="form-label">Rating</label>
                                                    <select name="rating" class="form-select" required>
                                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                                            <option value="<?= $i ?>" <?= (int)$rev['rating'] === $i ? 'selected' : '' ?>>
                                                                <?= str_repeat('★', $i) . str_repeat('☆', 5 - $i) ?> (<?= $i ?>)
                                                            </option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Komentar</label>
                                                    <textarea name="comment" rows="3" class="form-control" required><?= htmlspecialchars($rev['comment']) ?></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
}