<?php
session_start(); require_once 'db_config.php';
check_session_timeout(); track_visitor();
if(!is_logged_in()){ flash_set('error','Please sign in to view wishlist.'); redirect('login.php?msg=login_required'); }
$page_title='Wishlist'; $active_page=''; $base='';
$items=fetch_all("SELECT w.*,p.name,p.price,p.sale_price,p.img_url,p.stock_qty,p.avg_rating,p.review_count,p.brand,p.is_featured,p.product_id FROM wishlist w JOIN products p ON w.product_id=p.product_id WHERE w.user_id=? ORDER BY w.added_at DESC","i",[$_SESSION['user_id']]);
$flash=flash_get();
include 'shared/header.php';
?>
<div class="page-hdr" style="padding-top:68px"><div class="page-hdr-inner"><h1>❤️ My Wishlist</h1><p><?= count($items) ?> saved items</p></div></div>
<section style="padding:2rem 0 4rem;background:var(--bg-2)"><div class="container-main">
  <?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
  <?php if(empty($items)): ?>
    <div class="empty-state"><div class="empty-icon">❤️</div><h3>Wishlist is empty</h3><p>Save items you love!</p><a href="products.php" class="btn btn-primary" style="margin-top:1.25rem;display:inline-flex">Browse Products</a></div>
  <?php else: ?>
    <div class="prod-grid">
      <?php foreach($items as $p): include 'shared/product_card.php'; endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<script>
document.querySelectorAll('.wish-btn').forEach(btn=>{
  btn.addEventListener('click',function(e){
    e.preventDefault();
    const pid=this.dataset.pid,self=this;
    fetch('wishlist_toggle.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'product_id='+pid})
    .then(r=>r.json()).then(d=>{
      if(d.redirect){location.href=d.redirect;return;}
      if(!d.added){ self.closest('.prod-card').style.transition='opacity .4s'; self.closest('.prod-card').style.opacity='0'; setTimeout(()=>self.closest('.prod-card').remove(),400); }
      showToast(d.msg,'info');
    });
  });
});
</script>
<?php include 'shared/footer.php'; ?>
