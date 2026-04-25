<?php
session_start();
require_once 'db_config.php';
track_visitor();
$page_title = 'Our Services';
$active_page = 'services';
$base = '';
include 'shared/header.php';
?>

<!-- Hero Banner -->
<section class="srv-hero">
  <div class="srv-hero-bg"></div>
  <div class="srv-hero-content">
    <div class="section-label" style="color:var(--accent-light)">What We Offer</div>
    <h1 class="display-title" style="color:#fff;font-size:clamp(2.2rem,5vw,3.8rem);margin-bottom:1rem">
      Crafted for Your<br><span style="color:var(--accent)">Comfort & Confidence</span>
    </h1>
    <p style="color:rgba(255,255,255,.65);font-size:1.05rem;max-width:520px;margin:0 auto;line-height:1.8">
      At URBLY, every service is designed to make your fashion journey seamless, stylish, and stress-free.
    </p>
    <div style="margin-top:2rem;display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <a href="products.php" class="btn btn-primary">Shop Now</a>
      <a href="contact.php" class="btn btn-outline-light">Contact Us</a>
    </div>
  </div>
</section>

<!-- Trust Badges Strip -->
<div class="srv-trust-strip">
  <?php foreach([
    ['🚚','Free Delivery','On orders above ₹999'],
    ['↩️','Easy Returns','7-day hassle-free returns'],
    ['🔒','Secure Payments','100% encrypted checkout'],
    ['⭐','Premium Quality','Curated, quality-checked styles'],
  ] as [$ic,$h,$s]): ?>
  <div class="srv-trust-item">
    <span class="srv-trust-icon"><?= $ic ?></span>
    <div>
      <div class="srv-trust-title"><?= $h ?></div>
      <div class="srv-trust-sub"><?= $s ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Core Services -->
<section class="srv-section" style="background:var(--bg-2)">
  <div class="container-main">
    <div style="text-align:center;margin-bottom:3rem">
      <div class="section-label" style="justify-content:center">Core Services</div>
      <h2 class="display-title" style="font-size:clamp(1.8rem,4vw,2.8rem)">
        Everything You <span style="color:var(--accent)">Need</span>
      </h2>
      <p style="color:var(--text-2);max-width:520px;margin:.75rem auto 0;line-height:1.8">
        From browsing to your doorstep — we handle every step with care.
      </p>
    </div>

    <div class="srv-grid-3">
      <?php
      $services = [
        [
          'icon'  => '🚀',
          'color' => '#fef3c7',
          'icolor'=> '#c9a84c',
          'title' => 'Fast Delivery',
          'desc'  => 'Get your order delivered within 3–5 business days anywhere in India. Express same-day delivery available in select cities.',
          'points'=> ['Pan-India delivery network','Same-day delivery in major cities','Real-time order tracking','Eco-friendly packaging'],
        ],
        [
          'icon'  => '👗',
          'color' => '#dbeafe',
          'icolor'=> '#3b82f6',
          'title' => 'Curated Fashion',
          'desc'  => 'Every product on URBLY is hand-picked and quality-checked by our style experts. Only the best makes it to your screen.',
          'points'=> ['Expert style curation','Quality-checked products','Seasonal trend updates','Exclusive URBLY collections'],
        ],
        [
          'icon'  => '↩️',
          'color' => '#d1fae5',
          'icolor'=> '#10b981',
          'title' => 'Easy Returns',
          'desc'  => 'Not satisfied? Return within 7 days for a full refund or exchange — no questions asked. We make it simple.',
          'points'=> ['7-day return window','Free return pickup','Instant refund processing','Exchange for any size/color'],
        ],
        [
          'icon'  => '🔒',
          'color' => '#ede9fe',
          'icolor'=> '#7c3aed',
          'title' => 'Secure Payments',
          'desc'  => 'Your payment information is always encrypted and safe. We support all major payment methods for your convenience.',
          'points'=> ['SSL encrypted checkout','UPI, Cards, Wallets, COD','Zero payment fraud risk','EMI options available'],
        ],
        [
          'icon'  => '🎯',
          'color' => '#fce7e8',
          'icolor'=> '#e63946',
          'title' => 'Personalised Experience',
          'desc'  => 'Your dashboard remembers your preferences, sizes, and wishlist so shopping feels personal every single time.',
          'points'=> ['Saved size preferences','Wishlist & order history','Personalised recommendations','Custom style alerts'],
        ],
        [
          'icon'  => '💬',
          'color' => '#fff7ed',
          'icolor'=> '#f97316',
          'title' => '24/7 Customer Support',
          'desc'  => 'Our friendly support team is always ready to help — whether it\'s a size query, order issue, or styling advice.',
          'points'=> ['Live chat support','Email within 4 hours','Phone support Mon–Sat','Dedicated returns desk'],
        ],
      ];
      foreach($services as $srv): ?>
      <div class="srv-card">
        <div class="srv-card-icon" style="background:<?= $srv['color'] ?>;color:<?= $srv['icolor'] ?>"><?= $srv['icon'] ?></div>
        <h3 class="srv-card-title"><?= $srv['title'] ?></h3>
        <p class="srv-card-desc"><?= $srv['desc'] ?></p>
        <ul class="srv-card-list">
          <?php foreach($srv['points'] as $pt): ?>
          <li><?= $pt ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="srv-section" style="background:var(--white)">
  <div class="container-main">
    <div style="text-align:center;margin-bottom:3rem">
      <div class="section-label" style="justify-content:center">Simple Process</div>
      <h2 class="display-title" style="font-size:clamp(1.8rem,4vw,2.8rem)">How It <span style="color:var(--accent)">Works</span></h2>
      <p style="color:var(--text-2);max-width:480px;margin:.75rem auto 0;line-height:1.8">From browse to doorstep in 4 simple steps</p>
    </div>
    <div class="srv-steps">
      <?php foreach([
        ['01','🔍','Browse & Discover','Explore thousands of curated styles filtered by category, price, size, and trending tags.'],
        ['02','🛒','Add to Cart','Pick your size, choose your colour, and add your favourites to your cart or wishlist.'],
        ['03','💳','Secure Checkout','Enter your delivery address, apply a coupon, and pay securely using your preferred method.'],
        ['04','📦','Fast Delivery','We pack your order with care and ship it quickly. Track it live from your dashboard.'],
      ] as [$num,$ic,$title,$desc]): ?>
      <div class="srv-step">
        <div class="srv-step-num"><?= $num ?></div>
        <div class="srv-step-icon"><?= $ic ?></div>
        <div class="srv-step-title"><?= $title ?></div>
        <div class="srv-step-desc"><?= $desc ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Membership / Plans -->
<section class="srv-section" style="background:var(--bg-2)">
  <div class="container-main">
    <div style="text-align:center;margin-bottom:3rem">
      <div class="section-label" style="justify-content:center">Membership Perks</div>
      <h2 class="display-title" style="font-size:clamp(1.8rem,4vw,2.8rem)">More When You <span style="color:var(--accent)">Register</span></h2>
    </div>
    <div class="srv-grid-2">
      <div class="srv-perk-card">
        <div style="font-size:2.5rem;margin-bottom:1rem">👤</div>
        <h3 style="font-family:var(--font-display);font-size:1.4rem;font-weight:800;margin-bottom:.75rem">Guest</h3>
        <p style="color:var(--text-2);font-size:.9rem;margin-bottom:1.25rem">Browse and shop without an account</p>
        <ul class="srv-perk-list">
          <li class="yes">✅ Browse all products</li>
          <li class="yes">✅ View prices & details</li>
          <li class="no">❌ Save to wishlist</li>
          <li class="no">❌ Track orders</li>
          <li class="no">❌ Apply coupons</li>
          <li class="no">❌ Write reviews</li>
        </ul>
        <a href="products.php" class="btn btn-outline-dark" style="width:100%;justify-content:center;margin-top:1.5rem">Browse as Guest</a>
      </div>
      <div class="srv-perk-card srv-perk-featured">
        <div style="position:absolute;top:-12px;left:50%;transform:translateX(-50%);background:var(--accent);color:var(--primary);font-size:.72rem;font-weight:800;padding:.3rem 1rem;border-radius:20px;text-transform:uppercase;letter-spacing:.08em;white-space:nowrap">⭐ Recommended</div>
        <div style="font-size:2.5rem;margin-bottom:1rem">🌟</div>
        <h3 style="font-family:var(--font-display);font-size:1.4rem;font-weight:800;margin-bottom:.75rem">URBLY Member</h3>
        <p style="color:var(--text-2);font-size:.9rem;margin-bottom:1.25rem">Free forever — unlock the full URBLY experience</p>
        <ul class="srv-perk-list">
          <li class="yes">✅ Browse all products</li>
          <li class="yes">✅ Save to wishlist</li>
          <li class="yes">✅ Full order tracking</li>
          <li class="yes">✅ Exclusive coupon codes</li>
          <li class="yes">✅ Write & read reviews</li>
          <li class="yes">✅ Save multiple addresses</li>
        </ul>
        <?php if(is_logged_in()): ?>
        <a href="user/dashboard.php" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:1.5rem">Go to Dashboard</a>
        <?php else: ?>
        <a href="register.php" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:1.5rem">Join Free →</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Stats Banner -->
<section class="srv-stats-banner">
  <div class="container-main">
    <div class="srv-stats-grid">
      <?php
      $orders_c  = fetch_row("SELECT COUNT(*) c FROM orders")['c'] ?? 0;
      $users_c   = fetch_row("SELECT COUNT(*) c FROM users WHERE role='user'")['c'] ?? 0;
      $products_c= fetch_row("SELECT COUNT(*) c FROM products WHERE is_active=1")['c'] ?? 0;
      $revs_c    = fetch_row("SELECT COUNT(*) c FROM reviews WHERE status='approved'")['c'] ?? 0;
      foreach([
        [$orders_c   ?: '500+', 'Orders Delivered'],
        [$users_c    ?: '1,000+','Happy Customers'],
        [$products_c ?: '200+', 'Products Available'],
        [$revs_c     ?: '300+', 'Verified Reviews'],
      ] as [$num,$lbl]): ?>
      <div class="srv-stat">
        <div class="srv-stat-num"><?= is_numeric($num) ? number_format($num) : $num ?></div>
        <div class="srv-stat-lbl"><?= $lbl ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="srv-section" style="background:var(--white)">
  <div class="container-sm">
    <div style="text-align:center;margin-bottom:3rem">
      <div class="section-label" style="justify-content:center">Got Questions?</div>
      <h2 class="display-title" style="font-size:clamp(1.8rem,4vw,2.8rem)">Frequently <span style="color:var(--accent)">Asked</span></h2>
    </div>
    <?php foreach([
      ['How long does delivery take?', 'Standard delivery takes 3–5 business days across India. Express delivery is available in Mumbai, Delhi, Bengaluru, Chennai, Hyderabad, Ahmedabad, and Surat — delivered within 24 hours for orders placed before 2 PM.'],
      ['Is Cash on Delivery available?', 'Yes! COD is available on all orders across India. You can also pay via UPI (GPay, PhonePe, Paytm), Debit/Credit Card, Net Banking, or Digital Wallets.'],
      ['How do I return a product?', 'Visit your dashboard → My Orders → select the order → click "Return". We schedule a free pickup within 48 hours. Refunds are processed within 5–7 business days to your original payment method.'],
      ['Are the products authentic?', 'Absolutely. Every product listed on URBLY goes through a quality check before being published. We work directly with brands and verified manufacturers.'],
      ['Can I change my order after placing it?', 'You can modify your order within 30 minutes of placing it by contacting our support team. Once it enters processing, changes may not be possible.'],
      ['How do I track my order?', 'After your order ships, you\'ll receive a tracking number via email. You can also track it live from your URBLY dashboard under My Orders.'],
    ] as $i => [$q,$a]): ?>
    <div class="srv-faq-item" onclick="this.classList.toggle('open')">
      <div class="srv-faq-q">
        <span><?= $q ?></span>
        <i class="fas fa-chevron-down srv-faq-icon"></i>
      </div>
      <div class="srv-faq-a"><?= $a ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- CTA -->
<section class="srv-cta">
  <div class="srv-cta-inner">
    <h2 class="display-title" style="color:#fff;font-size:clamp(1.8rem,4vw,2.8rem);margin-bottom:1rem">
      Ready to <span style="color:var(--accent)">Experience</span> URBLY?
    </h2>
    <p style="color:rgba(255,255,255,.6);max-width:460px;margin:0 auto 2rem;line-height:1.8">
      Join thousands of happy customers enjoying fast delivery, easy returns, and premium fashion — all in one place.
    </p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <a href="products.php" class="btn btn-primary" style="padding:.85rem 2rem">Shop Now →</a>
      <?php if(!is_logged_in()): ?>
      <a href="register.php" class="btn btn-outline-light" style="padding:.85rem 2rem">Create Free Account</a>
      <?php else: ?>
      <a href="contact.php" class="btn btn-outline-light" style="padding:.85rem 2rem">Contact Support</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<style>
/* ── Services Page Styles ─────────────────────────────── */
.btn-outline-light{border:2px solid rgba(255,255,255,.4);color:#fff;background:transparent;padding:.65rem 1.4rem;border-radius:var(--radius-sm);font-weight:700;text-decoration:none;transition:var(--transition);display:inline-flex;align-items:center;gap:.4rem}
.btn-outline-light:hover{background:rgba(255,255,255,.1);border-color:#fff;color:#fff}

/* Hero */
.srv-hero{position:relative;min-height:480px;display:flex;align-items:center;justify-content:center;text-align:center;padding:7rem 1.5rem 4rem;overflow:hidden}
.srv-hero-bg{position:absolute;inset:0;background:linear-gradient(135deg,var(--primary) 0%,var(--primary-2) 50%,#0f3460 100%);z-index:0}
.srv-hero-bg::after{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23c9a84c' fill-opacity='0.04'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E")}
.srv-hero-content{position:relative;z-index:1;max-width:680px}

/* Trust Strip */
.srv-trust-strip{background:var(--white);border-bottom:1px solid var(--border);display:flex;flex-wrap:wrap;justify-content:center;gap:0}
.srv-trust-item{display:flex;align-items:center;gap:.875rem;padding:1.25rem 2rem;border-right:1px solid var(--border);flex:1;min-width:200px}
.srv-trust-item:last-child{border-right:none}
.srv-trust-icon{font-size:1.6rem;flex-shrink:0}
.srv-trust-title{font-weight:700;font-size:.88rem;color:var(--primary)}
.srv-trust-sub{font-size:.76rem;color:var(--text-3);margin-top:.15rem}

/* Sections */
.srv-section{padding:5rem 0}

/* Service Cards */
.srv-grid-3{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.75rem}
.srv-card{background:var(--white);border:1.5px solid var(--border);border-radius:var(--radius-xl);padding:2rem;transition:var(--transition);position:relative;overflow:hidden}
.srv-card::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,transparent 60%,rgba(201,168,76,.03));pointer-events:none}
.srv-card:hover{border-color:var(--accent);transform:translateY(-4px);box-shadow:0 12px 40px rgba(0,0,0,.09)}
.srv-card-icon{width:58px;height:58px;border-radius:var(--radius);display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin-bottom:1.25rem;flex-shrink:0}
.srv-card-title{font-family:var(--font-display);font-size:1.25rem;font-weight:800;color:var(--primary);margin-bottom:.6rem}
.srv-card-desc{font-size:.88rem;color:var(--text-2);line-height:1.75;margin-bottom:1.1rem}
.srv-card-list{list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem}
.srv-card-list li{font-size:.84rem;color:var(--text-2);padding-left:1.25rem;position:relative}
.srv-card-list li::before{content:'✓';position:absolute;left:0;color:var(--accent);font-weight:800}

/* Steps */
.srv-steps{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:2rem;position:relative}
.srv-steps::before{content:'';position:absolute;top:38px;left:10%;right:10%;height:2px;background:linear-gradient(to right,var(--accent),transparent);display:none}
.srv-step{text-align:center;padding:1.5rem 1rem}
.srv-step-num{font-family:var(--font-display);font-size:3rem;font-weight:900;color:rgba(201,168,76,.15);line-height:1;margin-bottom:.25rem}
.srv-step-icon{font-size:2rem;margin-bottom:.75rem}
.srv-step-title{font-weight:800;font-size:.97rem;color:var(--primary);margin-bottom:.5rem}
.srv-step-desc{font-size:.83rem;color:var(--text-2);line-height:1.7}

/* Perks */
.srv-grid-2{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.75rem;max-width:800px;margin:0 auto}
.srv-perk-card{background:var(--white);border:2px solid var(--border);border-radius:var(--radius-xl);padding:2.5rem 2rem;text-align:center;position:relative;transition:var(--transition)}
.srv-perk-featured{border-color:var(--accent);background:linear-gradient(135deg,#fffbeb,#fff)}
.srv-perk-list{list-style:none;padding:0;margin:0;text-align:left;display:flex;flex-direction:column;gap:.55rem}
.srv-perk-list li{font-size:.88rem;padding:.1rem 0}
.srv-perk-list li.yes{color:var(--primary);font-weight:500}
.srv-perk-list li.no{color:var(--text-3)}

/* Stats Banner */
.srv-stats-banner{background:linear-gradient(135deg,var(--primary),var(--primary-2));padding:4rem 1.5rem}
.srv-stats-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:2rem;text-align:center}
.srv-stat-num{font-family:var(--font-display);font-size:2.8rem;font-weight:900;color:var(--accent);line-height:1}
.srv-stat-lbl{font-size:.85rem;color:rgba(255,255,255,.6);margin-top:.4rem;text-transform:uppercase;letter-spacing:.06em;font-weight:600}

/* FAQ */
.srv-faq-item{border:1.5px solid var(--border);border-radius:var(--radius);margin-bottom:.75rem;overflow:hidden;cursor:pointer;transition:border-color .2s}
.srv-faq-item:hover,.srv-faq-item.open{border-color:var(--accent)}
.srv-faq-q{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:1.1rem 1.5rem;font-weight:700;font-size:.93rem;color:var(--primary);user-select:none}
.srv-faq-icon{transition:transform .3s;flex-shrink:0;color:var(--text-3);font-size:.75rem}
.srv-faq-item.open .srv-faq-icon{transform:rotate(180deg);color:var(--accent)}
.srv-faq-a{max-height:0;overflow:hidden;transition:max-height .4s ease,padding .3s;font-size:.875rem;color:var(--text-2);line-height:1.8;padding:0 1.5rem}
.srv-faq-item.open .srv-faq-a{max-height:200px;padding:.25rem 1.5rem 1.25rem}

/* CTA */
.srv-cta{background:linear-gradient(135deg,var(--primary-2),#0f3460,var(--primary));padding:6rem 1.5rem;text-align:center}
.srv-cta-inner{max-width:600px;margin:0 auto}

/* Responsive */
@media(max-width:700px){
  .srv-trust-item{border-right:none;border-bottom:1px solid var(--border);justify-content:center}
  .srv-trust-item:last-child{border-bottom:none}
  .srv-grid-3,.srv-steps{grid-template-columns:1fr}
  .srv-grid-2{grid-template-columns:1fr}
}
</style>

<?php include 'shared/footer.php'; ?>
