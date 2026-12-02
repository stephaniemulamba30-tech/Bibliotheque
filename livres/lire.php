<?php // livres/lire.php
$pageTitle='Lecture en ligne';
require_once dirname(__DIR__).'/includes/header.php';
require_once dirname(__DIR__).'/includes/reading.php';
@set_time_limit(150);
$idValue=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);$id=$idValue===false?0:(int)$idValue;
[$scope,$params]=book_scope();$find=$pdo->prepare("SELECT l.* FROM livres l WHERE l.id=? $scope");$find->execute(array_merge([$id],$params));$book=$find->fetch();
if(!$book){http_response_code(404);exit('Livre introuvable ou accès refusé.');}
$themeValue=is_string($_GET['theme']??null)?$_GET['theme']:'clair';$theme=in_array($themeValue,['clair','sombre','sepia'],true)?$themeValue:'clair';
$sizeValue=filter_var($_GET['taille']??18,FILTER_VALIDATE_INT);$fontSize=max(14,min(28,$sizeValue===false?18:$sizeValue));
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$target=filter_var($_POST['page']??null,FILTER_VALIDATE_INT);
 if(($_POST['action']??'')!=='save_page'||$target===false||$target<1||$target>100000){http_response_code(400);exit('Page de lecture invalide.');}
 $save=$pdo->prepare('INSERT INTO lectures (utilisateur_id,livre_id,page) VALUES (?,?,?) ON DUPLICATE KEY UPDATE page=VALUES(page)');
 $save->execute([current_user_id(),$id,(int)$target]);
 go('/livres/lire.php?id='.$id.'&theme='.$theme.'&taille='.$fontSize);
}
$progress=$pdo->prepare('SELECT page FROM lectures WHERE utilisateur_id=? AND livre_id=?');$progress->execute([current_user_id(),$id]);$savedPage=max(1,(int)($progress->fetchColumn()?:1));
$resolution=resolve_reading_source($book);$source=$resolution['source'];$text='';$sourceMessage='';
if(($source['type']??'')==='gutenberg'){
 $gutenbergId=(int)($source['gutenberg_id']??0);
 try{
  if($gutenbergId<1)throw new RuntimeException('Identifiant Project Gutenberg indisponible.');
  $loaded=load_gutenberg_text($gutenbergId,(string)$book['titre'],(string)$book['auteur'],(string)($book['langue']??''));$text=$loaded['text'];$source['url']=$loaded['url'];$source['label']=$loaded['source'];
  if(!$loaded['cached'])$sourceMessage='Le texte est affiché, mais le cache local n’a pas pu être écrit.';
 }catch(RuntimeException $exception){
  $sourceMessage='Ce livre sera disponible dès que la source répondra, il est mis en file d’attente';
  $source=['type'=>'gutenberg_queued','gutenberg_id'=>$gutenbergId];
 }
}
$pageCount=$text!==''?max(1,(int)ceil(reading_length($text)/3000)):0;
$page=$pageCount?min($savedPage,$pageCount):1;
$pageText=$pageCount?reading_slice($text,($page-1)*3000,3000):'';
if($pageCount){$init=$pdo->prepare('INSERT INTO lectures (utilisateur_id,livre_id,page,mis_a_jour) VALUES (?,?,?,CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE page=VALUES(page),mis_a_jour=CURRENT_TIMESTAMP');$init->execute([current_user_id(),$id,$page]);}
if(!$sourceMessage&&($source['type']??'')==='pdf'&&!empty($resolution['offline']))$sourceMessage='Sources en ligne indisponibles : le PDF local est affiché.';
$progressPercent=$pageCount?(int)floor($page/$pageCount*100):0;
$readUrl=BASE_URL.'/livres/lire.php?id='.$id.'&theme='.rawurlencode($theme).'&taille='.$fontSize;
?><div class="reader-zone reading-<?= e($theme) ?>" id="reader-zone"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 reader-toolbar">
<a class="btn btn-light" href="<?= BASE_URL ?>/livres/show.php?id=<?= $id ?>"><i class="bi bi-arrow-left me-1"></i>Retour à la fiche</a>
<div class="d-flex flex-wrap gap-2 align-items-center"><button class="btn btn-outline-secondary" type="button" data-reader-size="-2" aria-label="Réduire la taille">A-</button><button class="btn btn-outline-secondary" type="button" data-reader-size="2" aria-label="Augmenter la taille">A+</button><?php foreach(['clair'=>'Clair','sombre'=>'Sombre','sepia'=>'Sépia'] as $mode=>$label): ?><button class="btn btn-sm <?= $theme===$mode?'btn-success':'btn-outline-secondary' ?>" type="button" data-reader-theme="<?= $mode ?>" aria-pressed="<?= $theme===$mode?'true':'false' ?>"><?= $label ?></button><?php endforeach; ?></div></div>
<header class="reading-heading mb-3"><h2><?= e($book['titre']) ?></h2><p><?= e($book['auteur']) ?></p></header>
<?php if($sourceMessage&&($source['type']??'')!=='gutenberg_queued'): ?><div class="alert alert-warning"><?= e($sourceMessage) ?><?php if(($source['type']??'')==='pdf'): ?> Le PDF local est affiché à la place.<?php endif; ?></div><?php endif; ?>
<?php if($pageCount): ?><section class="reading-surface reading-<?= e($theme) ?>" id="reader"><p class="small text-secondary"><?php if(!empty($source['url'])): ?>Source : <a href="<?= e($source['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($source['label']??'Source du domaine public') ?></a>.<?php else: ?>Texte du domaine public disponible dans le cache local.<?php endif; ?></p><pre class="reading-text" style="font-size:<?= $fontSize ?>px"><?= e($pageText) ?></pre></section>
<div class="reading-navigation mt-3"><form method="post" action="<?= e($readUrl) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="save_page"><input type="hidden" name="page" value="<?= max(1,$page-1) ?>"><button class="btn btn-outline-success" <?= $page<=1?'disabled':'' ?>><i class="bi bi-arrow-left me-1"></i>Précédent</button></form>
<form method="post" action="<?= e($readUrl) ?>" class="reading-page-jump"><?= csrf_field() ?><input type="hidden" name="action" value="save_page"><label for="reading-page-number">Page</label><input id="reading-page-number" class="form-control" type="number" name="page" min="1" max="<?= $pageCount ?>" value="<?= $page ?>" required><span>/ <?= $pageCount ?></span><button class="btn btn-outline-success">Aller</button></form>
<form method="post" action="<?= e($readUrl) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="save_page"><input type="hidden" name="page" value="<?= min($pageCount,$page+1) ?>"><button class="btn btn-success" <?= $page>=$pageCount?'disabled':'' ?>>Suivant<i class="bi bi-arrow-right ms-1"></i></button></form></div>
<div class="progress mt-3" role="progressbar" aria-label="Progression de lecture" aria-valuenow="<?= $progressPercent ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width:<?= $progressPercent ?>%"><?= $progressPercent ?>%</div></div>
<?php elseif(($source['type']??'')==='gutenberg_queued'&&(int)$source['gutenberg_id']>0): ?><section class="reading-surface"><p><?= e($sourceMessage) ?></p><span class="badge text-bg-secondary">Chargement...</span><span id="reading-retry" class="d-none" data-book-id="<?= $id ?>" data-token="<?= e(csrf_token()) ?>"></span></section><script>
(function(){const state=document.getElementById('reading-retry');const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));async function retry(){while(true){await pause(60000);try{const response=await fetch('<?= BASE_URL ?>/livres/precharger.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams({csrf:state.dataset.token,book_id:state.dataset.bookId})});const result=await response.json();if(response.ok&&result.ok&&result.cached){window.location.reload();return;}}catch(error){}}}retry();})();
</script>
<?php elseif(($source['type']??'')==='google'): ?><section class="reading-surface"><div id="google-books-viewer" class="google-books-viewer"></div><p id="google-books-error" class="alert alert-warning mt-3" hidden>Aperçu Google Books temporairement indisponible.<?php if(readable_pdf_path($book['fichier_pdf']??null)): ?> <a href="<?= BASE_URL ?>/livres/pdf.php?id=<?= $id ?>">Ouvrir le PDF local</a>.<?php endif; ?></p><noscript>Activez JavaScript pour afficher l’aperçu officiel Google Books.</noscript></section><script>
(function(){const error=document.getElementById('google-books-error');const timer=setTimeout(()=>{error.hidden=false;const script=document.getElementById('google-books-script');if(script)script.remove();},3000);window.initGoogleBooksPreview=function(){clearTimeout(timer);if(!window.google||!google.books){error.hidden=false;return;}error.hidden=true;google.books.load();google.books.setOnLoadCallback(function(){const viewer=new google.books.DefaultViewer(document.getElementById('google-books-viewer'));viewer.load(<?= json_encode('ISBN:'.$source['isbn'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>);setTimeout(function(){if(!document.querySelector('#google-books-viewer iframe'))error.hidden=false;},3000);});};})();
</script><script id="google-books-script" async src="https://www.google.com/books/jsapi.js" onload="window.initGoogleBooksPreview()" onerror="document.getElementById('google-books-error').hidden=false"></script>
<?php elseif(($source['type']??'')==='pdf'): ?><section class="reading-surface"><iframe class="pdf-viewer" src="<?= BASE_URL ?>/livres/pdf.php?id=<?= $id ?>" title="Lecture du PDF : <?= e($book['titre']) ?>"></iframe></section>
<?php else: ?><div class="alert alert-info">Aucune version lisible légalement disponible. Vérifiez votre connexion Internet ou ajoutez un PDF dont vous détenez les droits.</div><?php endif; ?>
<script>
(function(){
 const zone=document.getElementById('reader-zone');
 const themes=['clair','sombre','sepia'];
 const themeKey='bibliotheque-reader-theme';
 const sizeKey='bibliotheque-reader-size';
 let theme='<?= e($theme) ?>',size=<?= $fontSize ?>;
 try{if(themes.includes(localStorage.getItem(themeKey)))theme=localStorage.getItem(themeKey);size=Math.max(14,Math.min(28,Number(localStorage.getItem(sizeKey))||size));}catch(error){}
 function applyTheme(value){theme=value;themes.forEach(item=>zone.classList.remove('reading-'+item));zone.classList.add('reading-'+theme);zone.querySelectorAll('[data-reader-theme]').forEach(button=>{const active=button.dataset.readerTheme===theme;button.classList.toggle('btn-success',active);button.classList.toggle('btn-outline-secondary',!active);button.setAttribute('aria-pressed',active?'true':'false');});try{localStorage.setItem(themeKey,theme);}catch(error){}}
 function applySize(value){size=Math.max(14,Math.min(28,value));zone.querySelectorAll('.reading-text').forEach(text=>text.style.fontSize=size+'px');try{localStorage.setItem(sizeKey,String(size));}catch(error){}}
 zone.querySelectorAll('[data-reader-theme]').forEach(button=>button.addEventListener('click',()=>applyTheme(button.dataset.readerTheme)));
 zone.querySelectorAll('[data-reader-size]').forEach(button=>button.addEventListener('click',()=>applySize(size+Number(button.dataset.readerSize))));
 applyTheme(theme);applySize(size);
})();
</script></div>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
