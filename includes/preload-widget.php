<?php // includes/preload-widget.php
$preloadTotal = (int)$pdo->query("SELECT COUNT(DISTINCT gutenberg_id) FROM livres WHERE source='gutenberg' AND gutenberg_id>0")->fetchColumn();
$preloadWaiting = isset($autoImportTotal) && $autoImportTotal < 100;
if ($preloadTotal > 0 || $preloadWaiting):
?>
<section class="auto-import-status preload-status" id="preload-status" data-total="<?= $preloadTotal ?>" data-token="<?= e(csrf_token()) ?>" data-user="<?= current_user_id() ?>" aria-live="polite">
<span id="preload-label">Chargement de la bibliothèque libre... <?= $preloadTotal ?> textes recensés</span>
<div class="progress" role="progressbar" aria-label="Préchargement des textes" aria-valuemin="0" aria-valuemax="<?= max(1, $preloadTotal) ?>" aria-valuenow="0"><div class="progress-bar bg-success" id="preload-bar" style="width:0%"></div></div>
</section>
<script>
(function(){
 const box=document.getElementById('preload-status');
 const label=document.getElementById('preload-label');
 const bar=document.getElementById('preload-bar');
 const progress=box.querySelector('[role="progressbar"]');
 const token=box.dataset.token;
 const cursorKey='bibliotheque-gutenberg-preload-'+box.dataset.user;
 let cursor=0,total=Number(box.dataset.total)||0;
 try{cursor=Math.max(0,Number(localStorage.getItem(cursorKey))||0);}catch(error){}
 const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
 async function run(){
  while(true){
   let response,result;
   try{
    response=await fetch('<?= BASE_URL ?>/livres/precharger.php',{
     method:'POST',credentials:'same-origin',
     headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},
     body:new URLSearchParams({csrf:token,after_id:String(cursor)})
    });
    result=await response.json();
   }catch(error){
    label.textContent='Connexion interrompue : reprise automatique dans une minute.';
    await pause(60000);
    cursor=0;
    continue;
   }
   if(!response.ok||!result.ok)throw new Error(result.message||'Préchargement momentanément indisponible.');
   total=Number(result.total)||0;
   const ready=Number(result.ready)||0;
   progress.setAttribute('aria-valuemax',String(Math.max(1,total)));
   progress.setAttribute('aria-valuenow',String(ready));
   bar.style.width=Math.min(100,total?ready/total*100:0)+'%';
   if(result.done){
    cursor=0;
    try{localStorage.removeItem(cursorKey);}catch(error){}
    label.textContent=ready+' livres prêts à lire'+(ready<total?' sur '+total+' · nouvelle tentative automatique dans une minute':'');
    if(ready>=total)return;
    await pause(60000);
    continue;
   }
   cursor=Number(result.next_id);
   if(!Number.isInteger(cursor)||cursor<1)throw new Error('Réponse de préchargement invalide.');
   try{localStorage.setItem(cursorKey,String(cursor));}catch(error){}
   label.textContent='Chargement de la bibliothèque libre... '+ready+'/'+total;
   await pause(1000);
  }
 }
 function start(){run().catch(error=>{label.textContent='Préchargement en pause : '+error.message;});}
 if(document.getElementById('auto-import-status'))window.addEventListener('bibliotheque-catalogue-import-ready',start,{once:true});else start();
})();
</script>
<?php endif; ?>
