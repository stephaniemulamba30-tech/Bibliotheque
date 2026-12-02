<?php // emprunts/create.php
$pageTitle='Nouvel emprunt';
require_once dirname(__DIR__).'/includes/header.php';
[$scope,$params]=book_scope('l');
$books=$pdo->prepare("SELECT l.id,l.user_id,l.titre,l.exemplaires,(l.exemplaires-COUNT(e.id)) disponible FROM livres l LEFT JOIN emprunts e ON e.livre_id=l.id AND e.statut IN ('en_cours','en_retard') WHERE 1=1 $scope GROUP BY l.id ORDER BY l.titre");
$books->execute($params);$books=$books->fetchAll();
[$readerFilter,$readerParams]=reader_scope('r');$readerQuery=$pdo->prepare("SELECT r.id,r.nom,r.numero_carte FROM lecteurs r WHERE r.actif=1 $readerFilter ORDER BY r.nom");$readerQuery->execute($readerParams);$readers=$readerQuery->fetchAll();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$bookId=(int)($_POST['livre_id']??0);$readerId=(int)($_POST['lecteur_id']??0);$due=$_POST['date_retour_prevue']??'';
 $validDate=DateTime::createFromFormat('Y-m-d',$due);
 if(!$bookId||!$readerId||!$validDate||$validDate->format('Y-m-d')!==$due||$due<date('Y-m-d'))$error='Choisissez un livre, un lecteur et une date de retour valide.';
 else try{
  $pdo->beginTransaction();$lock=$pdo->prepare("SELECT l.exemplaires,l.user_id,l.source FROM livres l WHERE l.id=? $scope FOR UPDATE");$lock->execute(array_merge([$bookId],$params));$bookOwner=$lock->fetch();
  if(!$bookOwner)throw new RuntimeException('Livre introuvable ou accès refusé.');
  $readerSql='SELECT r.nom FROM lecteurs r WHERE r.id=? AND r.actif=1';$readerParams=[$readerId];
  if($bookOwner['source']==='gutenberg'){if(!is_admin()){$readerSql.=' AND r.user_id=?';$readerParams[]=current_user_id();}}
  else{$readerSql.=' AND r.user_id=?';$readerParams[]=(int)$bookOwner['user_id'];}
  $reader=$pdo->prepare($readerSql);$reader->execute($readerParams);$readerName=$reader->fetchColumn();
  if(!$readerName)throw new RuntimeException('Lecteur introuvable ou accès refusé.');
  $active=$pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE livre_id=? AND statut IN ('en_cours','en_retard')");$active->execute([$bookId]);
  if((int)$active->fetchColumn()>=(int)$bookOwner['exemplaires'])throw new RuntimeException('Aucun exemplaire disponible pour ce livre.');
  $next=$pdo->prepare("SELECT lecteur_id FROM reservations WHERE livre_id=? AND statut='en_attente' ORDER BY created_at,id LIMIT 1 FOR UPDATE");$next->execute([$bookId]);$nextReader=$next->fetchColumn();
  if($nextReader&&((int)$nextReader!==$readerId))throw new RuntimeException('Ce livre a une file d’attente : le premier lecteur doit être servi en priorité.');
  $insert=$pdo->prepare("INSERT INTO emprunts (livre_id,emprunteur,lecteur_id,date_emprunt,date_retour_prevue,statut) VALUES (?,?,?,CURRENT_DATE,?,'en_cours')");
  $insert->execute([$bookId,$readerName,$readerId,$due]);
  $serve=$pdo->prepare("UPDATE reservations SET statut='servie' WHERE livre_id=? AND lecteur_id=? AND statut='en_attente'");$serve->execute([$bookId,$readerId]);
  $pdo->commit();flash('L’emprunt a été enregistré.');go('/emprunts/index.php');
 }catch(RuntimeException $exception){if($pdo->inTransaction())$pdo->rollBack();$error=$exception->getMessage();}
 catch(PDOException $exception){if($pdo->inTransaction())$pdo->rollBack();$error='Enregistrement de l’emprunt impossible.';}
}
?>
<section class="form-card"><form method="post"><?= csrf_field() ?><div class="row g-3">
<div class="col-12"><label class="form-label">Livre</label><select class="form-select" name="livre_id" required><option value="">Choisir un livre disponible</option><?php foreach($books as $book): ?><option value="<?= (int)$book['id'] ?>" <?= (int)($_POST['livre_id']??0)===(int)$book['id']?'selected':'' ?> <?= (int)$book['disponible']<1?'disabled':'' ?>><?= e($book['titre']) ?> — <?= (int)$book['disponible'] ?> exemplaire(s) disponible(s)</option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label">Lecteur</label><select class="form-select" name="lecteur_id" required><option value="">Choisir un lecteur</option><?php foreach($readers as $reader): ?><option value="<?= (int)$reader['id'] ?>" <?= (int)($_POST['lecteur_id']??0)===(int)$reader['id']?'selected':'' ?>><?= e($reader['nom'].' · '.$reader['numero_carte']) ?></option><?php endforeach; ?></select><?php if(!$readers): ?><small class="text-danger">Ajoutez d’abord un lecteur.</small><?php endif; ?></div>
<div class="col-md-6"><label class="form-label">Date de retour prévue</label><input class="form-control" type="date" name="date_retour_prevue" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['date_retour_prevue']??'') ?>" required></div>
<div class="col-12"><?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><button class="btn btn-success" <?= !$readers?'disabled':'' ?>>Enregistrer l’emprunt</button> <a class="btn btn-light" href="<?= BASE_URL ?>/emprunts/index.php">Annuler</a></div>
</div></form></section><?php require dirname(__DIR__).'/includes/footer.php'; ?>
