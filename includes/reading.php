<?php // includes/reading.php
function reading_remote(string $url, int $maxBytes = 2097152, int $timeout = 3): string {
    $parts = parse_url($url);
    if (!is_array($parts)) throw new RuntimeException('Adresse de lecture invalide.');
    $host = strtolower((string)($parts['host'] ?? ''));
    $trustedHost = in_array($host, ['gutendex.com','www.googleapis.com','gutenberg.org','www.gutenberg.org'], true) || str_ends_with($host, '.gutenberg.org');
    if (($parts['scheme'] ?? '') !== 'https' || !$trustedHost || isset($parts['user']) || isset($parts['pass']) || (isset($parts['port']) && $parts['port'] !== 443) || !filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        throw new RuntimeException('Les sources de lecture en ligne sont indisponibles.');
    }
    $context = stream_context_create(['http'=>['timeout'=>min(3,$timeout),'ignore_errors'=>true,'header'=>"User-Agent: BibliothequePHP/1.0\r\n"]]);
    $body = @file_get_contents($url, false, $context, 0, $maxBytes + 1);
    if ($body === false) throw new RuntimeException('Connexion Internet ou source de lecture indisponible.');
    $status = 0;
    foreach ($http_response_header ?? [] as $header) if (preg_match('~^HTTP/\S+\s+(\d{3})~',$header,$match)) $status=(int)$match[1];
    if ($status && ($status < 200 || $status >= 300)) throw new RuntimeException('La source de lecture a répondu avec une erreur.');
    if (strlen($body) > $maxBytes) throw new RuntimeException('Le document distant dépasse la taille autorisée.');
    return $body;
}
function trusted_gutenberg_resource_url(?string $url): ?string {
    if (!$url || !filter_var($url,FILTER_VALIDATE_URL)) return null;
    $parts=parse_url($url);if(!is_array($parts))return null;$host=strtolower((string)($parts['host']??''));
    $trusted=$host==='gutenberg.org'||$host==='www.gutenberg.org'||str_ends_with($host,'.gutenberg.org');
    return ($trusted&&($parts['scheme']??'')==='https'&&!isset($parts['user'])&&!isset($parts['pass'])&&(!isset($parts['port'])||$parts['port']===443))?$url:null;
}
function gutenberg_text_source(string $title, string $author): ?array {
    $url = 'https://gutendex.com/books/?search=' . urlencode(trim($title . ' ' . $author));
    try { $data = json_decode(reading_remote($url), true, 512, JSON_THROW_ON_ERROR); }
    catch (JsonException $exception) { throw new RuntimeException('La recherche Project Gutenberg a renvoyé une réponse invalide.'); }
    if (!is_array($data) || !is_array($data['results'] ?? null)) throw new RuntimeException('La recherche Project Gutenberg est indisponible.');
    foreach ($data['results'] as $book) {
        if (!is_array($book) || ($book['copyright'] ?? null) !== false || !is_array($book['formats'] ?? null)) continue;
        $id = filter_var($book['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) continue;
        foreach (['text/plain; charset=utf-8','text/html'] as $format) {
            $candidate = $book['formats'][$format] ?? '';
            if (is_string($candidate) && trusted_gutenberg_resource_url($candidate)) return ['gutenberg_id'=>(int)$id,'url'=>$candidate,'format'=>$format];
        }
    }
    return null;
}
function google_books_preview(string $isbn): bool {
    $isbn = normalize_isbn($isbn);
    if ($isbn === '') return false;
    $url = 'https://www.googleapis.com/books/v1/volumes?q=isbn:' . rawurlencode($isbn);
    try { $data = json_decode(reading_remote($url), true, 512, JSON_THROW_ON_ERROR); }
    catch (JsonException $exception) { throw new RuntimeException('Google Books a renvoyé une réponse invalide.'); }
    if (!is_array($data)) throw new RuntimeException('L’aperçu Google Books est indisponible.');
    if (!is_array($data['items'] ?? [])) return false;
    foreach ($data['items'] ?? [] as $item) {
        if (!is_array($item)) continue;
        if (!is_array($item['accessInfo'] ?? null)) continue;
        $viewability = $item['accessInfo']['viewability'] ?? '';
        if (in_array($viewability, ['PARTIAL','ALL_PAGES'], true)) return true;
    }
    return false;
}
function readable_pdf_path(?string $relativePath): ?string {
    if (!$relativePath || !preg_match('~^uploads/pdf/[a-f0-9]{32}\.pdf$~', $relativePath)) return null;
    $directory = realpath(APP_ROOT . '/uploads/pdf');$path = realpath(APP_ROOT . '/' . $relativePath);
    return $directory && $path && str_starts_with($path, $directory . DIRECTORY_SEPARATOR) && is_file($path) && is_readable($path) ? $path : null;
}
function resolve_reading_source(array $book, array $skip = []): array {
    $skip = array_values(array_intersect($skip, ['gutenberg','google']));
    $key = hash('sha256', implode("\0", ['gutenberg-id-curl-v1',(string)$book['id'],(string)$book['titre'],(string)$book['auteur'],(string)$book['isbn'],(string)$book['fichier_pdf'],(string)$book['lien_lecture'],(string)($book['gutenberg_id']??''),(string)($book['source']??''),implode(',',$skip)]));
    $cached = $_SESSION['reading_source_cache'] ?? null;
    if (is_array($cached) && ($cached['key'] ?? '') === $key && (int)($cached['expires'] ?? 0) > time() && is_array($cached['result'] ?? null)) return $cached['result'];
    $source = null;$offline = false;
    if (!in_array('gutenberg',$skip,true)) {
        $catalogueId = filter_var($book['gutenberg_id'] ?? null, FILTER_VALIDATE_INT);
        if (($book['source'] ?? '') === 'gutenberg' && $catalogueId !== false && $catalogueId > 0) {
            $source = ['type'=>'gutenberg','gutenberg_id'=>(int)$catalogueId,'url'=>gutenberg_text_urls((int)$catalogueId)[0]];
        } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
            try {
                $match = gutenberg_text_source((string)$book['titre'],(string)$book['auteur']);
                if ($match) $source = ['type'=>'gutenberg'] + $match;
            } catch (RuntimeException $exception) { $offline = true; }
        } else $offline = true;
    }
    if (!$source && filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN) && !in_array('google',$skip,true) && normalize_isbn((string)$book['isbn']) !== '') {
        try { if(google_books_preview((string)$book['isbn']))$source=['type'=>'google','isbn'=>normalize_isbn((string)$book['isbn'])]; }
        catch (RuntimeException $exception) { $offline = true; }
    }
    if (!$source && ($path=readable_pdf_path($book['fichier_pdf']??null))) $source=['type'=>'pdf','path'=>$path];
    $result=['source'=>$source,'offline'=>$offline];
    $_SESSION['reading_source_cache']=['key'=>$key,'expires'=>time()+($source&&!$offline?300:30),'result'=>$result];
    return $result;
}
function clean_gutenberg_text(string $text, string $format): string {
    if ($format === 'text/html') {
        $text=preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is','',$text)??$text;
        $text=preg_replace('~<br\s*/?>|</(?:p|div|h[1-6]|li|tr)>~i',"\n",$text)??$text;
        $text=html_entity_decode(strip_tags($text),ENT_QUOTES|ENT_HTML5,'UTF-8');
    }
    $text=preg_replace('/^\xEF\xBB\xBF/','',$text)??$text;
    $text=preg_replace('/\A.*?\*\*\*\s*START OF\b.*?\*\*\*/is','',$text,1)??$text;
    $text=preg_replace('/\*\*\*\s*END OF\b.*?\*\*\*.*\z/is','',$text,1)??$text;
    if(preg_match('//u',$text)!==1){if(function_exists('mb_convert_encoding'))$text=mb_convert_encoding($text,'UTF-8','UTF-8');elseif(function_exists('iconv')){$converted=@iconv('UTF-8','UTF-8//IGNORE',$text);if($converted!==false)$text=$converted;}}
    return trim(str_replace("\r",'',$text));
}
require_once __DIR__.'/gutenberg.php';
function reading_length(string $text): int {
    if (function_exists('mb_strlen')) return mb_strlen($text, 'UTF-8');
    if (function_exists('iconv_strlen')) return (int)iconv_strlen($text, 'UTF-8');
    $count = preg_match_all('/./us', $text, $matches);
    return $count === false ? strlen($text) : $count;
}
function reading_slice(string $text, int $offset, int $length): string {
    if (function_exists('mb_substr')) return mb_substr($text, $offset, $length, 'UTF-8');
    if (function_exists('iconv_substr')) return (string)iconv_substr($text, $offset, $length, 'UTF-8');
    $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    return $characters === false ? substr($text, $offset, $length) : implode('', array_slice($characters, $offset, $length));
}
