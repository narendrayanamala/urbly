<?php
$page_title='Products'; $adminPage='products';
include 'admin_header.php';
if(isset($_GET['delete'])){ $id=(int)$_GET['delete']; run_query("UPDATE products SET is_active=0 WHERE product_id=?","i",[$id]); Toast::flash('success','Product removed.'); redirect('products.php'); }
if(isset($_GET['toggle'])){ run_query("UPDATE products SET is_active=1-is_active WHERE product_id=?","i",[(int)$_GET['toggle']]); redirect('products.php'); }
$search=trim($_GET['q']??''); $cat=trim($_GET['cat']??''); $filter=trim($_GET['f']??''); $page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
$where='1=1'; $params=[]; $types='';
if($search){ $s="%$search%"; $where.=" AND (p.name LIKE ? OR p.brand LIKE ?)"; $params=array_merge($params,[$s,$s]); $types.='ss'; }
if($cat){ $where.=" AND c.slug=?"; $params[]=$cat; $types.='s'; }
if($filter==='low'){ $where.=" AND p.stock_qty<=5 AND p.is_active=1"; }
elseif($filter==='out'){ $where.=" AND p.stock_qty=0"; }
elseif($filter==='feat'){ $where.=" AND p.is_featured=1"; }
$tot=$params?fetch_row("SELECT COUNT(*) c FROM products p JOIN categories c ON p.cat_id=c.cat_id WHERE $where",$types,$params)['c']:fetch_row("SELECT COUNT(*) c FROM products p JOIN categories c ON p.cat_id=c.cat_id WHERE $where")['c'];
$pages=ceil($tot/$limit);
$products=$params?fetch_all("SELECT p.*,c.name cat_name,c.slug cat_slug FROM products p JOIN categories c ON p.cat_id=c.cat_id WHERE $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset",$types,$params):fetch_all("SELECT p.*,c.name cat_name,c.slug cat_slug FROM products p JOIN categories c ON p.cat_id=c.cat_id WHERE $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
$cats=fetch_all("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order");
$flash=flash_get();
?>
<div class="flex-between" style="margin-bottom:1.5rem">
  <div><div class="page-title">Manage <span>Products</span></div><p class="page-sub"><?= $tot ?> products</p></div>
  <a href="add_product.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Product</a>
</div>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
  <a href="products.php" class="btn btn-sm <?= !$filter&&!$cat?'btn-dark':'btn-outline-dark' ?>">All</a>
  <a href="?f=low"  class="btn btn-sm <?= $filter==='low' ?'btn-dark':'btn-outline-dark' ?>">⚠️ Low Stock</a>
  <a href="?f=out"  class="btn btn-sm <?= $filter==='out' ?'btn-dark':'btn-outline-dark' ?>">❌ Out of Stock</a>
  <a href="?f=feat" class="btn btn-sm <?= $filter==='feat'?'btn-primary':'btn-outline-dark' ?>">⭐ Featured</a>
  <?php foreach($cats as $c): ?><a href="?cat=<?= clean($c['slug']) ?>" class="btn btn-sm <?= $cat===$c['slug']?'btn-primary':'btn-outline-dark' ?>"><?= clean($c['name']) ?></a><?php endforeach; ?>
</div>
<div class="tbl-wrap">
  <div class="tbl-head">
    <form method="GET" style="display:flex;gap:.5rem;align-items:center">
      <div class="search-box"><i class="fas fa-search" style="color:var(--text-3)"></i><input type="text" name="q" placeholder="Search…" value="<?= clean($search) ?>"></div>
      <?php if($filter): ?><input type="hidden" name="f" value="<?= clean($filter) ?>"><?php endif; ?>
      <?php if($cat): ?><input type="hidden" name="cat" value="<?= clean($cat) ?>"><?php endif; ?>
      <button type="submit" class="btn btn-dark btn-sm">Search</button>
      <?php if($search||$filter||$cat): ?><a href="products.php" class="btn btn-outline-dark btn-sm">Clear</a><?php endif; ?>
    </form>
    <span style="font-size:.82rem;color:var(--text-3)"><?= $tot ?> results</span>
  </div>
  <?php if(empty($products)): ?><div class="empty-state"><div class="empty-icon">📦</div><h3>No products found</h3><p><?= !$search&&!$filter?'Add your first product!':'' ?></p></div>
  <?php else: ?>
  <div class="tbl-overflow"><table class="data-tbl">
    <thead><tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Rating</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($products as $p): $disc=0; if($p['sale_price']&&$p['sale_price']<$p['price']) $disc=round((($p['price']-$p['sale_price'])/$p['price'])*100); $isrc=!empty($p['img_url'])?(str_starts_with($p['img_url'],'http')?$p['img_url']:'../uploads/products/'.$p['img_url']):''; ?>
    <tr>
      <td><?php if($isrc): ?><img src="<?= clean($isrc) ?>" class="td-img"><?php else: ?><div class="td-img-placeholder">👕</div><?php endif; ?></td>
      <td><a href="../product.php?id=<?= $p['product_id'] ?>" target="_blank" style="font-weight:700;color:var(--primary);text-decoration:none"><?= clean($p['name']) ?></a><br><small style="color:var(--text-3)"><?= clean($p['brand']) ?><?= $p['sku']?' · '.clean($p['sku']):'' ?></small><?php if($p['is_featured']): ?> <span class="badge badge-pending" style="font-size:.62rem">Featured</span><?php endif; ?></td>
      <td><span class="badge" style="background:var(--bg-2);color:var(--text-2)"><?= clean($p['cat_name']) ?></span></td>
      <td><strong><?= price($p['sale_price']??$p['price']) ?></strong><?php if($disc>0): ?><br><small style="text-decoration:line-through;color:var(--text-3)"><?= price($p['price']) ?></small> <span style="color:var(--green);font-size:.75rem;font-weight:700"><?= $disc ?>% off</span><?php endif; ?></td>
      <td><span class="badge <?= $p['stock_qty']<=0?'badge-cancelled':($p['stock_qty']<=5?'badge-pending':'badge-delivered') ?>"><?= $p['stock_qty']<=0?'Out':$p['stock_qty'].' in stock' ?></span></td>
      <td><?php if($p['review_count']>0): ?><span style="color:#f59e0b">★</span> <?= number_format($p['avg_rating'],1) ?> <small style="color:var(--text-3)">(<?= $p['review_count'] ?>)</small><?php else: ?>—<?php endif; ?></td>
      <td><span class="badge <?= $p['is_active']?'badge-delivered':'badge-hidden' ?>"><?= $p['is_active']?'Active':'Hidden' ?></span></td>
      <td><div style="display:flex;gap:.35rem;flex-wrap:wrap"><a href="edit_product.php?id=<?= $p['product_id'] ?>" class="act-btn act-edit">✏️ Edit</a><a href="?toggle=<?= $p['product_id'] ?>" class="act-btn act-warn"><?= $p['is_active']?'🙈 Hide':'👁 Show' ?></a><a href="?delete=<?= $p['product_id'] ?>" class="act-btn act-del" data-confirm="Remove '<?= clean($p['name']) ?>'?">🗑</a></div></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if($pages>1): ?><div style="display:flex;justify-content:center;gap:.5rem;padding:1rem"><?php for($i=1;$i<=$pages;$i++): ?><a href="?page=<?=$i?>&q=<?=urlencode($search)?>&f=<?=clean($filter)?>&cat=<?=clean($cat)?>" class="btn btn-sm <?= $i===$page?'btn-dark':'btn-outline-dark' ?>"><?=$i?></a><?php endfor; ?></div><?php endif; ?>
  <?php endif; ?>
</div>
<?php include 'admin_footer.php'; ?>
