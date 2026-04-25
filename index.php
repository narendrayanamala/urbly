<?php
session_start();
require_once 'db_config.php';
check_session_timeout();
track_visitor();
$page_title  = 'Home';
$active_page = 'home';
$base        = '';

$featured = fetch_all("SELECT * FROM products WHERE is_featured=1 AND is_active=1 AND stock_qty>0 ORDER BY created_at DESC LIMIT 8");
$new_arr  = fetch_all("SELECT * FROM products WHERE is_active=1 AND stock_qty>0 ORDER BY created_at DESC LIMIT 8");
$cats     = fetch_all("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order");
$coupons  = fetch_all("SELECT * FROM coupons WHERE is_active=1 AND valid_until>=CURDATE() LIMIT 3");
$flash    = flash_get();
include 'shared/header.php';
?>

<?php if($flash): ?>
<div class="container-main" style="padding-top:1rem">
  <div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div>
</div>
<?php endif; ?>

<!-- HERO -->
<section style="background:linear-gradient(135deg,var(--primary) 0%,var(--primary-2) 60%,#0d0d1a 100%);min-height:88vh;display:flex;align-items:center;padding:5rem 0;position:relative;overflow:hidden">
  <div style="position:absolute;top:0;left:0;right:0;bottom:0;background:radial-gradient(ellipse 80% 60% at 65% 50%,rgba(201,168,76,.12) 0%,transparent 70%)"></div>
  <div class="container-main" style="position:relative;z-index:1">
    <div class="grid-2" style="align-items:center;gap:4rem">
      <div>
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.15);color:var(--accent);border:1px solid rgba(201,168,76,.3);border-radius:999px;padding:.35rem 1.1rem;font-size:.77rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;margin-bottom:1.25rem">✨ New Collection 2026</div>
        <h1 style="font-family:var(--font-display);font-size:clamp(2.8rem,6vw,5rem);font-weight:900;color:#fff;line-height:1.05;letter-spacing:-.02em;margin-bottom:1.25rem">Where Street Meets<br><span style="color:var(--accent)">High Fashion</span></h1>
        <p style="color:rgba(255,255,255,.6);font-size:1.05rem;line-height:1.75;margin-bottom:2.25rem;max-width:460px">Premium clothing crafted for the bold. Discover styles that blend street culture with timeless fashion — exclusively at URBLY.</p>
        <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
          <a href="products.php" class="btn btn-primary btn-lg"><i class="fas fa-shopping-bag"></i> Shop Now</a>
          <a href="products.php?cat=sale" class="btn btn-outline btn-lg">🔥 Sale Picks</a>
        </div>
        <div style="display:flex;gap:2.5rem;margin-top:3rem;padding-top:2rem;border-top:1px solid rgba(255,255,255,.08)">
          <?php foreach([['15K+','Happy Customers'],['500+','Products'],['4.9★','Avg Rating']] as [$n,$l]): ?>
          <div><div style="font-family:var(--font-display);font-size:1.9rem;font-weight:900;color:#fff;line-height:1"><?= $n ?></div><div style="font-size:.75rem;font-weight:600;text-transform:uppercase;letter-spacing:.08em;color:rgba(255,255,255,.45);margin-top:2px"><?= $l ?></div></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div style="display:flex;align-items:center;justify-content:center">
  <div style="width:400px;height:400px;border-radius:50%;background:linear-gradient(135deg,rgba(201,168,76,.2),rgba(201,168,76,.05));border:2px solid rgba(201,168,76,.15);display:flex;align-items:center;justify-content:center;font-size:10rem">

          <span class="dress-spin" id="dress">👗</span>

        </div>
      </div>
    </div>
  </div>
</section>

<!-- TRUST BADGES -->
<section style="background:var(--white);padding:2rem 0;border-bottom:1px solid var(--border)">
  <div class="container-main">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.5rem">
      <?php foreach([['🚚','Free Shipping','Orders above ₹999'],['🔄','Easy Returns','30-day policy'],['🔒','Secure Payment','100% safe'],['🎁','Best Offers','Daily deals']] as [$ic,$t,$s]): ?>
      <div style="display:flex;align-items:center;gap:1rem;justify-content:center">
        <span style="font-size:1.8rem"><?= $ic ?></span>
        <div><div style="font-weight:700;font-size:.9rem;color:var(--primary)"><?= $t ?></div><div style="font-size:.78rem;color:var(--text-3)"><?= $s ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<?php if(!empty($cats)): ?>
<section class="section-pad">
  <div class="container-main">
    <div style="text-align:center;margin-bottom:2.5rem">
      <div style="display:inline-flex;align-items:center;gap:6px;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--accent);margin-bottom:.5rem"><span style="display:block;width:20px;height:2px;background:var(--accent);border-radius:1px"></span> Browse</div>
      <h2 style="font-family:var(--font-display);font-size:2.2rem;font-weight:800;color:var(--primary)">Shop by Category</h2>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:1rem">
      <?php $cicons=['men'=>'👔','women'=>'👗','kids'=>'👧','ethnic'=>'🥻','sports'=>'🏃','winter'=>'🧥','sale'=>'🏷️'];
      foreach($cats as $c): ?>
      <a href="products.php?cat=<?= clean($c['slug']) ?>" style="background:var(--white);border:1.5px solid var(--border);border-radius:var(--radius);padding:1.5rem 1rem;text-align:center;text-decoration:none;display:block;transition:var(--transition)" onmouseover="this.style.borderColor='var(--accent)';this.style.transform='translateY(-4px)';this.style.boxShadow='var(--shadow-lg)'" onmouseout="this.style.borderColor='var(--border)';this.style.transform='';this.style.boxShadow=''">
        <div style="font-size:2rem;margin-bottom:.5rem"><?= $cicons[$c['slug']]??'👕' ?></div>
        <div style="font-weight:700;font-size:.85rem;color:var(--primary)"><?= clean($c['name']) ?></div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FEATURED -->
<?php if(!empty($featured)): ?>
<section class="section-pad" style="background:var(--bg-2)">
  <div class="container-main">
    <div class="flex-between" style="margin-bottom:2rem">
      <div><div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--accent);margin-bottom:.25rem">⭐ Curated</div>
      <h2 style="font-family:var(--font-display);font-size:2.2rem;font-weight:800;color:var(--primary)">Featured Picks</h2></div>
      <a href="products.php?featured=1" class="btn btn-outline-dark">View All →</a>
    </div>
    <div class="prod-grid">
      <?php foreach($featured as $p): include 'shared/product_card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- PROMO BANNER -->
<section style="padding:4rem 0">
  <div class="container-main">
    <div style="background:linear-gradient(135deg,var(--primary) 0%,var(--primary-2) 100%);border-radius:var(--radius-xl);padding:3.5rem;display:flex;align-items:center;justify-content:space-between;gap:2rem;position:relative;overflow:hidden">
      <div style="position:absolute;top:-40%;right:5%;width:400px;height:400px;background:radial-gradient(circle,rgba(201,168,76,.15) 0%,transparent 65%);pointer-events:none"></div>
      <div style="position:relative;z-index:1">
        <div style="color:var(--accent);font-size:.78rem;font-weight:800;text-transform:uppercase;letter-spacing:.12em;margin-bottom:.75rem">Limited Time</div>
        <h2 style="font-family:var(--font-display);font-size:2.5rem;font-weight:900;color:#fff;margin-bottom:.75rem;line-height:1.1">End of Season Sale!<br><span style="color:var(--accent)">Up to 70% Off</span></h2>
        <p style="color:rgba(255,255,255,.6);margin-bottom:1.75rem">Use code <span style="background:rgba(201,168,76,.2);color:var(--accent);padding:.2rem .6rem;border-radius:4px;font-weight:700">URBLY20</span> at checkout</p>
        <a href="products.php?cat=sale" class="btn btn-primary btn-lg">Shop Sale 🔥</a>
      </div>
      <div style="font-size:8rem;opacity:.35;position:relative;z-index:1">🛍️</div>
    </div>
  </div>
</section>

<!-- NEW ARRIVALS -->
<?php if(!empty($new_arr)): ?>
<section class="section-pad">
  <div class="container-main">
    <div class="flex-between" style="margin-bottom:2rem">
      <div><div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--accent);margin-bottom:.25rem">Fresh Drops</div>
      <h2 style="font-family:var(--font-display);font-size:2.2rem;font-weight:800;color:var(--primary)">New Arrivals</h2></div>
      <a href="products.php" class="btn btn-outline-dark">See All →</a>
    </div>
    <div class="prod-grid">
      <?php foreach($new_arr as $p): include 'shared/product_card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- COUPONS -->
<?php if(!empty($coupons)): ?>
<section class="section-pad" style="background:var(--bg-2)">
  <div class="container-main">
    <div style="text-align:center;margin-bottom:2rem">
      <h2 style="font-family:var(--font-display);font-size:2.2rem;font-weight:800;color:var(--primary)">Active Coupons</h2>
    </div>
    <div class="grid-3">
      <?php foreach($coupons as $c): ?>
      <div style="background:var(--white);border:2.5px dashed var(--accent);border-radius:var(--radius);padding:2rem;text-align:center">
        <div style="font-size:2.8rem;font-weight:900;color:var(--accent);font-family:var(--font-display);margin-bottom:.5rem">
          <?= $c['type']==='percent'?$c['value'].'%':'₹'.$c['value'] ?> OFF
        </div>
        <div style="font-weight:700;color:var(--primary);margin-bottom:.35rem"><?= clean($c['description']) ?></div>
        <div style="font-size:.8rem;color:var(--text-3);margin-bottom:1.25rem">
          <?= $c['min_order']>0?'Min ₹'.number_format($c['min_order']):'No minimum' ?> · Expires <?= date('d M Y',strtotime($c['valid_until'])) ?>
        </div>
        <button onclick="copyCode('<?= clean($c['code']) ?>',this)" class="btn btn-dark" style="width:100%">
          📋 <?= clean($c['code']) ?>
        </button>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Wishlist AJAX -->
<script>
function copyCode(c,btn){navigator.clipboard?.writeText(c).then(()=>{btn.textContent='✅ Copied!';showToast('Code <b>'+c+'</b> copied!','success');setTimeout(()=>{btn.textContent='📋 '+c;},2000);}).catch(()=>showToast('Code: '+c,'info'));}
document.querySelectorAll('.wish-btn').forEach(btn=>{
  btn.addEventListener('click',function(e){
    e.preventDefault();
    const pid=this.dataset.pid;
    const self=this;
    fetch('wishlist_toggle.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'product_id='+pid})
    .then(r=>r.json()).then(d=>{
      if(d.redirect){location.href=d.redirect;return;}
      self.classList.toggle('wished',d.added);
      self.innerHTML=d.added?'<i class="fas fa-heart"></i>':'<i class="far fa-heart"></i>';
      showToast(d.msg,d.added?'success':'info');
    });
  });
});
</script>
<?php include 'shared/footer.php'; ?>
