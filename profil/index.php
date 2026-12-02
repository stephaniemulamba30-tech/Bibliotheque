<?php // profil/index.php
$pageTitle='Mon profil';
require_once dirname(__DIR__).'/includes/header.php';
$userId=current_user_id();$stmt=$pdo->prepare('SELECT nom,email,photo,created_at FROM utilisateurs WHERE id=?');$stmt->execute([$userId]);$profile=$stmt->fetch();
$error='';$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=$_POST['action']??'';
 if($action==='profile'){
  $name=trim($_POST['nom']??'');$photo=null;
  if($name==='')$error='Le nom est obligatoire.';
  else try{$photo=upload_image('photo','profils');$update=$pdo->prepare('UPDATE utilisateurs SET nom=?,photo=COALESCE(?,photo) WHERE id=?');$update->execute([$name,$photo,$userId]);
   if($photo)delete_image($profile['photo']);$_SESSION['user']['nom']=$name;if($photo)$_SESSION['user']['photo']=$photo;
   flash('Les informations du profil ont été mises à jour.');go('/profil/index.php');
  }catch(PDOException $exception){delete_image($photo);$error='Mise à jour du profil impossible.';}
  catch(RuntimeException $exception){delete_image($photo);$error=$exception->getMessage();}
 }elseif($action==='password'){
  $current=$_POST['mot_de_passe_actuel']??'';$new=$_POST['nouveau_mot_de_passe']??'';
  $check=$pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id=?');$check->execute([$userId]);
  if(!password_verify($current,(string)$check->fetchColumn()))$error='Le mot de passe actuel est incorrect.';
  elseif(strlen($new)<8)$error='Le nouveau mot de passe doit contenir au moins 8 caractères.';
  else{$update=$pdo->prepare('UPDATE utilisateurs SET mot_de_passe=? WHERE id=?');$update->execute([password_hash($new,PASSWORD_DEFAULT),$userId]);flash('Le mot de passe a été changé.');go('/profil/index.php');}
 }
}
?>
<div class="row g-3"><div class="col-lg-7"><section class="form-card"><h2 class="panel-title mb-3">Informations du compte</h2>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
<div class="mb-3"><label class="form-label">Nom complet</label><input class="form-control" name="nom" placeholder="Votre nom complet" value="<?= e($profile['nom']) ?>" required></div>
<div class="mb-3"><label class="form-label">Adresse e-mail</label><input class="form-control" type="email" placeholder="nom@exemple.fr" value="<?= e($profile['email']) ?>" disabled></div>
<div class="mb-3"><label class="form-label">Photo de profil (JPG/PNG, 2 Mo maximum)</label><input class="form-control" type="file" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></div>
<p class="small text-secondary">Rôle : <?= is_admin()?'Administrateur':'Bibliothécaire' ?> · Membre depuis le <?= date('d/m/Y',strtotime($profile['created_at'])) ?></p>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><button class="btn btn-success">Enregistrer le profil</button></form></section></div>
<div class="col-lg-5"><section class="form-card"><h2 class="panel-title mb-3">Changer le mot de passe</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
<div class="mb-3"><label class="form-label">Mot de passe actuel</label><input class="form-control" type="password" name="mot_de_passe_actuel" placeholder="Mot de passe actuel" required></div>
<div class="mb-3"><label class="form-label">Nouveau mot de passe</label><input class="form-control" type="password" name="nouveau_mot_de_passe" placeholder="8 caractères minimum" minlength="8" required></div>
<?php if($error&&($_POST['action']??'')==='password'): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><button class="btn btn-success">Changer le mot de passe</button></form></section></div></div>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
