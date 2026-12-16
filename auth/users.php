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
$users = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY id ASC")->fetchAll();

renderHeader('Manajemen User - Admin');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Manajemen User & Role</h3>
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
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <?= $editUser ? 'Edit User #' . (int)$editUser['id'] : 'Tambah User Baru' ?>
            </div>
            <div class="card-body">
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
        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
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
                                    <a href="users.php?edit=<?= (int)$u['id'] ?>" class="btn btn-sm btn-warning">Edit</a>

                                    <?php if ((int)$u['id'] !== currentUserId()): ?>
                                        <form method="POST" action="users.php" class="d-inline"
                                              onsubmit="return confirm('Yakin ingin menghapus user ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php renderFooter(); ?>