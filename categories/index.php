<?php // categories/index.php
$pageTitle='Catégories';
require_once dirname(__DIR__).'/includes/header.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$name=trim($_POST['nom']??'');
 if($name===''||strlen($name)>100)$error='Saisissez un nom de catégorie valide.';
 else try{$stmt=$pdo->prepare('INSERT INTO categories (nom,couleur) VALUES (?,?)');$stmt->execute([$name,'#7c3aed']);flash('Catégorie ajoutée.');go('/categories/index.php');}
 catch(PDOException $exception){$error=$exception->getCode()==='23000'?'Cette catégorie existe déjà.':'Enregistrement de la catégorie impossible.';}
}
$categorySql="SELECT c.id,c.nom,COUNT(l.id) livres FROM categories c LEFT JOIN livres l ON l.categorie=c.nom".(is_admin()?'':" AND (l.user_id=? OR l.source='gutenberg')").' GROUP BY c.id ORDER BY c.nom';
$categoryQuery=$pdo->prepare($categorySql);$categoryQuery->execute(is_admin()?[]:[current_user_id()]);$categories=$categoryQuery->fetchAll();
?>
<div class="row g-3"><div class="col-lg-5"><section class="form-card"><h2 class="panel-title mb-3">Ajouter une catégorie</h2><form method="post"><?= csrf_field() ?>
<div class="mb-3"><label class="form-label">Nom</label><input class="form-control" name="nom" placeholder="Ex. Histoire" maxlength="100" required></div>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><button class="btn btn-success">Créer la catégorie</button></form></section></div>
<div class="col-lg-7"><section class="panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Catégorie</th><th>Livres</th></tr></thead><tbody>
<?php foreach($categories as $category): ?><tr><td><?= category_badge_markup((string)$category['nom']) ?></td><td><?= (int)$category['livres'] ?></td></tr><?php endforeach; ?>
<?php if(!$categories): ?><tr><td colspan="2" class="empty-state">Aucune catégorie. Créez-en une pour classer les livres.</td></tr><?php endif; ?>
</tbody></table></div></section></div></div><?php require dirname(__DIR__).'/includes/footer.php'; ?>
