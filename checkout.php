<?php
session_start(); require_once 'db_config.php';
if(!is_logged_in()){ flash_set('error','Please sign in to checkout.'); redirect('login.php?msg=login_required'); }
check_session_timeout();
track_visitor();
$uid=$_SESSION['user_id'];
$items=fetch_all("SELECT c.*,p.name,p.price,p.sale_price,p.stock_qty,p.img_url FROM cart c JOIN products p ON c.product_id=p.product_id WHERE c.user_id=? ORDER BY c.added_at DESC","i",[$uid]);
if(empty($items)){ flash_set('error','Your cart is empty.'); redirect('cart.php'); }
$subtotal=0;
foreach($items as $i){ $pr=(!empty($i['sale_price'])&&$i['sale_price']<$i['price'])?$i['sale_price']:$i['price']; $subtotal+=$pr*$i['quantity']; }
$free_ship=(float)(fetch_row("SELECT val FROM settings WHERE `key`='free_ship_above'")['val']??999);
$ship_cost=(float)(fetch_row("SELECT val FROM settings WHERE `key`='shipping_cost'")['val']??49);
$shipping=$subtotal>=$free_ship?0:$ship_cost;
$user=fetch_row("SELECT * FROM users WHERE user_id=?","i",[$uid]);
$saved_addrs=fetch_all("SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC","i",[$uid]);
$disc=0; $coupon_code='';
$applied=$_SESSION['coupon']??null;
if($applied){
  $cp=fetch_row("SELECT * FROM coupons WHERE code=? AND is_active=1 AND valid_until>=CURDATE()","s",[$applied]);
  if($cp){ $disc=$cp['type']==='percent'?round($subtotal*$cp['value']/100,2):min($subtotal,(float)$cp['value']); $coupon_code=$applied; }
  else unset($_SESSION['coupon']);
}
$total=max(0,$subtotal-$disc)+$shipping;
$errors=[]; $page_title='Checkout'; $active_page=''; $base='';

// Persist form data across POST errors
$post = $_SESSION['checkout_post'] ?? [];
unset($_SESSION['checkout_post']);

// Apply coupon
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['apply_coupon'])){
  $code=strtoupper(trim($_POST['coupon_code']??''));
  $_SESSION['checkout_post']=$_POST; // preserve form
  $cp=fetch_row("SELECT * FROM coupons WHERE code=? AND is_active=1 AND valid_until>=CURDATE() AND valid_from<=CURDATE()","s",[$code]);
  if(!$cp){ flash_set('error','Invalid or expired coupon code.'); }
  elseif($cp['min_order']>0 && $subtotal<$cp['min_order']){ flash_set('error','Minimum order of '.price($cp['min_order']).' required.'); }
  elseif($cp['max_uses'] && $cp['used_count']>=$cp['max_uses']){ flash_set('error','Coupon usage limit reached.'); }
  else { $_SESSION['coupon']=$code; flash_set('success','Coupon applied! You save '.price($cp['type']==='percent'?round($subtotal*$cp['value']/100,2):$cp['value'])); }
  redirect('checkout.php');
}
if(isset($_GET['remove_coupon'])){ unset($_SESSION['coupon']); redirect('checkout.php'); }

// Place order
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['place_order'])){
  $sname=trim($_POST['ship_name']??'');
  $sphone=trim($_POST['ship_phone']??'');
  $sstreet=trim($_POST['ship_street']??'');
  $scity=trim($_POST['ship_city']??'');
  $sstate=trim($_POST['ship_state']??'');
  $spin=trim($_POST['ship_pin']??'');
  $pmethod=trim($_POST['payment_method']??'');
  $notes=trim($_POST['notes']??'');
  if(!$sname) $errors['ship_name']='Name required';
  if(!$sphone) $errors['ship_phone']='Phone required';
  elseif(!preg_match('/^[0-9+\s\-]{7,15}$/',$sphone)) $errors['ship_phone']='Enter valid phone';
  if(!$sstreet) $errors['ship_street']='Address required';
  if(!$scity) $errors['ship_city']='City required';
  if(!$sstate) $errors['ship_state']='State required';
  if(!$spin) $errors['ship_pin']='Pincode required';
  $valid_pm=['COD','UPI','Card','Wallet','Net Banking'];
  if(!in_array($pmethod,$valid_pm)) $errors['payment_method']='Select payment method';
  if($errors){
    // Save POST to session so form fields repopulate after redirect
    $_SESSION['checkout_post']=$_POST;
    $_SESSION['checkout_errors']=$errors;
    redirect('checkout.php');
  }
  // No errors — place order
  $onum=order_num();
  $pay_status=$pmethod==='COD'?'Unpaid':'Paid';
  $exp=date('Y-m-d',strtotime('+5 days'));
  $res=run_query("INSERT INTO orders (order_number,user_id,subtotal,discount_amt,shipping_cost,total_amount,coupon_code,payment_method,payment_status,ship_name,ship_phone,ship_street,ship_city,ship_state,ship_pin,expected_date,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
    "siddddsssssssssss",[$onum,(int)$uid,(float)$subtotal,(float)$disc,(float)$shipping,(float)$total,$coupon_code?:null,$pmethod,$pay_status,$sname,$sphone,$sstreet,$scity,$sstate,$spin,$exp,$notes?:null]);
  $oid=$res['insert_id']??0;
  if($oid){
    foreach($items as $i){
      $ip=(!empty($i['sale_price'])&&$i['sale_price']<$i['price'])?(float)$i['sale_price']:(float)$i['price'];
      run_query("INSERT INTO order_items (order_id,product_id,product_name,size,color,quantity,unit_price,total_price) VALUES (?,?,?,?,?,?,?,?)",
        "iisssids",[(int)$oid,(int)$i['product_id'],$i['name'],$i['size']??null,$i['color']??null,(int)$i['quantity'],$ip,$ip*$i['quantity']]);
      run_query("UPDATE products SET stock_qty=stock_qty-?,total_sold=total_sold+? WHERE product_id=?","iii",[(int)$i['quantity'],(int)$i['quantity'],(int)$i['product_id']]);
    }
    if($coupon_code) run_query("UPDATE coupons SET used_count=used_count+1 WHERE code=?","s",[$coupon_code]);
    run_query("INSERT INTO order_history (order_id,new_status,note,changed_by) VALUES (?,?,?,?)","issi",[(int)$oid,'Pending','Order placed',intval($uid)]);
    run_query("DELETE FROM cart WHERE user_id=?","i",[(int)$uid]);
    unset($_SESSION['coupon'],$_SESSION['checkout_post'],$_SESSION['checkout_errors']);
    // Send confirmation email
    $to=$user['email'];
    $subject="Order Confirmed — $onum | URBLY";
    $body="Hi {$user['full_name']},\n\nThank you for your order!\n\nOrder #: $onum\nTotal: ".price($total)."\nPayment: $pmethod\n\nDelivery to: $sname, $sstreet, $scity, $sstate — $spin\nExpected by: ".date('d M Y',strtotime($exp))."\n\nTrack your order in your dashboard.\n\n— The URBLY Team";
    @mail($to,$subject,$body,"From: ".get_setting('site_email')."\r\nContent-Type: text/plain; charset=UTF-8");
    flash_set('success','🎉 Order #'.$onum.' placed! Confirmation email sent. Track it in your dashboard.');
    redirect('user/dashboard.php?s=orders');
  }
}

// Load persisted errors from session (after redirect)
if(!$errors && !empty($_SESSION['checkout_errors'])){
  $errors=$_SESSION['checkout_errors'];
  unset($_SESSION['checkout_errors']);
}

// Helper: get field value (from saved post or user default)
function fv($key,$default=''){
  global $post;
  return htmlspecialchars(trim($post[$key] ?? $default), ENT_QUOTES, 'UTF-8');
}

$flash=flash_get();
include 'shared/header.php';
?>
<div class="page-hdr" style="padding-top:68px"><div class="page-hdr-inner"><h1>🔒 Secure Checkout</h1></div></div>
<section style="padding:2rem 0 4rem;background:var(--bg-2)">
<div class="container-sm">
  <?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
  <form method="POST" data-val novalidate>
  <div class="grid-2" style="gap:2rem;align-items:start">
    <div>
      <!-- Address -->
      <div class="card-box card-box-body" style="margin-bottom:1.25rem">
        <h4 style="margin-bottom:1.25rem">🚚 Delivery Address</h4>
        <?php if(!empty($saved_addrs)): ?>
        <div style="margin-bottom:1.25rem">
          <label class="f-label">Use Saved Address</label>
          <?php foreach($saved_addrs as $a): ?>
          <div style="border:1.5px solid var(--border);border-radius:var(--radius-sm);padding:.75rem 1rem;margin-bottom:.5rem;cursor:pointer" onclick="fillAddr(<?= htmlspecialchars(json_encode($a)) ?>)">
            <strong><?= clean($a['label']) ?> — <?= clean($a['full_name']) ?></strong>
            <div style="font-size:.82rem;color:var(--text-2)"><?= clean($a['street']) ?>, <?= clean($a['city']) ?>, <?= clean($a['state']) ?> <?= clean($a['pincode']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="grid-2" style="gap:.75rem">
          <div class="f-group">
            <label class="f-label">Full Name *</label>
            <input class="f-input <?= isset($errors['ship_name'])?'f-invalid':'' ?>" type="text" name="ship_name" id="fn" value="<?= fv('ship_name',$user['full_name']??'') ?>" data-v="req" data-label="Name" data-err="c1">
            <span class="err-msg" id="c1"><?= $errors['ship_name']??'' ?></span>
          </div>
          <div class="f-group">
            <label class="f-label">Phone *</label>
            <input class="f-input <?= isset($errors['ship_phone'])?'f-invalid':'' ?>" type="text" name="ship_phone" id="fp" value="<?= fv('ship_phone',$user['phone']??'') ?>" data-v="req" data-label="Phone" data-err="c2">
            <span class="err-msg" id="c2"><?= $errors['ship_phone']??'' ?></span>
          </div>
        </div>
        <div class="f-group">
          <label class="f-label">Street Address *</label>
          <input class="f-input <?= isset($errors['ship_street'])?'f-invalid':'' ?>" type="text" name="ship_street" id="fs" value="<?= fv('ship_street') ?>" data-v="req" data-label="Address" data-err="c3">
          <span class="err-msg" id="c3"><?= $errors['ship_street']??'' ?></span>
        </div>
        <div class="grid-2" style="gap:.75rem">
          <div class="f-group">
            <label class="f-label">City *</label>
            <input class="f-input <?= isset($errors['ship_city'])?'f-invalid':'' ?>" type="text" name="ship_city" id="fc" value="<?= fv('ship_city') ?>" data-v="req" data-label="City" data-err="c4">
            <span class="err-msg" id="c4"><?= $errors['ship_city']??'' ?></span>
          </div>
          <div class="f-group">
            <label class="f-label">State *</label>
            <input class="f-input <?= isset($errors['ship_state'])?'f-invalid':'' ?>" type="text" name="ship_state" id="fst" value="<?= fv('ship_state') ?>" data-v="req" data-label="State" data-err="c5">
            <span class="err-msg" id="c5"><?= $errors['ship_state']??'' ?></span>
          </div>
        </div>
        <div class="f-group">
          <label class="f-label">Pincode *</label>
          <input class="f-input <?= isset($errors['ship_pin'])?'f-invalid':'' ?>" type="text" name="ship_pin" id="fpin" style="max-width:180px" value="<?= fv('ship_pin') ?>" data-v="req" data-label="Pincode" data-err="c6">
          <span class="err-msg" id="c6"><?= $errors['ship_pin']??'' ?></span>
        </div>
        <div class="f-group">
          <label class="f-label">Order Notes (optional)</label>
          <textarea class="f-textarea" name="notes" style="min-height:70px" placeholder="Special instructions…"><?= fv('notes') ?></textarea>
        </div>
      </div>
      <!-- Payment -->
      <div class="card-box card-box-body">
        <h4 style="margin-bottom:1.25rem">💳 Payment Method</h4>
        <?php $saved_pm=fv('payment_method'); ?>
        <?php foreach(['COD'=>['🚚','Cash on Delivery','Pay when delivered'],'UPI'=>['📱','UPI Payment','GPay, PhonePe, Paytm'],'Card'=>['💳','Credit / Debit Card','All major cards'],'Net Banking'=>['🏦','Net Banking','All major banks'],'Wallet'=>['👛','Digital Wallet','Paytm, Amazon Pay']] as $k=>[$ico,$lbl,$sub]): ?>
        <label style="display:flex;align-items:center;gap:1rem;border:2px solid <?= $saved_pm===$k?'var(--accent)':'var(--border)' ?>;border-radius:var(--radius-sm);padding:.875rem 1rem;margin-bottom:.6rem;cursor:pointer;transition:var(--transition)" onmouseover="this.style.borderColor='var(--accent)'" onmouseout="if(!this.querySelector('input:checked'))this.style.borderColor='var(--border)'">
          <input type="radio" name="payment_method" value="<?= $k ?>" <?= $saved_pm===$k?'checked':'' ?> style="accent-color:var(--accent)" onclick="document.querySelectorAll('form label[onmouseover]').forEach(l=>l.style.borderColor=l.querySelector('input:checked')?'var(--accent)':'var(--border)')">
          <span style="font-size:1.4rem"><?= $ico ?></span>
          <div><div style="font-weight:700;font-size:.9rem"><?= $lbl ?></div><div style="font-size:.76rem;color:var(--text-3)"><?= $sub ?></div></div>
        </label>
        <?php endforeach; ?>
        <span class="err-msg" style="display:block"><?= $errors['payment_method']??'' ?></span>
      </div>
    </div>
    <!-- Summary -->
    <div class="card-box card-box-body" style="position:sticky;top:80px">
      <h4 style="margin-bottom:1rem">Order Summary</h4>
      <?php foreach($items as $i): $ip=(!empty($i['sale_price'])&&$i['sale_price']<$i['price'])?$i['sale_price']:$i['price']; ?>
      <div style="display:flex;justify-content:space-between;font-size:.85rem;padding:.3rem 0;border-bottom:1px solid var(--border)">
        <span><?= clean($i['name']) ?><?= $i['size']?" (S:{$i['size']})":'' ?> ×<?= $i['quantity'] ?></span>
        <span style="font-weight:600"><?= price($ip*$i['quantity']) ?></span>
      </div>
      <?php endforeach; ?>
      <div class="cart-total-row" style="margin-top:.75rem"><span>Subtotal</span><span><?= price($subtotal) ?></span></div>
      <?php if($disc>0): ?>
      <div class="cart-total-row" style="color:var(--green)"><span>Coupon (<?= clean($coupon_code) ?>)</span><span>-<?= price($disc) ?></span></div>
      <a href="?remove_coupon=1" style="font-size:.75rem;color:var(--red);text-decoration:none">✕ Remove coupon</a>
      <?php endif; ?>
      <div class="cart-total-row"><span>Shipping</span><span><?= $shipping>0?price($shipping):'<span style="color:var(--green)">Free</span>' ?></span></div>
      <div class="cart-total-row cart-grand"><span>Total</span><span><?= price($total) ?></span></div>
      <!-- Coupon -->
      <div style="margin:.75rem 0;padding:.75rem 0;border-top:1px solid var(--border)">
        <label class="f-label">Coupon Code</label>
        <div style="display:flex;gap:.5rem;margin-top:.3rem">
          <input class="f-input" type="text" name="coupon_code" placeholder="WELCOME10" value="<?= clean($coupon_code ?: fv('coupon_code')) ?>" style="flex:1">
          <button type="submit" name="apply_coupon" value="1" class="btn btn-outline-dark btn-sm" style="flex-shrink:0">Apply</button>
        </div>
      </div>
      <button type="submit" name="place_order" value="1" class="btn btn-primary" style="width:100%;justify-content:center;padding:.9rem;font-size:.95rem">
        <i class="fas fa-lock"></i> Place Order — <?= price($total) ?>
      </button>
      <div style="text-align:center;margin-top:.75rem;font-size:.75rem;color:var(--text-3)">🔒 Secure encrypted checkout</div>
    </div>
  </div>
  </form>
</div>
</section>
<script>
function fillAddr(a){
  document.getElementById('fn').value=a.full_name||'';
  document.getElementById('fp').value=a.phone||'';
  document.getElementById('fs').value=a.street||'';
  document.getElementById('fc').value=a.city||'';
  document.getElementById('fst').value=a.state||'';
  document.getElementById('fpin').value=a.pincode||'';
}
</script>
<?php include 'shared/footer.php'; ?>
