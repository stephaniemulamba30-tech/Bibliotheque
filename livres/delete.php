<?php // livres/delete.php
require_once dirname(__DIR__).'/includes/functions.php';
require_auth();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Méthode non autorisée.');}
verify_csrf();$id=(int)($_POST['id']??0);[$scope,$params]=book_scope();
$stmt=$pdo->prepare("SELECT l.couverture,l.fichier_pdf,l.source FROM livres l WHERE l.id=? $scope");$stmt->execute(array_merge([$id],$params));$book=$stmt->fetch();
if(!$book){http_response_code(404);exit('Livre introuvable ou accès refusé.');}
if(!is_admin()&&$book['source']==='gutenberg'){http_response_code(403);exit('Le catalogue libre est partagé en lecture seule.');}
$delete=$pdo->prepare('DELETE FROM livres WHERE id=?');$delete->execute([$id]);delete_image($book['couverture']);delete_pdf($book['fichier_pdf']);
flash('Le livre et ses emprunts ont été supprimés.');go('/livres/index.php');
