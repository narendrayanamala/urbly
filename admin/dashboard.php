<?php
$page_title='Dashboard'; $adminPage='dashboard';
$extra_css='<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>';
include 'admin_header.php';

$total_products=fetch_row("SELECT COUNT(*) c FROM products WHERE is_active=1")['c']??0;
$total_users   =fetch_row("SELECT COUNT(*) c FROM users WHERE role='user'")['c']??0;
$total_orders  =fetch_row("SELECT COUNT(*) c FROM orders")['c']??0;
$total_revenue =fetch_row("SELECT COALESCE(SUM(total_amount),0) c FROM orders WHERE payment_status='Paid'")['c']??0;
$pending_orders=fetch_row("SELECT COUNT(*) c FROM orders WHERE status='Pending'")['c']??0;
$today_visitors=fetch_row("SELECT COALESCE(total_hits,0) c FROM visitor_stats WHERE stat_date=CURDATE()")['c']??0;
$today_unique  =fetch_row("SELECT COUNT(DISTINCT ip_address) c FROM visitor_logs WHERE DATE(visited_at)=CURDATE()")['c']??0;
$low_stock     =fetch_row("SELECT COUNT(*) c FROM products WHERE stock_qty<=5 AND is_active=1")['c']??0;

$monthly   =fetch_all("SELECT DATE_FORMAT(created_at,'%b') mo,MONTH(created_at) mn,COALESCE(SUM(total_amount),0) rev,COUNT(*) cnt FROM orders WHERE payment_status='Paid' AND created_at>=DATE_SUB(NOW(),INTERVAL 6 MONTH) GROUP BY mn,mo ORDER BY mn ASC");
$by_status =fetch_all("SELECT status,COUNT(*) cnt FROM orders GROUP BY status ORDER BY cnt DESC");
$recent_orders=fetch_all("SELECT o.*,u.full_name FROM orders o JOIN users u ON o.user_id=u.user_id ORDER BY o.created_at DESC LIMIT 6");
$recent_users =fetch_all("SELECT * FROM users ORDER BY created_at DESC LIMIT 6");
$pending_revs =fetch_all("SELECT r.*,u.full_name,p.name pname FROM reviews r JOIN users u ON r.user_id=u.user_id JOIN products p ON r.product_id=p.product_id WHERE r.status='pending' ORDER BY r.created_at DESC LIMIT 4");
$low_prods    =fetch_all("SELECT * FROM products WHERE stock_qty<=5 AND is_active=1 ORDER BY stock_qty ASC LIMIT 5");

// Build chart data — fill missing months with 0
$all_months=[]; $all_rev=[]; $all_cnt=[];
$month_map=[];
foreach($monthly as $m){ $month_map[$m['mn']]=$m; }
for($i=5;$i>=0;$i--){
  $ts=strtotime("-$i months");
  $mn=(int)date('n',$ts);
  $mo=date('M',$ts);
  $all_months[]=$mo;
  $all_rev[]  =isset($month_map[$mn])?round((float)$month_map[$mn]['rev'],2):0;
  $all_cnt[]  =isset($month_map[$mn])?(int)$month_map[$mn]['cnt']:0;
}

$chart_labels  =json_encode($all_months);
$chart_rev     =json_encode($all_rev);
$chart_cnt     =json_encode($all_cnt);
$status_labels =json_encode(array_column($by_status,'status'));
$status_data   =json_encode(array_column($by_status,'cnt'));
?>

<div class="flex-between" style="margin-bottom:2rem">
  <div>
    <div class="page-title">Dashboard <span>Overview</span></div>
    <p class="page-sub">Welcome back, <?= clean(explode(' ',$_SESSION['full_name'])[0]) ?>! · <?= date('l, d M Y') ?></p>
  </div>
  <a href="add_product.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Product</a>
</div>

<!-- Stats -->
<div class="stats-grid" style="margin-bottom:2rem">
  <div class="stat-card" style="--sc:#c9a84c;--si:#fef3c7"><div class="stat-icon">💰</div><div><div class="stat-num"><?= price($total_revenue) ?></div><div class="stat-lbl">Revenue</div><div class="stat-sub">From paid orders</div></div></div>
  <div class="stat-card" style="--sc:#2a9d8f;--si:#d1fae5"><div class="stat-icon">📦</div><div><div class="stat-num"><?= $total_orders ?></div><div class="stat-lbl">Total Orders</div><div class="stat-sub"><?= $pending_orders ?> pending</div></div></div>
  <div class="stat-card" style="--sc:#3b82f6;--si:#dbeafe"><div class="stat-icon">👥</div><div><div class="stat-num"><?= $total_users ?></div><div class="stat-lbl">Customers</div></div></div>
  <div class="stat-card" style="--sc:#1a1a2e;--si:#e8e8f0"><div class="stat-icon">👗</div><div><div class="stat-num"><?= $total_products ?></div><div class="stat-lbl">Products</div><div class="stat-sub"><?= $low_stock ?> low stock</div></div></div>
  <div class="stat-card" style="--sc:#e63946;--si:#fce7e8"><div class="stat-icon">⭐</div><div><div class="stat-num"><?= $pending_rev ?></div><div class="stat-lbl">Pending Reviews</div><div class="stat-sub"><a href="reviews.php" style="color:var(--accent)">Review now →</a></div></div></div>
  <div class="stat-card" style="--sc:#7c3aed;--si:#ede9fe"><div class="stat-icon">💬</div><div><div class="stat-num"><?= $unread_msg ?></div><div class="stat-lbl">Unread Messages</div><div class="stat-sub"><a href="messages.php" style="color:var(--accent)">View all →</a></div></div></div>
  <div class="stat-card" style="--sc:#0ea5e9;--si:#e0f2fe"><div class="stat-icon">👁️</div><div><div class="stat-num"><?= $today_visitors ?></div><div class="stat-lbl">Today's Visits</div><div class="stat-sub"><?= $today_unique ?> unique IPs · <a href="analytics.php" style="color:var(--accent)">Analytics →</a></div></div></div>
</div>

<!-- Charts -->
<div class="grid-2" style="margin-bottom:2rem">
  <div class="card-box card-box-body">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem">
      <strong>Revenue (6 Months)</strong>
      <span style="font-size:.78rem;color:var(--text-3)">Paid orders</span>
    </div>
    <canvas id="revChart" style="width:100%;max-height:250px"></canvas>
  </div>
  <div class="card-box card-box-body">
    <div style="margin-bottom:1.25rem"><strong>Orders by Status</strong></div>
    <canvas id="statusChart" style="width:100%;max-height:250px"></canvas>
  </div>
</div>

<!-- Quick Actions -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:1rem;margin-bottom:2rem">
  <?php foreach([
    ['add_product.php','➕','Add Product','List new item'],
    ['products.php',   '📦','Products',   'Manage all'],
    ['users.php',      '👥','Users',      'Manage accounts'],
    ['orders.php',     '🚚','Orders',     'View & update'],
    ['reviews.php',    '⭐','Reviews',    'Approve & reply'],
    ['messages.php',   '💬','Messages',   'Enquiries']
  ] as [$link,$ic,$nm,$dc]): ?>
  <a href="<?= $link ?>" style="background:var(--white);border:1.5px solid var(--border);border-radius:var(--radius);padding:1.25rem;text-align:center;text-decoration:none;transition:var(--transition)"
     onmouseover="this.style.borderColor='var(--accent)';this.style.background='#fffbeb'"
     onmouseout="this.style.borderColor='var(--border)';this.style.background='var(--white)'">
    <div style="font-size:1.5rem;margin-bottom:.3rem"><?= $ic ?></div>
    <div style="font-weight:700;font-size:.83rem;color:var(--primary)"><?= $nm ?></div>
    <div style="font-size:.72rem;color:var(--text-3)"><?= $dc ?></div>
  </a>
  <?php endforeach; ?>
</div>

<!-- Low Stock Alert -->
<?php if(!empty($low_prods)): ?>
<div class="tbl-wrap" style="margin-bottom:2rem">
  <div class="tbl-head"><div class="tbl-head-title">⚠️ Low Stock Alert</div><a href="products.php" class="btn btn-outline-dark btn-sm">View All</a></div>
  <div class="tbl-overflow"><table class="data-tbl"><thead><tr><th>Product</th><th>Brand</th><th>Stock</th><th>Price</th><th></th></tr></thead><tbody>
  <?php foreach($low_prods as $p): ?>
  <tr>
    <td><strong><?= clean($p['name']) ?></strong></td>
    <td><?= clean($p['brand']) ?></td>
    <td><span class="badge <?= $p['stock_qty']==0?'badge-cancelled':'badge-pending' ?>"><?= $p['stock_qty'] ?> left</span></td>
    <td><?= price($p['sale_price']??$p['price']) ?></td>
    <td><a href="edit_product.php?id=<?= $p['product_id'] ?>" class="act-btn act-edit">Edit</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>

<!-- Recent Orders + Recent Users -->
<div class="grid-2" style="margin-bottom:2rem">
  <div class="tbl-wrap">
    <div class="tbl-head"><div class="tbl-head-title">Recent Orders</div><a href="orders.php" class="btn btn-outline-dark btn-sm">View All</a></div>
    <div class="tbl-overflow"><table class="data-tbl"><thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach($recent_orders as $o): ?>
    <tr>
      <td style="font-weight:700;color:var(--accent)"><?= clean($o['order_number']) ?></td>
      <td><?= clean($o['full_name']) ?></td>
      <td style="font-weight:700"><?= price($o['total_amount']) ?></td>
      <td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td>
    </tr>
    <?php endforeach; ?>
    <?php if(empty($recent_orders)): ?>
    <tr><td colspan="4" style="text-align:center;color:var(--text-3);padding:2rem">No orders yet</td></tr>
    <?php endif; ?>
    </tbody></table></div>
  </div>
  <div class="tbl-wrap">
    <div class="tbl-head"><div class="tbl-head-title">Recent Customers</div><a href="users.php" class="btn btn-outline-dark btn-sm">View All</a></div>
    <div class="tbl-overflow"><table class="data-tbl"><thead><tr><th></th><th>Name</th><th>Role</th><th>Joined</th></tr></thead><tbody>
    <?php foreach($recent_users as $u): ?>
    <tr>
      <td><div class="td-avatar" style="background:<?= $u['role']==='admin'?'#f59e0b':'var(--accent)' ?>"><?= strtoupper(substr($u['full_name'],0,1)) ?></div></td>
      <td><strong><?= clean($u['full_name']) ?></strong><br><small style="color:var(--text-3)"><?= clean($u['email']) ?></small></td>
      <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
      <td style="font-size:.8rem;color:var(--text-3)"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>

<!-- Pending Reviews -->
<?php if(!empty($pending_revs)): ?>
<div class="tbl-wrap" style="margin-bottom:2rem">
  <div class="tbl-head"><div class="tbl-head-title">⭐ Pending Reviews</div><a href="reviews.php" class="btn btn-primary btn-sm">Manage All</a></div>
  <?php foreach($pending_revs as $rv): ?>
  <div style="padding:1rem 1.5rem;border-bottom:1px solid var(--border)">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap">
      <div>
        <div style="font-weight:700;font-size:.9rem"><?= clean($rv['full_name']) ?> on <a href="../product.php?id=<?= $rv['product_id'] ?>" target="_blank" style="color:var(--accent)"><?= clean($rv['pname']) ?></a></div>
        <div style="margin:.25rem 0">
          <?php for($i=1;$i<=5;$i++) echo $i<=$rv['rating']?'<i class="fas fa-star" style="color:#f59e0b;font-size:.82rem"></i>':'<i class="far fa-star" style="color:#ccc;font-size:.82rem"></i>'; ?>
        </div>
        <div style="font-size:.83rem;color:var(--text-2)"><?= clean(substr($rv['body']??'',0,120)) ?><?= strlen($rv['body']??'')>120?'…':'' ?></div>
      </div>
      <div style="display:flex;gap:.4rem;flex-shrink:0">
        <a href="reviews.php?approve=<?= $rv['review_id'] ?>" class="act-btn act-green">✓ Approve</a>
        <a href="reviews.php?reject=<?= $rv['review_id'] ?>"  class="act-btn act-edit">✗ Reject</a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include 'admin_footer.php'; ?>

<!-- Chart.js inline fallback (also loaded via $extra_css above) -->
<script>
(function initCharts(){
  if(typeof Chart==='undefined'){
    // Load Chart.js dynamically if not already loaded
    var s=document.createElement('script');
    s.src='https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js';
    s.onload=function(){ buildCharts(); };
    document.head.appendChild(s);
  } else {
    buildCharts();
  }

  function buildCharts(){
    // Revenue Line Chart
    var revCtx=document.getElementById('revChart');
    if(revCtx){
      new Chart(revCtx,{
        type:'line',
        data:{
          labels:<?= $chart_labels ?>,
          datasets:[{
            label:'Revenue (₹)',
            data:<?= $chart_rev ?>,
            borderColor:'#c9a84c',
            backgroundColor:'rgba(201,168,76,.12)',
            tension:.4,
            fill:true,
            pointBackgroundColor:'#c9a84c',
            pointRadius:5,
            pointHoverRadius:7
          },{
            label:'Orders',
            data:<?= $chart_cnt ?>,
            borderColor:'#3b82f6',
            backgroundColor:'rgba(59,130,246,.07)',
            tension:.4,
            fill:false,
            pointBackgroundColor:'#3b82f6',
            pointRadius:4,
            yAxisID:'y1'
          }]
        },
        options:{
          responsive:true,
          interaction:{ mode:'index', intersect:false },
          plugins:{ legend:{ position:'bottom', labels:{ padding:16, font:{ size:12 } } } },
          scales:{
            y:{ beginAtZero:true, position:'left', ticks:{ callback:v=>'₹'+v.toLocaleString() }, grid:{ color:'rgba(0,0,0,.04)' } },
            y1:{ beginAtZero:true, position:'right', ticks:{ precision:0 }, grid:{ display:false } },
            x:{ grid:{ display:false } }
          }
        }
      });
    }

    // Orders by Status Doughnut
    var stCtx=document.getElementById('statusChart');
    if(stCtx){
      var stLabels=<?= $status_labels ?>;
      var stData=<?= $status_data ?>;
      if(stData.length===0){ stLabels=['No orders yet']; stData=[1]; }
      new Chart(stCtx,{
        type:'doughnut',
        data:{
          labels:stLabels,
          datasets:[{
            data:stData,
            backgroundColor:['#f59e0b','#3b82f6','#7c3aed','#22c55e','#ef4444','#f97316','#0ea5e9'],
            borderWidth:0,
            hoverOffset:8
          }]
        },
        options:{
          responsive:true,
          cutout:'60%',
          plugins:{
            legend:{ position:'bottom', labels:{ padding:14, font:{ size:12 } } },
            tooltip:{ callbacks:{ label:function(ctx){ var total=ctx.dataset.data.reduce((a,b)=>a+b,0); var pct=Math.round(ctx.parsed/total*100); return ' '+ctx.label+': '+ctx.parsed+' ('+pct+'%)'; } } }
          }
        }
      });
    }
  }
})();
</script>
