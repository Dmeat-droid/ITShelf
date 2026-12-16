<?php
// interactions/borrow.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

// Blokir anonymous -> redirect ke auth/login.php
cekRole(['customer', 'staff', 'admin']);

$role   = currentRole();
$userId = currentUserId();

$flash = $_SESSION['borrow_flash'] ?? null;
unset($_SESSION['borrow_flash']);

$preselectedBookId = (int)($_GET['book_id'] ?? 0);
$statusFilter      = in_array($_GET['status'] ?? '', ['all', 'pending', 'approved', 'rejected'], true)
    ? $_GET['status']
    : 'all';

// Ambil daftar buku untuk form customer
$availableBooks = $pdo->query('SELECT id, title, author, stock FROM books ORDER BY title ASC')->fetchAll();

// Ambil daftar peminjaman sesuai role
if ($role === 'customer') {
    $sql    = 'SELECT br.*, b.title AS book_title, b.author AS book_author FROM borrowings br JOIN books b ON br.book_id = b.id WHERE br.user_id = ?';
    $params = [$userId];
    if ($statusFilter !== 'all') {
        $sql .= ' AND br.status = ?';
        $params[] = $statusFilter;
    }
    $sql .= ' ORDER BY br.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
} else {
    $sql    = 'SELECT br.*, b.title AS book_title, b.author AS book_author, u.username AS borrower_name FROM borrowings br JOIN books b ON br.book_id = b.id JOIN users u ON br.user_id = u.id';
    $params = [];
    if ($statusFilter !== 'all') {
        $sql .= ' WHERE br.status = ?';
        $params[] = $statusFilter;
    }
    $sql .= ' ORDER BY FIELD(br.status, "pending", "approved", "rejected"), br.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}
$borrowings = $stmt->fetchAll();

renderHeader($role === 'customer' ? 'Peminjaman Saya' : 'Kelola Peminjaman');
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <div>
        <h2 class="fw-bold mb-1"><?= $role === 'customer' ? 'Peminjaman Saya' : 'Kelola Peminjaman Buku' ?></h2>
        <p class="text-muted mb-0">
            <?= $role === 'customer'
                ? 'Ajukan peminjaman buku dan pantau status persetujuan Anda.'
                : 'Tinjau dan kelola seluruh data peminjaman.' ?>
        </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label): ?>
            <a href="?status=<?= $key ?>" class="btn btn-sm rounded-pill px-3 <?= $statusFilter === $key ? 'btn-dark' : 'btn-outline-secondary bg-white' ?>">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<hr class="my-4 opacity-25">

<?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show rounded-3" role="alert">
        <?= htmlspecialchars($flash['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($role === 'customer'): ?>
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Ajukan Peminjaman Baru</h5>
            <form action="<?= BASE_URL ?>/api/borrows.php" method="POST" class="row g-3 align-items-end">
                <input type="hidden" name="action" value="create">

                <div class="col-12 col-md-5">
                    <label for="book_id" class="form-label fw-semibold">Pilih Buku</label>
                    <select name="book_id" id="book_id" class="form-select rounded-3" required>
                        <option value="" disabled <?= $preselectedBookId === 0 ? 'selected' : '' ?>>-- Pilih buku yang tersedia --</option>
                        <?php foreach ($availableBooks as $b): ?>
                            <?php $outOfStock = ((int)$b['stock'] <= 0); ?>
                            <option value="<?= (int)$b['id'] ?>" <?= $preselectedBookId === (int)$b['id'] ? 'selected' : '' ?> <?= $outOfStock ? 'disabled' : '' ?>>
                                <?= htmlspecialchars($b['title']) ?> — <?= htmlspecialchars($b['author']) ?> (Stok: <?= (int)$b['stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <label for="borrow_date" class="form-label fw-semibold">Tanggal Pinjam</label>
                    <input type="date" name="borrow_date" id="borrow_date" class="form-control rounded-3" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <label for="return_date" class="form-label fw-semibold">Tanggal Kembali</label>
                    <input type="date" name="return_date" id="return_date" class="form-control rounded-3" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" min="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="col-12 col-md-1 d-grid">
                    <button type="submit" class="btn btn-dark rounded-pill px-3">Pinjam</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4 bg-white mb-5">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><?= $role === 'customer' ? 'Riwayat Peminjaman Anda' : 'Daftar Semua Peminjaman' ?></h5>
            <span class="badge rounded-pill bg-secondary-subtle text-dark">Total: <?= count($borrowings) ?> data</span>
        </div>

        <?php if (empty($borrowings)): ?>
            <div class="text-center text-muted py-4">Belum ada data peminjaman.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Buku</th>
                            <?php if ($role !== 'customer'): ?><th>Peminjam</th><?php endif; ?>
                            <th>Tgl Pinjam</th>
                            <th>Tgl Kembali</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($borrowings as $item): ?>
                            <?php
                            $statusBadge = match ($item['status']) {
                                'approved' => 'bg-success-subtle text-success border border-success-subtle',
                                'rejected' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                default    => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                            };
                            $canCustomerEdit = ($role === 'customer' && $item['status'] === 'pending');
                            $isStaffOrAdmin  = in_array($role, ['staff', 'admin'], true);
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= BASE_URL ?>/books/detail.php?id=<?= (int)$item['book_id'] ?>" class="fw-bold text-dark text-decoration-none">
                                        <?= htmlspecialchars($item['book_title']) ?>
                                    </a>
                                    <div class="small text-muted"><?= htmlspecialchars($item['book_author']) ?></div>
                                </td>

                                <?php if ($isStaffOrAdmin): ?>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($item['borrower_name']) ?>&background=random&color=fff" alt="Avatar" class="rounded-circle" width="28" height="28">
                                            <span class="fw-semibold"><?= htmlspecialchars($item['borrower_name']) ?></span>
                                        </div>
                                    </td>
                                <?php endif; ?>

                                <td><?= htmlspecialchars(date('d M Y', strtotime($item['borrow_date']))) ?></td>
                                <td><?= htmlspecialchars(date('d M Y', strtotime($item['return_date']))) ?></td>

                                <td>
                                    <span class="badge rounded-pill px-3 py-2 text-capitalize <?= $statusBadge ?>">
                                        <?= htmlspecialchars($item['status']) ?>
                                    </span>
                                </td>

                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <?php if ($isStaffOrAdmin): ?>
                                            <?php if ($item['status'] !== 'approved'): ?>
                                                <form action="<?= BASE_URL ?>/api/borrows.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="set_status">
                                                    <input type="hidden" name="borrow_id" value="<?= (int)$item['id'] ?>">
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-3">Acc</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($item['status'] !== 'rejected'): ?>
                                                <form action="<?= BASE_URL ?>/api/borrows.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="set_status">
                                                    <input type="hidden" name="borrow_id" value="<?= (int)$item['id'] ?>">
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Reject</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if ($canCustomerEdit || $isStaffOrAdmin): ?>
                                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#editBorrowModal<?= (int)$item['id'] ?>">
                                                Edit
                                            </button>
                                            <form action="<?= BASE_URL ?>/api/borrows.php" method="POST" class="d-inline" onsubmit="return confirm('<?= $role === 'customer' ? 'Batalkan pengajuan ini?' : 'Hapus data ini?' ?>');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="borrow_id" value="<?= (int)$item['id'] ?>">
                                                <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                                    <?= $role === 'customer' ? 'Batal' : 'Hapus' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <?php if ($canCustomerEdit || $isStaffOrAdmin): ?>
                                <div class="modal fade" id="editBorrowModal<?= (int)$item['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow rounded-4">
                                            <form action="<?= BASE_URL ?>/api/borrows.php" method="POST">
                                                <div class="modal-header border-0 pb-0 px-4 pt-4">
                                                    <h5 class="modal-title fw-bold">Edit Peminjaman</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body px-4 py-3">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="borrow_id" value="<?= (int)$item['id'] ?>">

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Buku</label>
                                                        <input type="text" class="form-control rounded-3 bg-light" value="<?= htmlspecialchars($item['book_title']) ?>" disabled>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Tanggal Pinjam</label>
                                                        <input type="date" name="borrow_date" class="form-control rounded-3" value="<?= htmlspecialchars($item['borrow_date']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Tanggal Kembali</label>
                                                        <input type="date" name="return_date" class="form-control rounded-3" value="<?= htmlspecialchars($item['return_date']) ?>" required>
                                                    </div>
                                                    <?php if ($isStaffOrAdmin): ?>
                                                        <div class="mb-2">
                                                            <label class="form-label fw-semibold">Status</label>
                                                            <select name="status" class="form-select rounded-3">
                                                                <option value="pending" <?= $item['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                                <option value="approved" <?= $item['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                                                <option value="rejected" <?= $item['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                                            </select>
                                                        </div>
                                                    <?php endif; ?>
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
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php renderFooter(); ?>