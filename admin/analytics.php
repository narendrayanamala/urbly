<?php
$page_title='Analytics'; $adminPage='analytics';
$extra_css='<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"><\/script>';
include 'admin_header.php';

// Date range
$days=(int)($_GET['days']??30);
$days=in_array($days,[7,14,30,60,90])?$days:30;

// Visitor stats
$total_visits=fetch_row("SELECT COUNT(*) c FROM visitor_logs WHERE visited_at>=DATE_SUB(NOW(),INTERVAL ? DAY)","i",[$days])['c']??0;
$unique_ips  =fetch_row("SELECT COUNT(DISTINCT ip_address) c FROM visitor_logs WHERE visited_at>=DATE_SUB(NOW(),INTERVAL ? DAY)","i",[$days])['c']??0;
$logged_in   =fetch_row("SELECT COUNT(*) c FROM visitor_logs WHERE user_id IS NOT NULL AND visited_at>=DATE_SUB(NOW(),INTERVAL ? DAY)","i",[$days])['c']??0;
$total_all   =fetch_row("SELECT COUNT(*) c FROM visitor_logs")['c']??0;

// Daily visits chart data
$daily_visits=fetch_all("SELECT DATE(visited_at) d,COUNT(*) hits,COUNT(DISTINCT ip_address) uniq FROM visitor_logs WHERE visited_at>=DATE_SUB(NOW(),INTERVAL ? DAY) GROUP BY DATE(visited_at) ORDER BY d","i",[$days]);

// Top pages
$top_pages=fetch_all("SELECT page,COUNT(*) hits FROM visitor_logs WHERE visited_at>=DATE_SUB(NOW(),INTERVAL ? DAY) GROUP BY page ORDER BY hits DESC LIMIT 10","i",[$days]);

// Top searches
$top_searches=fetch_all("SELECT query,SUM(results) total_results,COUNT(*) searches FROM search_logs WHERE searched_at>=DATE_SUB(NOW(),INTERVAL ? DAY) GROUP BY query ORDER BY searches DESC LIMIT 10","i",[$days]);

// Search stats
$total_searches=fetch_row("SELECT COUNT(*) c FROM search_logs WHERE searched_at>=DATE_SUB(NOW(),INTERVAL ? DAY)","i",[$days])['c']??0;
$zero_results  =fetch_row("SELECT COUNT(*) c FROM search_logs WHERE results=0 AND searched_at>=DATE_SUB(NOW(),INTERVAL ? DAY)","i",[$days])['c']??0;

// Revenue by day
$rev_daily=fetch_all("SELECT DATE(created_at) d,COALESCE(SUM(total_amount),0) rev,COUNT(*) orders FROM orders WHERE payment_status='Paid' AND created_at>=DATE_SUB(NOW(),INTERVAL ? DAY) GROUP BY DATE(created_at) ORDER BY d","i",[$days]);

// Chart labels
$visit_labels=json_encode(array_column($daily_visits,'d'));
$visit_data  =json_encode(array_column($daily_visits,'hits'));
$uniq_data   =json_encode(array_column($daily_visits,'uniq'));
$rev_labels  =json_encode(array_column($rev_daily,'d'));
$rev_data    =json_encode(array_column($rev_daily,'rev'));
?>
<div class="flex-between" style="margin-bottom:2rem">
  <div><div class="page-title">Site <span>Analytics</span></div><p class="page-sub">Visitor and activity statistics</p></div>
  <div style="display:flex;gap:.5rem;flex-wrap:wrap">
    <?php foreach([7=>'7d',14=>'14d',30=>'30d',60=>'60d',90=>'90d'] as $d=>$l): ?>
    <a href="?days=<?= $d ?>" class="btn btn-sm <?= $days===$d?'btn-dark':'btn-outline-dark' ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </div>
</div>

<!-- Stats Cards -->
<div class="stats-grid" style="margin-bottom:2rem">
  <div class="stat-card" style="--sc:#3b82f6;--si:#dbeafe"><div class="stat-icon">👁️</div><div><div class="stat-num"><?= number_format($total_visits) ?></div><div class="stat-lbl">Total Visits</div><div class="stat-sub">Last <?= $days ?> days</div></div></div>
  <div class="stat-card" style="--sc:#10b981;--si:#d1fae5"><div class="stat-icon">🌐</div><div><div class="stat-num"><?= number_format($unique_ips) ?></div><div class="stat-lbl">Unique Visitors</div><div class="stat-sub">By IP address</div></div></div>
  <div class="stat-card" style="--sc:#8b5cf6;--si:#ede9fe"><div class="stat-icon">🔐</div><div><div class="stat-num"><?= number_format($logged_in) ?></div><div class="stat-lbl">Logged-in Visits</div><div class="stat-sub"><?= $total_visits?round($logged_in/$total_visits*100):0 ?>% of total</div></div></div>
  <div class="stat-card" style="--sc:#f59e0b;--si:#fef3c7"><div class="stat-icon">🔍</div><div><div class="stat-num"><?= number_format($total_searches) ?></div><div class="stat-lbl">Searches</div><div class="stat-sub"><?= $zero_results ?> zero results</div></div></div>
  <div class="stat-card" style="--sc:#e63946;--si:#fce7e8"><div class="stat-icon">📊</div><div><div class="stat-num"><?= number_format($total_all) ?></div><div class="stat-lbl">All-time Visits</div></div></div>
</div>

<!-- Charts -->
<div class="grid-2" style="margin-bottom:2rem">
  <div class="card-box card-box-body">
    <div style="font-weight:700;margin-bottom:1.25rem">Visitor Traffic (<?= $days ?> days)</div>
    <canvas id="visitChart" style="max-height:260px"></canvas>
  </div>
  <div class="card-box card-box-body">
    <div style="font-weight:700;margin-bottom:1.25rem">Daily Revenue (<?= $days ?> days)</div>
    <canvas id="revChart" style="max-height:260px"></canvas>
  </div>
</div>

<!-- Top Pages & Top Searches -->
<div class="grid-2" style="margin-bottom:2rem">
  <div class="tbl-wrap">
    <div class="tbl-head"><div class="tbl-head-title">🔝 Top Pages</div></div>
    <div class="tbl-overflow"><table class="data-tbl"><thead><tr><th>Page</th><th>Hits</th></tr></thead><tbody>
    <?php foreach($top_pages as $pg): ?>
    <tr>
      <td style="font-size:.82rem;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= clean($pg['page']) ?></td>
      <td><strong><?= number_format($pg['hits']) ?></strong></td>
    </tr>
    <?php endforeach; ?>
    <?php if(empty($top_pages)): ?><tr><td colspan="2" style="text-align:center;color:var(--text-3);padding:1.5rem">No data yet</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
  <div class="tbl-wrap">
    <div class="tbl-head"><div class="tbl-head-title">🔍 Top Searches</div></div>
    <div class="tbl-overflow"><table class="data-tbl"><thead><tr><th>Query</th><th>Count</th><th>Avg Results</th></tr></thead><tbody>
    <?php foreach($top_searches as $sq): ?>
    <tr>
      <td><strong><?= clean($sq['query']) ?></strong></td>
      <td><?= $sq['searches'] ?></td>
      <td style="color:<?= $sq['total_results']>0?'var(--green)':'var(--red)' ?>"><?= $sq['searches']>0?round($sq['total_results']/$sq['searches']):0 ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if(empty($top_searches)): ?><tr><td colspan="3" style="text-align:center;color:var(--text-3);padding:1.5rem">No searches yet</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
</div>

<script>
const visitCtx=document.getElementById('visitChart').getContext('2d');
new Chart(visitCtx,{type:'line',data:{labels:<?= $visit_labels ?>,datasets:[
  {label:'Total Hits',data:<?= $visit_data ?>,borderColor:'#3b82f6',backgroundColor:'rgba(59,130,246,.1)',fill:true,tension:.4},
  {label:'Unique IPs',data:<?= $uniq_data ?>,borderColor:'#10b981',backgroundColor:'rgba(16,185,129,.08)',fill:true,tension:.4}
]},options:{responsive:true,plugins:{legend:{position:'top'}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});

const revCtx=document.getElementById('revChart').getContext('2d');
new Chart(revCtx,{type:'bar',data:{labels:<?= $rev_labels ?>,datasets:[
  {label:'Revenue (₹)',data:<?= $rev_data ?>,backgroundColor:'rgba(201,168,76,.7)',borderColor:'#c9a84c',borderWidth:1}
]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});
</script>
<?php include 'admin_footer.php'; ?>
