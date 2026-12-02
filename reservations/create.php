<?php // reservations/create.php
require_once dirname(__DIR__).'/includes/functions.php';require_auth();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Méthode non autorisée.');}
verify_csrf();$bookId=(int)($_POST['livre_id']??0);$readerId=(int)($_POST['lecteur_id']??0);[$scope,$params]=book_scope('l');
try{
 $pdo->beginTransaction();$book=$pdo->prepare("SELECT l.exemplaires,l.user_id,l.source FROM livres l WHERE l.id=? $scope FOR UPDATE");$book->execute(array_merge([$bookId],$params));$book=$book->fetch();
 if(!$book)throw new RuntimeException('Livre introuvable ou accès refusé.');
 $readerSql='SELECT r.id FROM lecteurs r WHERE r.id=? AND r.actif=1';$readerParams=[$readerId];
 if($book['source']==='gutenberg'){if(!is_admin()){$readerSql.=' AND r.user_id=?';$readerParams[]=current_user_id();}}
 else{$readerSql.=' AND r.user_id=?';$readerParams[]=(int)$book['user_id'];}
 $reader=$pdo->prepare($readerSql);$reader->execute($readerParams);
 if(!$reader->fetchColumn())throw new RuntimeException('Lecteur introuvable ou accès refusé.');
 $duplicate=$pdo->prepare("SELECT id FROM reservations WHERE livre_id=? AND lecteur_id=? AND statut='en_attente' LIMIT 1");$duplicate->execute([$bookId,$readerId]);
 if($duplicate->fetchColumn())throw new RuntimeException('Ce lecteur est déjà dans la file d’attente.');
 $insert=$pdo->prepare("INSERT INTO reservations (livre_id,lecteur_id,cree_par,statut) VALUES (?,?,?,'en_attente')");$insert->execute([$bookId,$readerId,current_user_id()]);
 $pdo->commit();flash('Réservation ajoutée à la file d’attente.');go('/livres/show.php?id='.$bookId);
}catch(RuntimeException $exception){if($pdo->inTransaction())$pdo->rollBack();flash($exception->getMessage(),'warning');go('/livres/show.php?id='.$bookId);}
catch(PDOException $exception){if($pdo->inTransaction())$pdo->rollBack();http_response_code(500);exit('Création de la réservation impossible.');}
