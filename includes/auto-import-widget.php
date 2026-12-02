<?php // includes/auto-import-widget.php
$autoImportTotal=(int)$pdo->query("SELECT COUNT(*) FROM livres WHERE source='gutenberg'")->fetchColumn();
if($autoImportTotal<100):
?>
<section class="auto-import-status" id="auto-import-status" data-total="<?= $autoImportTotal ?>" data-token="<?= e(csrf_token()) ?>" data-user="<?= current_user_id() ?>" aria-live="polite">
<span id="auto-import-label">Chargement de la bibliothèque libre... <?= $autoImportTotal ?>/100</span>
<div class="progress" role="progressbar" aria-label="Chargement de la bibliothèque libre" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= min(100,$autoImportTotal) ?>"><div class="progress-bar bg-success" id="auto-import-bar" style="width:<?= min(100,$autoImportTotal) ?>%"></div></div>
</section>
<script>
(function(){
 const box=document.getElementById('auto-import-status');
 const label=document.getElementById('auto-import-label');
 const bar=document.getElementById('auto-import-bar');
 const progress=box.querySelector('[role="progressbar"]');
 const token=box.dataset.token;
 const cursorKey='bibliotheque-gutenberg-page-'+box.dataset.user;
 let total=Number(box.dataset.total)||0;
 let page=1;
 try{page=Math.max(1,Number(localStorage.getItem(cursorKey))||1);}catch(error){}
 const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
 const finishImport=()=>window.dispatchEvent(new Event('bibliotheque-catalogue-import-ready'));
 async function run(){
  while(total<100){
   label.textContent='Chargement de la bibliothèque libre... '+total+'/100';
   const response=await fetch('<?= BASE_URL ?>/livres/auto-import.php',{
    method:'POST',credentials:'same-origin',
    headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},
    body:new URLSearchParams({csrf:token,page:String(page)})
   });
   const result=await response.json();
   if(!response.ok||!result.ok)throw new Error(result.message||'Gutendex est momentanément indisponible.');
   if(result.busy){await pause(900);continue;}
   total=Number(result.total)||total;
   progress.setAttribute('aria-valuenow',String(Math.min(100,total)));
   bar.style.width=Math.min(100,total)+'%';
   if(result.done){try{localStorage.removeItem(cursorKey);}catch(error){}label.textContent='Bibliothèque libre chargée : '+total+'/100';finishImport();if(total>=100)setTimeout(()=>location.reload(),600);return;}
   if(!Number.isInteger(Number(result.next_page))){try{localStorage.removeItem(cursorKey);}catch(error){}label.textContent='Fin du catalogue disponible : '+total+'/100';finishImport();return;}
   page=Number(result.next_page);
   try{localStorage.setItem(cursorKey,String(page));}catch(error){}
  }
  label.textContent='Bibliothèque libre chargée : '+total+'/100';
 }
 run().catch(error=>{label.textContent='Import en pause : '+error.message+' Rechargez la page pour reprendre.';finishImport();});
})();
</script>
<?php endif; ?>
