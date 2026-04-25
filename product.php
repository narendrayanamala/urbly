<?php
session_start(); require_once 'db_config.php';
check_session_timeout(); track_visitor();
$id=(int)($_GET['id']??0);
if(!$id){ header("Location: products.php"); exit(); }
$p=fetch_row("SELECT pr.*,c.name cat_name,c.slug cat_slug FROM products pr JOIN categories c ON pr.cat_id=c.cat_id WHERE pr.product_id=? AND pr.is_active=1","i",[$id]);
if(!$p){ flash_set('error','Product not found.'); redirect('products.php'); }
$dp=(!empty($p['sale_price'])&&$p['sale_price']<$p['price'])?$p['sale_price']:$p['price'];
$disc=(!empty($p['sale_price'])&&$p['sale_price']<$p['price'])?round((($p['price']-$p['sale_price'])/$p['price'])*100):0;
$reviews=fetch_all("SELECT r.*,u.full_name FROM reviews r JOIN users u ON r.user_id=u.user_id WHERE r.product_id=? AND r.status='approved' ORDER BY r.created_at DESC","i",[$id]);
$related=fetch_all("SELECT pr.*,c.name cat_name FROM products pr JOIN categories c ON pr.cat_id=c.cat_id WHERE pr.cat_id=? AND pr.product_id!=? AND pr.is_active=1 LIMIT 4","ii",[$p['cat_id'],$id]);
$user_rev=is_logged_in()?fetch_row("SELECT * FROM reviews WHERE user_id=? AND product_id=?","ii",[$_SESSION['user_id'],$id]):null;
$in_wish=is_logged_in()?(bool)fetch_row("SELECT wish_id FROM wishlist WHERE user_id=? AND product_id=?","ii",[$_SESSION['user_id'],$id]):false;
$img_src='';
if(!empty($p['img_url'])) $img_src=str_starts_with($p['img_url'],'http')?$p['img_url']:'uploads/products/'.$p['img_url'];
$rev_err=$rev_ok='';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['submit_review'])){
  if(!is_logged_in()){ redirect('login.php?redirect='.urlencode($_SERVER['REQUEST_URI'])); }
  $rating=(int)($_POST['rating']??0);
  $title=trim($_POST['title']??'');
  $body=trim($_POST['body']??'');
  if($rating<1||$rating>5) $rev_err='Please select a rating (1-5 stars)';
  elseif(!$body) $rev_err='Please write a review';
  elseif($user_rev) $rev_err='You have already reviewed this product';
  else{
    run_query("INSERT INTO reviews (product_id,user_id,rating,title,body,status) VALUES (?,?,?,?,?,'pending')","iiiss",[$id,$_SESSION['user_id'],$rating,$title,$body]);
    $rev_ok='Review submitted! It will appear after approval. Thank you!';
    $user_rev=fetch_row("SELECT * FROM reviews WHERE user_id=? AND product_id=?","ii",[$_SESSION['user_id'],$id]);
  }
}
$page_title=clean($p['name']); $active_page='products'; $base='';
$flash=flash_get();
include 'shared/header.php';
?>

<!-- ── SIZE / COLOR SELECTOR FIX ── -->
<style>
/* Size pill */
.size-opt { display:none; }
.size-label {
  display:inline-flex;
  align-items:center;
  justify-content:center;
  width:48px;
  height:40px;
  border:2px solid var(--border);
  border-radius:var(--radius-sm);
  font-size:.82rem;
  font-weight:700;
  cursor:pointer;
  transition:border-color .15s, background .15s, color .15s;
  background:transparent;
  color:var(--text);
}
.size-opt:checked + .size-label {
  border-color:var(--primary);
  background:var(--primary);
  color:#fff;
}
.size-label:hover {
  border-color:var(--primary);
}

/* Color pill */
.color-opt { display:none; }
.color-label {
  display:inline-block;
  padding:.3rem .85rem;
  border:2px solid var(--border);
  border-radius:999px;
  font-size:.8rem;
  font-weight:600;
  cursor:pointer;
  transition:border-color .15s, background .15s, color .15s;
  background:transparent;
  color:var(--text);
}
.color-opt:checked + .color-label {
  border-color:var(--primary);
  background:var(--primary);
  color:#fff;
}
.color-label:hover {
  border-color:var(--primary);
}
</style>

<div style="padding-top:68px;background:var(--bg-2);min-height:100vh">
<div class="container-main" style="padding-top:1.5rem">

  <!-- Breadcrumb -->
  <div style="font-size:.82rem;color:var(--text-3);margin-bottom:1.5rem">
    <a href="index.php" style="color:var(--text-3);text-decoration:none">Home</a> /
    <a href="products.php" style="color:var(--text-3);text-decoration:none">Shop</a> /
    <a href="products.php?cat=<?= clean($p['cat_slug']) ?>" style="color:var(--text-3);text-decoration:none"><?= clean($p['cat_name']) ?></a> /
    <span style="color:var(--primary)"><?= clean($p['name']) ?></span>
  </div>

  <?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>

  <div class="grid-2" style="gap:3rem;align-items:start;margin-bottom:3rem">

    <!-- Image -->
    <div>
      <div style="background:var(--white);border-radius:var(--radius-lg);overflow:hidden;padding-top:100%;position:relative;border:1px solid var(--border)">
        <?php if($img_src): ?>
          <img src="<?= clean($img_src) ?>" alt="<?= clean($p['name']) ?>" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover">
        <?php else: ?>
          <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:10rem;color:var(--border-2)">👕</div>
        <?php endif; ?>
        <?php if($disc>=10): ?>
          <div style="position:absolute;top:1rem;left:1rem;background:var(--red);color:#fff;font-size:.8rem;font-weight:800;padding:.3rem .8rem;border-radius:999px"><?= $disc ?>% OFF</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Details -->
    <div>
      <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--text-3);margin-bottom:.4rem"><?= clean($p['brand']) ?> · <?= clean($p['cat_name']) ?></div>
      <h1 style="font-family:var(--font-display);font-size:2rem;font-weight:800;color:var(--primary);margin-bottom:.75rem;line-height:1.2"><?= clean($p['name']) ?></h1>

      <?php if($p['review_count']>0): ?>
      <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.25rem">
        <div class="stars">
          <?php $r=(float)$p['avg_rating']; for($i=1;$i<=5;$i++){ if($r>=$i) echo '<i class="fas fa-star" style="color:#f59e0b"></i>'; elseif($r>=$i-0.5) echo '<i class="fas fa-star-half-alt" style="color:#f59e0b"></i>'; else echo '<i class="far fa-star" style="color:#f59e0b"></i>'; } ?>
        </div>
        <strong><?= number_format($p['avg_rating'],1) ?></strong>
        <span style="color:var(--text-3);font-size:.85rem">(<?= $p['review_count'] ?> reviews)</span>
        <span style="color:var(--green);font-size:.83rem"><?= $p['total_sold'] ?> sold</span>
      </div>
      <?php endif; ?>

      <div style="display:flex;align-items:baseline;gap:.75rem;margin-bottom:1.5rem">
        <span style="font-size:2.2rem;font-weight:900;color:var(--primary)"><?= price($dp) ?></span>
        <?php if($disc>0): ?>
          <span style="font-size:1.1rem;text-decoration:line-through;color:var(--text-3)"><?= price($p['price']) ?></span>
          <span style="background:#dcfce7;color:#166534;font-size:.8rem;font-weight:800;padding:.2rem .65rem;border-radius:999px"><?= $disc ?>% OFF</span>
        <?php endif; ?>
      </div>

      <form method="POST" action="cart_action.php">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= $id ?>">
        <input type="hidden" name="back" value="product.php?id=<?= $id ?>">

        <?php if(!empty($p['sizes'])): ?>
        <div class="f-group">
          <label class="f-label">Size</label>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <?php foreach(array_filter(array_map('trim',explode(',',$p['sizes']))) as $i=>$sz): ?>
            <label>
              <input type="radio" name="size" value="<?= clean($sz) ?>" class="size-opt" id="sz_<?= $i ?>">
              <span class="size-label" for="sz_<?= $i ?>"><?= clean($sz) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if(!empty($p['colors'])): ?>
        <div class="f-group">
          <label class="f-label">Color</label>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <?php foreach(array_filter(array_map('trim',explode(',',$p['colors']))) as $i=>$cl): ?>
            <label>
              <input type="radio" name="color" value="<?= clean($cl) ?>" class="color-opt" id="cl_<?= $i ?>">
              <span class="color-label" for="cl_<?= $i ?>"><?= clean($cl) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div style="display:flex;gap:.75rem;align-items:center;margin-top:1.25rem">
          <div style="display:flex;align-items:center;border:1.5px solid var(--border);border-radius:var(--radius-sm);overflow:hidden">
            <button type="button" onclick="var i=document.getElementById('qi');i.value=Math.max(1,parseInt(i.value)-1)" style="width:40px;height:48px;background:var(--bg-2);border:none;cursor:pointer;font-size:1.2rem;font-weight:700">−</button>
            <input type="number" name="quantity" id="qi" value="1" min="1" max="<?= $p['stock_qty'] ?>" style="width:56px;text-align:center;border:none;outline:none;font-weight:700;font-size:1rem;height:48px;padding:0;font-family:var(--font-body)">
            <button type="button" onclick="var i=document.getElementById('qi');i.value=Math.min(<?= $p['stock_qty'] ?>,parseInt(i.value)+1)" style="width:40px;height:48px;background:var(--bg-2);border:none;cursor:pointer;font-size:1.2rem;font-weight:700">+</button>
          </div>
          <button type="submit" class="btn btn-dark btn-lg" style="flex:1;justify-content:center" <?= $p['stock_qty']<1?'disabled':'' ?>>
            <i class="fas fa-shopping-bag"></i> <?= $p['stock_qty']>0?'Add to Cart':'Out of Stock' ?>
          </button>
          <button type="button" class="wish-btn <?= $in_wish?'wished':'' ?>" data-pid="<?= $id ?>" style="width:48px;height:48px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:1.2rem">
            <?= $in_wish?'<i class="fas fa-heart"></i>':'<i class="far fa-heart"></i>' ?>
          </button>
        </div>
      </form>

      <?php if($p['stock_qty']>0&&$p['stock_qty']<=10): ?>
        <div style="color:var(--red);font-size:.83rem;font-weight:600;margin-top:.75rem">⚡ Only <?= $p['stock_qty'] ?> left!</div>
      <?php endif; ?>

      <?php if(!empty($p['description'])): ?>
      <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--border)">
        <div style="font-weight:700;font-size:.83rem;text-transform:uppercase;letter-spacing:.06em;margin-bottom:.6rem">Description</div>
        <div style="font-size:.9rem;color:var(--text-2);line-height:1.8"><?= nl2br(clean($p['description'])) ?></div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- REVIEWS -->
  <div style="background:var(--white);border-radius:var(--radius-lg);padding:2rem;border:1px solid var(--border);margin-bottom:3rem">
    <h2 style="font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:var(--primary);margin-bottom:1.5rem">Customer <span style="color:var(--accent)">Reviews</span></h2>
    <div class="grid-2" style="gap:2rem;align-items:start">

      <!-- Write Review -->
      <div>
        <?php if(!is_logged_in()): ?>
          <div style="text-align:center;padding:2rem;background:var(--bg);border-radius:var(--radius)">
            <div style="font-size:2rem;margin-bottom:.75rem">⭐</div>
            <p style="color:var(--text-3);margin-bottom:1.25rem">Sign in to write a review</p>
            <a href="login.php?redirect=<?= urlencode("product.php?id=$id") ?>" class="btn btn-primary">Sign In</a>
          </div>
        <?php elseif($user_rev): ?>
          <div class="card-box card-box-body">
            <h4 style="margin-bottom:.75rem">Your Review</h4>
            <div class="stars"><?php for($i=1;$i<=5;$i++) echo $i<=$user_rev['rating']?'<i class="fas fa-star" style="color:#f59e0b"></i>':'<i class="far fa-star" style="color:#ccc"></i>'; ?></div>
            <?php if($user_rev['title']): ?><div style="font-weight:700;margin-top:.5rem"><?= clean($user_rev['title']) ?></div><?php endif; ?>
            <div style="font-size:.875rem;color:var(--text-2);margin-top:.3rem"><?= nl2br(clean($user_rev['body']??'')) ?></div>
            <span class="badge badge-<?= $user_rev['status']==='approved'?'approved':($user_rev['status']==='rejected'?'rej':'pending') ?>" style="margin-top:.75rem"><?= ucfirst($user_rev['status']) ?></span>
          </div>
        <?php else: ?>
          <div class="card-box card-box-body">
            <h4 style="margin-bottom:1.25rem">Write a Review</h4>
            <?php if($rev_err): ?><div class="alert-box alert-error"><?= clean($rev_err) ?></div><?php endif; ?>
            <?php if($rev_ok): ?><div class="alert-box alert-success"><?= clean($rev_ok) ?></div><?php endif; ?>
            <?php $sr=(int)($_POST['rating']??0); $st=htmlspecialchars($_POST['title']??'',ENT_QUOTES,'UTF-8'); $sb=htmlspecialchars($_POST['body']??'',ENT_QUOTES,'UTF-8'); ?>
            <form method="POST">
              <input type="hidden" name="submit_review" value="1">
              <div class="f-group">
                <label class="f-label">Rating *</label>
                <div id="starPicker" style="display:flex;gap:.25rem;font-size:1.8rem;cursor:pointer">
                  <?php for($i=1;$i<=5;$i++): ?><span class="sp" data-v="<?=$i?>" style="color:<?=$i<=$sr?'#f59e0b':'var(--border-2)'?>;transition:color .15s">★</span><?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="ratingHidden" value="<?= $sr ?>">
              </div>
              <div class="f-group">
                <label class="f-label">Title</label>
                <input class="f-input" type="text" name="title" placeholder="Summarise your experience" value="<?= $st ?>">
              </div>
              <div class="f-group">
                <label class="f-label">Your Review *</label>
                <textarea class="f-textarea" name="body" placeholder="Share your experience…" style="min-height:100px"><?= $sb ?></textarea>
              </div>
              <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Submit Review</button>
            </form>
          </div>
        <?php endif; ?>
      </div>

      <!-- Review List -->
      <div>
        <?php if(empty($reviews)): ?>
          <div style="text-align:center;padding:2.5rem;color:var(--text-3)">
            <div style="font-size:2.5rem;opacity:.3;margin-bottom:.75rem">⭐</div>
            <p>No reviews yet. Be the first!</p>
          </div>
        <?php else: ?>
          <?php foreach($reviews as $rv): ?>
          <div class="review-card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.6rem">
              <div>
                <strong><?= clean($rv['full_name']) ?></strong>
                <?php if($rv['is_verified']): ?><span class="badge badge-delivered" style="font-size:.62rem;margin-left:.3rem">✓ Verified</span><?php endif; ?>
                <div class="stars" style="margin-top:.3rem"><?php for($i=1;$i<=5;$i++) echo $i<=$rv['rating']?'<i class="fas fa-star" style="color:#f59e0b"></i>':'<i class="far fa-star" style="color:#ccc"></i>'; ?></div>
              </div>
              <span style="font-size:.75rem;color:var(--text-3)"><?= date('d M Y',strtotime($rv['created_at'])) ?></span>
            </div>
            <?php if($rv['title']): ?><div style="font-weight:700;color:var(--primary);margin-bottom:.3rem"><?= clean($rv['title']) ?></div><?php endif; ?>
            <div style="font-size:.875rem;color:var(--text-2);line-height:1.7"><?= nl2br(clean($rv['body']??'')) ?></div>
            <?php if($rv['admin_reply']): ?>
              <div class="admin-reply-box" style="margin-top:.75rem">
                <strong style="font-size:.75rem;color:var(--accent);text-transform:uppercase;letter-spacing:.06em">URBLY Reply</strong>
                <p style="margin-top:.3rem;font-size:.855rem"><?= nl2br(clean($rv['admin_reply'])) ?></p>
              </div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Related -->
  <?php if(!empty($related)): ?>
  <div style="margin-bottom:4rem">
    <h2 style="font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:var(--primary);margin-bottom:1.5rem">You May Also <span style="color:var(--accent)">Like</span></h2>
    <div class="grid-4">
      <?php foreach($related as $p): include 'shared/product_card.php'; endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

</div>
</div>

<script>
// Star rating picker
const picks=document.querySelectorAll('.sp'),rh=document.getElementById('ratingHidden');
picks.forEach(s=>{
  s.addEventListener('mouseenter',function(){ const v=+this.dataset.v; picks.forEach((x,i)=>x.style.color=i<v?'#f59e0b':'var(--border-2)'); });
  s.addEventListener('mouseleave',()=>{ const cur=+(rh?.value||0); picks.forEach((x,i)=>x.style.color=i<cur?'#f59e0b':'var(--border-2)'); });
  s.addEventListener('click',function(){ const v=+this.dataset.v; if(rh) rh.value=v; picks.forEach((x,i)=>x.style.color=i<v?'#f59e0b':'var(--border-2)'); });
});

// Wishlist toggle
document.querySelectorAll('.wish-btn').forEach(btn=>{
  btn.addEventListener('click',function(e){
    e.preventDefault();
    const pid=this.dataset.pid,self=this;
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