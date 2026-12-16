<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';
require_once __DIR__ . '/book_helper.php';
// File Dev 3 (ITShelf#5): menyediakan fungsi renderReviewSection()
require_once __DIR__ . '/../interactions/review.php';

// Halaman publik: semua role boleh melihat.

// 1. Validasi id dari URL (harus integer positif)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    die('400 Bad Request: ID buku tidak valid.');
}

// 2. Ambil data buku + nama genre
$stmt = $pdo->prepare(
    "SELECT b.*, g.name AS genre_name
       FROM books b
       JOIN genres g ON g.id = b.genre_id
      WHERE b.id = ?"
);
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    http_response_code(404);
    die('404 Not Found: Buku tidak ditemukan.');
}

$bisaKelola = in_array(currentRole(), ['staff', 'admin'], true);
$img = imgSrc($book['img_link']);
$stok = (int)($book['stock'] ?? 0);
$borrowUrl = BASE_URL . '/interactions/borrow.php?book_id=' . (int)$book['id'];

renderHeader($book['title']);
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/books/index.php">Katalog</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($book['title']) ?></li>
    </ol>
</nav>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-4">

            <!-- Kolom kiri: sampul -->
            <div class="col-md-4 col-lg-3">
                <div class="position-relative d-flex align-items-center justify-content-center bg-secondary-subtle text-secondary rounded display-1 fw-bold overflow-hidden"
                     style="aspect-ratio: 3 / 4;">
                    <?= htmlspecialchars(inisialJudul($book['title'])) ?>
                    <?php if ($img): ?>
                        <img src="<?= htmlspecialchars($img) ?>"
                             alt="Sampul <?= htmlspecialchars($book['title']) ?>"
                             class="position-absolute top-0 start-0 w-100 h-100"
                             style="object-fit: cover;"
                             referrerpolicy="no-referrer"
                             onerror="this.style.display='none'">
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kolom kanan: informasi -->
            <div class="col-md-8 col-lg-9">
                <span class="badge text-bg-light border mb-2"><?= htmlspecialchars($book['genre_name']) ?></span>
                <h1 class="h3 mb-1"><?= htmlspecialchars($book['title']) ?></h1>
                <p class="text-muted mb-3">oleh <?= htmlspecialchars($book['author']) ?></p>

                <div class="row mb-3">
                    <div class="col-6 col-md-4">
                        <div class="small text-muted">Tahun Terbit</div>
                        <div class="fw-semibold"><?= (int)$book['publication_year'] ?></div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="small text-muted">Stok</div>
                        <div class="fw-semibold">
                            <?php if ($stok > 0): ?>
                                <?= $stok ?> tersedia
                            <?php else: ?>
                                <span class="badge bg-danger">Habis</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <h2 class="h5">Sinopsis</h2>
                <?php if (!empty($book['synopsis'])): ?>
                    <!-- htmlspecialchars dulu (anti XSS), baru nl2br agar baris baru tetap tampil -->
                    <p><?= nl2br(htmlspecialchars($book['synopsis'])) ?></p>
                <?php else: ?>
                    <p class="text-muted fst-italic">Sinopsis belum tersedia.</p>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="<?= BASE_URL ?>/books/index.php" class="btn btn-outline-secondary">&larr; Kembali</a>

                    <?php if ($stok > 0): ?>
                        <a href="<?= $borrowUrl ?>" class="btn btn-primary">Pinjam Buku</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary" disabled>Stok Habis</button>
                    <?php endif; ?>

                    <?php if ($bisaKelola): ?>
                        <a href="<?= BASE_URL ?>/books/form.php?id=<?= (int)$book['id'] ?>"
                           class="btn btn-warning">Edit</a>

                        <form method="post" action="<?= BASE_URL ?>/books/delete.php"
                              onsubmit="return confirm('Hapus buku ini? Review dan riwayat peminjamannya ikut terhapus.');">
                            <input type="hidden" name="id" value="<?= (int)$book['id'] ?>">
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Review & Rating (dibuat Dev 3 di interactions/review.php) -->
<?php renderReviewSection($pdo, (int)$id); ?>

<?php renderFooter(); ?>