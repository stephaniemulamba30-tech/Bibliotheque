<?php // amendes/index.php
$pageTitle='Amendes';
require_once dirname(__DIR__).'/includes/header.php';
refresh_fines($pdo);
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=(int)($_POST['id']??0);$scope=is_admin()?'':" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND r.user_id=?))";
 $stmt=$pdo->prepare("UPDATE amendes a JOIN emprunts e ON e.id=a.emprunt_id JOIN livres l ON l.id=e.livre_id LEFT JOIN lecteurs r ON r.id=e.lecteur_id SET a.statut='payee',a.payee_le=NOW() WHERE a.id=? AND a.statut='non_payee' AND e.statut='rendu' $scope");
 $stmt->execute(is_admin()?[$id]:[$id,current_user_id(),current_user_id()]);flash($stmt->rowCount()?'Amende marquée comme payée.':'Amende introuvable ou déjà réglée.',$stmt->rowCount()?'success':'warning');go('/amendes/index.php');
}
$scope=is_admin()?'':" AND ((l.source<>'gutenberg' AND l.user_id=?) OR (l.source='gutenberg' AND r.user_id=?))";$params=is_admin()?[]:[current_user_id(),current_user_id()];
$stmt=$pdo->prepare("SELECT a.*,e.date_retour_prevue,e.statut statut_emprunt,COALESCE(r.nom,e.emprunteur) lecteur,l.titre FROM amendes a JOIN emprunts e ON e.id=a.emprunt_id JOIN livres l ON l.id=e.livre_id LEFT JOIN lecteurs r ON r.id=e.lecteur_id WHERE 1=1 $scope ORDER BY FIELD(a.statut,'non_payee','payee'),a.created_at DESC");
$stmt->execute($params);$fines=$stmt->fetchAll();$unpaid=array_sum(array_map(fn($f)=>$f['statut']==='non_payee'?(float)$f['montant']:0,$fines));
?>
<div class="d-flex justify-content-between align-items-center mb-3"><span class="text-secondary">Solde impayé</span><strong class="fs-5"><?= number_format($unpaid,2,',',' ') ?> €</strong></div>
<section class="panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Livre</th><th>Lecteur</th><th class="hide-mobile">Jours</th><th>Montant</th><th>Statut</th><th>Action</th></tr></thead><tbody>
<?php foreach($fines as $fine): ?><tr><td><?= e($fine['titre']) ?></td><td><?= e($fine['lecteur']) ?></td><td class="hide-mobile"><?= (int)$fine['jours_retard'] ?></td><td><?= number_format((float)$fine['montant'],2,',',' ') ?> €</td><td><span class="badge <?= $fine['statut']==='payee'?'badge-paid':'text-bg-danger' ?>"><?= $fine['statut']==='payee'?'Payée':'Non payée' ?></span></td><td><?php if($fine['statut']==='non_payee'&&$fine['statut_emprunt']==='rendu'): ?><form method="post" onsubmit="return confirm('Confirmer le paiement ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$fine['id'] ?>"><button class="btn btn-sm btn-outline-success">Marquer payée</button></form><?php elseif($fine['statut']==='non_payee'): ?><span class="small text-secondary">Au retour du livre</span><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$fines): ?><tr><td colspan="6" class="empty-state">Aucune amende calculée.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
