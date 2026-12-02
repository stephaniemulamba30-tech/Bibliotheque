<?php // lecteurs/create.php
$pageTitle='Ajouter un lecteur';
require_once dirname(__DIR__).'/includes/header.php';
$users=is_admin()?$pdo->query("SELECT id,nom FROM utilisateurs WHERE role='bibliothecaire' ORDER BY nom")->fetchAll():[];
$values=['nom'=>'','email'=>'','telephone'=>'','numero_carte'=>''];$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();foreach($values as $key=>$_)$values[$key]=trim($_POST[$key]??'');
 $owner=is_admin()?(int)($_POST['user_id']??0):current_user_id();
 if(!$values['nom']||text_length($values['nom'])>160||text_length($values['email'])>190||text_length($values['telephone'])>40||text_length($values['numero_carte'])>40||!filter_var($values['email'],FILTER_VALIDATE_EMAIL)||!$values['numero_carte'])$error='Vérifiez le nom, les coordonnées, le numéro de carte et leurs longueurs.';
 elseif(is_admin()&&!array_filter($users,fn($u)=>(int)$u['id']===$owner))$error='Choisissez un bibliothécaire propriétaire valide.';
 else{$photo=null;try{$photo=upload_image('photo','lecteurs');$stmt=$pdo->prepare('INSERT INTO lecteurs (user_id,nom,email,telephone,numero_carte,photo) VALUES (?,?,?,?,?,?)');$stmt->execute([$owner,$values['nom'],$values['email'],$values['telephone']?:null,$values['numero_carte'],$photo]);flash('Lecteur ajouté.');go('/lecteurs/index.php');}
 catch(PDOException $exception){delete_image($photo);$error='E-mail ou numéro de carte déjà utilisé pour ce compte.';}
 catch(RuntimeException $exception){delete_image($photo);$error=$exception->getMessage();}}
}
?>
<section class="form-card"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><div class="row g-3">
<?php if(is_admin()): ?><div class="col-md-6"><label class="form-label">Bibliothécaire propriétaire</label><select class="form-select" name="user_id" required><option value="">Choisir un bibliothécaire</option><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)($_POST['user_id']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['nom']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<?php foreach(['nom'=>'Nom complet','email'=>'Adresse e-mail','telephone'=>'Téléphone','numero_carte'=>'Numéro de carte'] as $key=>$label): ?><div class="col-md-6"><label class="form-label"><?= $label ?></label><input class="form-control" name="<?= $key ?>" placeholder="<?= ['nom'=>'Ex. Camille Bernard','email'=>'lecteur@exemple.fr','telephone'=>'Ex. 06 12 34 56 78','numero_carte'=>'Ex. LECT-0004'][$key] ?>" value="<?= e($values[$key]) ?>" <?= $key==='email'?'type="email"':'' ?> <?= in_array($key,['nom','email','numero_carte'])?'required':'' ?>></div><?php endforeach; ?>
<div class="col-12"><label class="form-label">Photo (JPG/PNG, 2 Mo maximum)</label><input class="form-control" type="file" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></div>
<div class="col-12"><?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><button class="btn btn-success">Enregistrer</button> <a class="btn btn-light" href="<?= BASE_URL ?>/lecteurs/index.php">Annuler</a></div></div></form></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
