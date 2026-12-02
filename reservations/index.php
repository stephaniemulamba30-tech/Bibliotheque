<?php // reservations/index.php
$pageTitle='Réservations';
require_once dirname(__DIR__).'/includes/header.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $id=(int)($_POST['id']??0);
 $action=$_POST['action']??'';
 $scope=is_admin()?'':" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND q.cree_par=?))";
 try{
  if($action==='cancel'){
   $stmt=$pdo->prepare("UPDATE reservations q JOIN livres l ON l.id=q.livre_id SET q.statut='annulee' WHERE q.id=? AND q.statut='en_attente' $scope");
   $stmt->execute(is_admin()?[$id]:[$id,current_user_id(),current_user_id()]);
   flash($stmt->rowCount()?'Réservation annulée.':'Réservation introuvable ou déjà traitée.',$stmt->rowCount()?'success':'warning');
  }elseif($action==='transform'){
   $pdo->beginTransaction();
   $query=$pdo->prepare("SELECT q.livre_id,q.lecteur_id,l.exemplaires,l.user_id,l.source,r.nom lecteur FROM reservations q JOIN livres l ON l.id=q.livre_id JOIN lecteurs r ON r.id=q.lecteur_id WHERE q.id=? AND q.statut='en_attente' $scope FOR UPDATE");
   $query->execute(is_admin()?[$id]:[$id,current_user_id(),current_user_id()]);
   $reservation=$query->fetch();
   if(!$reservation)throw new RuntimeException('Réservation introuvable ou déjà traitée.');
   $firstInQueue=$pdo->prepare("SELECT id FROM reservations WHERE livre_id=? AND statut='en_attente' ORDER BY created_at,id LIMIT 1 FOR UPDATE");
   $firstInQueue->execute([(int)$reservation['livre_id']]);
   if((int)$firstInQueue->fetchColumn()!==$id)throw new RuntimeException('Seule la première réservation de la file peut être transformée.');
   $active=$pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE livre_id=? AND statut IN ('en_cours','en_retard')");
   $active->execute([(int)$reservation['livre_id']]);
   if((int)$active->fetchColumn()>=(int)$reservation['exemplaires'])throw new RuntimeException('Aucun exemplaire disponible pour transformer cette réservation.');
   $loan=$pdo->prepare("INSERT INTO emprunts (livre_id,emprunteur,lecteur_id,date_emprunt,date_retour_prevue,statut) VALUES (?,?,?,CURRENT_DATE,DATE_ADD(CURRENT_DATE,INTERVAL 14 DAY),'en_cours')");
   $loan->execute([(int)$reservation['livre_id'],$reservation['lecteur'],(int)$reservation['lecteur_id']]);
   $update=$pdo->prepare("UPDATE reservations SET statut='servie' WHERE id=? AND statut='en_attente'");
   $update->execute([$id]);
   if($update->rowCount()!==1)throw new RuntimeException('La réservation a déjà été traitée.');
   $pdo->commit();
   flash('La réservation a été transformée en emprunt (retour prévu dans 14 jours).');
  }else throw new RuntimeException('Action inconnue.');
 }catch(RuntimeException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  flash($exception->getMessage(),'warning');
 }catch(PDOException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  error_log($exception->__toString());
  flash('Impossible de mettre à jour cette réservation.','danger');
 }
 go('/reservations/index.php');
}
$scope=is_admin()?'':" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND q.cree_par=?))";
$params=is_admin()?[]:[current_user_id(),current_user_id()];
$stmt=$pdo->prepare("SELECT q.*,l.titre,l.source,r.nom lecteur,r.numero_carte,u.nom bibliothecaire FROM reservations q JOIN livres l ON l.id=q.livre_id JOIN lecteurs r ON r.id=q.lecteur_id JOIN utilisateurs u ON u.id=l.user_id WHERE 1=1 $scope ORDER BY FIELD(q.statut,'en_attente','servie','annulee'),q.created_at,q.id");
$stmt->execute($params);$rows=$stmt->fetchAll();
$booksQuery=$pdo->prepare("SELECT l.id,l.titre,l.source,l.user_id FROM livres l WHERE 1=1".(is_admin()?'':" AND (l.user_id=? OR l.source='gutenberg')")." ORDER BY l.titre");
$booksQuery->execute(is_admin()?[]:[current_user_id()]);$books=$booksQuery->fetchAll();
$readerQuery=$pdo->prepare('SELECT id,nom,numero_carte,user_id FROM lecteurs WHERE actif=1'.(is_admin()?'':' AND user_id=?').' ORDER BY nom');
$readerQuery->execute(is_admin()?[]:[current_user_id()]);$readers=$readerQuery->fetchAll();
$positionQuery=$pdo->query("SELECT livre_id,id FROM reservations WHERE statut='en_attente' ORDER BY livre_id,created_at,id");
$positions=[];$queuePosition=[];
foreach($positionQuery as $item){$bookId=(int)$item['livre_id'];$positions[$bookId]=($positions[$bookId]??0)+1;$queuePosition[(int)$item['id']]=$positions[$bookId];}
?>
<div class="d-flex justify-content-end mb-3"><button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#new-reservation"><i class="bi bi-plus-lg me-1"></i>Nouvelle réservation</button></div>
<section class="collapse mb-3" id="new-reservation"><div class="form-card"><form method="post" action="<?= BASE_URL ?>/reservations/create.php" class="row g-3">
<?= csrf_field() ?><div class="col-md-5"><label class="form-label" for="reservation-book">Livre</label><select class="form-select" id="reservation-book" name="livre_id" required><option value="">Choisir un livre</option><?php foreach($books as $book): ?><option value="<?= (int)$book['id'] ?>"><?= e($book['titre']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-5"><label class="form-label" for="reservation-reader">Lecteur</label><select class="form-select" id="reservation-reader" name="lecteur_id" required><option value="">Choisir un lecteur</option><?php foreach($readers as $reader): ?><option value="<?= (int)$reader['id'] ?>"><?= e($reader['nom'].' · '.$reader['numero_carte']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-2 d-flex align-items-end"><button class="btn btn-success w-100" <?= !$books||!$readers?'disabled':'' ?>>Réserver</button></div>
</form></div></section>
<section class="panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Livre</th><th>Lecteur</th><th>Position</th><th>Créée le</th><th>Statut</th><?php if(is_admin()): ?><th class="hide-mobile">Bibliothécaire</th><?php endif; ?><th>Action</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><td><a href="<?= BASE_URL ?>/livres/show.php?id=<?= (int)$row['livre_id'] ?>"><?= e($row['titre']) ?></a></td><td><?= e($row['lecteur']) ?> <small class="text-secondary"><?= e($row['numero_carte']) ?></small></td><td><?= $row['statut']==='en_attente'?($queuePosition[(int)$row['id']]??'—'):'—' ?></td><td><?= date('d/m/Y',strtotime($row['created_at'])) ?></td><td><span class="badge text-bg-<?= $row['statut']==='en_attente'?'warning':($row['statut']==='servie'?'success':'secondary') ?>"><?= ['en_attente'=>'En attente','servie'=>'Servie','annulee'=>'Annulée'][$row['statut']] ?></span></td><?php if(is_admin()): ?><td class="hide-mobile"><?= $row['source']==='gutenberg'?'Bibliothèque libre':e($row['bibliothecaire']) ?></td><?php endif; ?><td><?php if($row['statut']==='en_attente'): ?><div class="d-flex gap-1"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-sm btn-outline-danger">Annuler</button></form><form method="post" onsubmit="return confirm('Transformer cette réservation en emprunt avec un retour prévu dans 14 jours ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="transform"><button class="btn btn-sm btn-outline-success">Transformer en emprunt</button></form></div><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="<?= is_admin()?7:6 ?>" class="empty-state">Aucune réservation.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
