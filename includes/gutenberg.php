<?php // includes/gutenberg.php
function gutenberg_text_urls(int $id): array {
    if ($id < 1) throw new RuntimeException('Identifiant Project Gutenberg invalide.');
    $digits = (string)$id;
    $mirrorPath = implode('/', str_split(substr($digits, 0, -1))) . '/' . $id . '/' . $id . '-0.txt';
    return [
        "https://gutenberg.pglaf.org/cache/epub/$id/pg$id.txt",
        "https://www.gutenberg.org/cache/epub/$id/pg$id.txt",
        "https://gutenberg.pglaf.org/$mirrorPath",
        "https://www.gutenberg.org/files/$id/$id-0.txt",
        "https://www.gutenberg.org/ebooks/$id.txt.utf-8",
    ];
}

function gutenberg_text_to_utf8(string $text, string $contentType): string {
    if (str_starts_with($text, "\xEF\xBB\xBF")) $text = substr($text, 3);
    $bom = str_starts_with($text, "\xFF\xFE") ? 'UTF-16LE' : (str_starts_with($text, "\xFE\xFF") ? 'UTF-16BE' : '');
    if ($bom !== '') {
        $text = substr($text, 2);
        $text = function_exists('mb_convert_encoding') ? mb_convert_encoding($text, 'UTF-8', $bom) : @iconv($bom, 'UTF-8//IGNORE', $text);
        if (!is_string($text)) throw new RuntimeException('Impossible de convertir le texte en UTF-8.');
    }
    if (preg_match('//u', $text) === 1) return $text;
    $encoding = '';
    if (preg_match("/charset\\s*=\\s*[\"']?([^;\\s\"']+)/i", $contentType, $match)) $encoding = strtoupper(str_replace('_', '-', trim($match[1])));
    if (!in_array($encoding, ['UTF-8', 'ASCII', 'WINDOWS-1252', 'ISO-8859-1', 'LATIN1'], true)) {
        $encoding = function_exists('mb_detect_encoding') ? (mb_detect_encoding($text, ['UTF-8', 'Windows-1252', 'ISO-8859-1'], true) ?: 'Windows-1252') : 'Windows-1252';
    }
    if ($encoding === 'LATIN1') $encoding = 'ISO-8859-1';
    $converted = function_exists('mb_convert_encoding') ? mb_convert_encoding($text, 'UTF-8', $encoding) : @iconv($encoding, 'UTF-8//IGNORE', $text);
    if (!is_string($converted) || preg_match('//u', $converted) !== 1) throw new RuntimeException('Impossible de convertir le texte en UTF-8.');
    return $converted;
}

function reading_curl_fetch(string $url, int $maxBytes = 15728640, ?int $rangeStart = null): array {
    $parts = parse_url($url);
    $host = strtolower((string)($parts['host'] ?? ''));
    $trusted = in_array($host, ['gutenberg.pglaf.org', 'www.gutenberg.org', 'archive.org', 'fr.wikisource.org', 'en.wikisource.org'], true);
    if (($parts['scheme'] ?? '') !== 'https' || !$trusted || isset($parts['user']) || isset($parts['pass'])) {
        return ['ok' => false, 'body' => '', 'error' => 'Adresse de source non autorisée.', 'status' => 0, 'type' => ''];
    }
    if (!function_exists('curl_init')) return ['ok' => false, 'body' => '', 'error' => 'cURL est désactivé.', 'status' => 0, 'type' => ''];
    $ca = ini_get('curl.cainfo');
    if (!is_string($ca) || $ca === '' || !is_file($ca)) $ca = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
    if (!is_file($ca)) $ca = 'C:\\xampp\\php\\extras\\ssl\\cacert.pem';
    if (!is_file($ca)) return ['ok' => false, 'body' => '', 'error' => 'Bundle de certificats XAMPP introuvable.', 'status' => 0, 'type' => ''];
    $body = ''; $headers = [];
    $tooLarge = false;
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => false, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; BibliothequeApp/1.0)',
        CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_CAINFO => $ca,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_ENCODING => 'identity',
        CURLOPT_HEADERFUNCTION => function ($handle, string $line) use (&$headers): int {
            if (stripos($line, 'HTTP/') === 0) $headers = [];
            elseif (strpos($line, ':') !== false) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($name))] = trim($value);
            }
            return strlen($line);
        },
        CURLOPT_WRITEFUNCTION => function ($handle, string $chunk) use (&$body, &$tooLarge, $maxBytes): int {
            if (strlen($body) + strlen($chunk) > $maxBytes) { $tooLarge = true; return 0; }
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    if ($rangeStart !== null && $rangeStart > 0) curl_setopt($curl, CURLOPT_RANGE, $rangeStart . '-');
    $result = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $type = (string)curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
    $error = curl_error($curl);
    curl_close($curl);
    $ok = $result !== false && !$tooLarge && $status >= 200 && $status < 300;
    if ($tooLarge) $error = 'Réponse trop volumineuse.';
    elseif ($status < 200 || $status >= 300) $error = 'HTTP ' . $status . ($error !== '' ? ': ' . $error : '');
    return [
        'ok' => $ok, 'body' => $body, 'error' => $error, 'status' => $status, 'type' => $type,
        'content_length' => (int)($headers['content-length'] ?? 0),
        'content_range' => (string)($headers['content-range'] ?? ''),
    ];
}

function reading_curl_fetch_complete(string $url, int $maxBytes = 15728640): array {
    $response = reading_curl_fetch($url, $maxBytes);
    if ($response['ok']) return $response;
    $total = $response['content_length'];
    if (preg_match('~/(\d+)$~', $response['content_range'], $match)) $total = (int)$match[1];
    $body = $response['body'];
    if ($response['status'] !== 200 || $total < 1 || strlen($body) < 1 || strlen($body) >= $total || $total > $maxBytes) return $response;
    for ($attempt = 0; $attempt < 20 && strlen($body) < $total; $attempt++) {
        $next = reading_curl_fetch($url, $maxBytes, strlen($body));
        if ($next['status'] === 200 && $next['ok'] && strlen($next['body']) === $total) return $next;
        if ($next['status'] !== 206 || $next['body'] === '') return $response;
        if (!preg_match('~^bytes (\d+)-\d+/(\d+)$~i', $next['content_range'], $range) || (int)$range[1] !== strlen($body) || (int)$range[2] !== $total) return $response;
        $body .= $next['body'];
        if (strlen($body) > $total || strlen($body) > $maxBytes) return $response;
    }
    if (strlen($body) !== $total) return $response;
    $response['ok'] = true;
    $response['body'] = $body;
    $response['error'] = '';
    $response['status'] = 200;
    return $response;
}

function reading_cache_text(int $id, string $text, string $url, string $source): array {
    $directory = APP_ROOT . '/uploads/cache';
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        return ['text' => $text, 'cached' => false, 'url' => $url, 'source' => $source];
    }
    $path = $directory . '/' . $id . '.txt';
    $temporary = $path . '.' . bin2hex(random_bytes(8)) . '.tmp';
    if (@file_put_contents($temporary, $text, LOCK_EX) === false) return ['text' => $text, 'cached' => false, 'url' => $url, 'source' => $source];
    if (is_file($path) && !@unlink($path)) { @unlink($temporary); return ['text' => $text, 'cached' => false, 'url' => $url, 'source' => $source]; }
    if (!@rename($temporary, $path)) { @unlink($temporary); return ['text' => $text, 'cached' => false, 'url' => $url, 'source' => $source]; }
    return ['text' => $text, 'cached' => true, 'url' => $url, 'source' => $source];
}

function gutenberg_cache_ready(int $id): bool {
    $path = APP_ROOT . '/uploads/cache/' . $id . '.txt';
    if ($id < 1 || !is_file($path) || !is_readable($path) || (int)@filesize($path) < 1000) return false;
    $start = @file_get_contents($path, false, null, 0, 512);
    return is_string($start) && !preg_match('/^\s*(?:<!doctype html|<html\b)/i', $start);
}

function reading_normalize_title(string $value): string {
    if (function_exists('iconv')) $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? ''));
}

function reading_title_matches(string $wanted, string $candidate): bool {
    $stop = ['the', 'and', 'of', 'in', 'le', 'la', 'les', 'de', 'du', 'des', 'un', 'une', 'et', 'a', 'an'];
    $tokens = array_values(array_filter(explode(' ', reading_normalize_title($wanted)), static fn($token) => strlen($token) > 2 && !in_array($token, $stop, true) || ctype_digit($token)));
    if (!$tokens) $tokens = explode(' ', reading_normalize_title($wanted));
    $normalized = ' ' . reading_normalize_title($candidate) . ' ';
    $matches = 0;
    foreach ($tokens as $token) if (str_contains($normalized, ' ' . $token . ' ')) $matches++;
    return $matches > 0 && $matches / count($tokens) >= 0.65;
}

function reading_author_matches(string $wanted, string $candidate): bool {
    $tokens = array_values(array_filter(explode(' ', reading_normalize_title($wanted)), static fn($token) => strlen($token) > 2));
    if (!$tokens) return false;
    $normalized = ' ' . reading_normalize_title($candidate) . ' ';
    $matches = 0;
    foreach ($tokens as $token) if (str_contains($normalized, ' ' . $token . ' ')) $matches++;
    return $matches > 0 && $matches / count($tokens) >= 0.5;
}

function reading_fulltext_title_matches(string $wanted, array $aliases, string $pageTitle): bool {
    $stop = ['the', 'and', 'of', 'in', 'le', 'la', 'les', 'de', 'du', 'des', 'un', 'une', 'et', 'a', 'an', 'en', 'who', 'was'];
    $normalized = reading_normalize_title($pageTitle);
    $position = strpos($normalized, ' texte entier');
    if ($position !== false) $normalized = substr($normalized, 0, $position);
    $candidate = array_values(array_filter(explode(' ', $normalized), static fn($token) => strlen($token) > 2 && !in_array($token, $stop, true) && !ctype_digit($token)));
    foreach (array_merge([$wanted], $aliases) as $title) {
        $tokens = array_values(array_filter(explode(' ', reading_normalize_title($title)), static fn($token) => strlen($token) > 2 && !in_array($token, $stop, true) && !ctype_digit($token)));
        if (!$tokens || !$candidate || $candidate[0] !== $tokens[0]) continue;
        $index = 0;
        foreach (array_slice($candidate, 1) as $token) if ($index + 1 < count($tokens) && $token === $tokens[$index + 1]) $index++;
        if ($index === count($tokens) - 1 && count($candidate) - count($tokens) <= 2) return true;
    }
    return false;
}

function reading_html_text(string $html): string {
    $html = preg_replace('~<(script|style|nav|header|footer)\b[^>]*>.*?</\1>~is', '', $html) ?? $html;
    $html = preg_replace('~<br\s*/?>|</(?:p|div|h[1-6]|li|tr|blockquote)>~i', "\n", $html) ?? $html;
    return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function reading_wikisource_text(int $id, string $title, string $author, string $language): ?array {
    $languages = in_array(strtolower($language), ['fr', 'en'], true) ? [strtolower($language), strtolower($language) === 'fr' ? 'en' : 'fr'] : ['fr', 'en'];
    $aliases = $title === 'Le Tour du monde en 80 jours' ? ['Le Tour du monde en quatre-vingts jours'] : [];
    foreach ($languages as $languageCode) {
        $host = $languageCode . '.wikisource.org';
        $queries = [];
        foreach (array_merge([$title], $aliases) as $queryTitle) {
            $queries[] = trim($queryTitle . ' texte entier');
            $queries[] = trim($queryTitle . ' ' . $author);
            $queries[] = trim($queryTitle);
        }
        $seen = []; $fullTextGroups = []; $parsedPages = 0;
        foreach ($queries as $query) {
            $searchUrl = 'https://' . $host . '/w/api.php?action=query&list=search&srlimit=50&srsearch=' . rawurlencode($query) . '&format=json';
            $search = reading_curl_fetch($searchUrl, 1048576);
            if (!$search['ok']) continue;
            $data = json_decode($search['body'], true);
            foreach ($data['query']['search'] ?? [] as $hit) {
                $pageTitle = (string)($hit['title'] ?? '');
                $pageId = (int)($hit['pageid'] ?? 0);
                $normalizedPageTitle = reading_normalize_title($pageTitle);
                $isFullText = str_contains($normalizedPageTitle, 'texte entier') || str_contains($normalizedPageTitle, 'texte integral') || str_contains($normalizedPageTitle, 'full text');
                if ($pageId < 1 || isset($seen[$pageId]) || !reading_title_matches($title, $pageTitle)) continue;
                $seen[$pageId] = true;
                if (!$isFullText || !reading_fulltext_title_matches($title, $aliases, $pageTitle)) continue;
                if ($parsedPages >= 12) break;
                $parsedPages++;
                $parseUrl = 'https://' . $host . '/w/api.php?action=parse&pageid=' . $pageId . '&prop=text&format=json';
                $parsed = reading_curl_fetch($parseUrl, 15728640);
                if (!$parsed['ok']) continue;
                $page = json_decode($parsed['body'], true);
                $html = is_string($page['parse']['text'] ?? null) ? $page['parse']['text'] : (string)($page['parse']['text']['*'] ?? '');
                $text = clean_gutenberg_text(reading_html_text($html), 'text/plain; charset=utf-8');
                if (reading_length($text) < 25000) continue;
                $order = 0; $group = 'single';
                if (preg_match('/\btome\s+(\d+)/i', $pageTitle, $match)) { $group = 'tomes'; $order = (int)$match[1]; }
                elseif (preg_match('~/texte entier/(\d+)~i', $pageTitle, $match)) { $group = 'numbered'; $order = (int)$match[1]; }
                $fullTextGroups[$group][$pageId] = ['title' => $pageTitle, 'order' => $order, 'url' => $parseUrl, 'text' => $text];
            }
        }
        $multiGroup = null;
        foreach (['tomes', 'numbered'] as $groupName) {
            if (count($fullTextGroups[$groupName] ?? []) > count($fullTextGroups[$multiGroup] ?? [])) $multiGroup = $groupName;
        }
        if ($multiGroup !== null && count($fullTextGroups[$multiGroup]) > 1) {
            $parts = $fullTextGroups[$multiGroup];
            uasort($parts, static fn($a, $b) => ($a['order'] <=> $b['order']) ?: strnatcasecmp($a['title'], $b['title']));
            $text = implode("\n\n", array_column($parts, 'text'));
            if (reading_length($text) > 25000) return reading_cache_text($id, $text, (string)reset($parts)['url'], 'Wikisource (' . $languageCode . ')');
        }
        if (!empty($fullTextGroups['single'])) {
            $parts = $fullTextGroups['single'];
            usort($parts, static fn($a, $b) => reading_length($b['text']) <=> reading_length($a['text']));
            if (reading_length($parts[0]['text']) > 25000) return reading_cache_text($id, $parts[0]['text'], $parts[0]['url'], 'Wikisource (' . $languageCode . ')');
        }
    }
    return null;
}

function reading_archive_text(int $id, string $title, string $author): ?array {
    $plainTitle = reading_normalize_title($title);
    $plainAuthor = reading_normalize_title($author);
    $queries = [
        'title:("' . $title . '") AND creator:("' . $author . '") AND mediatype:texts',
        'title:(' . $plainTitle . ') AND creator:(' . $plainAuthor . ') AND mediatype:texts',
    ];
    $candidates = [];
    foreach ($queries as $query) {
        $url = 'https://archive.org/advancedsearch.php?q=' . rawurlencode($query) . '&fl[]=identifier&fl[]=title&fl[]=creator&output=json&rows=50';
        $search = reading_curl_fetch($url, 2097152);
        if (!$search['ok']) continue;
        $data = json_decode($search['body'], true);
        foreach ($data['response']['docs'] ?? [] as $item) {
            $identifier = (string)($item['identifier'] ?? '');
            $itemTitle = (string)($item['title'] ?? '');
            $creator = is_array($item['creator'] ?? null) ? implode(' ', $item['creator']) : (string)($item['creator'] ?? '');
            if (!preg_match('/^[a-zA-Z0-9._-]{1,120}$/', $identifier) || isset($candidates[$identifier]) || !reading_title_matches($title, $itemTitle) || !reading_author_matches($author, $creator)) continue;
            if (preg_match('/abridg|adapted|reader|simplified|tome\s+[ivx0-9]|volume\s+[ivx0-9]|vol\.?\s+[ivx0-9]/i', $itemTitle) || str_contains($itemTitle, ':')) continue;
            if (preg_match('/p\d{2}(?:[^0-9]|$)/i', $identifier)) continue;
            $item['_creator_text'] = $creator;
            $candidates[$identifier] = $item;
        }
    }
    $candidates = array_values($candidates);
    usort($candidates, static function ($a, $b) use ($plainTitle): int {
        $aExact = reading_normalize_title((string)($a['title'] ?? '')) === $plainTitle ? 0 : 1;
        $bExact = reading_normalize_title((string)($b['title'] ?? '')) === $plainTitle ? 0 : 1;
        return $aExact <=> $bExact ?: strnatcasecmp((string)($a['identifier'] ?? ''), (string)($b['identifier'] ?? ''));
    });
    foreach (array_slice($candidates, 0, 30) as $item) {
            $identifier = (string)($item['identifier'] ?? '');
            $metadataUrl = 'https://archive.org/metadata/' . rawurlencode($identifier);
            $metadata = reading_curl_fetch($metadataUrl, 4194304);
            $filenames = [$identifier . '_djvu.txt'];
            if ($metadata['ok']) {
                $meta = json_decode($metadata['body'], true);
                $files = [];
                foreach ($meta['files'] ?? [] as $file) {
                    $name = (string)($file['name'] ?? '');
                    if (str_ends_with(strtolower($name), '.txt') && !str_contains($name, '/')) $files[] = $name;
                }
                usort($files, static fn($a, $b) => (int)str_contains(strtolower($b), 'djvu') <=> (int)str_contains(strtolower($a), 'djvu'));
                $filenames = array_values(array_unique(array_merge($filenames, $files)));
            }
            foreach ($filenames as $filename) {
                $downloadUrl = 'https://archive.org/download/' . rawurlencode($identifier) . '/' . rawurlencode($filename);
                $download = reading_curl_fetch_complete($downloadUrl);
                if (!$download['ok'] || stripos($download['type'], 'text/html') !== false) continue;
                try { $text = gutenberg_text_to_utf8($download['body'], $download['type']); }
                catch (RuntimeException $exception) { continue; }
                $text = clean_gutenberg_text($text, 'text/plain; charset=utf-8');
                if (reading_length($text) > 25000) return reading_cache_text($id, $text, $downloadUrl, 'Internet Archive');
            }
    }
    return null;
}

function load_gutenberg_text(int $gutenbergId, string $title = '', string $author = '', string $language = ''): array {
    if ($gutenbergId < 1) throw new RuntimeException('Identifiant Project Gutenberg invalide.');
    $path = APP_ROOT . '/uploads/cache/' . $gutenbergId . '.txt';
    if (is_file($path) && is_readable($path)) {
        $cached = @file_get_contents($path);
        if (is_string($cached) && $cached !== '') {
            if (preg_match('/^\s*(?:<!doctype html|<html\b)/i', $cached)) $cached = '';
        }
        if (is_string($cached) && $cached !== '') {
            try { $cleaned = clean_gutenberg_text(gutenberg_text_to_utf8($cached, 'text/plain; charset=utf-8'), 'text/plain; charset=utf-8'); }
            catch (RuntimeException $exception) { $cleaned = ''; }
            if ($cleaned !== '') return ['text' => $cleaned, 'cached' => true, 'url' => '', 'source' => 'Cache local'];
        }
    }
    $failures = [];
    foreach (gutenberg_text_urls($gutenbergId) as $index => $url) {
        $response = reading_curl_fetch_complete($url);
        if (!$response['ok']) { $failures[] = $response['error']; continue; }
        if (stripos($response['type'], 'text/html') !== false || preg_match('/^\s*(?:<!doctype html|<html\b)/i', $response['body'])) {
            $failures[] = 'Réponse HTML au lieu du texte.';
            continue;
        }
        try { $text = gutenberg_text_to_utf8($response['body'], $response['type']); }
        catch (RuntimeException $exception) { $failures[] = $exception->getMessage(); continue; }
        $text = clean_gutenberg_text($text, 'text/plain; charset=utf-8');
        if ($text === '') { $failures[] = 'Texte vide.'; continue; }
        $source = $index === 0 || $index === 2 ? 'Miroir Project Gutenberg (PGLAF)' : 'Project Gutenberg';
        return reading_cache_text($gutenbergId, $text, $url, $source);
    }
    if ($title !== '') {
        $wiki = reading_wikisource_text($gutenbergId, $title, $author, $language);
        if ($wiki) return $wiki;
        $archive = reading_archive_text($gutenbergId, $title, $author);
        if ($archive) return $archive;
    }
    error_log('Téléchargement multi-source impossible pour Gutenberg ' . $gutenbergId . ': ' . implode(' | ', $failures));
    throw new RuntimeException('Aucune source de lecture ne répond actuellement.');
}
