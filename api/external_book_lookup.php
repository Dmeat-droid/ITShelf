<?php
// api/external_book_lookup.php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

function jsonError(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

$role = currentRole();
if ($role === 'anonymous') {
    jsonError(401, 'Unauthorized: Silakan login terlebih dahulu.');
}
if (!in_array($role, ['staff', 'admin'], true)) {
    jsonError(403, 'Forbidden: Hanya staff atau admin yang dapat mencari metadata buku.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError(405, 'Method Not Allowed.');
}

$query = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($query) < 2) {
    jsonError(400, 'Kata kunci pencarian (ISBN atau judul) minimal 2 karakter.');
}

/**
 * Fetch JSON from an external URL with a short timeout.
 */
function fetchExternalJson(string $url): ?array
{
    $userAgent = 'ITShelf-Library-App/1.0 (https://localhost/ITShelf)';
    $raw = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_USERAGENT      => $userAgent,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $status < 200 || $status >= 300) {
            return null;
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => 6,
                'header'  => "User-Agent: {$userAgent}\r\nAccept: application/json\r\n",
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            return null;
        }
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function truncateText(string $text, int $maxLen): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text));
    if (mb_strlen($text) <= $maxLen) {
        return $text;
    }
    return mb_substr($text, 0, $maxLen - 1) . '…';
}

function normalizeYear($rawYear): ?int
{
    if (is_int($rawYear) || (is_string($rawYear) && preg_match('/\b(\d{4})\b/', $rawYear, $m))) {
        $year = is_int($rawYear) ? $rawYear : (int)$m[1];
        $maxYear = (int)date('Y') + 1;
        if ($year >= 1000 && $year <= $maxYear) {
            return $year;
        }
    }
    return null;
}

function normalizeOpenLibrary(array $docs): array
{
    $results = [];
    foreach ($docs as $doc) {
        $title = trim((string)($doc['title'] ?? ''));
        if ($title === '') {
            continue;
        }

        $authors = $doc['author_name'] ?? [];
        $authorStr = is_array($authors) && count($authors) > 0
            ? implode(', ', array_slice($authors, 0, 3))
            : 'Tidak diketahui';

        $coverId = $doc['cover_i'] ?? null;
        $isbnList = $doc['isbn'] ?? [];
        $imgLink = '';
        if (!empty($coverId)) {
            $imgLink = 'https://covers.openlibrary.org/b/id/' . urlencode((string)$coverId) . '-L.jpg';
        } elseif (is_array($isbnList) && !empty($isbnList[0])) {
            $imgLink = 'https://covers.openlibrary.org/b/isbn/' . urlencode((string)$isbnList[0]) . '-L.jpg';
        }

        $synopsis = '';
        if (isset($doc['first_sentence'])) {
            if (is_array($doc['first_sentence'])) {
                $synopsis = (string)($doc['first_sentence']['value'] ?? ($doc['first_sentence'][0] ?? ''));
            } elseif (is_string($doc['first_sentence'])) {
                $synopsis = $doc['first_sentence'];
            }
        }

        $results[] = [
            'title'            => truncateText($title, 150),
            'author'           => truncateText($authorStr, 100),
            'publication_year' => normalizeYear($doc['first_publish_year'] ?? null),
            'img_link'         => $imgLink,
            'synopsis'         => trim($synopsis),
            'source'           => 'Open Library',
        ];
    }
    return $results;
}

function normalizeGoogleBooks(array $items): array
{
    $results = [];
    foreach ($items as $item) {
        $info = $item['volumeInfo'] ?? [];
        $title = trim((string)($info['title'] ?? ''));
        if ($title === '') {
            continue;
        }

        $authors = $info['authors'] ?? [];
        $authorStr = is_array($authors) && count($authors) > 0
            ? implode(', ', array_slice($authors, 0, 3))
            : 'Tidak diketahui';

        $imgLink = (string)($info['imageLinks']['thumbnail'] ?? $info['imageLinks']['smallThumbnail'] ?? '');
        if ($imgLink !== '' && str_starts_with($imgLink, 'http://')) {
            $imgLink = 'https://' . substr($imgLink, 7);
        }

        $results[] = [
            'title'            => truncateText($title, 150),
            'author'           => truncateText($authorStr, 100),
            'publication_year' => normalizeYear($info['publishedDate'] ?? null),
            'img_link'         => $imgLink,
            'synopsis'         => trim((string)($info['description'] ?? '')),
            'source'           => 'Google Books',
        ];
    }
    return $results;
}

$compact = preg_replace('/[\s-]+/', '', $query);
$isIsbn = (bool)preg_match('/^(?:\d{9}[\dXx]|(?:978|979)\d{10})$/', $compact);

$olParam = $isIsbn ? 'isbn=' . urlencode($compact) : 'q=' . urlencode($query);
$olUrl = "https://openlibrary.org/search.json?{$olParam}&limit=5&fields=key,title,author_name,first_publish_year,cover_i,isbn,first_sentence";

$olData = fetchExternalJson($olUrl);
$results = [];
$upstreamFailed = ($olData === null);

if (is_array($olData) && isset($olData['docs']) && is_array($olData['docs'])) {
    $results = normalizeOpenLibrary($olData['docs']);
}

// Fallback ke Google Books jika Open Library gagal atau tidak menemukan hasil
if (count($results) === 0) {
    $gbQuery = $isIsbn ? 'isbn:' . $compact : $query;
    $gbUrl = 'https://www.googleapis.com/books/v1/volumes?q=' . urlencode($gbQuery) . '&maxResults=5';
    $gbData = fetchExternalJson($gbUrl);

    if (is_array($gbData)) {
        $upstreamFailed = false;
        if (isset($gbData['items']) && is_array($gbData['items'])) {
            $results = normalizeGoogleBooks($gbData['items']);
        }
    }
}

if ($upstreamFailed && count($results) === 0) {
    jsonError(502, 'Gagal menghubungi layanan pencarian buku eksternal. Silakan coba lagi atau isi data secara manual.');
}

echo json_encode([
    'ok'      => true,
    'query'   => $query,
    'is_isbn' => $isIsbn,
    'total'   => count($results),
    'results' => $results,
], JSON_UNESCAPED_UNICODE);
