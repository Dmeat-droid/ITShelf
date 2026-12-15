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

    // Ambil semua Review untuk buku ini
    $stmt = $pdo->prepare('
        SELECT r.id, r.user_id, r.rating, r.comment, r.created_at, u.username, u.role
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.book_id = ?
        ORDER BY r.created_at DESC
    ');
    $stmt->execute([$bookId]);
    $allReviews = $stmt->fetchAll();

    // Hitung statistik rating & cek apakah user sudah memberi Review
    $totalReviews  = count($allReviews);
    $averageRating = 0;
    $hasReviewed   = false;

    if ($totalReviews > 0) {
        $sumRating = 0;
        foreach ($allReviews as $rev) {
            $sumRating += (int)$rev['rating'];
            if ($userId !== null && (int)$rev['user_id'] === $userId) {
                $hasReviewed = true;
            }
        }
        $averageRating = round($sumRating / $totalReviews, 1);
    }

    // Filter rating opsional via query string (?rating=5#reviews-section)
    $selectedRating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
    $reviews = ($selectedRating >= 1 && $selectedRating <= 5)
        ? array_filter($allReviews, fn($r) => (int)$r['rating'] === $selectedRating)
        : $allReviews;
?>
<section id="reviews-section" class="mt-5 mb-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="fw-bold mb-1">Review Pembaca</h2>
            <p class="text-muted mb-0">
                <?php if ($totalReviews > 0): ?>
                    Rata-rata <strong class="text-dark">★ <?= $averageRating ?> / 5.0</strong> dari <?= $totalReviews ?> review pembaca
                <?php else: ?>
                    Belum ada review — bagikan pendapat Anda tentang buku ini!
                <?php endif; ?>
            </p>
        </div>

        <!-- Filter Pills + Tombol Tulis Review -->
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($totalReviews > 0): ?>
                <a href="?id=<?= $bookId ?>#reviews-section"
                   class="btn btn-sm rounded-pill px-3 <?= $selectedRating === 0 ? 'btn-dark' : 'btn-outline-secondary bg-white' ?>">
                    All
                </a>
                <?php foreach ([5, 4, 3, 2, 1] as $star): ?>
                    <a href="?id=<?= $bookId ?>&rating=<?= $star ?>#reviews-section"
                       class="btn btn-sm rounded-pill px-3 <?= $selectedRating === $star ? 'btn-dark' : 'btn-outline-secondary bg-white' ?>">
                        ★ <?= $star ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($role === 'customer' && !$hasReviewed): ?>
                <button type="button"
                        class="btn btn-sm btn-primary rounded-pill px-3 ms-md-2"
                        data-bs-toggle="modal"
                        data-bs-target="#createReviewModal">
                    + Tulis Review
                </button>
            <?php endif; ?>
        </div>
    </div>

    <hr class="my-4 opacity-25">

    <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show rounded-3" role="alert">
            <?= htmlspecialchars($flash['msg']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($role === 'anonymous'): ?>
        <div class="mb-4">
            <span class="text-muted small">
                Ingin memberikan review? <a href="<?= BASE_URL ?>/auth/login.php" class="text-decoration-none fw-semibold">Login sekarang</a>.
            </span>
        </div>
    <?php endif; ?>

    <!-- Grid Card Review -->
    <?php if (empty($reviews)): ?>
        <div class="bg-white rounded-4 shadow-sm p-4 text-center text-muted">
            <?= $selectedRating > 0 ? "Tidak ada review dengan rating ★ {$selectedRating}." : 'Belum ada review untuk buku ini.' ?>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($reviews as $rev): ?>
                <?php
                $isOwner     = ($role === 'customer' && $userId === (int)$rev['user_id']);
                $canModerate = in_array($role, ['staff', 'admin'], true);
                $filledStars = str_repeat('★ ', (int)$rev['rating']);
                $emptyStars  = str_repeat('☆ ', 5 - (int)$rev['rating']);
                ?>
                <div class="col-12 col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-4 bg-white">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <!-- Card Header -->
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="https://ui-avatars.com/api/?name=<?= htmlspecialchars($rev['username']) ?>&background=random&color=fff" alt="Profile" class="rounded-circle" width="36" height="36">
                                        
                                        <div class="d-flex flex-column text-start lh-sm">
                                            <span class="fw-bold mb-0 text-dark"><?= htmlspecialchars($rev['username']) ?></span>
                                            <small class="fw-semibold fst-italic text-dark text-opacity-75" style="font-size: 0.75rem; text-transform: capitalize;">
                                                <?= htmlspecialchars($rev['role']) ?>
                                            </small>
                                        </div>
                                        
                                        <?php if ($isOwner): ?>
                                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle">Anda</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="fw-semibold text-warning fs-5" title="Rating <?= (int)$rev['rating'] ?>/5">
                                        <?= $filledStars . $emptyStars ?>
                                    </span>
                                </div>

                                <!-- Isi Komentar -->
                                <p class="text-secondar text-blacky mb-4" style="line-height: 1.6;">
                                    <?= nl2br(htmlspecialchars($rev['comment'])) ?>
                                </p>
                            </div>

                            <!-- Card Footer -->
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top border-light-subtle">
                                <small class="text-muted">
                                    <?= htmlspecialchars(date('d M Y', strtotime($rev['created_at']))) ?>
                                </small>

                                <?php if ($isOwner || $canModerate): ?>
                                    <div class="d-flex gap-2">
                                        <?php if ($isOwner): ?>
                                            <button type="button"
                                                    class="btn btn-outline-primary btn-sm rounded-pill px-3"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editReviewModal<?= (int)$rev['id'] ?>">
                                                Edit
                                            </button>
                                        <?php endif; ?>

                                        <form action="<?= BASE_URL ?>/interactions/review.php" method="POST" class="d-inline"
                                              onsubmit="return confirm('Yakin ingin menghapus review ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="book_id" value="<?= $bookId ?>">
                                            <input type="hidden" name="review_id" value="<?= (int)$rev['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Review -->
                <?php if ($isOwner): ?>
                    <div class="modal fade" id="editReviewModal<?= (int)$rev['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow rounded-4">
                                <form action="<?= BASE_URL ?>/interactions/review.php" method="POST">
                                    <div class="modal-header border-0 pb-0 px-4 pt-4">
                                        <h5 class="modal-title fw-bold">Edit Review</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body px-4 py-3">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="book_id" value="<?= $bookId ?>">
                                        <input type="hidden" name="review_id" value="<?= (int)$rev['id'] ?>">

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Rating</label>
                                            <select name="rating" class="form-select rounded-3" required>
                                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                                    <option value="<?= $i ?>" <?= (int)$rev['rating'] === $i ? 'selected' : '' ?>>
                                                        <?= str_repeat('★', $i) . str_repeat('☆', 5 - $i) ?> (<?= $i ?>)
                                                    </option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label fw-semibold">Komentar</label>
                                            <textarea name="comment" rows="3" class="form-control rounded-3" required><?= htmlspecialchars($rev['comment']) ?></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0 px-4 pb-4">
                                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-dark rounded-pill px-4">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Modal Tambah Review (Khusus Customer yang belum mengulas buku ini) -->
    <?php if ($role === 'customer' && !$hasReviewed): ?>
        <div class="modal fade" id="createReviewModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow rounded-4">
                    <form action="<?= BASE_URL ?>/interactions/review.php" method="POST">
                        <div class="modal-header border-0 pb-0 px-4 pt-4">
                            <h5 class="modal-title fw-bold">Tulis Review</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body px-4 py-3">
                            <input type="hidden" name="action" value="create">
                            <input type="hidden" name="book_id" value="<?= $bookId ?>">

                            <div class="mb-3">
                                <label for="rating" class="form-label fw-semibold">Rating</label>
                                <select name="rating" id="rating" class="form-select rounded-3" required>
                                    <option value="" selected disabled>Pilih rating...</option>
                                    <option value="5">★★★★★ (5 - Sangat Bagus)</option>
                                    <option value="4">★★★★☆ (4 - Bagus)</option>
                                    <option value="3">★★★☆☆ (3 - Cukup)</option>
                                    <option value="2">★★☆☆☆ (2 - Kurang)</option>
                                    <option value="1">★☆☆☆☆ (1 - Buruk)</option>
                                </select>
                            </div>

                            <div class="mb-2">
                                <label for="comment" class="form-label fw-semibold">Komentar</label>
                                <textarea name="comment" id="comment" rows="3" class="form-control rounded-3" placeholder="Bagikan pendapat Anda tentang buku ini..." required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0 px-4 pb-4">
                            <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-dark rounded-pill px-4">Kirim Review</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php
}