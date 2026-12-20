<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const SEARCH_CACHE_TTL = 600;

function respond(int $status, array $data, mixed $cacheLock = null): never
{
    if (is_resource($cacheLock)) {
        flock($cacheLock, LOCK_UN);
        fclose($cacheLock);
    }

    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function readSearchCache(string $path): ?array
{
    if (!is_file($path)) {
        return null;
    }

    $contents = file_get_contents($path);
    $entry = $contents === false ? null : json_decode($contents, true);
    if (!is_array($entry) || !isset($entry['expiresAt'], $entry['data']) || !is_array($entry['data'])) {
        error_log('YouTube search cache entry is invalid: ' . $path);
        return null;
    }

    if ((int) $entry['expiresAt'] <= time()) {
        return null;
    }

    return $entry['data'];
}

function writeSearchCache(string $path, array $data): void
{
    $contents = json_encode([
        'expiresAt' => time() + SEARCH_CACHE_TTL,
        'data' => $data,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($contents === false) {
        error_log('Could not encode YouTube search cache: ' . json_last_error_msg());
        return;
    }

    $temporaryPath = $path . '.' . getmypid() . '.' . uniqid('', true) . '.tmp';
    if (file_put_contents($temporaryPath, $contents, LOCK_EX) === false) {
        error_log('Could not write YouTube search cache: ' . $temporaryPath);
        return;
    }

    if (is_file($path) && !unlink($path)) {
        error_log('Could not replace expired YouTube search cache: ' . $path);
        unlink($temporaryPath);
        return;
    }

    if (!rename($temporaryPath, $path)) {
        error_log('Could not publish YouTube search cache: ' . $path);
        unlink($temporaryPath);
    }
}

$origin = rtrim(trim((string) ($_SERVER['HTTP_ORIGIN'] ?? '')), '/');
$allowedOrigins = array_values(array_filter(array_map(
    static fn(string $allowedOrigin): string => rtrim(trim($allowedOrigin), '/'),
    explode(',', (string) (getenv('ALLOWED_ORIGINS') ?: ''))
)));
header('Vary: Origin');

if ($origin !== '') {
    if (!in_array($origin, $allowedOrigins, true)) {
        respond(403, ['error' => 'This origin is not allowed. Configure it in ALLOWED_ORIGINS.']);
    }

    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Accept, Content-Type');
    header('Access-Control-Max-Age: 600');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origin === '') {
        respond(400, ['error' => 'An Origin header is required for preflight requests.']);
    }

    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respond(405, ['error' => 'Only GET requests are supported.']);
}

$query = trim((string) ($_GET['q'] ?? ''));
if ($query === '' || mb_strlen($query) > 100) {
    respond(400, ['error' => 'Enter a search term between 1 and 100 characters.']);
}
$fallbackUrl = 'https://www.youtube.com/results?' . http_build_query(['search_query' => $query]);

$pageToken = trim((string) ($_GET['pageToken'] ?? ''));
if (strlen($pageToken) > 2048) {
    respond(400, ['error' => 'The page token is invalid.']);
}

$normalizedQuery = mb_strtolower(preg_replace('/\s+/u', ' ', $query) ?? $query, 'UTF-8');
$cacheKey = hash('sha256', $normalizedQuery . "\0" . $pageToken);
$cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR
    . 'music-api-youtube-cache-' . substr(hash('sha256', __DIR__), 0, 12);
$cachePath = $cacheDirectory . DIRECTORY_SEPARATOR . $cacheKey . '.json';
$cacheLock = null;

if (!is_dir($cacheDirectory) && !@mkdir($cacheDirectory, 0770, true) && !is_dir($cacheDirectory)) {
    error_log('Could not create YouTube search cache directory: ' . $cacheDirectory);
}

if (is_dir($cacheDirectory) && is_writable($cacheDirectory)) {
    $cacheLock = @fopen($cachePath . '.lock', 'c');
    if ($cacheLock === false) {
        error_log('Could not open YouTube search cache lock: ' . $cachePath . '.lock');
        $cacheLock = null;
    } elseif (!flock($cacheLock, LOCK_EX)) {
        error_log('Could not acquire YouTube search cache lock: ' . $cachePath . '.lock');
        fclose($cacheLock);
        $cacheLock = null;
    } else {
        $cachedResponse = readSearchCache($cachePath);
        if ($cachedResponse !== null) {
            header('X-Search-Cache: HIT');
            respond(200, $cachedResponse, $cacheLock);
        }
        header('X-Search-Cache: MISS');
    }
} else {
    error_log('YouTube search cache is unavailable; continuing without cache: ' . $cacheDirectory);
    header('X-Search-Cache: BYPASS');
}

$apiKey = getenv('YOUTUBE_API_KEY');
if ($apiKey === false || trim($apiKey) === '') {
    respond(503, [
        'error' => 'In-site results need a YouTube API key. You can still search directly on YouTube.',
        'fallbackUrl' => $fallbackUrl,
    ], $cacheLock);
}

if (!function_exists('curl_init')) {
    respond(500, [
        'error' => 'The PHP cURL extension is required to show results here.',
        'fallbackUrl' => $fallbackUrl,
    ], $cacheLock);
}

$parameters = [
    'part' => 'snippet',
    'type' => 'video',
    'maxResults' => 24,
    'q' => $query,
    'key' => $apiKey,
];
if ($pageToken !== '') {
    $parameters['pageToken'] = $pageToken;
}

$curl = curl_init('https://www.googleapis.com/youtube/v3/search?' . http_build_query($parameters));
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
]);
$responseBody = curl_exec($curl);
$curlError = curl_error($curl);
$httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($responseBody === false) {
    error_log('YouTube API request failed: ' . $curlError);
    respond(502, [
        'error' => 'Could not reach YouTube right now. You can try the search directly.',
        'fallbackUrl' => $fallbackUrl,
    ], $cacheLock);
}

$response = json_decode($responseBody, true);
if ($httpStatus < 200 || $httpStatus >= 300) {
    $apiMessage = $response['error']['message'] ?? '';
    error_log('YouTube API returned HTTP ' . $httpStatus . ': ' . $apiMessage);
    $message = $httpStatus === 403
        ? 'YouTube search is unavailable. Check the API key, API access, and quota.'
        : 'YouTube could not complete the search. Please try again.';
    respond(502, ['error' => $message, 'fallbackUrl' => $fallbackUrl], $cacheLock);
}

if (!is_array($response)) {
    error_log('YouTube API returned invalid JSON.');
    respond(502, ['error' => 'YouTube returned an unexpected response. Please try again.'], $cacheLock);
}

$items = [];
foreach (($response['items'] ?? []) as $item) {
    $videoId = $item['id']['videoId'] ?? '';
    $snippet = $item['snippet'] ?? [];
    if (!is_string($videoId) || !preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId)) {
        continue;
    }

    $thumbnails = $snippet['thumbnails'] ?? [];
    $thumbnail = $thumbnails['high']['url']
        ?? $thumbnails['medium']['url']
        ?? $thumbnails['default']['url']
        ?? '';

    $items[] = [
        'id' => $videoId,
        'title' => (string) ($snippet['title'] ?? 'Untitled video'),
        'artist' => (string) ($snippet['channelTitle'] ?? 'Unknown artist'),
        'thumbnail' => (string) $thumbnail,
        'url' => 'https://www.youtube.com/watch?v=' . $videoId,
    ];
}

$result = [
    'items' => $items,
    'nextPageToken' => $response['nextPageToken'] ?? null,
    'totalResults' => (int) ($response['pageInfo']['totalResults'] ?? 0),
];

if (is_resource($cacheLock)) {
    writeSearchCache($cachePath, $result);
}

respond(200, $result, $cacheLock);
