<?php // lecteurs/edit.php
$pageTitle='Modifier un lecteur';
require_once dirname(__DIR__).'/includes/header.php';
$id=(int)($_GET['id']??$_POST['id']??0);[$scope,$params]=reader_scope('r');
$query=$pdo->prepare("SELECT r.* FROM lecteurs r WHERE r.id=? $scope");$query->execute(array_merge([$id],$params));$reader=$query->fetch();
if(!$reader){http_response_code(404);exit('Lecteur introuvable ou accès refusé.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$data=[];foreach(['nom','email','telephone','numero_carte'] as $key)$data[$key]=trim($_POST[$key]??'');$data['actif']=isset($_POST['actif'])?1:0;
 if(!$data['nom']||text_length($data['nom'])>160||text_length($data['email'])>190||text_length($data['telephone'])>40||text_length($data['numero_carte'])>40||!filter_var($data['email'],FILTER_VALIDATE_EMAIL)||!$data['numero_carte'])$error='Vérifiez le nom, les coordonnées, le numéro de carte et leurs longueurs.';
 else{$photo=null;try{$photo=upload_image('photo','lecteurs');$stmt=$pdo->prepare('UPDATE lecteurs SET nom=?,email=?,telephone=?,numero_carte=?,actif=?,photo=COALESCE(?,photo) WHERE id=?');$stmt->execute([$data['nom'],$data['email'],$data['telephone']?:null,$data['numero_carte'],$data['actif'],$photo,$id]);if($photo)delete_image($reader['photo']);flash('Lecteur modifié.');go('/lecteurs/index.php');}
 catch(PDOException $exception){delete_image($photo);$error='E-mail ou numéro de carte déjà utilisé pour ce compte.';}
 catch(RuntimeException $exception){delete_image($photo);$error=$exception->getMessage();}$reader=array_merge($reader,$data);}
}
?>
<section class="form-card"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><div class="row g-3">
<?php foreach(['nom'=>'Nom complet','email'=>'Adresse e-mail','telephone'=>'Téléphone','numero_carte'=>'Numéro de carte'] as $key=>$label): ?><div class="col-md-6"><label class="form-label"><?= $label ?></label><input class="form-control" name="<?= $key ?>" placeholder="Saisir <?= e(strtolower($label)) ?>" value="<?= e($reader[$key]) ?>" <?= $key==='email'?'type="email"':'' ?> <?= in_array($key,['nom','email','numero_carte'])?'required':'' ?>></div><?php endforeach; ?>
<div class="col-12"><label class="form-label">Remplacer la photo</label><input class="form-control" type="file" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></div>
<div class="col-12 form-check ms-2"><input class="form-check-input" type="checkbox" name="actif" id="actif" value="1" <?= !empty($reader['actif'])?'checked':'' ?>><label class="form-check-label" for="actif">Lecteur actif</label></div>
<div class="col-12"><?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><button class="btn btn-success">Enregistrer</button> <a class="btn btn-light" href="<?= BASE_URL ?>/lecteurs/index.php">Annuler</a></div></div></form></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
