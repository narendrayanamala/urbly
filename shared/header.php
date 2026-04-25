<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$page_title  = $page_title  ?? 'URBLY';
$active_page = $active_page ?? '';
$base        = $base        ?? '';
$cart_n = 0; $wish_n = 0;
if (isset($connection) && is_logged_in()) {
    $cart_n = cart_count($_SESSION['user_id']);
    $wish_n = wish_count($_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= clean($page_title) ?> | URBLY</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $base ?>css/style.css">
  <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body>

<!-- Announce Bar -->
<div class="announce-bar">
  🎉 Free shipping on orders above <strong>₹999</strong> &nbsp;|&nbsp;
  Use code <strong>WELCOME10</strong> for 10% off your first order!
</div>

<!-- Navbar -->
<nav class="navbar" id="navbar">
  <div class="nav-container">

    <a href="<?= $base ?>index.php" class="nav-logo">URB<span>LY</span></a>

    <!-- Desktop Search -->
    <form method="GET" action="<?= $base ?>products.php" class="nav-search-form">
      <input type="text" name="search" placeholder="Search clothing…"
             value="<?= clean($_GET['search'] ?? '') ?>">
      <button type="submit"><i class="fas fa-search"></i></button>
    </form>

    <!-- Desktop Nav -->
    <ul class="nav-links" id="navLinks">
      <li><a href="<?= $base ?>index.php"    class="<?= $active_page==='home'    ?'active':'' ?>">Home</a></li>
      <li><a href="<?= $base ?>products.php" class="<?= $active_page==='products'?'active':'' ?>">Shop</a></li>
       <li><a href="<?= $base ?>services.php" class="<?= $active_page==='services'?'active':'' ?>">Services</a></li>
      <li><a href="<?= $base ?>coupons.php"  class="<?= $active_page==='coupons' ?'active':'' ?>">Offers</a></li>
      <li><a href="<?= $base ?>contact.php"  class="<?= $active_page==='contact' ?'active':'' ?>">Contact</a></li>

      <?php if (is_logged_in()): ?>
        <li>
          <a href="<?= $base ?>wishlist.php" class="nav-icon-btn" title="Wishlist">
            <i class="far fa-heart"></i>
            <?php if ($wish_n > 0): ?><span class="nav-badge"><?= $wish_n ?></span><?php endif; ?>
          </a>
        </li>
        <li>
          <a href="<?= $base ?>cart.php" class="nav-icon-btn <?= $active_page==='cart'?'active':'' ?>" title="Cart">
            <i class="fas fa-shopping-bag"></i>
            <?php if ($cart_n > 0): ?><span class="nav-badge" id="cartBadgeNav"><?= $cart_n ?></span><?php endif; ?>
          </a>
        </li>
        <!-- User Dropdown -->
        <li class="nav-user-wrap">
          <button class="nav-user-btn" id="userDropBtn">
            <div class="nav-avatar" style="overflow:hidden;padding:0"><?php $__nu=isset($connection)&&is_logged_in()?fetch_row("SELECT profile_pic,full_name FROM users WHERE user_id=?","i",[$_SESSION['user_id']]):null; echo $__nu?render_avatar($__nu,32):'<span style="font-size:.85rem;font-weight:800;color:var(--primary)">'.(strtoupper(substr($_SESSION['full_name']??'U',0,1))).'</span>'; ?></div>
            <?= clean(explode(' ',$_SESSION['full_name']??'User')[0]) ?>
            <i class="fas fa-chevron-down" style="font-size:.55rem;opacity:.6"></i>
          </button>
          <div class="nav-dropdown" id="userDropdown">
            <div class="nav-drop-head">
              <strong><?= clean($_SESSION['full_name']??'') ?></strong>
              <span><?= clean($_SESSION['email']??'') ?></span>
            </div>
            <?php if (is_admin()): ?>
              <a href="<?= $base ?>admin/dashboard.php"><i class="fas fa-cog"></i> Admin Panel</a>
            <?php endif; ?>
            <a href="<?= $base ?>user/dashboard.php"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="<?= $base ?>user/dashboard.php?s=orders"><i class="fas fa-box"></i> My Orders</a>
            <a href="<?= $base ?>user/dashboard.php?s=profile"><i class="fas fa-user"></i> Profile</a>
            <a href="<?= $base ?>wishlist.php"><i class="far fa-heart"></i> Wishlist</a>
            <hr>
            <a href="<?= $base ?>logout.php" class="drop-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
          </div>
        </li>
      <?php else: ?>
        <li>
          <a href="<?= $base ?>cart.php" class="nav-icon-btn" title="Cart">
            <i class="fas fa-shopping-bag"></i>
          </a>
        </li>
        <li><a href="<?= $base ?>login.php"    class="nav-btn-login <?= $active_page==='login'?'active':'' ?>">Login</a></li>
        <li><a href="<?= $base ?>register.php" class="nav-btn-register">Register</a></li>
      <?php endif; ?>
    </ul>

    <button class="hamburger" id="hamburger">
      <span></span><span></span><span></span>
    </button>

  </div><!-- /nav-container -->
</nav>

<!-- Mobile Nav -->
<div class="mobile-nav" id="mobileNav">
  <form method="GET" action="<?= $base ?>products.php" class="mob-search">
    <input type="text" name="search" placeholder="Search clothing…">
    <button type="submit"><i class="fas fa-search"></i></button>
  </form>
  <a href="<?= $base ?>index.php">🏠 Home</a>
  <a href="<?= $base ?>products.php">👗 Shop</a>
  <a href="<?= $base ?>coupons.php">🏷️ Offers</a>
  <a href="<?= $base ?>contact.php">📧 Contact</a>
  <?php if (is_logged_in()): ?>
    <?php if (is_admin()): ?><a href="<?= $base ?>admin/dashboard.php">⚙️ Admin Panel</a><?php endif; ?>
    <a href="<?= $base ?>user/dashboard.php">📊 Dashboard</a>
    <a href="<?= $base ?>cart.php">🛍️ Cart<?= $cart_n>0?" ($cart_n)":'' ?></a>
    <a href="<?= $base ?>wishlist.php">❤️ Wishlist<?= $wish_n>0?" ($wish_n)":'' ?></a>
    <a href="<?= $base ?>logout.php" style="color:#ef4444">🚪 Logout</a>
  <?php else: ?>
    <a href="<?= $base ?>login.php">🔑 Login</a>
    <a href="<?= $base ?>register.php">📝 Register</a>
  <?php endif; ?>
</div>

<div id="toastBox"></div>

<script>
const hamburger=document.getElementById('hamburger');
const mobileNav=document.getElementById('mobileNav');
hamburger.addEventListener('click',function(){
  this.classList.toggle('open');
  mobileNav.classList.toggle('open');
});
const userDropBtn=document.getElementById('userDropBtn');
const userDropdown=document.getElementById('userDropdown');
if(userDropBtn){
  userDropBtn.addEventListener('click',function(e){
    e.stopPropagation();
    userDropdown.classList.toggle('open');
  });
  document.addEventListener('click',function(){ userDropdown.classList.remove('open'); });
}
window.addEventListener('scroll',function(){
  document.getElementById('navbar').classList.toggle('scrolled',window.scrollY>10);
},{passive:true});

function showToast(msg,type='success'){
  const b=document.getElementById('toastBox');
  const t=document.createElement('div');
  t.className='toast toast-'+type;
  t.innerHTML=msg;
  b.appendChild(t);
  setTimeout(()=>t.classList.add('show'),10);
  setTimeout(()=>{t.classList.remove('show');setTimeout(()=>t.remove(),400);},3500);
}
window.showToast=showToast;
</script>
