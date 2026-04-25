<?php
/* Usage: foreach($products as $p): include 'shared/product_card.php'; endforeach; */
$base = $base ?? '';
$dp = (!empty($p['sale_price']) && $p['sale_price'] < $p['price']) ? $p['sale_price'] : $p['price'];
$disc = 0;
if (!empty($p['sale_price']) && $p['sale_price'] < $p['price']) {
    $disc = round((($p['price'] - $p['sale_price']) / $p['price']) * 100);
}
$in_wish = false;
if (is_logged_in()) {
    $wc = fetch_row("SELECT wish_id FROM wishlist WHERE user_id=? AND product_id=?",
        "ii", [$_SESSION['user_id'], $p['product_id']]);
    $in_wish = (bool)$wc;
}
$img_src = '';
if (!empty($p['img_url'])) {
    $img_src = str_starts_with($p['img_url'],'http') ? $p['img_url'] : $base.'uploads/products/'.$p['img_url'];
}
?>
<div class="prod-card">
  <div class="prod-img-wrap">
    <?php if ($img_src): ?>
      <img src="<?= clean($img_src) ?>" alt="<?= clean($p['name']) ?>" loading="lazy">
    <?php else: ?>
      <div class="prod-img-placeholder">👕</div>
    <?php endif; ?>
    <?php if ($disc >= 10): ?>
      <span class="prod-badge"><?= $disc ?>% OFF</span>
    <?php elseif (!empty($p['is_featured'])): ?>
      <span class="prod-badge prod-badge-gold">★ Featured</span>
    <?php endif; ?>
    <button class="wish-btn <?= $in_wish?'wished':'' ?>"
            data-pid="<?= (int)$p['product_id'] ?>"
            title="<?= $in_wish?'Remove from wishlist':'Add to wishlist' ?>">
      <?= $in_wish ? '<i class="fas fa-heart"></i>' : '<i class="far fa-heart"></i>' ?>
    </button>
    <div class="prod-hover-actions">
      <a href="<?= $base ?>product.php?id=<?= (int)$p['product_id'] ?>" class="btn btn-sm btn-light">
        <i class="fas fa-eye"></i> Quick View
      </a>
    </div>
  </div>
  <div class="prod-body">
    <div class="prod-brand"><?= clean($p['brand'] ?? 'URBLY') ?></div>
    <a href="<?= $base ?>product.php?id=<?= (int)$p['product_id'] ?>" class="prod-name-link">
      <div class="prod-name"><?= clean($p['name']) ?></div>
    </a>
    <div class="prod-prices">
      <span class="prod-price"><?= price($dp) ?></span>
      <?php if ($disc > 0): ?>
        <span class="prod-old-price"><?= price($p['price']) ?></span>
        <span class="prod-off"><?= $disc ?>% off</span>
      <?php endif; ?>
    </div>
    <?php if ($p['review_count'] > 0): ?>
    <div class="prod-rating">
      <span class="stars"><?php
        $r = (float)$p['avg_rating'];
        for($i=1;$i<=5;$i++){
          if($r>=$i) echo '<i class="fas fa-star"></i>';
          elseif($r>=$i-0.5) echo '<i class="fas fa-star-half-alt"></i>';
          else echo '<i class="far fa-star"></i>';
        }
      ?></span>
      <span class="rating-val"><?= number_format($r,1) ?></span>
      <span class="rating-count">(<?= (int)$p['review_count'] ?>)</span>
    </div>
    <?php endif; ?>
    <div class="prod-stock <?= $p['stock_qty']>0?'in-stock':'out-stock' ?>">
      <?= $p['stock_qty']>0 ? '✓ In Stock ('.$p['stock_qty'].')' : '✗ Out of Stock' ?>
    </div>
    <?php if ($p['stock_qty'] > 0): ?>
    <form method="POST" action="<?= $base ?>cart_action.php" style="margin:0">
      <input type="hidden" name="action"     value="add">
      <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
      <input type="hidden" name="quantity"   value="1">
      <input type="hidden" name="back"       value="<?= clean($_SERVER['REQUEST_URI']) ?>">
      <button type="submit" class="btn-add-cart">
        <i class="fas fa-shopping-bag"></i> Add to Cart
      </button>
    </form>
    <?php else: ?>
      <button class="btn-add-cart disabled" disabled>Out of Stock</button>
    <?php endif; ?>
  </div>
</div>
