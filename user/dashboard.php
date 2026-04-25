<?php
session_start(); require_once '../db_config.php';
if(!is_logged_in()){ redirect('../login.php?msg=login_required'); }
if(is_admin()){ redirect('../admin/dashboard.php'); }
check_session_timeout();
track_visitor();
$uid=$_SESSION['user_id'];
$user=fetch_row("SELECT * FROM users WHERE user_id=?","i",[$uid]);
$s=$_GET['s']??'overview';
$success=$error='';

// PROFILE UPDATE
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['act'])){
  $act=$_POST['act'];

  if($act==='profile'){
    $name=trim($_POST['full_name']??'');
    $phone=trim($_POST['phone']??'');
    $gender=trim($_POST['gender']??'');
    $dob=trim($_POST['dob']??'');
    $uname=trim($_POST['username']??'');
    $new_email=trim($_POST['email']??'');
    $bio=trim($_POST['bio']??'');
    if(!$name){ $error='Full name is required.'; }
    else {
      // Handle email change
      if($new_email && $new_email !== $user['email']) {
        if(!filter_var($new_email, FILTER_VALIDATE_EMAIL)) { $error='Invalid email address.'; }
        else {
          $existing=fetch_row("SELECT user_id FROM users WHERE email=? AND user_id!=?","si",[$new_email,$uid]);
          if($existing){ $error='This email is already registered to another account.'; }
        }
      }
      if(!$error){
        $email_to_save = ($new_email && filter_var($new_email,FILTER_VALIDATE_EMAIL)) ? $new_email : $user['email'];
        // Handle avatar upload
        $pic = $user['profile_pic'];
        if(!empty($_FILES['profile_pic']['name'])){
          $up = upload_image('profile_pic','avatars',$pic);
          if($up['ok']) $pic=$up['filename'];
          else { $error=$up['error']; $s='profile'; }
        }
        if(!$error){
          run_query("UPDATE users SET full_name=?,phone=?,gender=?,dob=?,username=?,email=?,profile_pic=?,bio=? WHERE user_id=?",
            "ssssssssi",[$name,$phone?:null,$gender?:null,$dob?:null,$uname?:null,$email_to_save,$pic?:null,$bio?:null,$uid]);
          $_SESSION['full_name']=$name;
          $_SESSION['email']=$email_to_save;
          $user=fetch_row("SELECT * FROM users WHERE user_id=?","i",[$uid]);
          $success='Profile updated!';
        }
      }
    }
    $s='profile';
  }

  if($act==='password'){
    $old=$_POST['old_pw']??''; $new=$_POST['new_pw']??''; $con=$_POST['con_pw']??'';
    if(!check_pw($old,$user['password_hash'])){ $error='Current password incorrect.'; }
    elseif(strlen($new)<8){ $error='New password must be 8+ characters.'; }
    elseif($new!==$con){ $error='Passwords do not match.'; }
    else{ run_query("UPDATE users SET password_hash=? WHERE user_id=?","si",[hash_pw($new),$uid]); $success='Password changed!'; }
    $s='security';
  }

  if($act==='add_address'){
    $lbl=trim($_POST['alabel']??'Home');
    $aname=trim($_POST['aname']??''); $aphone=trim($_POST['aphone']??'');
    $str=trim($_POST['astreet']??''); $city=trim($_POST['acity']??'');
    $state=trim($_POST['astate']??''); $pin=trim($_POST['apin']??'');
    if($aname&&$str&&$city&&$state&&$pin){
      run_query("INSERT INTO addresses (user_id,label,full_name,phone,street,city,state,pincode) VALUES (?,?,?,?,?,?,?,?)","isssssss",[$uid,$lbl,$aname,$aphone,$str,$city,$state,$pin]);
      $success='Address saved!';
    } else $error='Please fill all address fields.';
    $s='addresses';
  }

  if($act==='del_address'){
    $aid=(int)($_POST['addr_id']??0);
    run_query("DELETE FROM addresses WHERE addr_id=? AND user_id=?","ii",[$aid,$uid]);
    $success='Address deleted.'; $s='addresses';
  }
}

// Fetch data
$stats=[
  'orders'  =>fetch_row("SELECT COUNT(*) c FROM orders WHERE user_id=?","i",[$uid])['c']??0,
  'spent'   =>fetch_row("SELECT COALESCE(SUM(total_amount),0) c FROM orders WHERE user_id=? AND payment_status='Paid'","i",[$uid])['c']??0,
  'pending' =>fetch_row("SELECT COUNT(*) c FROM orders WHERE user_id=? AND status='Pending'","i",[$uid])['c']??0,
  'reviews' =>fetch_row("SELECT COUNT(*) c FROM reviews WHERE user_id=?","i",[$uid])['c']??0,
  'wishlist'=>fetch_row("SELECT COUNT(*) c FROM wishlist WHERE user_id=?","i",[$uid])['c']??0,
];
$orders   =fetch_all("SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE order_id=o.order_id) itms FROM orders o WHERE o.user_id=? ORDER BY o.created_at DESC","i",[$uid]);
$wishlist =fetch_all("SELECT w.*,p.name,p.price,p.sale_price,p.img_url,p.stock_qty,p.avg_rating,p.review_count,p.brand,p.is_featured,p.product_id FROM wishlist w JOIN products p ON w.product_id=p.product_id WHERE w.user_id=?","i",[$uid]);
$addresses=fetch_all("SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC,addr_id","i",[$uid]);
$my_revs  =fetch_all("SELECT r.*,p.name pname FROM reviews r JOIN products p ON r.product_id=p.product_id WHERE r.user_id=? ORDER BY r.created_at DESC","i",[$uid]);
$view_oid =(int)($_GET['oid']??0);
if($view_oid){ $ord=fetch_row("SELECT * FROM orders WHERE order_id=? AND user_id=?","ii",[$view_oid,$uid]); $ord_items=fetch_all("SELECT * FROM order_items WHERE order_id=?","i",[$view_oid]); $ord_hist=fetch_all("SELECT * FROM order_history WHERE order_id=? ORDER BY changed_at ASC","i",[$view_oid]); }

$page_title='My Dashboard'; $base='../'; $active_page='dashboard';
$extra_css='<style>.user-dash-wrap{padding-top:68px}</style>';
include '../shared/header.php';
?>
<!-- Session Timeout JS -->
<script>
(function(){
  var timeout=<?= (int)get_setting('session_timeout') ?: 1800 ?>;
  var warn=120; // warn 2 min before
  var timer,warnTimer;
  function reset(){
    clearTimeout(timer); clearTimeout(warnTimer);
    warnTimer=setTimeout(function(){
      if(confirm('Your session will expire soon due to inactivity. Stay logged in?')){
        fetch('../db_config.php?ping=1');reset();
      }
    },(timeout-warn)*1000);
    timer=setTimeout(function(){ window.location='../logout.php'; },(timeout)*1000);
  }
  document.addEventListener('mousemove',reset);
  document.addEventListener('keypress',reset);
  document.addEventListener('click',reset);
  reset();
})();
</script>

<div class="user-dash-wrap">
  <!-- Sidebar -->
  <div class="user-dash-sidebar" id="uSidebar">
    <div class="a-user-card">
      <div class="a-user-avatar" style="overflow:hidden;padding:0">
        <?= render_avatar($user, 64, '../') ?>
      </div>
      <div class="a-user-name"><?= clean($user['full_name']) ?></div>
      <div class="a-user-role">Customer</div>
    </div>
    <div class="u-nav-label">Menu</div>
    <?php foreach([['overview','📊','Overview'],['orders','📦','My Orders'],['wishlist','❤️','Wishlist'],['reviews','⭐','Reviews'],['addresses','📍','Addresses'],['profile','👤','Profile'],['security','🔒','Security']] as[$k,$ic,$lb]): ?>
      <a href="?s=<?= $k ?>" class="u-nav-link <?= $s===$k?'active':'' ?>"><?= $ic ?> <?= $lb ?></a>
    <?php endforeach; ?>
    <hr style="border-color:rgba(255,255,255,.07);margin:.75rem 0">
    <a href="../logout.php" class="u-nav-link danger">🚪 Logout</a>
  </div>
  <!-- Content -->
  <div class="user-dash-content">
    <?php if($success): ?><div class="alert-box alert-success">✅ <?= clean($success) ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert-box alert-error">⚠️ <?= clean($error) ?></div><?php endif; ?>

    <?php if($s==='overview'): ?>
    <div class="page-title">Welcome Back, <span><?= clean(explode(' ',$user['full_name'])[0]) ?>!</span> 👋</div>
    <p class="page-sub">Here's a snapshot of your URBLY account</p>
    <div class="stats-grid">
      <div class="stat-card" style="--sc:#c9a84c;--si:#fef3c7"><div class="stat-icon">📦</div><div><div class="stat-num"><?= $stats['orders'] ?></div><div class="stat-lbl">Total Orders</div></div></div>
      <div class="stat-card" style="--sc:#2a9d8f;--si:#d1fae5"><div class="stat-icon">💰</div><div><div class="stat-num"><?= price($stats['spent']) ?></div><div class="stat-lbl">Total Spent</div></div></div>
      <div class="stat-card" style="--sc:#3b82f6;--si:#dbeafe"><div class="stat-icon">⏳</div><div><div class="stat-num"><?= $stats['pending'] ?></div><div class="stat-lbl">Pending Orders</div></div></div>
      <div class="stat-card" style="--sc:#7c3aed;--si:#ede9fe"><div class="stat-icon">⭐</div><div><div class="stat-num"><?= $stats['reviews'] ?></div><div class="stat-lbl">Reviews</div></div></div>
    </div>
    <div class="tbl-wrap">
      <div class="tbl-head"><div class="tbl-head-title">Recent Orders</div><a href="?s=orders" class="btn btn-outline-dark btn-sm">View All</a></div>
      <?php if(empty($orders)): ?><div class="empty-state"><div class="empty-icon">📦</div><h3>No orders yet</h3><p><a href="../products.php" style="color:var(--accent)">Start shopping!</a></p></div>
      <?php else: ?><div class="tbl-overflow"><table class="data-tbl"><thead><tr><th>Order #</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach(array_slice($orders,0,5) as $o): ?>
        <tr><td style="font-weight:700;color:var(--accent)"><?= clean($o['order_number']) ?></td><td><?= date('d M Y',strtotime($o['created_at'])) ?></td><td><?= $o['itms'] ?></td><td style="font-weight:700"><?= price($o['total_amount']) ?></td><td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td><td><a href="?s=orders&oid=<?= $o['order_id'] ?>" class="act-btn act-edit">View</a></td></tr>
      <?php endforeach; ?>
      </tbody></table></div><?php endif; ?>
    </div>

    <?php elseif($s==='orders'): ?>
    <?php if($view_oid && !empty($ord)): ?>
      <div style="margin-bottom:1rem"><a href="?s=orders" class="btn btn-outline-dark btn-sm">← Back</a></div>
      <div class="page-title">Order <span>#<?= clean($ord['order_number']) ?></span></div>
      <div class="grid-2" style="gap:1.5rem;align-items:start;margin-top:1rem">
        <div class="card-box card-box-body">
          <h4 style="margin-bottom:1rem">Items</h4>
          <?php foreach($ord_items as $i): ?>
          <div style="display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid var(--border);font-size:.87rem">
            <span><?= clean($i['product_name']) ?><?= $i['size']?" (S:{$i['size']})":'' ?> ×<?= $i['quantity'] ?></span>
            <strong><?= price($i['total_price']) ?></strong>
          </div>
          <?php endforeach; ?>
          <div class="cart-total-row" style="margin-top:.75rem"><span>Subtotal</span><span><?= price($ord['subtotal']) ?></span></div>
          <?php if($ord['discount_amt']>0): ?><div class="cart-total-row" style="color:var(--green)"><span>Discount</span><span>-<?= price($ord['discount_amt']) ?></span></div><?php endif; ?>
          <div class="cart-total-row"><span>Shipping</span><span><?= $ord['shipping_cost']>0?price($ord['shipping_cost']):'Free' ?></span></div>
          <div class="cart-total-row cart-grand"><span>Total</span><span><?= price($ord['total_amount']) ?></span></div>
        </div>
        <div>
          <div class="card-box card-box-body" style="margin-bottom:1rem">
            <h4 style="margin-bottom:.75rem">Delivery Address</h4>
            <p style="font-size:.88rem;line-height:2;color:var(--text-2)"><?= clean($ord['ship_name']) ?><br><?= clean($ord['ship_phone']) ?><br><?= clean($ord['ship_street']) ?><br><?= clean($ord['ship_city']) ?>, <?= clean($ord['ship_state']) ?> — <?= clean($ord['ship_pin']) ?></p>
          </div>
          <div class="card-box card-box-body">
            <h4 style="margin-bottom:.75rem">Status</h4>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem"><span class="badge badge-<?= strtolower($ord['status']) ?>"><?= $ord['status'] ?></span><span class="badge badge-<?= strtolower($ord['payment_status']) ?>"><?= $ord['payment_status'] ?></span></div>
            <div style="font-size:.83rem;color:var(--text-2)">Payment: <?= clean($ord['payment_method']) ?></div>
            <?php if($ord['tracking_no']): ?><div style="font-size:.83rem;margin-top:.3rem">Tracking: <strong><?= clean($ord['tracking_no']) ?></strong></div><?php endif; ?>
            <?php if(!empty($ord_hist)): ?>
            <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border)">
              <?php foreach($ord_hist as $h): ?>
              <div style="display:flex;gap:.6rem;margin-bottom:.5rem;align-items:flex-start">
                <div style="width:8px;height:8px;border-radius:50%;background:var(--accent);margin-top:5px;flex-shrink:0"></div>
                <div><div style="font-size:.82rem;font-weight:600"><?= clean($h['new_status']) ?></div><div style="font-size:.75rem;color:var(--text-3)"><?= date('d M Y g:ia',strtotime($h['changed_at'])) ?></div><?php if($h['note']): ?><div style="font-size:.78rem;color:var(--text-2)"><?= clean($h['note']) ?></div><?php endif; ?></div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="page-title">My <span>Orders</span></div><p class="page-sub"><?= count($orders) ?> orders total</p>
      <?php if(empty($orders)): ?><div class="tbl-wrap"><div class="empty-state"><div class="empty-icon">📦</div><h3>No orders yet</h3><p><a href="../products.php" style="color:var(--accent)">Browse collection</a></p></div></div>
      <?php else: ?><div class="tbl-wrap"><div class="tbl-overflow"><table class="data-tbl"><thead><tr><th>Order #</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach($orders as $o): ?><tr><td style="font-weight:700;color:var(--accent)"><?= clean($o['order_number']) ?></td><td><?= date('d M Y',strtotime($o['created_at'])) ?></td><td><?= $o['itms'] ?></td><td style="font-weight:700"><?= price($o['total_amount']) ?></td><td style="font-size:.82rem"><?= clean($o['payment_method']) ?></td><td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td><td><a href="?s=orders&oid=<?= $o['order_id'] ?>" class="act-btn act-edit">View</a></td></tr><?php endforeach; ?>
      </tbody></table></div></div><?php endif; ?>
    <?php endif; ?>

    <?php elseif($s==='wishlist'): ?>
    <div class="page-title">My <span>Wishlist</span></div><p class="page-sub"><?= count($wishlist) ?> saved items</p>
    <?php if(empty($wishlist)): ?><div class="tbl-wrap"><div class="empty-state"><div class="empty-icon">❤️</div><h3>Wishlist empty</h3><p><a href="../products.php" style="color:var(--accent)">Explore products</a></p></div></div>
    <?php else: ?><div class="prod-grid"><?php foreach($wishlist as $p): include '../shared/product_card.php'; endforeach; ?></div><?php endif; ?>

    <?php elseif($s==='reviews'): ?>
    <div class="page-title">My <span>Reviews</span></div><p class="page-sub"><?= count($my_revs) ?> reviews written</p>
    <?php if(empty($my_revs)): ?><div class="tbl-wrap"><div class="empty-state"><div class="empty-icon">⭐</div><h3>No reviews yet</h3></div></div>
    <?php else: ?><?php foreach($my_revs as $rv): ?><div class="review-card"><div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:.5rem"><div><a href="../product.php?id=<?= $rv['product_id'] ?>" style="font-weight:700;color:var(--accent);text-decoration:none"><?= clean($rv['pname']) ?></a><div class="stars" style="margin-top:.25rem"><?php for($i=1;$i<=5;$i++) echo $i<=$rv['rating']?'<i class="fas fa-star" style="color:#f59e0b"></i>':'<i class="far fa-star" style="color:#ccc"></i>'; ?></div></div><span class="badge badge-<?= $rv['status']==='approved'?'approved':($rv['status']==='rejected'?'rej':'pending') ?>"><?= ucfirst($rv['status']) ?></span></div><?php if($rv['title']): ?><div style="font-weight:700;color:var(--primary);margin-bottom:.3rem"><?= clean($rv['title']) ?></div><?php endif; ?><div style="font-size:.875rem;color:var(--text-2)"><?= nl2br(clean($rv['body']??'')) ?></div><?php if($rv['admin_reply']): ?><div class="admin-reply-box" style="margin-top:.75rem"><strong style="font-size:.75rem;color:var(--accent)">URBLY Reply</strong><p style="margin-top:.3rem"><?= nl2br(clean($rv['admin_reply'])) ?></p></div><?php endif; ?></div><?php endforeach; ?><?php endif; ?>

    <?php elseif($s==='addresses'): ?>
    <div class="flex-between" style="margin-bottom:1.5rem"><div><div class="page-title">My <span>Addresses</span></div></div><button onclick="document.getElementById('addAddr').classList.toggle('hidden')" class="btn btn-primary btn-sm">+ Add Address</button></div>
    <div id="addAddr" class="card-box card-box-body hidden" style="margin-bottom:1.25rem;max-width:600px">
      <h4 style="margin-bottom:1.25rem">New Address</h4>
      <form method="POST" data-val novalidate>
        <input type="hidden" name="act" value="add_address">
        <div class="grid-2" style="gap:.75rem">
          <div class="f-group"><label class="f-label">Label</label><select class="f-select" name="alabel"><option>Home</option><option>Work</option><option>Other</option></select></div>
          <div class="f-group"><label class="f-label">Name *</label><input class="f-input" type="text" name="aname" data-v="req" data-label="Name" data-err="aa1" placeholder="Recipient name"><span class="err-msg" id="aa1"></span></div>
        </div>
        <div class="grid-2" style="gap:.75rem">
          <div class="f-group"><label class="f-label">Phone *</label><input class="f-input" type="text" name="aphone" data-v="req" data-label="Phone" data-err="aa2" placeholder="+91 xxxxx"><span class="err-msg" id="aa2"></span></div>
          <div class="f-group"><label class="f-label">Pincode *</label><input class="f-input" type="text" name="apin" data-v="req" data-label="Pincode" data-err="aa3" placeholder="380001"><span class="err-msg" id="aa3"></span></div>
        </div>
        <div class="f-group"><label class="f-label">Street *</label><input class="f-input" type="text" name="astreet" data-v="req" data-label="Street" data-err="aa4" placeholder="House no., Street, Area"><span class="err-msg" id="aa4"></span></div>
        <div class="grid-2" style="gap:.75rem">
          <div class="f-group"><label class="f-label">City *</label><input class="f-input" type="text" name="acity" data-v="req" data-label="City" data-err="aa5"><span class="err-msg" id="aa5"></span></div>
          <div class="f-group"><label class="f-label">State *</label><input class="f-input" type="text" name="astate" data-v="req" data-label="State" data-err="aa6"><span class="err-msg" id="aa6"></span></div>
        </div>
        <button type="submit" class="btn btn-primary">Save Address</button>
      </form>
    </div>
    <?php if(empty($addresses)): ?><div class="tbl-wrap"><div class="empty-state"><div class="empty-icon">📍</div><h3>No addresses saved</h3></div></div>
    <?php else: ?><div class="grid-2"><?php foreach($addresses as $a): ?><div class="card-box card-box-body"><div style="display:flex;justify-content:space-between;margin-bottom:.75rem"><span class="badge badge-processing"><?= clean($a['label']) ?></span><form method="POST" style="margin:0" onsubmit="return confirm('Delete this address?')"><input type="hidden" name="act" value="del_address"><input type="hidden" name="addr_id" value="<?= $a['addr_id'] ?>"><button type="submit" style="color:var(--red);font-size:.8rem;background:none;border:none;cursor:pointer">🗑 Delete</button></form></div><div style="font-weight:700;margin-bottom:.3rem"><?= clean($a['full_name']) ?></div><div style="font-size:.87rem;color:var(--text-2);line-height:1.8"><?= clean($a['phone']) ?><br><?= clean($a['street']) ?><br><?= clean($a['city']) ?>, <?= clean($a['state']) ?> — <?= clean($a['pincode']) ?></div></div><?php endforeach; ?></div><?php endif; ?>

    <?php elseif($s==='profile'): ?>
    <div class="page-title">Edit <span>Profile</span></div>
    <div class="card-box card-box-body" style="max-width:620px">
      <form method="POST" enctype="multipart/form-data" data-val novalidate>
        <input type="hidden" name="act" value="profile">
        <!-- Avatar Upload -->
        <div class="f-group" style="display:flex;align-items:center;gap:1.25rem;margin-bottom:1.5rem">
          <div id="avatarPreview" style="width:80px;height:80px;border-radius:50%;overflow:hidden;border:3px solid var(--accent);flex-shrink:0">
            <?= render_avatar($user, 80, '../') ?>
          </div>
          <div>
            <label class="f-label" style="margin-bottom:.3rem">Profile Picture <span style="color:var(--text-3);font-weight:400">(optional, max 5MB)</span></label>
            <input type="file" name="profile_pic" id="avatarInput" accept="image/*" style="display:none" onchange="previewAvatar(this)">
            <button type="button" onclick="document.getElementById('avatarInput').click()" class="btn btn-outline-dark btn-sm">📷 Choose Photo</button>
            <?php if($user['profile_pic']): ?>
            <button type="button" onclick="removeAvatar()" class="btn btn-sm" style="color:var(--red);border-color:var(--red);margin-left:.5rem">✕ Remove</button>
            <input type="hidden" name="remove_pic" id="removePicField" value="">
            <?php endif; ?>
          </div>
        </div>
        <div class="grid-2" style="gap:.75rem">
          <div class="f-group"><label class="f-label">Full Name *</label><input class="f-input" type="text" name="full_name" value="<?= clean($user['full_name']) ?>" data-v="req" data-label="Name" data-err="pf1"><span class="err-msg" id="pf1"></span></div>
          <div class="f-group"><label class="f-label">Username</label><input class="f-input" type="text" name="username" value="<?= clean($user['username']??'') ?>" placeholder="optional"></div>
        </div>
        <div class="f-group">
          <label class="f-label">Email Address</label>
          <input class="f-input" type="email" name="email" value="<?= clean($user['email']) ?>" data-v="req|email" data-label="Email" data-err="pf_email" placeholder="your@email.com">
          <span class="err-msg" id="pf_email"></span>
          <div class="f-hint">⚠️ Changing your email will update your login credentials.</div>
        </div>
        <div class="grid-2" style="gap:.75rem">
          <div class="f-group"><label class="f-label">Phone</label><input class="f-input" type="text" name="phone" value="<?= clean($user['phone']??'') ?>" placeholder="+91 xxxxx xxxxx"></div>
          <div class="f-group"><label class="f-label">Gender</label><select class="f-select" name="gender"><option value="">-- Select --</option><?php foreach(['Male','Female','Other'] as $g): ?><option <?= ($user['gender']??'')===$g?'selected':'' ?>><?= $g ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="f-group"><label class="f-label">Date of Birth</label><input class="f-input" type="date" name="dob" value="<?= clean($user['dob']??'') ?>"></div>
        <div class="f-group"><label class="f-label">Bio <span style="color:var(--text-3);font-weight:400">(optional)</span></label><textarea class="f-textarea" name="bio" placeholder="A short bio about yourself…" style="min-height:80px"><?= clean($user['bio']??'') ?></textarea></div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </form>
    </div>

    <?php elseif($s==='security'): ?>
    <div class="page-title">Account <span>Security</span></div>
    <div class="card-box card-box-body" style="max-width:480px">
      <form method="POST" data-val novalidate>
        <input type="hidden" name="act" value="password">
        <div class="f-group"><label class="f-label">Current Password *</label><div class="pw-wrap"><input class="f-input" type="password" name="old_pw" id="op" data-v="req" data-label="Current password" data-err="sp1"><i class="fas fa-eye pw-eye" data-pwtoggle="op"></i></div><span class="err-msg" id="sp1"></span></div>
        <div class="f-group"><label class="f-label">New Password *</label><div class="pw-wrap"><input class="f-input" type="password" name="new_pw" id="np2" data-v="req|min:8" data-label="New password" data-err="sp2"><i class="fas fa-eye pw-eye" data-pwtoggle="np2"></i></div><span class="err-msg" id="sp2"></span></div>
        <div class="f-group"><label class="f-label">Confirm Password *</label><div class="pw-wrap"><input class="f-input" type="password" name="con_pw" id="cp3" data-v="req|match:np2" data-label="Confirm" data-err="sp3"><i class="fas fa-eye pw-eye" data-pwtoggle="cp3"></i></div><span class="err-msg" id="sp3"></span></div>
        <button type="submit" class="btn btn-primary">Change Password</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
<style>
.hidden{display:none!important}
.f-hint{font-size:.76rem;color:var(--text-3);margin-top:.3rem}
</style>
<script>
function previewAvatar(input){
  if(input.files&&input.files[0]){
    var reader=new FileReader();
    reader.onload=function(e){
      var prev=document.getElementById('avatarPreview');
      prev.innerHTML='<img src="'+e.target.result+'" style="width:80px;height:80px;object-fit:cover;border-radius:50%">';
    };
    reader.readAsDataURL(input.files[0]);
  }
}
function removeAvatar(){
  var f=document.getElementById('removePicField');
  if(f) f.value='1';
  var prev=document.getElementById('avatarPreview');
  prev.innerHTML='<div style="width:80px;height:80px;border-radius:50%;background:var(--accent);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:800"><?= strtoupper(substr($user['full_name'],0,1)) ?></div>';
  document.getElementById('avatarInput').value='';
}
document.getElementById('hamburger')?.addEventListener('click',function(){
  document.getElementById('uSidebar')?.classList.toggle('open');
});
document.querySelectorAll('.wish-btn').forEach(btn=>{
  btn.addEventListener('click',function(e){
    e.preventDefault();
    const pid=this.dataset.pid,self=this;
    fetch('../wishlist_toggle.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'product_id='+pid})
    .then(r=>r.json()).then(d=>{
      if(d.redirect){location.href=d.redirect;return;}
      self.classList.toggle('wished',d.added);
      self.innerHTML=d.added?'<i class="fas fa-heart"></i>':'<i class="far fa-heart"></i>';
      if(window.showToast) showToast(d.msg,'info');
    });
  });
});
</script>
<?php include '../shared/footer.php'; ?>
