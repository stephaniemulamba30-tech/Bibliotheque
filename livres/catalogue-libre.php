<?php // livres/catalogue-libre.php
$pageTitle='Bibliothèque libre';
require_once dirname(__DIR__).'/includes/header.php';
require_once dirname(__DIR__).'/includes/reading.php';
require_once __DIR__.'/classiques.php';

$classics=classiques_catalogue();
$gutenbergIds=array_values(array_unique(array_map(static fn(array $book): int=>(int)$book['gutenberg_id'],$classics)));
$idPlaceholders=implode(',',array_fill(0,count($gutenbergIds),'?'));
$users=is_admin()?$pdo->query("SELECT id,nom FROM utilisateurs WHERE role='bibliothecaire' ORDER BY nom")->fetchAll():[];
$categories=$pdo->query('SELECT nom FROM categories ORDER BY nom LIMIT 200')->fetchAll(PDO::FETCH_COLUMN);
$language=is_string($_REQUEST['langue']??null)&&in_array($_REQUEST['langue'],['fr','en','tous'],true)?$_REQUEST['langue']:'tous';
$category=is_string($_REQUEST['categorie']??null)?text_truncate(trim($_REQUEST['categorie']),100):'';
$search=trim(is_string($_GET['q']??null)?$_GET['q']:'');
$ownerValue=filter_var($_REQUEST['user_id']??null,FILTER_VALIDATE_INT);
$owner=is_admin()?($ownerValue===false?0:(int)$ownerValue):current_user_id();
$validOwner=!is_admin()||count(array_filter($users,fn($user)=>(int)$user['id']===$owner))>0;
$importedTotal=(int)$pdo->query("SELECT COUNT(*) FROM livres WHERE source='gutenberg'")->fetchColumn();
$classicCountQuery=$pdo->prepare("SELECT COUNT(*) FROM livres WHERE source='gutenberg' AND gutenberg_id IN ($idPlaceholders)");
$classicCountQuery->execute($gutenbergIds);$classicImportedTotal=(int)$classicCountQuery->fetchColumn();
$realCoverQuery=$pdo->prepare("SELECT COUNT(*) FROM livres WHERE source='gutenberg' AND gutenberg_id IN ($idPlaceholders) AND cover_source IN ('openlibrary','googlebooks','wikimedia','gutenberg','local') AND COALESCE(couverture,'')<>''");
$realCoverQuery->execute($gutenbergIds);$realCoverCount=(int)$realCoverQuery->fetchColumn();
$fallbackQuery=$pdo->prepare("SELECT id,titre,auteur FROM livres WHERE source='gutenberg' AND gutenberg_id IN ($idPlaceholders) AND cover_source='css' ORDER BY titre");
$fallbackQuery->execute($gutenbergIds);$fallbackBooks=$fallbackQuery->fetchAll();
$pendingQuery=$pdo->prepare("SELECT id,titre,auteur FROM livres WHERE source='gutenberg' AND gutenberg_id IN ($idPlaceholders) AND (couverture IS NULL OR couverture='') AND (couverture_url IS NULL OR couverture_url='') AND COALESCE(cover_source,'')='' ORDER BY gutenberg_id");
$pendingQuery->execute($gutenbergIds);$pendingBooks=$pendingQuery->fetchAll();
$heroTotal=$importedTotal;
$heroReady=0;
$readyQuery=$pdo->query("SELECT gutenberg_id FROM livres WHERE source='gutenberg'");
foreach($readyQuery->fetchAll(PDO::FETCH_COLUMN) as $gutenbergId){if(gutenberg_cache_ready((int)$gutenbergId))$heroReady++;}
$heroCategories=(int)$pdo->query("SELECT COUNT(DISTINCT categorie) FROM livres WHERE source='gutenberg' AND categorie<>''")->fetchColumn();
$booksQuery=$pdo->prepare("SELECT id,titre,auteur,categorie,langue,couverture,couverture_url,cover_source FROM livres WHERE source='gutenberg' AND (?='tous' OR langue=?) AND (?='' OR categorie LIKE ?) AND (?='' OR titre LIKE ? OR auteur LIKE ?) ORDER BY (categorie='Classiques') DESC,created_at DESC LIMIT 20");
$booksQuery->execute([$language,$language,$category,'%'.$category.'%',$search,'%'.$search.'%','%'.$search.'%']);$list=$booksQuery->fetchAll();
$readingScope=book_scope('l');
$recentQuery=$pdo->prepare("SELECT l.id,l.titre,l.auteur,l.couverture,l.couverture_url,l.cover_source,l.source,l.gutenberg_id,l.fichier_pdf,r.page,r.mis_a_jour FROM lectures r JOIN livres l ON l.id=r.livre_id WHERE r.utilisateur_id=? {$readingScope[0]} ORDER BY r.mis_a_jour DESC LIMIT 4");
$recentQuery->execute(array_merge([current_user_id()],$readingScope[1]));$recentReads=$recentQuery->fetchAll();
foreach($recentReads as &$recentBook){
 $pageCount=0;$gutenbergId=(int)($recentBook['gutenberg_id']??0);
 if($gutenbergId>0&&gutenberg_cache_ready($gutenbergId)){
  $text=@file_get_contents(APP_ROOT.'/uploads/cache/'.$gutenbergId.'.txt');
  if(is_string($text)&&$text!=='')$pageCount=max(1,(int)ceil(reading_length($text)/3000));
 }
 $recentBook['progress_percent']=$pageCount?min(100,(int)floor((int)$recentBook['page']/$pageCount*100)):0;
}
unset($recentBook);
$discoverQuery=$pdo->query("SELECT id,titre,auteur,couverture,couverture_url,cover_source FROM livres WHERE source='gutenberg' ORDER BY RAND() LIMIT 4");
$discoverBooks=$discoverQuery->fetchAll();
$quickFilters=[
 ['label'=>'Français','langue'=>'fr','categorie'=>$category],
 ['label'=>'Anglais','langue'=>'en','categorie'=>$category],
 ['label'=>'Romans','langue'=>$language,'categorie'=>'Roman'],
 ['label'=>'Théâtre','langue'=>$language,'categorie'=>'Théâtre'],
 ['label'=>'Poésie','langue'=>$language,'categorie'=>'Poésie'],
 ['label'=>'Aventure','langue'=>$language,'categorie'=>'Aventure'],
];
$canImport=$validOwner&&$owner>0;
?>
<style>.topbar{display:none}</style>
<section class="cover-refresh" id="cover-refresh" data-token="<?= e(csrf_token()) ?>" data-pending="<?= e(json_encode($pendingBooks,JSON_UNESCAPED_UNICODE)) ?>" data-fallbacks="<?= e(json_encode($fallbackBooks,JSON_UNESCAPED_UNICODE)) ?>" data-real="<?= $realCoverCount ?>" data-imported="<?= $classicImportedTotal ?>" data-total="<?= count($classics) ?>" hidden aria-hidden="true">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><strong>Couvertures</strong><span class="text-secondary ms-2" id="cover-progress" aria-live="polite"><?php if($classicImportedTotal<count($classics)): ?>Importez d’abord les classiques (<?= $classicImportedTotal ?>/<?= count($classics) ?>).<?php else: ?>Couvertures réelles <?= $realCoverCount ?>/<?= count($classics) ?>.<?php endif; ?></span></div><button class="btn btn-outline" type="button" id="cover-refresh-button" <?= $classicImportedTotal<count($classics)?'disabled':'' ?>><i class="bi bi-arrow-clockwise me-1"></i>Actualiser les couvertures</button></div>
<div class="progress mt-2 cover-progress-bar" id="cover-progress-bar" hidden><div class="progress-bar bg-primary" role="progressbar" style="width:0%"></div></div><div class="cover-skeleton mt-2" id="cover-skeleton" hidden aria-hidden="true"></div>
<div class="mt-3" id="cover-report" <?= $fallbackBooks?'':'hidden' ?>><strong>Sans couverture réelle — jaquette CSS utilisée</strong><ul class="mb-0 mt-1" id="cover-report-list"><?php foreach($fallbackBooks as $book): ?><li><?= e($book['titre']) ?> — <?= e($book['auteur']) ?></li><?php endforeach; ?></ul></div>
<ul class="mt-2 mb-0 text-danger" id="cover-errors" hidden></ul></section>
<section class="catalogue-hero">
<div class="catalogue-hero-content"><span class="catalogue-hero-eyebrow">LECTURE EN ACCÈS LIBRE</span><h1>Bibliothèque libre</h1><p>Des centaines de classiques du domaine public, à lire gratuitement en ligne.</p>
<form class="catalogue-hero-search" method="get"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher un livre ou un auteur" aria-label="Rechercher un livre ou un auteur"><?php if($language!=='tous'): ?><input type="hidden" name="langue" value="<?= e($language) ?>"><?php endif; ?><?php if($category!==''): ?><input type="hidden" name="categorie" value="<?= e($category) ?>"><?php endif; ?><?php if(is_admin()&&$owner>0): ?><input type="hidden" name="user_id" value="<?= $owner ?>"><?php endif; ?><button type="submit"><i class="bi bi-search me-1"></i>Rechercher</button></form>
<nav class="catalogue-quick-filters" aria-label="Raccourcis de recherche"><?php foreach($quickFilters as $filter): $filterQuery=['q'=>$search,'langue'=>$filter['langue'],'categorie'=>$filter['categorie']]; if(is_admin()&&$owner>0)$filterQuery['user_id']=$owner; ?><a href="?<?= e(http_build_query($filterQuery)) ?>"><?= e($filter['label']) ?></a><?php endforeach; ?></nav></div>
<div class="catalogue-hero-stats" aria-label="Statistiques de la bibliothèque"><?php foreach([['value'=>$heroTotal,'label'=>'Livres','icon'=>'bi-book'],['value'=>$heroReady,'label'=>'Prêts à lire','icon'=>'bi-book-half'],['value'=>$heroCategories,'label'=>'Catégories','icon'=>'bi-tags']] as $stat): ?><div class="catalogue-hero-stat"><i class="bi <?= e($stat['icon']) ?>" aria-hidden="true"></i><strong data-count="<?= (int)$stat['value'] ?>"><?= (int)$stat['value'] ?></strong><span><?= e($stat['label']) ?></span></div><?php endforeach; ?></div>
</section>
<?php if($recentReads): ?><section class="reading-strip"><h2>Continuer la lecture</h2><div class="reading-strip-grid"><?php foreach($recentReads as $book): ?><a class="reading-strip-book" href="<?= BASE_URL ?>/livres/lire.php?id=<?= (int)$book['id'] ?>"><?= book_cover_markup($book,'cover-thumb','Couverture de '.$book['titre']) ?><span class="reading-strip-info"><strong><?= e($book['titre']) ?></strong><span>Page <?= (int)$book['page'] ?></span><span class="reading-strip-progress" role="progressbar" aria-label="Progression de <?= e($book['titre']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$book['progress_percent'] ?>"><span style="width:<?= (int)$book['progress_percent'] ?>%"></span></span></span></a><?php endforeach; ?></div></section><?php else: ?><section class="reading-strip"><h2>À découvrir</h2><div class="reading-strip-grid"><?php foreach($discoverBooks as $book): ?><a class="reading-strip-book" href="<?= BASE_URL ?>/livres/lire.php?id=<?= (int)$book['id'] ?>"><?= book_cover_markup($book,'cover-thumb','Couverture de '.$book['titre']) ?><span class="reading-strip-info"><strong><?= e($book['titre']) ?></strong><span><?= e($book['auteur']) ?></span></span></a><?php endforeach; ?></div></section><?php endif; ?>
<section class="panel mb-3">
<p class="text-secondary">Explorez des livres du domaine public et ajoutez-les à votre bibliothèque.</p>
<form method="get" class="row g-2 align-items-end">
<?php if($search!==''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
<div class="col-sm-4"><label class="form-label" for="catalogue-language">Langue</label><select class="form-select" id="catalogue-language" name="langue"><option value="tous" <?= $language==='tous'?'selected':'' ?>>Toutes</option><option value="fr" <?= $language==='fr'?'selected':'' ?>>Français</option><option value="en" <?= $language==='en'?'selected':'' ?>>Anglais</option></select></div>
<div class="col-sm-4"><label class="form-label" for="catalogue-category">Catégorie</label><input class="form-control" id="catalogue-category" name="categorie" list="catalogue-categories" placeholder="Toutes les catégories" value="<?= e($category) ?>"><datalist id="catalogue-categories"><?php foreach($categories as $name): ?><option value="<?= e($name) ?>"><?php endforeach; ?></datalist></div>
<?php if(is_admin()): ?><div class="col-sm-4"><label class="form-label" for="catalogue-owner">Bibliothécaire propriétaire</label><select class="form-select" id="catalogue-owner" name="user_id" required><option value="">Choisir</option><?php foreach($users as $user): ?><option value="<?= (int)$user['id'] ?>" <?= $owner===(int)$user['id']?'selected':'' ?>><?= e($user['nom']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-12"><button class="btn btn-outline-success">Appliquer les filtres</button></div></form></section>
<div class="d-flex flex-wrap gap-2 mb-3">
<?php if($canImport): ?><form id="classics-import-form" action="<?= BASE_URL ?>/livres/classiques.php" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="import"><?php if(is_admin()): ?><input type="hidden" name="user_id" value="<?= $owner ?>"><?php endif; ?><button class="btn btn-primary"><i class="bi bi-cloud-download me-1"></i>Importer les 100 classiques</button></form><?php else: ?><span class="text-secondary">Sélectionnez un bibliothécaire pour importer.</span><?php endif; ?>
<span class="badge text-bg-light align-self-center"><?= $classicImportedTotal ?>/<?= count($classics) ?> classiques importés · <?= $importedTotal ?> livre(s) libre(s) au total</span><span class="text-secondary align-self-center" id="classics-import-status" role="status"></span></div>
<section class="panel"><h2 class="panel-title mb-3">Derniers livres libres ajoutés</h2><?php if(!$list): ?><p class="empty-state mb-0">Aucun livre du domaine public importé pour ces filtres.</p><?php else: ?><div class="row g-3"><?php foreach($list as $book): ?><div class="col-6 col-md-4 col-xl-3"><article class="book-card h-100">
<?= book_cover_markup($book,'book-card-cover','Couverture de '.$book['titre']) ?>
<div class="book-card-body"><h3><?= e($book['titre']) ?></h3><p><?= e($book['auteur']) ?></p><?= category_badge_markup((string)$book['categorie']) ?> <span class="badge badge-language"><?= e(strtoupper($book['langue']??'')) ?></span><a class="btn btn-sm btn-outline w-100 mt-3" href="<?= BASE_URL ?>/livres/lire.php?id=<?= (int)$book['id'] ?>">Lire en ligne</a></div></article></div><?php endforeach; ?></div><?php endif; ?></section>
<script>
(function(){
 const box=document.getElementById('cover-refresh');
 const button=document.getElementById('cover-refresh-button');
 const label=document.getElementById('cover-progress');
 const progress=document.getElementById('cover-progress-bar');
 const bar=progress.querySelector('.progress-bar');
 const skeleton=document.getElementById('cover-skeleton');
 const report=document.getElementById('cover-report');
 const reportList=document.getElementById('cover-report-list');
 const errors=document.getElementById('cover-errors');
 const pending=new Map(JSON.parse(box.dataset.pending||'[]').map(book=>[Number(book.id),book]));
 const fallbacks=new Map(JSON.parse(box.dataset.fallbacks||'[]').map(book=>[Number(book.id),book]));
 let realCount=Number(box.dataset.real)||0;
 let fallbackCount=fallbacks.size;
 const imported=Number(box.dataset.imported)||0;
 const total=Number(box.dataset.total)||0;
 let running=false;
 const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
 function updateSummary(extra){
  if(imported<total){label.textContent='Importez d’abord les classiques ('+imported+'/'+total+').';return;}
  label.textContent='Couvertures réelles '+realCount+'/'+total+' · '+fallbackCount+' jaquette(s) CSS'+(extra?' · '+extra:'');
  button.disabled=running||(!pending.size&&!fallbacks.size);
 }
 function addFallback(book,index){
  pending.delete(Number(book.id));
  if(!fallbacks.has(Number(book.id)))fallbackCount++;
  fallbacks.set(Number(book.id),book);
  const coverIndex=Math.max(0,Math.min(5,Number(index)||0));
  document.querySelectorAll('.book-cover[data-book-id="'+Number(book.id)+'"]').forEach(cover=>{
   cover.classList.add('book-cover-css','book-cover-css--'+coverIndex);
   const initial=cover.querySelector('.book-cover-initial');
   if(initial){initial.textContent=(book.titre||'?').trim().charAt(0).toLocaleUpperCase('fr');initial.hidden=false;}
   if(!cover.querySelector('.book-cover-css-copy')&&cover.classList.contains('book-card-cover')){
    const copy=document.createElement('span');copy.className='book-cover-css-copy';
    const title=document.createElement('strong');title.textContent=book.titre||'';
    const author=document.createElement('small');author.textContent=book.auteur||'';
    copy.append(title,author);cover.appendChild(copy);
   }
  });
  report.hidden=false;
  if(!Array.from(reportList.children).some(item=>item.dataset.bookId===String(book.id))){
   const item=document.createElement('li');item.dataset.bookId=String(book.id);item.textContent=(book.titre||'')+' — '+(book.auteur||'');reportList.appendChild(item);
  }
 }
 function addCover(book,result){
  pending.delete(Number(book.id));
  if(fallbacks.delete(Number(book.id)))fallbackCount--;
  if(!result.skipped)realCount++;
  document.querySelectorAll('.book-cover[data-book-id="'+Number(book.id)+'"]').forEach(cover=>{
   cover.classList.remove('book-cover-css');
   Array.from(cover.classList).filter(name=>name.startsWith('book-cover-css--')).forEach(name=>cover.classList.remove(name));
   let image=cover.querySelector('img');
   if(!image){image=document.createElement('img');image.alt=cover.getAttribute('aria-label')||'';image.loading='lazy';cover.appendChild(image);}
   const initial=cover.querySelector('.book-cover-initial');
   image.onerror=()=>{image.hidden=true;if(initial)initial.hidden=false;};
   image.hidden=false;image.src=result.cover_url;
   if(initial)initial.hidden=true;
  });
  const reportItem=reportList.querySelector('[data-book-id="'+Number(book.id)+'"]');
  if(reportItem)reportItem.remove();
  report.hidden=reportList.children.length===0;
 }
 async function run(books){
  if(running||!books.length)return;
  running=true;button.disabled=true;progress.hidden=false;skeleton.hidden=false;
  errors.hidden=true;errors.replaceChildren();
  let processed=0,failed=0;
  for(const book of books){
   try{
    const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),100000);
    let response;
    try{response=await fetch(<?= json_encode(BASE_URL.'/livres/couvertures.php') ?>,{method:'POST',credentials:'same-origin',signal:controller.signal,headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams({csrf:box.dataset.token,id:String(book.id)})});}finally{clearTimeout(timeout);}
    const result=await response.json();
    if(!response.ok||!result.ok)throw new Error(result.error||'Couverture indisponible.');
    if(result.found&&result.cover_url)addCover(book,result);
    else if(result.fallback)addFallback(book,result.cover_index);
   }catch(error){
    failed++;
    errors.hidden=false;
    const item=document.createElement('li');item.textContent=(book.titre||'Livre '+book.id)+': '+error.message;errors.appendChild(item);
   }
   processed++;label.textContent='Couvertures réelles '+realCount+'/'+total+' · '+processed+'/'+books.length+' traitée(s)';
   bar.style.width=Math.floor(processed/books.length*100)+'%';
   if(processed<books.length)await pause(1000);
  }
  skeleton.hidden=true;running=false;updateSummary(failed?failed+' échec(s) à réessayer':'');
 }
 button.addEventListener('click',()=>run([...pending.values(),...fallbacks.values()]));
 const importForm=document.getElementById('classics-import-form');
 const importStatus=document.getElementById('classics-import-status');
 if(importForm)importForm.addEventListener('submit',async event=>{
  event.preventDefault();const submit=importForm.querySelector('button');submit.disabled=true;importStatus.textContent='Import en cours…';
  try{
   const response=await fetch(importForm.action,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams(new FormData(importForm))});
   const result=await response.json();
   if(!response.ok||!result.ok)throw new Error(result.error||'Import impossible.');
   importStatus.textContent=result.added+' ajouté(s), '+result.updated+' mis à jour, '+result.deleted+' ancien(s) livre(s) sans couverture supprimé(s).';
   setTimeout(()=>location.reload(),900);
  }catch(error){importStatus.textContent=error.message;submit.disabled=false;}
 });
 if(pending.size)run([...pending.values()]);
 else updateSummary();
})();
</script>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
