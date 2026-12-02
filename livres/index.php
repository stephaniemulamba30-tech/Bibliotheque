<?php // livres/index.php
$pageTitle='Catalogue des livres';
require_once dirname(__DIR__).'/includes/header.php';
require_once dirname(__DIR__).'/includes/reading.php';
$users=is_admin()?$pdo->query("SELECT id,nom FROM utilisateurs WHERE role='bibliothecaire' ORDER BY nom")->fetchAll():[];
$addError='';$openLibraryError='';$openLibraryTerm='';$openLibraryResults=[];$searchToken='';
$getOwner=filter_var($_GET['ol_owner']??null,FILTER_VALIDATE_INT);
$owner=is_admin()&&$getOwner!==false?(int)$getOwner:(is_admin()?0:current_user_id());
if(isset($_GET['ol_q']))go('/livres/importer.php?q='.rawurlencode(is_string($_GET['ol_q'])?$_GET['ol_q']:''));

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(($_POST['action']??'')==='add_openlibrary'){
  $saved=$_SESSION['openlibrary_search']??[];$token=$_POST['search_token']??'';$index=filter_var($_POST['result_index']??null,FILTER_VALIDATE_INT);
  $openLibraryTerm=is_array($saved)?(string)($saved['term']??''):'';
  $searchToken=is_array($saved)&&is_string($saved['token']??null)?$saved['token']:'';
  $openLibraryResults=is_array($saved)&&is_array($saved['results']??null)?$saved['results']:[];
  $validSearch=is_array($saved)&&is_string($token)&&isset($saved['token'])&&hash_equals((string)$saved['token'],$token)&&$index!==false&&isset($openLibraryResults[$index]);
  $postOwner=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);
  $owner=is_admin()&&$postOwner!==false?(int)$postOwner:(is_admin()?0:current_user_id());
  $validOwner=!is_admin()||count(array_filter($users,fn($user)=>(int)$user['id']===$owner))>0;
  if(!$validSearch)$addError='Relancez la recherche avant d’ajouter ce livre.';
  elseif(!$validOwner)$addError='Choisissez un bibliothécaire valide.';
  else{
   $book=$openLibraryResults[$index];$cover=null;
   try{
    if(!empty($book['cover_id']))$cover=download_openlibrary_cover((int)$book['cover_id']);
    $pdo->beginTransaction();
    ensure_category($pdo,(string)$book['categorie']);
    $insert=$pdo->prepare('INSERT INTO livres (user_id,titre,auteur,isbn,categorie,annee,exemplaires,couverture) VALUES (?,?,?,?,?,?,1,?)');
    $insert->execute([$owner,$book['titre'],$book['auteur'],$book['isbn'],$book['categorie'],$book['annee'],$cover]);
    $pdo->commit();
    unset($_SESSION['openlibrary_search']);flash('Livre ajouté');go('/livres/index.php');
   }catch(PDOException $exception){if($pdo->inTransaction())$pdo->rollBack();delete_image($cover);$addError='Livre non ajouté : ISBN déjà présent ou erreur d’enregistrement.';}
   catch(RuntimeException $exception){if($pdo->inTransaction())$pdo->rollBack();delete_image($cover);$addError=$exception->getMessage();}
  }
 }
}elseif(isset($_GET['ol_q'])){
 $openLibraryTerm=is_string($_GET['ol_q'])?trim($_GET['ol_q']):'';
 if($openLibraryTerm===''||text_length($openLibraryTerm)>120)$openLibraryError='Saisissez un terme de recherche valide.';
 elseif(!filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN))$openLibraryError='Recherche indisponible : vérifiez Internet et activez allow_url_fopen dans php.ini.';
 else{
  $url='https://openlibrary.org/search.json?q='.rawurlencode($openLibraryTerm).'&limit=12&fields=title,author_name,first_publish_year,isbn,cover_i,subject';
  $context=stream_context_create(['http'=>['timeout'=>3,'ignore_errors'=>true,'header'=>"User-Agent: BibliothequePHP/1.0\r\n"]]);
  $response=@file_get_contents($url,false,$context);$data=$response===false?null:json_decode($response,true);
  if(!is_array($data)||!is_array($data['docs']??null))$openLibraryError='Recherche indisponible. Vérifiez votre connexion Internet et réessayez.';
  else{
   foreach(array_slice($data['docs'],0,12) as $doc){
    if(!is_array($doc))continue;
    $title=is_string($doc['title']??null)?trim($doc['title']):'';
    if($title==='')continue;
    $authors=is_array($doc['author_name']??null)?$doc['author_name']:[];
    $author=is_string($authors[0]??null)?trim($authors[0]):'Auteur inconnu';
    $subjects=is_array($doc['subject']??null)?$doc['subject']:[];
    $category=is_string($subjects[0]??null)?trim($subjects[0]):'Autres';
    $year=is_numeric($doc['first_publish_year']??null)?(int)$doc['first_publish_year']:null;
    $year=$year&&$year>=1&&$year<=date('Y')?$year:null;$isbn=null;
    foreach(is_array($doc['isbn']??null)?$doc['isbn']:[] as $candidate){if(is_string($candidate)&&($isbn=normalize_isbn($candidate))!=='')break;}
    $coverId=filter_var($doc['cover_i']??null,FILTER_VALIDATE_INT);
    $openLibraryResults[]=['titre'=>text_truncate($title,200),'auteur'=>text_truncate($author?:'Auteur inconnu',160),'annee'=>$year,'isbn'=>$isbn?:null,'categorie'=>text_truncate($category?:'Autres',100),'cover_id'=>$coverId!==false&&$coverId>0?(int)$coverId:null];
   }
   $token=bin2hex(random_bytes(16));
   $_SESSION['openlibrary_search']=['token'=>$token,'term'=>$openLibraryTerm,'results'=>$openLibraryResults];$searchToken=$token;
   if(!$openLibraryResults)$openLibraryError='Aucun livre trouvé.';
  }
 }
}

$search=trim(is_string($_GET['q']??null)?$_GET['q']:'');$pageValue=filter_var($_GET['page']??1,FILTER_VALIDATE_INT);$page=max(1,$pageValue===false?1:$pageValue);$limit=8;$offset=($page-1)*$limit;
$language=is_string($_GET['langue']??null)&&in_array($_GET['langue'],['fr','en','tous'],true)?$_GET['langue']:'tous';
$category=is_string($_GET['categorie']??null)?text_truncate(trim($_GET['categorie']),100):'';
$view=($_GET['view']??'table')==='grid'?'grid':'table';[$scope,$params]=book_scope();$bookScopeParams=$params;$where=$scope;
if($search!==''){$where.=' AND (l.titre LIKE ? OR l.auteur LIKE ? OR l.isbn LIKE ?)';array_push($params,"%$search%","%$search%","%$search%");}
if($language!=='tous'){$where.=' AND l.langue=?';$params[]=$language;}
if($category!==''){$where.=' AND l.categorie LIKE ?';$params[]='%'.$category.'%';}
$count=$pdo->prepare("SELECT COUNT(*) FROM livres l WHERE 1=1 $where");$count->execute($params);$total=(int)$count->fetchColumn();
$query=$pdo->prepare("SELECT l.*,u.nom bibliothecaire FROM livres l JOIN utilisateurs u ON u.id=l.user_id WHERE 1=1 $where ORDER BY l.created_at DESC LIMIT $limit OFFSET $offset");
$query->execute($params);$books=$query->fetchAll();$otherView=$view==='grid'?'table':'grid';
$missingQuery=$pdo->prepare("SELECT id FROM livres l WHERE 1=1 $scope AND (l.couverture IS NULL OR l.couverture='') AND (l.couverture_url IS NULL OR l.couverture_url='') ORDER BY l.id");
$missingQuery->execute($bookScopeParams);$missingCoverIds=array_map('intval',$missingQuery->fetchAll(PDO::FETCH_COLUMN));$missingCoverTotal=count($missingCoverIds);
$statsQuery=$pdo->prepare("SELECT l.source,l.gutenberg_id,l.fichier_pdf FROM livres l WHERE 1=1 $scope");$statsQuery->execute($bookScopeParams);$catalogueTotal=0;$readyCount=0;
while($statBook=$statsQuery->fetch(PDO::FETCH_ASSOC)){$catalogueTotal++;$gutenbergId=filter_var($statBook['gutenberg_id']??null,FILTER_VALIDATE_INT);if(($statBook['source']==='gutenberg'&&$gutenbergId!==false&&$gutenbergId>0&&gutenberg_cache_ready((int)$gutenbergId))||readable_pdf_path($statBook['fichier_pdf']??null)!==null)$readyCount++;}
$categoryCountQuery=$pdo->prepare("SELECT COUNT(DISTINCT NULLIF(l.categorie,'')) FROM livres l WHERE 1=1 $scope");$categoryCountQuery->execute($bookScopeParams);$categoryCount=(int)$categoryCountQuery->fetchColumn();
$recentQuery=$pdo->prepare("SELECT l.id,l.titre,l.auteur,l.couverture,l.couverture_url,l.cover_source,l.source,l.gutenberg_id,l.fichier_pdf,r.page,r.mis_a_jour FROM lectures r JOIN livres l ON l.id=r.livre_id WHERE r.utilisateur_id=? $scope ORDER BY r.mis_a_jour DESC LIMIT 4");
$recentQuery->execute(array_merge([current_user_id()],$bookScopeParams));$recentReads=$recentQuery->fetchAll();
foreach($recentReads as &$recentBook){$pageCount=0;$gutenbergId=(int)($recentBook['gutenberg_id']??0);if($gutenbergId>0&&gutenberg_cache_ready($gutenbergId)){$text=@file_get_contents(APP_ROOT.'/uploads/cache/'.$gutenbergId.'.txt');if(is_string($text)&&$text!=='')$pageCount=max(1,(int)ceil(reading_length($text)/3000));}$recentBook['progress_percent']=$pageCount?min(100,(int)floor((int)$recentBook['page']/$pageCount*100)):0;}
unset($recentBook);
$discoverQuery=$pdo->prepare("SELECT l.* FROM livres l WHERE 1=1 $scope ORDER BY RAND() LIMIT 4");$discoverQuery->execute($bookScopeParams);$discoverBooks=$discoverQuery->fetchAll();
$quickFilters=[['label'=>'Français','langue'=>'fr','categorie'=>$category],['label'=>'Anglais','langue'=>'en','categorie'=>$category],['label'=>'Romans','langue'=>$language,'categorie'=>'Roman'],['label'=>'Théâtre','langue'=>$language,'categorie'=>'Théâtre'],['label'=>'Poésie','langue'=>$language,'categorie'=>'Poésie'],['label'=>'Aventure','langue'=>$language,'categorie'=>'Aventure']];
?>
<style>.topbar{display:none}</style>
<section class="cover-refresh" id="cover-refresh" data-token="<?= e(csrf_token()) ?>" data-ids="<?= e(json_encode($missingCoverIds)) ?>" data-total="<?= $missingCoverTotal ?>" hidden aria-hidden="true">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><strong>Couvertures</strong><span class="text-secondary ms-2" id="cover-progress" aria-live="polite"><?= $missingCoverTotal ?> livre(s) sans couverture</span></div><button class="btn btn-outline-success" type="button" id="cover-refresh-button"><i class="bi bi-arrow-clockwise me-1"></i>Actualiser les couvertures</button></div>
<div class="progress mt-2 cover-progress-bar" id="cover-progress-bar" hidden><div class="progress-bar bg-success" role="progressbar" style="width:0%"></div></div><div class="cover-skeleton mt-2" id="cover-skeleton" hidden aria-hidden="true"></div></section>
<?php if($openLibraryError): ?><div class="alert alert-info"><?= e($openLibraryError) ?></div><?php endif; ?>
<?php if($addError): ?><div class="alert alert-danger"><?= e($addError) ?></div><?php endif; ?>
<section class="catalogue-hero">
<div class="catalogue-hero-content"><span class="catalogue-hero-eyebrow">VOTRE COLLECTION</span><h1>Catalogue des livres</h1><p>Gérez vos livres, vos emprunts et vos lectures.</p>
<form class="catalogue-hero-search" method="get"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher un livre ou un auteur" aria-label="Rechercher un livre ou un auteur"><input type="hidden" name="view" value="<?= e($view) ?>"><?php if($language!=='tous'): ?><input type="hidden" name="langue" value="<?= e($language) ?>"><?php endif; ?><?php if($category!==''): ?><input type="hidden" name="categorie" value="<?= e($category) ?>"><?php endif; ?><button type="submit"><i class="bi bi-search me-1"></i>Rechercher</button></form>
<nav class="catalogue-quick-filters" aria-label="Raccourcis de recherche"><?php foreach($quickFilters as $filter): $filterQuery=['q'=>$search,'view'=>$view,'langue'=>$filter['langue'],'categorie'=>$filter['categorie']]; ?><a href="?<?= e(http_build_query($filterQuery)) ?>"><?= e($filter['label']) ?></a><?php endforeach; ?></nav></div>
<div class="catalogue-hero-stats" aria-label="Statistiques du catalogue"><?php foreach([['value'=>$catalogueTotal,'label'=>'Livres','icon'=>'bi-book'],['value'=>$readyCount,'label'=>'Prêts à lire','icon'=>'bi-book-half'],['value'=>$categoryCount,'label'=>'Catégories','icon'=>'bi-tags']] as $stat): ?><div class="catalogue-hero-stat"><i class="bi <?= e($stat['icon']) ?>" aria-hidden="true"></i><strong data-count="<?= (int)$stat['value'] ?>"><?= (int)$stat['value'] ?></strong><span><?= e($stat['label']) ?></span></div><?php endforeach; ?></div>
</section>
<?php if($recentReads): ?><section class="reading-strip"><h2>Continuer la lecture</h2><div class="reading-strip-grid"><?php foreach($recentReads as $book): ?><a class="reading-strip-book" href="<?= BASE_URL ?>/livres/lire.php?id=<?= (int)$book['id'] ?>"><?= book_cover_markup($book,'cover-thumb','Couverture de '.$book['titre']) ?><span class="reading-strip-info"><strong><?= e($book['titre']) ?></strong><span>Page <?= (int)$book['page'] ?></span><span class="reading-strip-progress" role="progressbar" aria-label="Progression de <?= e($book['titre']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$book['progress_percent'] ?>"><span style="width:<?= (int)$book['progress_percent'] ?>%"></span></span></span></a><?php endforeach; ?></div></section><?php else: ?><section class="reading-strip"><h2>À découvrir</h2><div class="reading-strip-grid"><?php foreach($discoverBooks as $book): ?><a class="reading-strip-book" href="<?= BASE_URL ?>/livres/show.php?id=<?= (int)$book['id'] ?>"><?= book_cover_markup($book,'cover-thumb','Couverture de '.$book['titre']) ?><span class="reading-strip-info"><strong><?= e($book['titre']) ?></strong><span><?= e($book['auteur']) ?></span></span></a><?php endforeach; ?></div></section><?php endif; ?>
<div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mb-3"><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-success" href="<?= BASE_URL ?>/livres/importer.php"><i class="bi bi-search me-1"></i>Rechercher un livre</a><a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/livres/export.php"><i class="bi bi-download me-1"></i>CSV</a><?php $viewQuery=['q'=>$search,'view'=>$otherView,'langue'=>$language,'categorie'=>$category]; ?><a class="btn btn-outline-secondary" href="?<?= e(http_build_query($viewQuery)) ?>"><i class="bi bi-<?= $view==='grid'?'list':'grid' ?> me-1"></i><?= $view==='grid'?'Vue tableau':'Vue grille' ?></a></div></div>
<?php if($view==='table'): ?><section class="panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Livre</th><th>Auteur</th><th class="hide-mobile">Catégorie</th><th class="hide-mobile">Année</th><th class="hide-mobile">Ex.</th><?php if(is_admin()): ?><th class="hide-mobile">Bibliothécaire</th><?php endif; ?><th>Actions</th></tr></thead><tbody>
<?php foreach($books as $book): $publicVersion=(($book['source']==='gutenberg'&&(int)$book['gutenberg_id']>0)||readable_pdf_path($book['fichier_pdf']??null)!==null); $cacheReady=$book['source']==='gutenberg'&&gutenberg_cache_ready((int)$book['gutenberg_id']); $canManage=is_admin()||($book['source']!=='gutenberg'&&(int)$book['user_id']===current_user_id()); ?><tr><td><div class="book-line"><?= book_cover_markup($book,'cover-thumb') ?><span><a class="book-title" href="<?= BASE_URL ?>/livres/show.php?id=<?= (int)$book['id'] ?>"><?= e($book['titre']) ?></a><?php if($publicVersion): ?><small class="d-block"><span class="badge badge-public">Domaine public</span></small><?php endif; ?><?php if($book['source']==='gutenberg'): ?><small class="d-block"><span class="badge <?= $cacheReady?'badge-ready':'badge-loading' ?>"><?= $cacheReady?'Prêt à lire':'Chargement...' ?></span></small><?php endif; ?><small class="d-block text-secondary"><?= e($book['isbn']?:'ISBN non renseigné') ?></small></span></div></td><td><?= e($book['auteur']) ?></td><td class="hide-mobile"><?= category_badge_markup((string)$book['categorie']) ?></td><td class="hide-mobile"><?= e((string)$book['annee']) ?></td><td class="hide-mobile"><?= (int)$book['exemplaires'] ?></td><?php if(is_admin()): ?><td class="hide-mobile"><?= e($book['bibliothecaire']) ?></td><?php endif; ?>
<td class="text-nowrap"><?php if($publicVersion): ?><a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>/livres/lire.php?id=<?= (int)$book['id'] ?>" aria-label="Lire en ligne"><i class="bi bi-book-half"></i></a><?php else: ?><button class="btn btn-sm btn-outline-secondary" disabled title="Aucune version lisible disponible" aria-label="Aucune version lisible disponible"><i class="bi bi-book-half"></i></button><?php endif; ?> <a class="btn btn-sm btn-outline-secondary btn-action-view" href="<?= BASE_URL ?>/livres/show.php?id=<?= (int)$book['id'] ?>" aria-label="Détails"><i class="bi bi-eye"></i></a><?php if($canManage): ?> <a class="btn btn-sm btn-outline-secondary btn-action-edit" href="<?= BASE_URL ?>/livres/edit.php?id=<?= (int)$book['id'] ?>" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
<form class="d-inline" method="post" action="<?= BASE_URL ?>/livres/delete.php" onsubmit="return confirm('Supprimer ce livre et ses emprunts ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$book['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action-delete" aria-label="Supprimer"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$books): ?><tr><td colspan="<?= is_admin()?7:6 ?>" class="empty-state">Aucun livre trouvé.</td></tr><?php endif; ?></tbody></table></div></section>
<?php else: ?><div class="row g-3"><?php foreach($books as $book): $publicVersion=(($book['source']==='gutenberg'&&(int)$book['gutenberg_id']>0)||readable_pdf_path($book['fichier_pdf']??null)!==null); $cacheReady=$book['source']==='gutenberg'&&gutenberg_cache_ready((int)$book['gutenberg_id']); $canManage=is_admin()||($book['source']!=='gutenberg'&&(int)$book['user_id']===current_user_id()); ?><div class="col-6 col-md-4 col-xl-3"><article class="book-card"><a href="<?= BASE_URL ?>/livres/show.php?id=<?= (int)$book['id'] ?>"><?= book_cover_markup($book,'book-card-cover','Couverture de '.$book['titre']) ?></a><div class="book-card-body"><h2><a href="<?= BASE_URL ?>/livres/show.php?id=<?= (int)$book['id'] ?>"><?= e($book['titre']) ?></a></h2><p><?= e($book['auteur']) ?></p><?php if($publicVersion): ?><span class="badge badge-public">Domaine public</span><?php endif; ?><?php if($book['source']==='gutenberg'): ?> <span class="badge <?= $cacheReady?'badge-ready':'badge-loading' ?>"><?= $cacheReady?'Prêt à lire':'Chargement...' ?></span><?php endif; ?> <?= category_badge_markup((string)$book['categorie']) ?><div class="d-flex flex-wrap gap-1 mt-3"><?php if($publicVersion): ?><a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>/livres/lire.php?id=<?= (int)$book['id'] ?>">Lire en ligne</a><?php else: ?><button class="btn btn-sm btn-outline-secondary" disabled>Lecture indisponible</button><?php endif; ?><?php if($canManage): ?><a class="btn btn-sm btn-outline-secondary btn-action-edit" href="<?= BASE_URL ?>/livres/edit.php?id=<?= (int)$book['id'] ?>">Modifier</a><form method="post" action="<?= BASE_URL ?>/livres/delete.php" onsubmit="return confirm('Supprimer ce livre et ses emprunts ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$book['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action-delete">Supprimer</button></form><?php endif; ?><a class="btn btn-sm btn-outline-success btn-action-view" href="<?= BASE_URL ?>/livres/show.php?id=<?= (int)$book['id'] ?>">Détails</a></div></div></article></div><?php endforeach; ?><?php if(!$books): ?><div class="col-12"><section class="panel empty-state">Aucun livre trouvé.</section></div><?php endif; ?></div><?php endif; ?>
<?php if($total>$limit): ?><nav class="mt-3"><ul class="pagination pagination-sm"><?php for($i=1;$i<=ceil($total/$limit);$i++): $pageQuery=['q'=>$search,'view'=>$view,'langue'=>$language,'categorie'=>$category,'page'=>$i]; ?><li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?<?= e(http_build_query($pageQuery)) ?>"><?= $i ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
<script>
(function(){
 const box=document.getElementById('cover-refresh');
 const button=document.getElementById('cover-refresh-button');
 const label=document.getElementById('cover-progress');
 const progress=document.getElementById('cover-progress-bar');
 const bar=progress.querySelector('.progress-bar');
 const skeleton=document.getElementById('cover-skeleton');
 const total=Number(box.dataset.total)||0;
 const ids=JSON.parse(box.dataset.ids||'[]');
 let running=false;
 const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
 if(!total)label.textContent='Toutes les couvertures sont à jour.';
 async function run(){
  if(running||!ids.length)return;
  running=true;button.disabled=true;progress.hidden=false;skeleton.hidden=false;
  let processed=0,found=0,failed=0;
  for(const id of ids){
   try{
    const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),18000);
    let response;
    try{response=await fetch('<?= BASE_URL ?>/livres/couvertures.php',{method:'POST',credentials:'same-origin',signal:controller.signal,headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams({csrf:box.dataset.token,id:String(id)})});}finally{clearTimeout(timeout);}
    const result=await response.json();
    if(!response.ok||!result.ok)throw new Error(result.error||'Couverture indisponible.');
    if(result.found){
     found++;
     if(result.cover_url)document.querySelectorAll('.book-cover[data-book-id="'+id+'"]').forEach(cover=>{
      let image=cover.querySelector('img');
      if(!image){image=document.createElement('img');image.alt=cover.getAttribute('aria-label')||'';image.loading='lazy';cover.appendChild(image);}
      const initial=cover.querySelector('.book-cover-initial');
      image.onerror=()=>{image.hidden=true;if(initial)initial.hidden=false;};
      image.hidden=false;image.src=result.cover_url;
      if(initial)initial.hidden=true;
     });
    }
   }catch(error){failed++;}
   processed++;
   label.textContent='Couvertures '+processed+'/'+total+(found?' · '+found+' trouvée(s)':'')+(failed?' · '+failed+' échec(s)':'');
   bar.style.width=Math.floor(processed/total*100)+'%';
   if(processed<total)await pause(1000);
  }
  skeleton.hidden=true;button.disabled=false;running=false;
  if(!total)label.textContent='Toutes les couvertures sont à jour.';
  else label.textContent='Couvertures '+processed+'/'+total+' · '+found+' trouvée(s)'+(failed?' · '+failed+' échec(s)':'');
 }
 button.addEventListener('click',run);
 if(total)run();
})();
</script>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
