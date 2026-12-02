<?php // livres/create.php
$pageTitle='Ajouter un livre';
require_once dirname(__DIR__).'/includes/header.php';
$users=is_admin()?$pdo->query("SELECT id,nom FROM utilisateurs WHERE role='bibliothecaire' ORDER BY nom")->fetchAll():[];
$categories=$pdo->query('SELECT nom FROM categories ORDER BY nom')->fetchAll();
$error='';$book=['titre'=>'','auteur'=>'','isbn'=>'','categorie'=>'','annee'=>'','exemplaires'=>1];
$pdfRequested=isset($_FILES['fichier_pdf'])&&($_FILES['fichier_pdf']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$book=array_map('trim',array_intersect_key($_POST,$book));
 $owner=is_admin()?(int)($_POST['user_id']??0):current_user_id();
 if($pdfRequested&&($_POST['pdf_rights']??'')!=='1')$error='Confirmez que vous avez le droit de diffuser ce PDF.';
 elseif(!$book['titre']||!$book['auteur']||!$book['categorie']||text_length($book['titre'])>200||text_length($book['auteur'])>160||text_length($book['isbn'])>30||text_length($book['categorie'])>100||(int)$book['exemplaires']<1||(int)$book['exemplaires']>65535||($book['annee']!==''&&((int)$book['annee']<1||(int)$book['annee']>date('Y'))))$error='Vérifiez les champs obligatoires, les longueurs, l’année et le nombre d’exemplaires.';
 elseif(is_admin()&&!array_filter($users,fn($u)=>(int)$u['id']===$owner))$error='Choisissez un bibliothécaire valide.';
 else{
  $cover=null;$pdf=null;
  try{
   $cover=upload_image('couverture','livres');
   $pdf=upload_pdf('fichier_pdf');
   ensure_category($pdo,$book['categorie']);
   $insert=$pdo->prepare('INSERT INTO livres (user_id,titre,auteur,isbn,categorie,annee,exemplaires,couverture,fichier_pdf) VALUES (?,?,?,?,?,?,?,?,?)');
   $insert->execute([$owner,$book['titre'],$book['auteur'],$book['isbn']?:null,$book['categorie'],$book['annee']?:null,(int)$book['exemplaires'],$cover,$pdf]);
   flash('Le livre a été ajouté.');go('/livres/index.php');
  }catch(PDOException $exception){delete_image($cover);delete_pdf($pdf);$error='Enregistrement impossible. Vérifiez que l’ISBN n’est pas déjà utilisé.';}
  catch(RuntimeException $exception){delete_image($cover);delete_pdf($pdf);$error=$exception->getMessage();}
 }
}
?>
<section class="form-card"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="row g-3">
<?php if(is_admin()): ?><div class="col-md-6"><label class="form-label">Bibliothécaire propriétaire</label><select class="form-select" name="user_id" required><option value="">Choisir un bibliothécaire</option><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)($_POST['user_id']??0)===(int)$u['id']?'selected':'' ?>><?= e($u['nom']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<?php foreach(['titre'=>'Titre','auteur'=>'Auteur','isbn'=>'ISBN'] as $key=>$label): ?><div class="col-md-6"><label class="form-label"><?= $label ?></label><input class="form-control" name="<?= $key ?>" id="field-<?= $key ?>" placeholder="Saisir <?= e(strtolower($label)) ?>" value="<?= e((string)($book[$key]??'')) ?>" <?= in_array($key,['titre','auteur'])?'required':'' ?>></div><?php endforeach; ?>
<div class="col-md-6"><label class="form-label">Catégorie</label><select class="form-select" name="categorie" id="field-categorie" required><option value="">Choisir ou rechercher une catégorie</option><?php foreach($categories as $category): ?><option value="<?= e($category['nom']) ?>" <?= ($book['categorie']??'')===$category['nom']?'selected':'' ?>><?= e($category['nom']) ?></option><?php endforeach; ?></select></div>
<?php foreach(['annee'=>'Année','exemplaires'=>'Nombre d’exemplaires'] as $key=>$label): ?><div class="col-md-6"><label class="form-label"><?= $label ?></label><input class="form-control" name="<?= $key ?>" id="field-<?= $key ?>" placeholder="<?= $key==='annee'?'Ex. 2024':'Ex. 3' ?>" type="number" min="1" value="<?= e((string)($book[$key]??'')) ?>" <?= $key==='exemplaires'?'required':'' ?>></div><?php endforeach; ?>
<div class="col-12"><label class="form-label">Couverture locale (JPG/PNG, 2 Mo maximum)</label><input class="form-control" type="file" name="couverture" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></div>
<div class="col-12"><label class="form-label">PDF de lecture (20 Mo maximum)</label><input class="form-control" type="file" name="fichier_pdf" accept=".pdf,application/pdf"><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="pdf_rights" value="1" id="pdf-rights"><label class="form-check-label small" for="pdf-rights">Je confirme détenir les droits de diffusion de ce PDF ou qu’il est dans le domaine public.</label></div></div>
<div class="col-12"><?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><button class="btn btn-success">Enregistrer le livre</button> <a class="btn btn-light" href="<?= BASE_URL ?>/livres/index.php">Annuler</a></div>
</div></form></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
