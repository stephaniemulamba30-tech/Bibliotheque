<?php // includes/footer.php
?></main><script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script>
(function(){
 const reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 document.querySelectorAll('.panel,.stat-card,.book-card,.form-card,.table tbody tr').forEach((item,index)=>{item.classList.add('enter-motion');item.style.setProperty('--enter-delay',Math.min(index,12)*45+'ms');});
 document.querySelectorAll('[data-count]').forEach((item)=>{
  const target=Number(item.dataset.count)||0;
  if(reduced){item.textContent=String(target);return;}
  const start=performance.now();
  function tick(now){const progress=Math.min(1,(now-start)/900);item.textContent=String(Math.round(target*(1-Math.pow(1-progress,3))));if(progress<1)requestAnimationFrame(tick);}
  item.textContent='0';requestAnimationFrame(tick);
 });
})();
</script></body></html>
