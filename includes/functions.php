<?php // includes/functions.php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/db.php';
function upload_image(string $field, string $folder): ?string {
    if (empty($_FILES[$field]['name'])) return null;
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Fichier invalide ou supérieur à 2 Mo.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($types[$mime])) throw new RuntimeException('Seules les images JPG et PNG sont acceptées.');
    $image = @getimagesize($file['tmp_name']);
    if ($image === false || ($mime === 'image/jpeg' && $image[2] !== IMAGETYPE_JPEG) || ($mime === 'image/png' && $image[2] !== IMAGETYPE_PNG)) {
        throw new RuntimeException('Le fichier image est invalide.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    $directory = APP_ROOT . '/uploads/' . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) throw new RuntimeException('Création du dossier d’images impossible.');
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) throw new RuntimeException('Enregistrement de l’image impossible.');
    return 'uploads/' . $folder . '/' . $name;
}
function upload_pdf(string $field): ?string {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 20 * 1024 * 1024) throw new RuntimeException('Le PDF est invalide ou dépasse 20 Mo.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $signature = @file_get_contents($file['tmp_name'], false, null, 0, 5);
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf' || $mime !== 'application/pdf' || $signature !== '%PDF-') {
        throw new RuntimeException('Seuls les fichiers PDF valides sont acceptés.');
    }
    $directory = APP_ROOT . '/uploads/pdf';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) throw new RuntimeException('Création du dossier PDF impossible.');
    $name = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) throw new RuntimeException('Enregistrement du PDF impossible.');
    return 'uploads/pdf/' . $name;
}
function delete_pdf(?string $path): void {
    if ($path && preg_match('~^uploads/pdf/[a-f0-9]{32}\.pdf$~', $path)) @unlink(APP_ROOT . '/' . $path);
}
function delete_image(?string $path): void {
    if ($path && str_starts_with($path, 'uploads/') && is_file(APP_ROOT . '/' . $path)) unlink(APP_ROOT . '/' . $path);
}
function remote_get(string $url, int $maxBytes = 5242880, int $timeout = 3): string {
    if (!function_exists('curl_init')) throw new RuntimeException('cURL est désactivé dans PHP. Activez l’extension curl dans XAMPP.');
    $curl = curl_init($url);
    $body = '';$tooLarge = false;
    curl_setopt_array($curl, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => min(3,$timeout), CURLOPT_TIMEOUT => min(3,$timeout),
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_MAXREDIRS => 3,
        CURLOPT_USERAGENT => 'BibliothequePHP/1.0 (Open Library and Gutendex metadata)',
        CURLOPT_WRITEFUNCTION => function($handle, string $chunk) use (&$body, &$tooLarge, $maxBytes): int {
            if (strlen($body) + strlen($chunk) > $maxBytes) {$tooLarge=true;return 0;}
            $body .= $chunk;return strlen($chunk);
        },
    ]);
    $result = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if ($tooLarge) throw new RuntimeException('La réponse distante dépasse la taille maximale autorisée.');
    if ($result === false || $status < 200 || $status >= 300) {
        throw new RuntimeException($error ? 'Internet ou service de livres indisponible.' : 'La source de livres a répondu avec une erreur.');
    }
    return $body;
}
function remote_json(string $url): array {
    try { $data = json_decode(remote_get($url), true, 512, JSON_THROW_ON_ERROR); }
    catch (JsonException $exception) { throw new RuntimeException('La source de livres a renvoyé une réponse invalide.'); }
    if (!is_array($data)) throw new RuntimeException('La source de livres a renvoyé une réponse invalide.');
    return $data;
}
function normalize_isbn(string $isbn): string {
    $isbn = strtoupper(preg_replace('/[\s-]/','',$isbn));
    return preg_match('/^(?:[0-9]{13}|[0-9]{9}[0-9X])$/',$isbn) ? $isbn : '';
}
function download_openlibrary_cover(int $coverId): string {
    if ($coverId < 1) throw new RuntimeException('Identifiant de couverture invalide.');
    $url = 'https://covers.openlibrary.org/b/id/' . $coverId . '-M.jpg';
    $context = stream_context_create(['http'=>['timeout'=>3,'ignore_errors'=>true]]);
    $image = @file_get_contents($url, false, $context);
    if ($image === false) throw new RuntimeException('Téléchargement de la couverture indisponible.');
    if (strlen($image) > 2 * 1024 * 1024) throw new RuntimeException('La couverture dépasse 2 Mo.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($image);
    $types = ['image/jpeg'=>'jpg','image/png'=>'png'];
    $dimensions = @getimagesizefromstring($image);
    if (!isset($types[$mime]) || $dimensions === false || $dimensions[0] < 2 || $dimensions[1] < 2) {
        throw new RuntimeException('La couverture reçue n’est pas une image JPG ou PNG valide.');
    }
    $directory = APP_ROOT . '/uploads/livres';
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('Création du dossier de couvertures impossible.');
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (@file_put_contents($directory . '/' . $name, $image, LOCK_EX) === false) throw new RuntimeException('Enregistrement de la couverture impossible.');
    return 'uploads/livres/' . $name;
}
function ensure_category(PDO $pdo, string $name): void {
    $name = trim($name);
    if ($name === '') $name = 'Autres';
    if ((function_exists('mb_strlen') ? mb_strlen($name,'UTF-8') : strlen($name)) > 100) throw new RuntimeException('Le nom de catégorie est trop long.');
    $insert = $pdo->prepare('INSERT IGNORE INTO categories (nom) VALUES (?)');
    $insert->execute([$name]);
}
function text_length(string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value,'UTF-8') : strlen($value);
}
function text_truncate(string $value, int $limit): string {
    if (function_exists('mb_substr')) return mb_substr($value,0,$limit,'UTF-8');
    $value = substr($value,0,$limit);
    while ($value !== '' && preg_match('//u',$value) !== 1) $value = substr($value,0,-1);
    return $value;
}
function csv_cell($value): string {
    $value = (string)($value ?? '');
    return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'" . $value : $value;
}
function book_scope(string $alias = 'l'): array {
    return is_admin() ? ['', []] : [" AND ({$alias}.user_id = ? OR {$alias}.source = 'gutenberg')", [current_user_id()]];
}
function category_color_index(string $name): int {
    $name=function_exists('mb_strtolower')?mb_strtolower(trim($name),'UTF-8'):strtolower(trim($name));
    return hexdec(substr(hash('sha256',$name),0,8))%6;
}
function category_badge_markup(string $name): string {
    $index=category_color_index($name);
    return '<span class="badge category-badge category-badge--'.$index.'"><span class="category-badge-dot" aria-hidden="true"></span>'.e($name).'</span>';
}
function book_cover_markup(array $book, string $sizeClass, string $alt = ''): string {
    $title=(string)($book['titre']??'');$initial=trim($title);
    $initial=$initial===''?'?':(function_exists('mb_substr')?mb_substr($initial,0,1,'UTF-8'):substr($initial,0,1));
    if(function_exists('mb_strtoupper'))$initial=mb_strtoupper($initial,'UTF-8');else $initial=strtoupper($initial);
    $coverUrl='';$remote=$book['couverture_url']??null;
    if(is_string($remote)&&filter_var($remote,FILTER_VALIDATE_URL)&&strlen($remote)<=500){
        $parts=parse_url($remote);
        if(is_array($parts)){
            $host=strtolower((string)($parts['host']??''));
            if(($parts['scheme']??'')==='https'&&($host==='gutenberg.org'||$host==='www.gutenberg.org'||str_ends_with($host,'.gutenberg.org'))&&!isset($parts['user'])&&!isset($parts['pass'])&&(!isset($parts['port'])||$parts['port']===443))$coverUrl=$remote;
        }
    }
    if($coverUrl===''&&is_string($book['couverture']??null)&&preg_match('~^uploads/(?!.*\.\.)[a-zA-Z0-9._/-]+\.(?:jpg|jpeg|png|webp)$~i',$book['couverture']))$coverUrl=BASE_URL.'/'.$book['couverture'];
    $label=$alt!==''?$alt:'Couverture de '.$title;
    $cssCover=$coverUrl===''&&($book['cover_source']??'')==='css';
    $coverClass=$cssCover?' book-cover-css book-cover-css--'.category_color_index($title):'';
    $html='<span class="book-cover '.e($sizeClass).$coverClass.'" role="img" aria-label="'.e($label).'"'.(isset($book['id'])?' data-book-id="'.(int)$book['id'].'"':'').'><span class="book-cover-initial" aria-hidden="true">'.e($initial).'</span>';
    if($cssCover&&in_array($sizeClass,['book-card-cover','detail-cover'],true))$html.='<span class="book-cover-css-copy"><strong>'.e($title).'</strong><small>'.e((string)($book['auteur']??'')).'</small></span>';
    if($coverUrl!=='')$html.='<img src="'.e($coverUrl).'" alt="'.e($label).'" loading="lazy" onerror="this.hidden=true">';
    return $html.'</span>';
}
function reader_scope(string $alias = 'r'): array {
    return is_admin() ? ['', []] : [" AND {$alias}.user_id = ?", [current_user_id()]];
}
function refresh_overdue(PDO $pdo): void {
    $scope = is_admin() ? '' : " AND (l.user_id = " . current_user_id() . " OR l.source='gutenberg')";
    $stmt = $pdo->prepare("UPDATE emprunts e JOIN livres l ON l.id=e.livre_id SET e.statut='en_retard' WHERE e.statut='en_cours' AND e.date_retour_prevue<CURRENT_DATE $scope");
    $stmt->execute();
}
function refresh_fines(PDO $pdo): void {
    $scope = is_admin() ? '' : " AND (l.user_id = " . current_user_id() . " OR l.source='gutenberg')";
    $update = $pdo->prepare("UPDATE amendes a JOIN emprunts e ON e.id=a.emprunt_id JOIN livres l ON l.id=e.livre_id SET a.jours_retard=DATEDIFF(CURRENT_DATE,e.date_retour_prevue),a.montant=DATEDIFF(CURRENT_DATE,e.date_retour_prevue)*0.50 WHERE a.statut='non_payee' AND e.statut IN ('en_cours','en_retard') AND e.date_retour_prevue<CURRENT_DATE $scope");
    $update->execute();
    $insert = $pdo->prepare("INSERT IGNORE INTO amendes (emprunt_id,jours_retard,montant,statut) SELECT e.id,DATEDIFF(CURRENT_DATE,e.date_retour_prevue),DATEDIFF(CURRENT_DATE,e.date_retour_prevue)*0.50,'non_payee' FROM emprunts e JOIN livres l ON l.id=e.livre_id LEFT JOIN amendes a ON a.emprunt_id=e.id WHERE a.id IS NULL AND e.statut IN ('en_cours','en_retard') AND e.date_retour_prevue<CURRENT_DATE $scope");
    $insert->execute();
}
