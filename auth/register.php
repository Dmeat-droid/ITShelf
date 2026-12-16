<?php
require_once '../config.php';
require_once '../layout.php';

if (currentRole() !== 'anonymous') {
    header('Location: ' . BASE_URL . '/books/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (preg_match('/\s/', $username)) {
        $error = 'Username tidak boleh mengandung spasi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $cek->execute([$username]);
        if ($cek->fetch()) {
            $error = 'Username sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'customer')");
            $stmt->execute([$username, $hash]);
            header('Location: ' . BASE_URL . '/auth/login.php');
            exit;
        }
    }
}

renderHeader('Register - Perpustakaan');
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h4 class="mb-3">Daftar Akun Customer</h4>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Daftar</button>
                </form>
                <p class="mt-3 mb-0 small text-center">
                    Sudah punya akun? <a href="login.php">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php renderFooter(); ?>