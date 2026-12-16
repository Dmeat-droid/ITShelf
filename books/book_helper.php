<?php
// Helper kecil untuk folder books/. Di-require SETELAH config.php.

// Kembalikan URL gambar kalau aman (hanya http/https), selain itu null.
function imgSrc(?string $url): ?string
{
    $url = trim((string)$url);
    if ($url === '') {
        return null;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : null;
}

// Huruf pertama judul (untuk placeholder kalau gambar gagal dimuat).
function inisialJudul(string $title): string
{
    return mb_strtoupper(mb_substr($title, 0, 1));
}

// Semua genre, urut nama (untuk dropdown filter dan form).
function semuaGenre(PDO $pdo): array
{
    return $pdo->query("SELECT id, name FROM genres ORDER BY name ASC")->fetchAll();
}
