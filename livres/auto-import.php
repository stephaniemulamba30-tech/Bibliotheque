<?php // livres/auto-import.php
require_once dirname(__DIR__).'/includes/functions.php';
require_once __DIR__.'/classiques.php';
header('Content-Type: application/json; charset=utf-8');

function auto_import_reply(int $status,array $payload): void {
    http_response_code($status);
    echo json_encode($payload,JSON_INVALID_UTF8_SUBSTITUTE);
}
if($_SERVER['REQUEST_METHOD']!=='POST'){
    header('Allow: POST');auto_import_reply(405,['ok'=>false,'message'=>'Méthode non autorisée.']);exit;
}
$csrf=$_POST['csrf']??'';
if(!is_string($csrf)||!hash_equals(csrf_token(),$csrf)){
    auto_import_reply(419,['ok'=>false,'message'=>'Jeton de sécurité invalide. Rechargez la page.']);exit;
}
$userId=current_user_id();$userCheck=$pdo->prepare('SELECT id,role FROM utilisateurs WHERE id=?');$userCheck->execute([$userId]);$actor=$userCheck->fetch();
if(!$actor){auto_import_reply(401,['ok'=>false,'message'=>'Connectez-vous pour charger le catalogue libre.']);exit;}
$classicIds=array_map(static fn(array $book): int=>(int)$book['gutenberg_id'],classiques_catalogue());
$idPlaceholders=implode(',',array_fill(0,count($classicIds),'?'));

$lockHeld=false;$status=200;$payload=['ok'=>false,'message'=>'Import non démarré.'];
try{
    $lockHeld=(int)$pdo->query("SELECT GET_LOCK('bibliotheque_gutendex_auto_import',0)")->fetchColumn()===1;
    if(!$lockHeld){$countQuery=$pdo->prepare("SELECT COUNT(*) FROM livres WHERE source='gutenberg' AND gutenberg_id IN ($idPlaceholders)");$countQuery->execute($classicIds);$payload=['ok'=>true,'busy'=>true,'total'=>(int)$countQuery->fetchColumn()];}
    else{
        $countQuery=$pdo->prepare("SELECT COUNT(*) FROM livres WHERE source='gutenberg' AND gutenberg_id IN ($idPlaceholders)");
        $countQuery->execute($classicIds);$count=(int)$countQuery->fetchColumn();
        if($count>=count($classicIds))$payload=['ok'=>true,'done'=>true,'total'=>$count,'added'=>0,'updated'=>0,'ignored'=>0,'next_page'=>null];
        else{
            if($actor['role']==='admin')$owner=(int)$pdo->query("SELECT id FROM utilisateurs WHERE role='bibliothecaire' ORDER BY id LIMIT 1")->fetchColumn();
            else $owner=(int)$actor['id'];
            if($owner<1)throw new RuntimeException('Créez un compte avant de lancer l’import automatique.');
            $result=importer_classiques($pdo,$owner);
            $countQuery->execute($classicIds);$count=(int)$countQuery->fetchColumn();
            $payload=['ok'=>true,'done'=>$count>=count($classicIds),'total'=>$count,'added'=>$result['added'],'updated'=>$result['updated'],'ignored'=>0,'next_page'=>null];
        }
    }
}catch(PDOException $exception){
    error_log($exception->__toString());$status=500;$payload=['ok'=>false,'message'=>'Erreur de base de données pendant le chargement du catalogue.'];
}catch(RuntimeException $exception){
    $status=503;$payload=['ok'=>false,'message'=>$exception->getMessage()];
}finally{
    if($lockHeld)$pdo->query("SELECT RELEASE_LOCK('bibliotheque_gutendex_auto_import')");
}
auto_import_reply($status,$payload);
