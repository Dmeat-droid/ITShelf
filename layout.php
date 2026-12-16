<?php
function renderHeader(string $title = 'Perpustakaan ITS'): void {
    $role = currentRole();
    $username = $_SESSION['user']['username'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/books/index.php">Perpustakaan</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/books/index.php">Katalog Buku</a>
                </li>
                <?php if ($role !== 'anonymous'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/interactions/borrow.php">
                            <?= $role === 'customer' ? 'Peminjaman Saya' : 'Kelola Peminjaman' ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/auth/users.php">Manajemen User</a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center text-white gap-2">
                <span class="badge bg-secondary"><?= htmlspecialchars($role) ?></span>
                <?php if ($role === 'anonymous'): ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-light btn-sm">Login</a>
                    <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Register</a>
                <?php else: ?>
                    <span class="small me-2"><?= htmlspecialchars($username) ?></span>
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<div class="container">
<?php
}

function renderFooter(): void {
?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}