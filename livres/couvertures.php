<?php
require_once dirname(__DIR__).'/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

function cover_reply(int $status,array $payload): void {
    http_response_code($status);
    echo json_encode($payload,JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_UNICODE);
}
function cover_remote_get(string $url,int $maxBytes): string {
    if(!function_exists('curl_init'))throw new RuntimeException('cURL est indisponible.');
    $body='';$tooLarge=false;$curl=curl_init($url);
    curl_setopt_array($curl,[
        CURLOPT_RETURNTRANSFER=>false,
        CURLOPT_FOLLOWLOCATION=>true,
        CURLOPT_MAXREDIRS=>5,
        CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_TIMEOUT=>5,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS,
        CURLOPT_USERAGENT=>'Mozilla/5.0',
        CURLOPT_WRITEFUNCTION=>function($handle,string $chunk)use(&$body,&$tooLarge,$maxBytes):int{
            if(strlen($body)+strlen($chunk)>$maxBytes){$tooLarge=true;return 0;}
            $body.=$chunk;return strlen($chunk);
        },
    ]);
    $result=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);$error=curl_error($curl);curl_close($curl);
    if($tooLarge)throw new RuntimeException('Réponse distante trop volumineuse.');
    if($result===false||$status<200||$status>=300)throw new RuntimeException($error?:'La source a répondu avec une erreur.');
    return $body;
}
function cover_remote_json(string $url): array {
    try{$data=json_decode(cover_remote_get($url,1024*1024),true,512,JSON_THROW_ON_ERROR);}
    catch(JsonException $exception){throw new RuntimeException('Réponse distante invalide.');}
    if(!is_array($data))throw new RuntimeException('Réponse distante invalide.');
    return $data;
}
function cover_image_url_allowed(string $url): bool {
    $parts=parse_url($url);
    if(!is_array($parts)||($parts['scheme']??'')!=='https'||isset($parts['user'])||isset($parts['pass'])||(isset($parts['port'])&&$parts['port']!==443))return false;
    $host=strtolower((string)($parts['host']??''));
    return $host==='covers.openlibrary.org'||$host==='books.google.com'||$host==='gutenberg.org'||$host==='www.gutenberg.org'||$host==='upload.wikimedia.org'||str_ends_with($host,'.googleusercontent.com');
}
function cover_save_remote_image(string $url): string {
    if(!cover_image_url_allowed($url))throw new RuntimeException('Adresse de couverture non autorisée.');
    $image=cover_remote_get($url,3*1024*1024);
    $dimensions=@getimagesizefromstring($image);$mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($image);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if($dimensions===false||$dimensions[0]<=150||$dimensions[1]<1||!isset($extensions[$mime]))throw new RuntimeException('Image invalide ou trop petite.');
    $directory=APP_ROOT.'/uploads/livres';
    if(!is_dir($directory)&&!mkdir($directory,0755,true)&&!is_dir($directory))throw new RuntimeException('Création du dossier de couvertures impossible.');
    $filename=bin2hex(random_bytes(16)).'.'.$extensions[$mime];
    if(file_put_contents($directory.'/'.$filename,$image,LOCK_EX)===false)throw new RuntimeException('Enregistrement de la couverture impossible.');
    return 'uploads/livres/'.$filename;
}
function cover_try_image(string $url): ?string {
    try{return cover_save_remote_image($url);}catch(RuntimeException $exception){return null;}
}
function cover_image_link(string $path): string {
    return BASE_URL.'/'.ltrim($path,'/');
}

if($_SERVER['REQUEST_METHOD']!=='POST'){
    header('Allow: POST');cover_reply(405,['ok'=>false,'error'=>'Méthode non autorisée.']);exit;
}
$csrf=$_POST['csrf']??'';
if(!is_string($csrf)||!hash_equals(csrf_token(),$csrf)){
    cover_reply(403,['ok'=>false,'error'=>'Jeton de sécurité invalide.']);exit;
}
try{
    $userQuery=$pdo->prepare('SELECT id,nom,email,role,photo FROM utilisateurs WHERE id=?');
    $userQuery->execute([current_user_id()]);$authenticatedUser=$userQuery->fetch();
}catch(PDOException $exception){
    error_log($exception->__toString());cover_reply(500,['ok'=>false,'error'=>'Vérification de la session impossible.']);exit;
}
if(!$authenticatedUser){unset($_SESSION['user']);cover_reply(401,['ok'=>false,'error'=>'Authentification requise.']);exit;}
$_SESSION['user']=$authenticatedUser;
$bookId=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
if($bookId===false||$bookId<1){cover_reply(400,['ok'=>false,'error'=>'Identifiant de livre invalide.']);exit;}
try{
    [$scope,$params]=book_scope('l');
    $query=$pdo->prepare("SELECT l.id,l.titre,l.auteur,l.categorie,l.couverture,l.couverture_url,l.cover_source,l.gutenberg_id FROM livres l WHERE l.id=? $scope");
    $query->execute(array_merge([(int)$bookId],$params));$book=$query->fetch();
}catch(PDOException $exception){
    error_log($exception->__toString());cover_reply(500,['ok'=>false,'error'=>'Lecture du livre impossible.']);exit;
}
if(!$book){cover_reply(404,['ok'=>false,'error'=>'Livre introuvable ou accès refusé.']);exit;}
if(!empty($book['couverture'])||!empty($book['couverture_url'])){
    cover_reply(200,['ok'=>true,'found'=>true,'skipped'=>true,'title'=>$book['titre'],'source'=>$book['cover_source']??null]);exit;
}

set_time_limit(90);
$savedPath=null;$source=null;
try{
    $openLibraryUrl='https://openlibrary.org/search.json?title='.rawurlencode((string)$book['titre']).'&author='.rawurlencode((string)$book['auteur']).'&limit=5&fields=cover_i,title';
    try{
        $result=cover_remote_json($openLibraryUrl);
        foreach(($result['docs']??[]) as $doc){
            $coverId=filter_var($doc['cover_i']??null,FILTER_VALIDATE_INT);
            if($coverId!==false&&$coverId>0){$savedPath=cover_try_image('https://covers.openlibrary.org/b/id/'.(int)$coverId.'-L.jpg');if($savedPath)$source='openlibrary';break;}
        }
    }catch(RuntimeException $exception){}

    if(!$savedPath){
        $term='intitle:'.(string)$book['titre'].' inauthor:'.(string)$book['auteur'];
        $googleUrl='https://www.googleapis.com/books/v1/volumes?q='.rawurlencode($term).'&maxResults=5';
        try{
            $result=cover_remote_json($googleUrl);
            foreach(($result['items']??[]) as $item){
                $thumbnail=$item['volumeInfo']['imageLinks']['thumbnail']??'';
                if(is_string($thumbnail)&&preg_match('~^http://books\.google\.com/~i',$thumbnail))$thumbnail='https://'.substr($thumbnail,7);
                $thumbnail=is_string($thumbnail)?str_replace('zoom=1','zoom=2',$thumbnail):'';
                if($thumbnail!==''&&cover_image_url_allowed($thumbnail)){
                    $savedPath=cover_try_image($thumbnail);
                    if($savedPath)$source='googlebooks';
                    break;
                }
            }
        }catch(RuntimeException $exception){}
    }

    if(!$savedPath){
        $search='couverture '.(string)$book['titre'];
        if((string)$book['auteur']!=='')$search.=' '.(string)$book['auteur'];
        $wikimediaUrl='https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrsearch='.rawurlencode($search).'&gsrnamespace=6&gsrlimit=5&prop=imageinfo&iiprop=url&iiurlwidth=500&format=json';
        try{
            $result=cover_remote_json($wikimediaUrl);
            foreach(($result['query']['pages']??[]) as $page){
                $imageUrl=$page['imageinfo'][0]['thumburl']??$page['imageinfo'][0]['url']??'';
                if(is_string($imageUrl)&&cover_image_url_allowed($imageUrl)){
                    $savedPath=cover_try_image($imageUrl);
                    if($savedPath)$source='wikimedia';
                    break;
                }
            }
        }catch(RuntimeException $exception){}
    }

    $gutenbergId=(int)($book['gutenberg_id']??0);
    if(!$savedPath&&$gutenbergId>0){
        $savedPath=cover_try_image('https://www.gutenberg.org/cache/epub/'.$gutenbergId.'/pg'.$gutenbergId.'.cover.medium.jpg');
        if($savedPath)$source='gutenberg';
    }
    if(!$savedPath){
        $updateFallback=$pdo->prepare("UPDATE livres SET cover_source='css' WHERE id=? AND (couverture IS NULL OR couverture='') AND (couverture_url IS NULL OR couverture_url='')");
        $updateFallback->execute([(int)$bookId]);
        cover_reply(200,['ok'=>true,'found'=>false,'fallback'=>true,'cover_source'=>'css','cover_index'=>category_color_index((string)$book['titre']),'title'=>$book['titre'],'author'=>$book['auteur']]);exit;
    }

    $update=$pdo->prepare("UPDATE livres SET couverture=?,cover_source=? WHERE id=? AND (couverture IS NULL OR couverture='') AND (couverture_url IS NULL OR couverture_url='')");
    $update->execute([$savedPath,$source,(int)$bookId]);
    if($update->rowCount()!==1){delete_image($savedPath);cover_reply(200,['ok'=>true,'found'=>true,'skipped'=>true,'title'=>$book['titre']]);exit;}
    cover_reply(200,['ok'=>true,'found'=>true,'source'=>$source,'title'=>$book['titre'],'cover_url'=>cover_image_link($savedPath)]);
}catch(RuntimeException $exception){
    if($savedPath)delete_image($savedPath);
    cover_reply(503,['ok'=>false,'error'=>$exception->getMessage(),'title'=>$book['titre']]);
}catch(PDOException $exception){
    if($savedPath)delete_image($savedPath);
    error_log($exception->__toString());
    cover_reply(500,['ok'=>false,'error'=>'Enregistrement de la couverture impossible.']);
}
