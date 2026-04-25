<?php
ob_start();
require_once '../db_config.php';
if(session_status()===PHP_SESSION_NONE) session_start();
if(!is_logged_in() || !is_admin()){ redirect('../login.php?msg=unauthorized'); }
check_session_timeout();
track_visitor();
$adminPage=$adminPage??'';
$pending_rev=fetch_row("SELECT COUNT(*) c FROM reviews WHERE status='pending'")['c']??0;
$unread_msg =fetch_row("SELECT COUNT(*) c FROM messages WHERE status='unread'")['c']??0;
$admin_user =fetch_row("SELECT * FROM users WHERE user_id=?","i",[$_SESSION['user_id']]);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= clean($page_title??'Admin') ?> | URBLY Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <?php if(isset($extra_css)) echo $extra_css; ?>
</head>
<body style="padding-top:64px;background:var(--bg-2)">

<!-- Session Timeout JS -->
<script>
(function(){
  var timeout=<?= (int)(get_setting('session_timeout') ?: 1800) ?>;
  var t,w;
  function reset(){
    clearTimeout(t);clearTimeout(w);
    w=setTimeout(function(){
      if(confirm('Session expiring soon. Stay logged in?')){ fetch('../db_config.php?ping=1');reset(); }
    },(timeout-120)*1000);
    t=setTimeout(function(){ window.location='../logout.php'; },timeout*1000);
  }
  document.addEventListener('mousemove',reset);
  document.addEventListener('keypress',reset);
  document.addEventListener('click',reset);
  reset();
})();
</script>

<!-- Top Bar -->
<header class="admin-topbar">
  <button class="a-hmbg" id="aHmbg"><span></span><span></span><span></span></button>
  <div class="a-topbar-logo">URB<span>LY</span> <em style="font-style:normal;font-family:var(--font-body);font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;background:#fef3c7;color:#92400e;padding:.15rem .5rem;border-radius:4px;margin-left:.4rem">Admin</em></div>
  <div style="margin-left:auto;display:flex;align-items:center;gap:.75rem">
    <a href="../products.php" target="_blank" class="btn btn-outline-dark btn-sm" style="font-size:.78rem"><i class="fas fa-external-link-alt"></i> View Store</a>
    <div style="position:relative">
      <button id="aUserBtn" style="display:flex;align-items:center;gap:.6rem;background:var(--bg-2);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.4rem .85rem;cursor:pointer;font-family:var(--font-body);font-size:.85rem;font-weight:600">
        <div style="width:28px;height:28px;border-radius:50%;overflow:hidden;flex-shrink:0"><?= render_avatar($admin_user,28,'../') ?></div>
        <?= clean(explode(' ',$_SESSION['full_name']??'Admin')[0]) ?>
        <i class="fas fa-chevron-down" style="font-size:.6rem;opacity:.5"></i>
      </button>
      <div class="nav-dropdown" id="aUserDd" style="right:0;top:calc(100% + 8px)">
        <div class="nav-drop-head"><strong><?= clean($_SESSION['full_name']??'') ?></strong><span><?= clean($_SESSION['email']??'') ?></span></div>
        <a href="profile.php"><i class="fas fa-user-edit"></i> Edit My Profile</a>
        <hr>
        <a href="../logout.php" class="drop-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
  </div>
</header>

<div class="a-overlay" id="aOverlay"></div>
<div class="admin-wrap">

<!-- Sidebar -->
<nav class="admin-sidebar" id="adminSidebar">
  <div class="a-user-card">
    <div class="a-user-avatar" style="overflow:hidden;padding:0"><?= render_avatar($admin_user,56,'../') ?></div>
    <div class="a-user-name"><?= clean($_SESSION['full_name']??'Admin') ?></div>
    <div class="a-user-role">Administrator</div>
  </div>
  <div class="a-nav-label">Overview</div>
  <a href="dashboard.php" class="a-nav-link <?= $adminPage==='dashboard'?'active':'' ?>"><i class="fas fa-tachometer-alt" style="width:18px"></i> Dashboard</a>
  <a href="analytics.php" class="a-nav-link <?= $adminPage==='analytics'?'active':'' ?>"><i class="fas fa-chart-bar" style="width:18px"></i> Analytics</a>
  <div class="a-nav-label">Catalogue</div>
  <a href="products.php"    class="a-nav-link <?= in_array($adminPage,['products','add_product','edit_product'])?'active':'' ?>"><i class="fas fa-box" style="width:18px"></i> Products</a>
  <a href="add_product.php" class="a-nav-link <?= $adminPage==='add_product'?'active':'' ?>" style="padding-left:2.25rem;font-size:.83rem"><i class="fas fa-plus" style="width:18px"></i> Add Product</a>
  <a href="categories.php"  class="a-nav-link <?= $adminPage==='categories'?'active':'' ?>"><i class="fas fa-tags" style="width:18px"></i> Categories</a>
  <div class="a-nav-label">Sales</div>
  <a href="orders.php"  class="a-nav-link <?= $adminPage==='orders'?'active':'' ?>"><i class="fas fa-shopping-cart" style="width:18px"></i> Orders</a>
  <a href="coupons.php" class="a-nav-link <?= $adminPage==='coupons'?'active':'' ?>"><i class="fas fa-tag" style="width:18px"></i> Coupons</a>
  <div class="a-nav-label">Community</div>
  <a href="users.php"    class="a-nav-link <?= $adminPage==='users'?'active':'' ?>"><i class="fas fa-users" style="width:18px"></i> Users</a>
  <a href="reviews.php"  class="a-nav-link <?= $adminPage==='reviews'?'active':'' ?>">
    <i class="fas fa-star" style="width:18px"></i> Reviews
    <?php if($pending_rev>0): ?><span class="a-nav-badge"><?= $pending_rev ?></span><?php endif; ?>
  </a>
  <a href="messages.php" class="a-nav-link <?= $adminPage==='messages'?'active':'' ?>">
    <i class="fas fa-envelope" style="width:18px"></i> Messages
    <?php if($unread_msg>0): ?><span class="a-nav-badge"><?= $unread_msg ?></span><?php endif; ?>
  </a>
  <hr style="border-color:rgba(255,255,255,.07);margin:.75rem 0">
  <a href="profile.php" class="a-nav-link <?= $adminPage==='profile'?'active':'' ?>"><i class="fas fa-user-cog" style="width:18px"></i> My Profile</a>
  <a href="../logout.php" class="a-nav-link danger"><i class="fas fa-sign-out-alt" style="width:18px"></i> Logout</a>
</nav>

<!-- Content -->
<div class="admin-content" id="adminContent">
<div id="toastBox"></div>
<script>
const aHmbg=document.getElementById('aHmbg'),aSidebar=document.getElementById('adminSidebar'),aOverlay=document.getElementById('aOverlay');
function togSide(o){ const isO=o!==undefined?o:!aSidebar.classList.contains('open'); aHmbg.classList.toggle('open',isO); aSidebar.classList.toggle('open',isO); aOverlay.classList.toggle('show',isO); document.body.style.overflow=(isO&&window.innerWidth<1100)?'hidden':''; }
aHmbg.addEventListener('click',()=>togSide());
aOverlay.addEventListener('click',()=>togSide(false));
window.addEventListener('resize',()=>{ if(window.innerWidth>=1100) togSide(false); });
document.getElementById('aUserBtn')?.addEventListener('click',function(e){ e.stopPropagation(); document.getElementById('aUserDd').classList.toggle('open'); });
document.addEventListener('click',()=>document.getElementById('aUserDd')?.classList.remove('open'));
</script>
<?php
function Toast_flash($type,$msg){ flash_set($type,$msg); }
class Toast { public static function flash($t,$m){ flash_set($t,$m); } }
?>
