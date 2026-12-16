<?php
// api/borrows.php
require_once __DIR__ . '/../config.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

function sendResponse(int $code, string $type, string $msg, array $extra = []): void {
    $_SESSION['borrow_flash'] = ['type' => $type, 'msg' => $msg];
    header('Location: ' . BASE_URL . '/interactions/borrow.php');
    exit;
}

cekRole(['customer', 'staff', 'admin']);

$role   = currentRole();
$userId = currentUserId();
$method = $_SERVER['REQUEST_METHOD'];

// GET: Secure JSON API untuk membaca daftar peminjaman
if ($method === 'GET') {
    if ($role === 'customer') {
        $stmt = $pdo->prepare('
            SELECT br.*, b.title AS book_title, b.author AS book_author
            FROM borrowings br
            JOIN books b ON br.book_id = b.id
            WHERE br.user_id = ?
            ORDER BY br.created_at DESC
        ');
        $stmt->execute([$userId]);
    } else {
        $stmt = $pdo->query('
            SELECT br.*, b.title AS book_title, b.author AS book_author, u.username AS borrower_name
            FROM borrowings br
            JOIN books b ON br.book_id = b.id
            JOIN users u ON br.user_id = u.id
            ORDER BY FIELD(br.status, "pending", "approved", "rejected"), br.created_at DESC
        ');
    }

    $data = $stmt->fetchAll();
    sendResponse(200, 'success', 'Data peminjaman berhasil diambil.', [
        'total' => count($data),
        'data'  => $data,
    ]);
}

// POST: Create, Update, Acc/Reject, Delete
if ($method === 'POST') {
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $input['action'] ?? '';

    // 1. Create
    if ($action === 'create') {
        cekRole(['customer']);

        $bookId     = (int)($input['book_id'] ?? 0);
        $borrowDate = trim($input['borrow_date'] ?? '');
        $returnDate = trim($input['return_date'] ?? '');
        $targetUser = $userId;

        if ($bookId <= 0 || $targetUser <= 0 || $borrowDate === '' || $returnDate === '') {
            sendResponse(400, 'danger', 'Buku, tanggal pinjam, dan tanggal kembali wajib diisi.');
        }
        if (strtotime($returnDate) < strtotime($borrowDate)) {
            sendResponse(400, 'danger', 'Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.');
        }

        $bookStmt = $pdo->prepare('SELECT stock FROM books WHERE id = ?');
        $bookStmt->execute([$bookId]);
        $book = $bookStmt->fetch();

        if (!$book || (int)$book['stock'] <= 0) {
            sendResponse(422, 'danger', 'Buku tidak ditemukan atau stok sedang habis.');
        }

        $dupStmt = $pdo->prepare("SELECT id FROM borrowings WHERE book_id = ? AND user_id = ? AND status = 'pending'");
        $dupStmt->execute([$bookId, $targetUser]);
        if ($dupStmt->fetch()) {
            sendResponse(409, 'warning', 'Anda sudah memiliki pengajuan pending untuk buku ini.');
        }

        $stmt = $pdo->prepare("INSERT INTO borrowings (book_id, user_id, borrow_date, return_date, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$bookId, $targetUser, $borrowDate, $returnDate]);

        sendResponse(201, 'success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan.');
    }

    // 2. Update
    if ($action === 'update') {
        $borrowId   = (int)($input['borrow_id'] ?? 0);
        $borrowDate = trim($input['borrow_date'] ?? '');
        $returnDate = trim($input['return_date'] ?? '');

        $stmt = $pdo->prepare('SELECT user_id, status FROM borrowings WHERE id = ?');
        $stmt->execute([$borrowId]);
        $row = $stmt->fetch();

        if (!$row) {
            sendResponse(404, 'danger', 'Data peminjaman tidak ditemukan.');
        }
        
        cekOwner((int)$row['user_id']);
        
        if ($role === 'customer' && $row['status'] !== 'pending') {
            sendResponse(403, 'danger', 'Peminjaman yang sudah diproses tidak dapat diubah.');
        }
        if ($borrowDate === '' || $returnDate === '' || strtotime($returnDate) < strtotime($borrowDate)) {
            sendResponse(400, 'danger', 'Rentang tanggal peminjaman tidak valid.');
        }

        if (in_array($role, ['staff', 'admin'], true)) {
            $newStatus = in_array($input['status'] ?? '', ['pending', 'approved', 'rejected'], true)
                ? $input['status']
                : $row['status'];
            $pdo->prepare('UPDATE borrowings SET borrow_date = ?, return_date = ?, status = ? WHERE id = ?')
                ->execute([$borrowDate, $returnDate, $newStatus, $borrowId]);
        } else {
            $pdo->prepare('UPDATE borrowings SET borrow_date = ?, return_date = ? WHERE id = ?')
                ->execute([$borrowDate, $returnDate, $borrowId]);
        }

        sendResponse(200, 'success', 'Data peminjaman berhasil diperbarui.');
    }

    // 3. Set Status
    if ($action === 'set_status') {
        cekRole(['staff', 'admin']);

        $borrowId  = (int)($input['borrow_id'] ?? 0);
        $newStatus = $input['status'] ?? '';

        if (!in_array($newStatus, ['approved', 'rejected'], true)) {
            sendResponse(400, 'danger', 'Status tidak valid.');
        }

        $stmt = $pdo->prepare('SELECT br.book_id, br.status, b.stock FROM borrowings br JOIN books b ON br.book_id = b.id WHERE br.id = ?');
        $stmt->execute([$borrowId]);
        $row = $stmt->fetch();

        if (!$row) {
            sendResponse(404, 'danger', 'Data peminjaman tidak ditemukan.');
        }
        if ($newStatus === 'approved' && $row['status'] !== 'approved' && (int)$row['stock'] <= 0) {
            sendResponse(422, 'danger', 'Gagal Acc: Stok buku sudah habis.');
        }

        $pdo->beginTransaction();
        try {
            if ($newStatus === 'approved' && $row['status'] !== 'approved') {
                $pdo->prepare('UPDATE books SET stock = stock - 1 WHERE id = ?')->execute([$row['book_id']]);
            } elseif ($newStatus === 'rejected' && $row['status'] === 'approved') {
                $pdo->prepare('UPDATE books SET stock = stock + 1 WHERE id = ?')->execute([$row['book_id']]);
            }

            $pdo->prepare('UPDATE borrowings SET status = ? WHERE id = ?')->execute([$newStatus, $borrowId]);
            $pdo->commit();

            $type = $newStatus === 'approved' ? 'success' : 'danger';
            $msg  = $newStatus === 'approved' ? 'Peminjaman berhasil disetujui (Approved).' : 'Peminjaman telah ditolak (Rejected).';
            sendResponse(200, $type, $msg);
        } catch (Exception $e) {
            $pdo->rollBack();
            sendResponse(500, 'danger', 'Terjadi kesalahan saat memperbarui status.');
        }
    }

    // 4. Delete
    if ($action === 'delete') {
        $borrowId = (int)($input['borrow_id'] ?? 0);

        $stmt = $pdo->prepare('SELECT user_id, book_id, status FROM borrowings WHERE id = ?');
        $stmt->execute([$borrowId]);
        $row = $stmt->fetch();

        if (!$row) {
            sendResponse(404, 'danger', 'Data peminjaman tidak ditemukan.');
        }
        
        cekOwner((int)$row['user_id']);
        
        if ($role === 'customer' && $row['status'] !== 'pending') {
            sendResponse(403, 'danger', 'Hanya pengajuan berstatus pending yang dapat dibatalkan.');
        }

        if ($row['status'] === 'approved') {
            $pdo->prepare('UPDATE books SET stock = stock + 1 WHERE id = ?')->execute([$row['book_id']]);
        }

        $pdo->prepare('DELETE FROM borrowings WHERE id = ?')->execute([$borrowId]);
        $msg = $role === 'customer' ? 'Pengajuan peminjaman berhasil dibatalkan.' : 'Data peminjaman berhasil dihapus.';
        sendResponse(200, 'success', $msg);
    }

    sendResponse(400, 'danger', 'Action tidak dikenali.');
}

sendResponse(405, 'danger', 'Method Not Allowed.');