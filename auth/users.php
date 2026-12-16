<?php
require_once '../config.php';
require_once '../layout.php';

// Proteksi ketat: hanya role 'admin' yang boleh mengakses halaman ini
cekRole(['admin']);

$error = '';
$success = '';
$editUser = null;

// 1. Proses Hapus User (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verifyCsrf();
    $deleteId = (int)($_POST['id'] ?? 0);

    if ($deleteId === currentUserId()) {
        $error = 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.';
    } elseif ($deleteId > 0) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$deleteId]);
        $success = 'User berhasil dihapus.';
    }
}

// 2. Proses Simpan (Create atau Update) User (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verifyCsrf();
    $id       = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    $password = $_POST['password'] ?? '';

    $validRoles = ['customer', 'staff', 'admin'];

    if ($username === '' || !in_array($role, $validRoles, true)) {
        $error = 'Username dan role wajib diisi dengan benar.';
    } elseif (preg_match('/\s/', $username)) {
        $error = 'Username tidak boleh mengandung spasi.';
    } elseif ($id === currentUserId() && $role !== 'admin') {
        $error = 'Anda tidak dapat menurunkan role akun Anda sendiri.';
    } else {
        // Cek duplikasi username
        $cek = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $cek->execute([$username, $id]);

        if ($cek->fetch()) {
            $error = 'Username sudah digunakan oleh user lain.';
        } elseif ($id === 0) {
            // Mode Create
            if ($password === '') {
                $error = 'Password wajib diisi untuk user baru.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                $stmt->execute([$username, $hash, $role]);
                $success = 'User baru berhasil ditambahkan.';
            }
        } else {
            // Mode Update
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?");
                $stmt->execute([$username, $hash, $role, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
                $stmt->execute([$username, $role, $id]);
            }
            if ($id === currentUserId()) {
                $_SESSION['user']['username'] = $username;
            }
            $success = 'Data user berhasil diperbarui.';
        }
    }
}

// 3. Ambil Data User jika sedang mode Edit (GET ?edit=ID)
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ?");
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch() ?: null;
}

// 4. Ambil Seluruh Daftar User
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPages = max(1, (int)ceil($totalUsers / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare("SELECT id, username, role, created_at FROM users ORDER BY id ASC LIMIT $perPage OFFSET $offset");
$stmt->execute();
$users = $stmt->fetchAll();
$allUsers = $pdo->query("SELECT id, role FROM users")->fetchAll();
$userCounts = ['admin' => 0, 'staff' => 0, 'customer' => 0];
foreach ($allUsers as $u) {
    $roleKey = $u['role'] ?? 'customer';
    if (isset($userCounts[$roleKey])) {
        $userCounts[$roleKey]++;
    }
}

renderHeader('Manajemen User - Admin');
?>

<div class="page-heading">
    <div>
        <div class="page-kicker">Administrasi · Akses Perpustakaan</div>
        <h1>Manajemen Pengguna</h1>
    </div>
</div>

<div class="kpi-grid mb-4">
    <article class="kpi-card"><div class="kpi-icon kpi-icon-blue"><i class="bi bi-book-fill"></i></div><div><span>Total Buku</span><strong><?= (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn() ?></strong><small>koleksi tercatat</small></div></article>
    <article class="kpi-card"><div class="kpi-icon kpi-icon-amber"><i class="bi bi-arrow-left-right"></i></div><div><span>Buku Dipinjam</span><strong><?= (int)$pdo->query("SELECT COUNT(*) FROM borrowings WHERE status = 'approved'")->fetchColumn() ?></strong><small>sirkulasi aktif</small></div></article>
    <article class="kpi-card"><div class="kpi-icon kpi-icon-green"><i class="bi bi-person-check-fill"></i></div><div><span>Anggota Aktif</span><strong><?= $userCounts['customer'] ?></strong><small>akun pelanggan</small></div></article>
    <article class="kpi-card"><div class="kpi-icon kpi-icon-red"><i class="bi bi-clock-history"></i></div><div><span>Keterlambatan</span><strong><?= (int)$pdo->query("SELECT COUNT(*) FROM borrowings WHERE status = 'approved' AND return_date < CURDATE()")->fetchColumn() ?></strong><small>perlu tindak lanjut</small></div></article>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Kolom Kiri: Form Tambah / Edit User -->
    <div class="col-md-4">
        <div class="admin-panel">
            <div class="admin-panel-header">
                <h2><?= $editUser ? 'Edit Pengguna #' . (int)$editUser['id'] : 'Daftarkan Pengguna' ?></h2>
            </div>
            <div class="admin-panel-body">
                <form method="POST" action="users.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int)($editUser['id'] ?? 0) ?>">

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required
                               value="<?= htmlspecialchars($editUser['username'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <?php foreach (['customer', 'staff', 'admin'] as $r): ?>
                                <option value="<?= $r ?>" <?= (($editUser['role'] ?? 'customer') === $r) ? 'selected' : '' ?>>
                                    <?= ucfirst($r) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Password <?= $editUser ? '<span class="text-muted small">(kosongkan jika tetap)</span>' : '' ?>
                        </label>
                        <input type="password" name="password" class="form-control" <?= $editUser ? '' : 'required' ?>>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <?= $editUser ? 'Simpan Perubahan' : 'Tambah User' ?>
                        </button>
                        <?php if ($editUser): ?>
                            <a href="users.php" class="btn btn-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Tabel Daftar User -->
    <div class="col-md-8">
        <div class="admin-panel">
            <div class="admin-panel-header justify-content-between">
                <h2>Direktori Anggota</h2>
                <span class="text-muted small"><?= count($users) ?> rekaman</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= (int)$u['id'] ?></td>
                                <td>
                                    <?= htmlspecialchars($u['username']) ?>
                                    <?php if ((int)$u['id'] === currentUserId()): ?>
                                        <span class="badge bg-info text-dark">Anda</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badge = match ($u['role']) {
                                        'admin' => 'bg-danger',
                                        'staff' => 'bg-warning text-dark',
                                        default => 'bg-secondary',
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= htmlspecialchars($u['role']) ?></span>
                                </td>
                                <td>
                                    <a href="users.php?edit=<?= (int)$u['id'] ?>" class="table-action table-action-edit" title="Edit"><i class="bi bi-pencil-square"></i><span>Edit</span></a>

                                    <?php if ((int)$u['id'] !== currentUserId()): ?>
                                        <form method="POST" action="users.php" class="d-inline"
                                              onsubmit="return confirm('Yakin ingin menghapus user ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="table-action table-action-delete" title="Hapus"><i class="bi bi-trash3-fill"></i><span>Hapus</span></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPages > 1): ?>
            <nav class="table-pagination" aria-label="Navigasi halaman anggota">
                <span>Halaman <?= $page ?> dari <?= $totalPages ?></span>
                <div>
                    <a class="page-link<?= $page <= 1 ? ' disabled' : '' ?>" href="users.php?page=<?= max(1, $page - 1) ?>"><i class="bi bi-chevron-left"></i></a>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a class="page-link<?= $i === $page ? ' active' : '' ?>" href="users.php?page=<?= $i ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <a class="page-link<?= $page >= $totalPages ? ' disabled' : '' ?>" href="users.php?page=<?= min($totalPages, $page + 1) ?>"><i class="bi bi-chevron-right"></i></a>
                </div>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php renderFooter(); ?>