<?php
function renderHeader(string $title = 'Perpustakaan ITS'): void {
    $role = currentRole();
    $username = $_SESSION['user']['username'] ?? 'Guest';
    $isReportSection = basename($_SERVER['PHP_SELF']) === 'borrow.php'
        && ($_GET['status'] ?? '') === 'approved';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="icon" href="../assets/img/library-icon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>
<?php if (in_array($role, ['admin', 'staff'], true)): ?>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <a class="sidebar-brand" href="<?= BASE_URL ?>/books/index.php">
            <span class="sidebar-brand-mark"><i class="bi bi-book-half"></i></span>
            <span><strong>ITShelf</strong><small>Library Admin</small></span>
        </a>
        <nav class="sidebar-nav" aria-label="Navigasi admin">
            <a href="<?= BASE_URL ?>/books/index.php" class="sidebar-link<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? ' active' : '' ?>">
                <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
            </a>
            <?php if ($role === 'admin'): ?>
            <a href="<?= BASE_URL ?>/auth/users.php" class="sidebar-link<?= basename($_SERVER['PHP_SELF']) === 'users.php' ? ' active' : '' ?>">
                <i class="bi bi-people-fill"></i><span>Data Anggota</span>
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/interactions/borrow.php?status=approved" class="sidebar-link<?= $isReportSection ? ' active' : '' ?>">
                <i class="bi bi-bar-chart-fill"></i><span>Kelola Peminjaman</span>
            </a>
        </nav>
        <div class="sidebar-account">
            <div class="sidebar-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
            <div class="sidebar-account-copy"><strong><?= htmlspecialchars($username) ?></strong><span><?= htmlspecialchars(ucfirst($role)) ?></span></div>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="sidebar-logout" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </aside>
    <main class="admin-main">
        <div class="admin-topbar">
            <button class="admin-menu-toggle" type="button" aria-label="Buka navigasi" aria-controls="adminSidebar"><i class="bi bi-list"></i></button>
            <span>Perpustakaan ITS</span>
        </div>
        <div class="admin-content">
<?php else: ?>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/books/index.php">
            <span class="brand-mark">IT</span>
            <span class="brand-copy">
                ITShelf
                <small>Perpustakaan Digital</small>
            </span>
        </a>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <li class="nav-item">
                    <a class="nav-link<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? ' active' : '' ?>" href="<?= BASE_URL ?>/books/index.php">Katalog Buku</a>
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
                        <a class="nav-link<?= basename($_SERVER['PHP_SELF']) === 'users.php' ? ' active' : '' ?>" href="<?= BASE_URL ?>/auth/users.php">Manajemen User</a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($role === 'anonymous'): ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-light btn-sm">Masuk</a>
                    <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-light btn-sm text-success">Daftar</a>
                <?php else: ?>
                    <span class="role-pill px-3 py-2 bg-light text-dark"><?= htmlspecialchars(ucfirst($role)) ?></span>
                    <span class="small text-white-50 d-none d-lg-inline"><?= htmlspecialchars($username) ?></span>
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline-light btn-sm">Keluar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<div class="container app-shell">
<?php endif; ?>
<?php
}

function renderFooter(): void {
    $role = currentRole();
?>
<?php if (in_array($role, ['admin', 'staff'], true)): ?>
        </div>
    </main>
</div>
<script>
const sidebar = document.querySelector('.admin-sidebar');
const toggle = document.querySelector('.admin-menu-toggle');
if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
}
</script>
<?php else: ?>
    <footer class="app-footer d-flex flex-column flex-md-row justify-content-between gap-2">
        <span>ITShelf · Sistem Perpustakaan ITS</span>
        <span>Catalog &amp; circulation desk</span>
    </footer>
<?php if (!in_array($role, ['admin', 'staff'], true)): ?>
</div>
<?php endif; ?>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}