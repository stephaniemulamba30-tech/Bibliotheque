<?php // lecteurs/index.php
$pageTitle='Lecteurs';
require_once dirname(__DIR__).'/includes/header.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=(int)($_POST['id']??0);[$ownerScope,$ownerParams]=reader_scope('r');
 $toggle=$pdo->prepare("UPDATE lecteurs r SET actif=1-r.actif WHERE r.id=? $ownerScope");$toggle->execute(array_merge([$id],$ownerParams));
 flash($toggle->rowCount()?'Statut du lecteur modifié.':'Lecteur introuvable.',$toggle->rowCount()?'success':'warning');go('/lecteurs/index.php');
}
$q=trim($_GET['q']??'');[$scope,$params]=reader_scope();
$where=$scope;if($q!==''){$where.=' AND (r.nom LIKE ? OR r.email LIKE ? OR r.numero_carte LIKE ?)';array_push($params,"%$q%","%$q%","%$q%");}
$stmt=$pdo->prepare("SELECT r.*,u.nom proprietaire FROM lecteurs r JOIN utilisateurs u ON u.id=r.user_id WHERE 1=1 $where ORDER BY r.nom");$stmt->execute($params);$readers=$stmt->fetchAll();
?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><form class="d-flex gap-2" method="get"><input class="form-control" name="q" placeholder="Nom, e-mail ou carte..." value="<?= e($q) ?>"><button class="btn btn-outline-success"><i class="bi bi-search"></i></button></form><a class="btn btn-success" href="<?= BASE_URL ?>/lecteurs/create.php"><i class="bi bi-plus-lg me-1"></i>Ajouter un lecteur</a></div>
<section class="panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Lecteur</th><th class="hide-mobile">Contact</th><th class="hide-mobile">Téléphone</th><th>Carte</th><th>État</th><?php if(is_admin()): ?><th class="hide-mobile">Propriétaire</th><?php endif; ?><th>Actions</th></tr></thead><tbody>
<?php foreach($readers as $reader): ?><tr><td><div class="book-line"><?php if($reader['photo']): ?><img class="reader-thumb" src="<?= BASE_URL.'/'.e($reader['photo']) ?>" alt=""><?php else: ?><span class="avatar"><?= e(strtoupper(substr($reader['nom'],0,1))) ?></span><?php endif; ?><span><?= e($reader['nom']) ?></span></div></td><td class="hide-mobile"><?= e($reader['email']) ?></td><td class="hide-mobile"><?= e($reader['telephone']) ?></td><td><?= e($reader['numero_carte']) ?></td><td><span class="badge text-bg-<?= $reader['actif']?'success':'secondary' ?>"><?= $reader['actif']?'Actif':'Inactif' ?></span></td><?php if(is_admin()): ?><td class="hide-mobile"><?= e($reader['proprietaire']) ?></td><?php endif; ?>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary btn-action-edit" href="<?= BASE_URL ?>/lecteurs/edit.php?id=<?= (int)$reader['id'] ?>"><i class="bi bi-pencil"></i></a><form class="d-inline" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$reader['id'] ?>"><button class="btn btn-sm btn-outline-warning" title="Activer/désactiver"><i class="bi bi-person-check"></i></button></form><form class="d-inline" method="post" action="<?= BASE_URL ?>/lecteurs/delete.php" onsubmit="return confirm('Supprimer ce lecteur et ses réservations ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$reader['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action-delete"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
<?php if(!$readers): ?><tr><td colspan="<?= is_admin()?7:6 ?>" class="empty-state">Aucun lecteur trouvé.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
