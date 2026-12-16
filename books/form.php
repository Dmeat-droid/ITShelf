<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';
require_once __DIR__ . '/book_helper.php';

// 1. Proteksi SEBELUM apa pun (juga sebelum renderHeader)
cekRole(['staff', 'admin']);

// 2. Tentukan mode: ada ?id= => EDIT, tidak ada => TAMBAH
$isEdit = isset($_GET['id']);
$id = null;

$book = [
    'title'            => '',
    'author'           => '',
    'publication_year' => date('Y'),
    'genre_id'         => '',
    'img_link'         => '',
    'stock'            => 1,
    'synopsis'         => '',
];

if ($isEdit) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        http_response_code(400);
        die('400 Bad Request: ID buku tidak valid.');
    }

    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();

    if (!$existing) {
        http_response_code(404);
        die('404 Not Found: Buku tidak ditemukan.');
    }
    $book = $existing; // isi form dengan data lama
}

$genres = semuaGenre($pdo);

// 3. Proses submit (POST)
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'title'            => trim($_POST['title'] ?? ''),
        'author'           => trim($_POST['author'] ?? ''),
        'publication_year' => trim($_POST['publication_year'] ?? ''),
        'genre_id'         => trim($_POST['genre_id'] ?? ''),
        'img_link'         => trim($_POST['img_link'] ?? ''),
        'stock'            => trim($_POST['stock'] ?? ''),
        'synopsis'         => trim($_POST['synopsis'] ?? ''),
    ];

    // --- Validasi (sesuai skema: NOT NULL & panjang kolom) ---
    if ($input['title'] === '') {
        $errors[] = 'Judul wajib diisi.';
    } elseif (mb_strlen($input['title']) > 150) {
        $errors[] = 'Judul maksimal 150 karakter.';
    }

    if ($input['author'] === '') {
        $errors[] = 'Penulis wajib diisi.';
    } elseif (mb_strlen($input['author']) > 100) {
        $errors[] = 'Penulis maksimal 100 karakter.';
    }

    $tahunMax = (int)date('Y') + 1;
    $year = filter_var($input['publication_year'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1000, 'max_range' => $tahunMax],
    ]);
    if ($year === false) {
        $errors[] = "Tahun terbit harus angka antara 1000 dan $tahunMax.";
    }

    $stock = filter_var($input['stock'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0],
    ]);
    if ($stock === false) {
        $errors[] = 'Stok harus bilangan bulat dan tidak boleh negatif.';
    }

    // genre_id: wajib, dan harus benar-benar ada di tabel genres (foreign key)
    $genreId = filter_var($input['genre_id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($genreId === false) {
        $errors[] = 'Genre wajib dipilih.';
    } else {
        $cek = $pdo->prepare("SELECT id FROM genres WHERE id = ?");
        $cek->execute([$genreId]);
        if (!$cek->fetch()) {
            $errors[] = 'Genre yang dipilih tidak valid.';
        }
    }

    // img_link: kolom NOT NULL, harus URL http/https
    if ($input['img_link'] === '') {
        $errors[] = 'Link gambar sampul wajib diisi.';
    } elseif (mb_strlen($input['img_link']) > 2000) {
        $errors[] = 'Link gambar terlalu panjang (maksimal 2000 karakter).';
    } elseif (imgSrc($input['img_link']) === null
              || filter_var($input['img_link'], FILTER_VALIDATE_URL) === false) {
        $errors[] = 'Link gambar harus berupa URL yang valid dan diawali http:// atau https://.';
    }

    // --- Simpan jika tidak ada error ---
    if (count($errors) === 0) {
        $synopsis = $input['synopsis'] === '' ? null : $input['synopsis'];

        if ($isEdit) {
            $stmt = $pdo->prepare(
                "UPDATE books
                    SET title = ?, author = ?, publication_year = ?, genre_id = ?,
                        img_link = ?, stock = ?, synopsis = ?
                  WHERE id = ?"
            );
            $stmt->execute([
                $input['title'], $input['author'], $year, $genreId,
                $input['img_link'], $stock, $synopsis, $id,
            ]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Buku berhasil diperbarui.'];
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO books (title, author, publication_year, genre_id, img_link, stock, synopsis)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $input['title'], $input['author'], $year, $genreId,
                $input['img_link'], $stock, $synopsis,
            ]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Buku berhasil ditambahkan.'];
        }

        header('Location: ' . BASE_URL . '/books/index.php');
        exit;
    }

    // Ada error: tampilkan kembali isian user (bukan data lama dari DB)
    $book = $input;
}

$judulHalaman = $isEdit ? 'Edit Buku' : 'Tambah Buku';
$actionUrl = BASE_URL . '/books/form.php' . ($isEdit ? '?id=' . (int)$id : '');
$imgPreview = imgSrc($book['img_link'] ?? '');

renderHeader($judulHalaman);
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3 mb-3"><?= $judulHalaman ?></h1>

        <?php if (count($errors) > 0): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (count($genres) === 0): ?>
            <div class="alert alert-warning">
                Belum ada genre di database, jadi buku belum bisa disimpan. Import ulang <code>database.sql</code> terbaru.
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="post" action="<?= htmlspecialchars($actionUrl) ?>" novalidate>

                    <div class="mb-3">
                        <label for="title" class="form-label">Judul</label>
                        <input type="text" id="title" name="title" class="form-control"
                               maxlength="150" required
                               value="<?= htmlspecialchars((string)$book['title']) ?>">
                    </div>

                    <div class="mb-3">
                        <label for="author" class="form-label">Penulis</label>
                        <input type="text" id="author" name="author" class="form-control"
                               maxlength="100" required
                               value="<?= htmlspecialchars((string)$book['author']) ?>">
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="publication_year" class="form-label">Tahun Terbit</label>
                            <input type="number" id="publication_year" name="publication_year"
                                   class="form-control" required
                                   value="<?= htmlspecialchars((string)$book['publication_year']) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="stock" class="form-label">Stok</label>
                            <input type="number" id="stock" name="stock" class="form-control"
                                   min="0" required
                                   value="<?= htmlspecialchars((string)$book['stock']) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="genre_id" class="form-label">Genre</label>
                            <select id="genre_id" name="genre_id" class="form-select" required>
                                <option value="">-- Pilih genre --</option>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?= (int)$g['id'] ?>"
                                        <?= (int)$book['genre_id'] === (int)$g['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($g['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="img_link" class="form-label">Link Gambar Sampul</label>
                        <input type="url" id="img_link" name="img_link" class="form-control"
                               maxlength="2000" required placeholder="https://..."
                               value="<?= htmlspecialchars((string)$book['img_link']) ?>">
                        <?php if ($imgPreview): ?>
                            <img src="<?= htmlspecialchars($imgPreview) ?>" alt="Pratinjau sampul"
                                 class="rounded border mt-2" referrerpolicy="no-referrer"
                                 style="height: 140px; aspect-ratio: 3 / 4; object-fit: cover;"
                                 onerror="this.style.display='none'">
                        <?php endif; ?>
                        <div class="form-text">Tempel alamat gambar (http:// atau https://).</div>
                    </div>

                    <div class="mb-3">
                        <label for="synopsis" class="form-label">Sinopsis</label>
                        <textarea id="synopsis" name="synopsis" rows="6"
                                  class="form-control"><?= htmlspecialchars((string)($book['synopsis'] ?? '')) ?></textarea>
                        <div class="form-text">Opsional.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="<?= BASE_URL ?>/books/index.php" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php renderFooter(); ?>
