<?php // includes/catalogue.php
function gutendex_page_data(int $page): array {
    $url='https://gutendex.com/books/?languages=fr,en&sort=popular&page='.$page;
    $body=false;
    if(filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN)){
        $context=stream_context_create(['http'=>['timeout'=>3,'ignore_errors'=>true,'header'=>"User-Agent: BibliothequePHP/1.0\r\n"]]);
        $body=@file_get_contents($url,false,$context,0,4*1024*1024+1);
        $status=0;
        foreach($http_response_header??[] as $header)if(preg_match('~^HTTP/\S+\s+(\d{3})~',$header,$match))$status=(int)$match[1];
        if($status>=400)$body=false;
        if(is_string($body)&&strlen($body)>4*1024*1024)throw new RuntimeException('Réponse Gutendex trop volumineuse.');
    }
    if($body===false&&function_exists('curl_init'))$body=remote_get($url,4*1024*1024,3);
    if(!is_string($body))throw new RuntimeException('Gutendex est indisponible. Vérifiez la connexion HTTPS de PHP.');
    try{$data=json_decode($body,true,512,JSON_THROW_ON_ERROR);}
    catch(JsonException $exception){throw new RuntimeException('Gutendex a renvoyé une réponse invalide.');}
    if(!is_array($data)||!is_array($data['results']??null))throw new RuntimeException('Réponse Gutendex indisponible.');
    return $data;
}
function import_gutenberg_catalogue_page(PDO $pdo,int $owner,string $language,string $category,int $page,float $deadline=0,int $maxTotal=0): array {
    if(!in_array($language,['fr','en','tous'],true))$language='tous';
    $data=gutendex_page_data($page);$added=0;$ignored=0;
    $exists=$pdo->prepare('SELECT id FROM livres WHERE gutenberg_id=? LIMIT 1');
    $insert=$pdo->prepare("INSERT INTO livres (user_id,titre,auteur,annee_naissance_auteur,isbn,categorie,annee,exemplaires,couverture,couverture_url,gutenberg_id,source,langue,texte_url) VALUES (?,?,?, ?,NULL,?,NULL,1,NULL,?,?,'gutenberg',?,?)");
    $total=$maxTotal>0?$pdo->query("SELECT COUNT(*) FROM livres WHERE source='gutenberg'"):null;
    $partial=false;
    foreach($data['results'] as $item){
        if($deadline>0&&microtime(true)>=$deadline-3){$partial=true;break;}
        if($total){$total->execute();if((int)$total->fetchColumn()>=$maxTotal){$partial=true;break;}}
        if(!is_array($item)||($item['copyright']??null)!==false){$ignored++;continue;}
        $id=filter_var($item['id']??null,FILTER_VALIDATE_INT);
        if($id===false||$id<1)continue;
        $exists->execute([$id]);if($exists->fetchColumn()){$ignored++;continue;}
        $langs=is_array($item['languages']??null)?$item['languages']:[];
        if($language!=='tous'&&!in_array($language,$langs,true))continue;
        $subjects=is_array($item['subjects']??null)?$item['subjects']:[];
        $rawCategory=is_string($subjects[0]??null)?trim($subjects[0]):'Domaine public';
        if($category!==''&&(function_exists('mb_stripos')?mb_stripos($rawCategory,$category,0,'UTF-8'):stripos($rawCategory,$category))===false)continue;
        $formats=is_array($item['formats']??null)?$item['formats']:[];
        $plain=$formats['text/plain; charset=utf-8']??null;$html=$formats['text/html']??null;
        $textUrl=trusted_gutenberg_resource_url(is_string($plain)&&trim($plain)!==''?$plain:null);
        if(!$textUrl)$textUrl=trusted_gutenberg_resource_url(is_string($html)?$html:null);
        if($textUrl&&strlen($textUrl)>255)$textUrl=null;
        $coverUrl=trusted_gutenberg_resource_url(is_string($formats['image/jpeg']??null)?$formats['image/jpeg']:null);
        if($coverUrl&&strlen($coverUrl)>500)$coverUrl=null;
        $title=is_string($item['title']??null)?trim($item['title']):'';$title=$title?:'Livre Project Gutenberg '.$id;
        $authors=is_array($item['authors']??null)?$item['authors']:[];$authorData=is_array($authors[0]??null)?$authors[0]:[];
        $author=is_string($authorData['name']??null)?trim($authorData['name']):'';$author=$author?:'Auteur inconnu';
        $title=text_truncate($title,200);$author=text_truncate($author,160);$storedCategory=text_truncate($rawCategory?:'Domaine public',100);
        $birth=filter_var($authorData['birth_year']??null,FILTER_VALIDATE_INT);if($birth===false||$birth< -32768||$birth>32767)$birth=null;
        $bookLanguage=null;foreach($langs as $code)if(is_string($code)&&in_array($code,['fr','en'],true)){$bookLanguage=$code;break;}
        try{$pdo->beginTransaction();ensure_category($pdo,$storedCategory);$insert->execute([$owner,$title,$author,$birth,$storedCategory,$coverUrl,$id,$bookLanguage,$textUrl]);$pdo->commit();$added++;}
        catch(PDOException $exception){if($pdo->inTransaction())$pdo->rollBack();if($exception->getCode()==='23000'){$ignored++;continue;}throw $exception;}
    }
    return ['added'=>$added,'ignored'=>$ignored,'next_page'=>$partial?$page:(empty($data['next'])?null:$page+1),'partial'=>$partial,'total'=>(int)($data['count']??0)];
}
