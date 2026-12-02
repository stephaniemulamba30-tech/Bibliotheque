<?php // livres/edit.php
$pageTitle='Modifier un livre';
require_once dirname(__DIR__).'/includes/header.php';
$id=(int)($_GET['id']??$_POST['id']??0);[$scope,$params]=book_scope();
$find=$pdo->prepare("SELECT * FROM livres l WHERE l.id=? $scope");$find->execute(array_merge([$id],$params));$book=$find->fetch();
if(!$book){http_response_code(404);exit('Livre introuvable ou accès refusé.');}
if(!is_admin()&&$book['source']==='gutenberg'){http_response_code(403);exit('Le catalogue libre est partagé en lecture seule.');}
$users=is_admin()?$pdo->query("SELECT id,nom FROM utilisateurs WHERE role='bibliothecaire' ORDER BY nom")->fetchAll():[];
$categories=$pdo->query('SELECT nom FROM categories ORDER BY nom')->fetchAll(PDO::FETCH_COLUMN);
$error='';$pdfRequested=isset($_FILES['fichier_pdf'])&&($_FILES['fichier_pdf']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$data=array_map('trim',array_intersect_key($_POST,array_flip(['titre','auteur','isbn','categorie','annee','exemplaires'])));
 $owner=is_admin()?(int)($_POST['user_id']??0):(int)$book['user_id'];
 if($pdfRequested&&($_POST['pdf_rights']??'')!=='1')$error='Confirmez que vous avez le droit de diffuser ce PDF.';
 elseif(!$data['titre']||!$data['auteur']||!$data['categorie']||text_length($data['titre'])>200||text_length($data['auteur'])>160||text_length($data['isbn'])>30||text_length($data['categorie'])>100||(int)$data['exemplaires']<1||(int)$data['exemplaires']>65535||($data['annee']!==''&&((int)$data['annee']<1||(int)$data['annee']>date('Y'))))$error='Vérifiez les champs obligatoires, les longueurs, l’année et le nombre d’exemplaires.';
 elseif(is_admin()&&!array_filter($users,fn($u)=>(int)$u['id']===$owner))$error='Choisissez un bibliothécaire valide.';
 else{
  $cover=null;$pdf=null;
  try{$pdo->beginTransaction();$lock=$pdo->prepare("SELECT l.couverture,l.fichier_pdf,l.user_id FROM livres l WHERE l.id=? $scope FOR UPDATE");$lock->execute(array_merge([$id],$params));$lockedBook=$lock->fetch();
   if(!$lockedBook)throw new RuntimeException('Livre introuvable ou accès refusé.');
   $activeQuery=$pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE livre_id=? AND statut IN ('en_cours','en_retard')");$activeQuery->execute([$id]);$activeLoans=(int)$activeQuery->fetchColumn();
   if((int)$data['exemplaires']<$activeLoans)throw new RuntimeException("Le nombre d’exemplaires ne peut pas être inférieur aux emprunts en cours ($activeLoans).");
   $cover=upload_image('couverture','livres');$pdf=upload_pdf('fichier_pdf');
   ensure_category($pdo,$data['categorie']);
   $stmt=$pdo->prepare('UPDATE livres SET user_id=?,titre=?,auteur=?,isbn=?,categorie=?,annee=?,exemplaires=?,couverture=COALESCE(?,couverture),fichier_pdf=COALESCE(?,fichier_pdf) WHERE id=?');
   $stmt->execute([$owner,$data['titre'],$data['auteur'],$data['isbn']?:null,$data['categorie'],$data['annee']?:null,(int)$data['exemplaires'],$cover,$pdf,$id]);
   $pdo->commit();if($cover)delete_image($lockedBook['couverture']);if($pdf)delete_pdf($lockedBook['fichier_pdf']);flash('Le livre a été modifié.');go('/livres/index.php');
  }catch(PDOException $exception){if($pdo->inTransaction())$pdo->rollBack();delete_image($cover);delete_pdf($pdf);$error='Modification impossible. Vérifiez que l’ISBN n’est pas utilisé par un autre livre.';}
  catch(RuntimeException $exception){if($pdo->inTransaction())$pdo->rollBack();delete_image($cover);delete_pdf($pdf);$error=$exception->getMessage();}
 }
 $book=array_merge($book,$data,['user_id'=>$owner]);
}
?>
<section class="form-card"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><div class="row g-3">
<?php if(is_admin()): ?><div class="col-md-6"><label class="form-label">Bibliothécaire propriétaire</label><select class="form-select" name="user_id" required><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)$book['user_id']===(int)$u['id']?'selected':'' ?>><?= e($u['nom']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<?php foreach(['titre'=>'Titre','auteur'=>'Auteur','isbn'=>'ISBN'] as $key=>$label): ?><div class="col-md-6"><label class="form-label"><?= $label ?></label><input class="form-control" name="<?= $key ?>" placeholder="Saisir <?= e(strtolower($label)) ?>" value="<?= e((string)$book[$key]) ?>" <?= in_array($key,['titre','auteur'])?'required':'' ?>></div><?php endforeach; ?>
<div class="col-md-6"><label class="form-label">Catégorie</label><select class="form-select" name="categorie" required><?php foreach($categories as $category): ?><option value="<?= e($category) ?>" <?= $book['categorie']===$category?'selected':'' ?>><?= e($category) ?></option><?php endforeach; ?><?php if(!in_array($book['categorie'],$categories,true)): ?><option value="<?= e($book['categorie']) ?>" selected><?= e($book['categorie']) ?></option><?php endif; ?></select></div>
<?php foreach(['annee'=>'Année','exemplaires'=>'Nombre d’exemplaires'] as $key=>$label): ?><div class="col-md-6"><label class="form-label"><?= $label ?></label><input class="form-control" name="<?= $key ?>" placeholder="<?= $key==='annee'?'Ex. 2024':'Ex. 3' ?>" <?= $key==='annee'?'type="number" min="1"':'type="number" min="1" required' ?> value="<?= e((string)$book[$key]) ?>"></div><?php endforeach; ?>
<div class="col-12"><label class="form-label">Remplacer la couverture (JPG/PNG, 2 Mo maximum)</label><input class="form-control" type="file" name="couverture" accept=".jpg,.jpeg,.png,image/jpeg,image/png"><?= !empty($book['couverture'])||!empty($book['couverture_url'])?book_cover_markup($book,'cover-thumb mt-2','Couverture actuelle'):'' ?></div>
<div class="col-12"><label class="form-label">Remplacer le PDF (20 Mo maximum)</label><input class="form-control" type="file" name="fichier_pdf" accept=".pdf,application/pdf"><?php if($book['fichier_pdf']): ?><p class="small mt-2"><a href="<?= BASE_URL ?>/livres/pdf.php?id=<?= $id ?>" target="_blank" rel="noopener">Ouvrir le PDF actuel</a></p><?php endif; ?><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="pdf_rights" value="1" id="pdf-rights"><label class="form-check-label small" for="pdf-rights">Pour tout nouveau fichier, je confirme détenir les droits de diffusion ou qu’il est dans le domaine public.</label></div></div>
<div class="col-12"><?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><button class="btn btn-success">Enregistrer</button> <a class="btn btn-light" href="<?= BASE_URL ?>/livres/index.php">Annuler</a></div>
</div></form></section><?php require dirname(__DIR__).'/includes/footer.php'; ?>
