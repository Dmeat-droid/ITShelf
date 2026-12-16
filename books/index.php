<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';
require_once __DIR__ . '/book_helper.php';

// Halaman publik: semua role (termasuk anonymous) boleh melihat.

// 1. Ambil filter dari URL
$q = trim($_GET['q'] ?? '');
$genreId = filter_input(INPUT_GET, 'genre', FILTER_VALIDATE_INT) ?: 0;

// 2. Susun query dinamis, tetap pakai prepared statement (anti SQL Injection)
$sql = "SELECT b.*, g.name AS genre_name
          FROM books b
          JOIN genres g ON g.id = b.genre_id
         WHERE 1 = 1";
$params = [];

if ($q !== '') {
    $sql .= " AND (b.title LIKE ? OR b.author LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($genreId > 0) {
    $sql .= " AND b.genre_id = ?";
    $params[] = $genreId;
}
$sql .= " ORDER BY b.title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$genres = semuaGenre($pdo);

// 3. Hanya staff & admin yang melihat tombol kelola
$bisaKelola = in_array(currentRole(), ['staff', 'admin'], true);

// 4. Pesan flash dari form.php / delete.php (tampil sekali lalu dihapus)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

renderHeader('Katalog Buku');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Katalog Buku</h1>
    <?php if ($bisaKelola): ?>
        <a href="<?= BASE_URL ?>/books/form.php" class="btn btn-primary">+ Tambah Buku</a>
    <?php endif; ?>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>">
        <?= htmlspecialchars($flash['msg']) ?>
    </div>
<?php endif; ?>

<form method="get" class="row g-2 mb-4">
    <div class="col-12 col-md">
        <input type="text" name="q" class="form-control"
               placeholder="Cari judul atau penulis..."
               value="<?= htmlspecialchars($q) ?>">
    </div>
    <div class="col-8 col-md-3">
        <select name="genre" class="form-select">
            <option value="0">Semua genre</option>
            <?php foreach ($genres as $g): ?>
                <option value="<?= (int)$g['id'] ?>" <?= $genreId === (int)$g['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($g['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-4 col-md-auto">
        <button type="submit" class="btn btn-dark">Cari</button>
        <?php if ($q !== '' || $genreId > 0): ?>
            <a href="<?= BASE_URL ?>/books/index.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </div>
</form>

<?php if (count($books) === 0): ?>
    <div class="text-center text-muted py-5">
        <?= ($q !== '' || $genreId > 0) ? 'Buku tidak ditemukan.' : 'Belum ada data buku.' ?>
    </div>
<?php endif; ?>

<!-- Grid kartu: 2 kolom di HP, 3 di tablet, 4 di desktop -->
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4 mb-4">
    <?php foreach ($books as $book): ?>
        <?php
            $detailUrl = BASE_URL . '/books/detail.php?id=' . (int)$book['id'];
            $img = imgSrc($book['img_link']);
        ?>
        <div class="col">
            <div class="card h-100 shadow-sm">
                <a href="<?= $detailUrl ?>" class="text-decoration-none text-dark">
                    <!-- Kotak 3:4. Huruf awal judul = cadangan kalau gambar gagal dimuat -->
                    <div class="position-relative d-flex align-items-center justify-content-center bg-secondary-subtle text-secondary display-3 fw-bold overflow-hidden"
                         style="aspect-ratio: 3 / 4;">
                        <?= htmlspecialchars(inisialJudul($book['title'])) ?>
                        <?php if ($img): ?>
                            <img src="<?= htmlspecialchars($img) ?>"
                                 alt="Sampul <?= htmlspecialchars($book['title']) ?>"
                                 class="position-absolute top-0 start-0 w-100 h-100"
                                 style="object-fit: cover;"
                                 loading="lazy" referrerpolicy="no-referrer"
                                 onerror="this.style.display='none'">
                        <?php endif; ?>
                    </div>

                    <div class="card-body">
                        <span class="badge text-bg-light border mb-2"><?= htmlspecialchars($book['genre_name']) ?></span>
                        <h2 class="h6 card-title mb-1"><?= htmlspecialchars($book['title']) ?></h2>
                        <p class="small text-muted mb-0"><?= htmlspecialchars($book['author']) ?></p>
                    </div>
                </a>

                <?php if ($bisaKelola): ?>
                    <div class="card-footer bg-white d-flex gap-2">
                        <a href="<?= BASE_URL ?>/books/form.php?id=<?= (int)$book['id'] ?>"
                           class="btn btn-warning btn-sm">Edit</a>

                        <form method="post" action="<?= BASE_URL ?>/books/delete.php"
                              onsubmit="return confirm('Hapus buku ini? Review dan riwayat peminjamannya ikut terhapus.');">
                            <input type="hidden" name="id" value="<?= (int)$book['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php renderFooter(); ?>
