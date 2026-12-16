<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sesuaikan nama folder jika berbeda
define('BASE_URL', '/ITShelf');

$host = 'localhost';
$db   = 'db_perpustakaan';
$user = 'root';
$pass = ''; // Sesuaikan dengan MySQL lokal

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

function currentRole(): string {
    return $_SESSION['user']['role'] ?? 'anonymous';
}

function currentUserId(): ?int {
    return $_SESSION['user']['id'] ?? null;
}

function cekRole(array $allowedRoles): void {
    $role = currentRole();
    if (!in_array($role, $allowedRoles, true)) {
        if ($role === 'anonymous') {
            header('Location: ' . BASE_URL . '/auth/login.php');
            exit;
        }
        http_response_code(403);
        die('403 Forbidden: Role Anda (' . htmlspecialchars($role) . ') tidak memiliki akses.');
    }
}

function cekOwner(int $resourceOwnerId): void {
    $role = currentRole();
    if (in_array($role, ['staff', 'admin'], true)) {
        return;
    }
    if ($role === 'customer' && currentUserId() === $resourceOwnerId) {
        return;
    }
    http_response_code(403);
    die('403 Forbidden: Anda hanya dapat mengubah atau menghapus data milik sendiri.');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('403 Forbidden: Token CSRF tidak valid.');
    }
}