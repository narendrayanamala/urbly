<?php
session_start(); require_once 'db_config.php';
check_session_timeout(); track_visitor();
$page_title='Cart'; $active_page='cart'; $base='';
$items=[]; $subtotal=0;
if(is_logged_in()){
  $items=fetch_all("SELECT c.*,p.name,p.price,p.sale_price,p.stock_qty,p.img_url FROM cart c JOIN products p ON c.product_id=p.product_id WHERE c.user_id=? ORDER BY c.added_at DESC","i",[$_SESSION['user_id']]);
  foreach($items as $i){ $pr=(!empty($i['sale_price'])&&$i['sale_price']<$i['price'])?$i['sale_price']:$i['price']; $subtotal+=$pr*$i['quantity']; }
}
$free_ship=(float)(fetch_row("SELECT val FROM settings WHERE `key`='free_ship_above'")['val']??999);
$ship_cost=(float)(fetch_row("SELECT val FROM settings WHERE `key`='shipping_cost'")['val']??49);
$shipping=$subtotal>=$free_ship?0:$ship_cost;
$total=$subtotal+$shipping;
$flash=flash_get();
include 'shared/header.php';
?>
<div class="page-hdr" style="padding-top:68px"><div class="page-hdr-inner"><h1>🛍️ Shopping Cart</h1><p><?= count($items) ?> item<?= count($items)!=1?'s':'' ?></p></div></div>
<section style="padding:2rem 0 4rem;background:var(--bg-2)">
<div class="container-main">
  <?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
  <?php if(!is_logged_in()): ?>
    <div class="empty-state"><div class="empty-icon">🔑</div><h3>Sign in to view your cart</h3><p><a href="login.php" class="btn btn-primary" style="margin-top:1rem;display:inline-flex">Sign In</a></p></div>
  <?php elseif(empty($items)): ?>
    <div class="empty-state"><div class="empty-icon">🛍️</div><h3>Your cart is empty</h3><p>Add some items to get started!</p><a href="products.php" class="btn btn-primary" style="margin-top:1.25rem;display:inline-flex">Browse Products</a></div>
  <?php else: ?>
  <div class="grid-2" style="gap:2rem;align-items:start">
    <div>
      <?php foreach($items as $i):
        $ip=(!empty($i['sale_price'])&&$i['sale_price']<$i['price'])?$i['sale_price']:$i['price'];
        $isrc=!empty($i['img_url'])?(str_starts_with($i['img_url'],'http')?$i['img_url']:'uploads/products/'.$i['img_url']):'';
      ?>
      <div class="cart-item" style="background:var(--white);padding:1rem;border-radius:var(--radius);border:1px solid var(--border);margin-bottom:.75rem">
        <div class="cart-item-img"><?php if($isrc): ?><img src="<?= clean($isrc) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:var(--radius-sm)"><?php else: ?>👕<?php endif; ?></div>
        <div style="flex:1">
          <div style="font-weight:600;font-size:.9rem;margin-bottom:.25rem"><?= clean($i['name']) ?></div>
          <?php if($i['size']||$i['color']): ?><div style="font-size:.78rem;color:var(--text-3);margin-bottom:.3rem">Size: <?= clean($i['size']??'-') ?> · Color: <?= clean($i['color']??'-') ?></div><?php endif; ?>
          <div style="font-weight:700;color:var(--primary)"><?= price($ip*$i['quantity']) ?></div>
          <div style="display:flex;align-items:center;gap:.75rem;margin-top:.5rem;flex-wrap:wrap">
            <form method="POST" action="cart_action.php" style="display:flex;align-items:center;gap:.4rem;margin:0">
              <input type="hidden" name="action" value="update"><input type="hidden" name="cart_id" value="<?= $i['cart_id'] ?>">
              <button type="submit" name="quantity" value="<?= $i['quantity']-1 ?>" class="btn btn-sm btn-outline-dark" style="width:28px;height:28px;padding:0;justify-content:center;font-size:.9rem;font-weight:700">−</button>
              <span style="font-weight:700;min-width:24px;text-align:center"><?= $i['quantity'] ?></span>
              <button type="submit" name="quantity" value="<?= $i['quantity']+1 ?>" class="btn btn-sm btn-outline-dark" style="width:28px;height:28px;padding:0;justify-content:center;font-size:.9rem;font-weight:700" <?= $i['quantity']>=$i['stock_qty']?'disabled':'' ?>>+</button>
            </form>
            <form method="POST" action="cart_action.php" style="margin:0">
              <input type="hidden" name="action" value="remove"><input type="hidden" name="cart_id" value="<?= $i['cart_id'] ?>">
              <button type="submit" style="color:var(--red);font-size:.78rem;font-weight:600;background:none;border:none;cursor:pointer">✕ Remove</button>
            </form>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <form method="POST" action="cart_action.php" style="margin-top:.5rem">
        <input type="hidden" name="action" value="clear">
        <button type="submit" class="btn btn-outline-dark btn-sm" data-confirm="Clear all cart items?">🗑 Clear Cart</button>
      </form>
    </div>
    <!-- Summary -->
    <div class="card-box card-box-body" style="position:sticky;top:80px">
      <h4 style="margin-bottom:1.25rem">Order Summary</h4>
      <div class="cart-total-row"><span>Subtotal</span><span><?= price($subtotal) ?></span></div>
      <div class="cart-total-row"><span>Shipping</span><span><?= $shipping>0?price($shipping):'<span style="color:var(--green)">Free</span>' ?></span></div>
      <?php if($shipping>0): ?><div style="font-size:.76rem;color:var(--text-3);margin-bottom:.5rem">Add <?= price($free_ship-$subtotal) ?> more for free shipping</div><?php else: ?><div style="font-size:.76rem;color:var(--green);margin-bottom:.5rem">🎉 You qualify for free shipping!</div><?php endif; ?>
      <div class="cart-total-row cart-grand"><span>Total</span><span><?= price($total) ?></span></div>
      <a href="checkout.php" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:.75rem;padding:.85rem"><i class="fas fa-lock"></i> Checkout</a>
      <a href="products.php" class="btn btn-outline-dark" style="width:100%;justify-content:center;margin-top:.5rem">← Continue Shopping</a>
    </div>
  </div>
  <?php endif; ?>
</div>
</section>
<?php include 'shared/footer.php'; ?>
