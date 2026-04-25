<?php
session_start();
require_once 'db_config.php';
track_visitor();
$page_title='Shop'; $active_page='products'; $base='';

$search  = trim($_GET['search']??'');
$cat     = trim($_GET['cat']??'');
$sort    = trim($_GET['sort']??'newest');
$feat    = isset($_GET['featured']);
$page    = max(1,(int)($_GET['page']??1));
$perpage = 8; $offset=($page-1)*$perpage;

$where='p.is_active=1'; $params=[]; $types='';
if($search){ $s="%$search%"; $where.=" AND (p.name LIKE ? OR p.brand LIKE ? OR p.tags LIKE ? OR p.description LIKE ?)"; $params=array_merge($params,[$s,$s,$s,$s]); $types.='ssss'; }
if($cat){ $where.=" AND c.slug=?"; $params[]=$cat; $types.='s'; }
if($feat){ $where.=" AND p.is_featured=1"; }

$order=match($sort){'price_asc'=>'COALESCE(p.sale_price,p.price) ASC','price_desc'=>'COALESCE(p.sale_price,p.price) DESC','rating'=>'p.avg_rating DESC,p.review_count DESC','popular'=>'p.total_sold DESC',default=>'p.created_at DESC'};

$base_q="FROM products p JOIN categories c ON p.cat_id=c.cat_id WHERE $where";
$total_r=$params?fetch_row("SELECT COUNT(*) c $base_q",$types,$params):fetch_row("SELECT COUNT(*) c $base_q");
$total=$total_r['c']??0; $pages=ceil($total/$perpage);

$products=$params
  ?fetch_all("SELECT p.*,c.name cat_name,c.slug cat_slug $base_q ORDER BY $order LIMIT $perpage OFFSET $offset",$types,$params)
  :fetch_all("SELECT p.*,c.name cat_name,c.slug cat_slug $base_q ORDER BY $order LIMIT $perpage OFFSET $offset");

// Log search query
if($search){
  $uid=$_SESSION['user_id']??null;
  run_query("INSERT INTO search_logs (user_id,query,results) VALUES (?,?,?)","isi",[$uid,$search,$total]);
}

$cats=fetch_all("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order");
$flash=flash_get();
include 'shared/header.php';
?>

<div class="page-hdr" style="padding-top:68px">
  <div class="page-hdr-inner">
    <h1><?= $search?"Results for \"".clean($search)."\"":($cat?ucfirst($cat).' Collection':'All Products') ?></h1>
    <p><?= $total ?> products found</p>
  </div>
</div>

<div class="cat-strip">
  <div class="cat-strip-inner">
    <a href="products.php" class="cat-pill <?= !$cat?'active':'' ?>">⭐ All</a>
    <?php $cicons=['men'=>'👔','women'=>'👗','kids'=>'👧','ethnic'=>'🥻','sports'=>'🏃','winter'=>'🧥','sale'=>'🏷️'];
    foreach($cats as $c): ?>
      <a href="products.php?cat=<?= clean($c['slug']) ?>" class="cat-pill <?= $cat===$c['slug']?'active':'' ?>">
        <?= $cicons[$c['slug']]??'👕' ?> <?= clean($c['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<section style="padding:2rem 0 4rem;background:var(--bg-2)">
<div class="container-main">
  <?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>

  <div class="flex-between" style="margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem">
    <form method="GET" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
      <div class="search-box">
        <i class="fas fa-search" style="color:var(--text-3)"></i>
        <input type="text" name="search" placeholder="Search products…" value="<?= clean($search) ?>" style="min-width:180px">
      </div>
      <?php if($cat): ?><input type="hidden" name="cat" value="<?= clean($cat) ?>"><?php endif; ?>
      <button type="submit" class="btn btn-dark btn-sm">Search</button>
      <?php if($search||$cat): ?><a href="products.php" class="btn btn-outline-dark btn-sm">✕ Clear</a><?php endif; ?>
    </form>
    <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
      <select onchange="location.href=this.value" class="f-select" style="width:auto;padding:.45rem .85rem;font-size:.85rem">
        <?php foreach(['newest'=>'Newest','price_asc'=>'Price: Low→High','price_desc'=>'Price: High→Low','rating'=>'Top Rated','popular'=>'Most Popular'] as $k=>$l): ?>
          <option value="products.php?sort=<?= $k ?>&search=<?= urlencode($search) ?>&cat=<?= urlencode($cat) ?>" <?= $sort===$k?'selected':'' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select>
      <span style="font-size:.83rem;color:var(--text-3)"><?= $total ?> items</span>
    </div>
  </div>

  <?php if(empty($products)): ?>
    <div class="empty-state"><div class="empty-icon">🔍</div><h3>No products found</h3><p><?= $search?'Try different keywords':'Check back soon!' ?></p><a href="products.php" class="btn btn-primary" style="margin-top:1rem">Browse All</a></div>
  <?php else: ?>
    <div class="prod-grid">
      <?php foreach($products as $p): include 'shared/product_card.php'; endforeach; ?>
    </div>
    <!-- Pagination -->
    <?php if($pages>1):
      $url_base="products.php?search=".urlencode($search)."&cat=".urlencode($cat)."&sort=".urlencode($sort)."&page=%d";
      $pg=paginate($total,$perpage,$page,$url_base);
      echo render_pagination($pg);
    endif; ?>
  <?php endif; ?>
</div>
</section>

<script>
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
