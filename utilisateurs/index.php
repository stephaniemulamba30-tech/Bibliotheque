<?php // utilisateurs/index.php
require_once dirname(__DIR__).'/includes/functions.php';
require_auth();
if(!is_admin()){http_response_code(403);exit('Accès réservé à l’administrateur.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=(int)($_POST['id']??0);$action=$_POST['action']??'';
 if($id===current_user_id()){flash('Vous ne pouvez pas modifier ou supprimer votre propre compte.','danger');go('/utilisateurs/index.php');}
 if($action==='role'){$role=$_POST['role']??'';if(!in_array($role,['admin','bibliothecaire'],true)){http_response_code(400);exit('Rôle invalide.');}
  $update=$pdo->prepare('UPDATE utilisateurs SET role=? WHERE id=?');$update->execute([$role,$id]);flash('Le rôle a été mis à jour.');
 }elseif($action==='delete'){
  $owned=$pdo->prepare('SELECT couverture,fichier_pdf FROM livres WHERE user_id=?');$owned->execute([$id]);$files=$owned->fetchAll();
  $photoQuery=$pdo->prepare('SELECT photo FROM utilisateurs WHERE id=?');$photoQuery->execute([$id]);$photo=$photoQuery->fetchColumn();
  $delete=$pdo->prepare('DELETE FROM utilisateurs WHERE id=?');$delete->execute([$id]);
  foreach($files as $file){delete_image($file['couverture']);delete_pdf($file['fichier_pdf']);}delete_image($photo);flash('Le compte et ses livres ont été supprimés.');
 }
 go('/utilisateurs/index.php');
}
$pageTitle='Gestion des utilisateurs';
require dirname(__DIR__).'/includes/header.php';
$users=$pdo->query('SELECT u.id,u.nom,u.email,u.role,u.created_at,COUNT(DISTINCT l.id) livres FROM utilisateurs u LEFT JOIN livres l ON l.user_id=u.id GROUP BY u.id ORDER BY u.created_at DESC')->fetchAll();
?>
<section class="panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nom</th><th class="hide-mobile">E-mail</th><th>Rôle</th><th class="hide-mobile">Livres</th><th class="hide-mobile">Inscription</th><th>Actions</th></tr></thead><tbody>
<?php foreach($users as $user): ?><tr><td><?= e($user['nom']) ?></td><td class="hide-mobile"><?= e($user['email']) ?></td><td><span class="badge text-bg-light"><?= $user['role']==='admin'?'Admin':'Bibliothécaire' ?></span></td><td class="hide-mobile"><?= (int)$user['livres'] ?></td><td class="hide-mobile"><?= date('d/m/Y',strtotime($user['created_at'])) ?></td><td class="text-nowrap">
<?php if((int)$user['id']!==current_user_id()): ?><form class="d-inline-flex gap-1" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="action" value="role"><select class="form-select form-select-sm" name="role" aria-label="Rôle"><option value="bibliothecaire" <?= $user['role']==='bibliothecaire'?'selected':'' ?>>Bibliothécaire</option><option value="admin" <?= $user['role']==='admin'?'selected':'' ?>>Admin</option></select><button class="btn btn-sm btn-outline-success" title="Enregistrer le rôle"><i class="bi bi-check-lg"></i></button></form>
<form class="d-inline" method="post" onsubmit="return confirm('Supprimer ce compte et tous ses livres ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger btn-action-delete"><i class="bi bi-trash"></i></button></form><?php else: ?>Compte actuel<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></section><?php require dirname(__DIR__).'/includes/footer.php'; ?>
