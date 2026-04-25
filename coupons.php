<?php
session_start(); require_once 'db_config.php';
track_visitor();
$page_title='Coupons & Offers'; $active_page='coupons'; $base='';
$coupons=fetch_all("SELECT * FROM coupons WHERE is_active=1 AND valid_until>=CURDATE() ORDER BY created_at DESC");
include 'shared/header.php';
?>
<div class="page-hdr" style="padding-top:68px"><div class="page-hdr-inner"><h1>🏷️ Offers & Coupons</h1><p>Copy a code and apply at checkout</p></div></div>
<section style="padding:3rem 0 5rem;background:var(--bg-2)"><div class="container-main">
  <?php if(empty($coupons)): ?>
    <div class="empty-state"><div class="empty-icon">🏷️</div><h3>No active coupons</h3><p>Check back soon!</p></div>
  <?php else: ?>
  <div class="grid-3">
    <?php foreach($coupons as $c): ?>
    <div style="background:var(--white);border:2.5px dashed var(--accent);border-radius:var(--radius);padding:2rem;text-align:center;position:relative;overflow:hidden">
      <div style="position:absolute;top:-20px;right:-20px;width:80px;height:80px;background:rgba(201,168,76,.08);border-radius:50%"></div>
      <div style="font-size:2.8rem;font-weight:900;color:var(--accent);font-family:var(--font-display);margin-bottom:.5rem"><?= $c['type']==='percent'?$c['value'].'%':'₹'.$c['value'] ?> OFF</div>
      <div style="font-weight:700;color:var(--primary);margin-bottom:.35rem"><?= clean($c['description']) ?></div>
      <div style="font-size:.8rem;color:var(--text-3);margin-bottom:1.25rem">
        <?= $c['min_order']>0?'Min. ₹'.number_format($c['min_order']):'No minimum' ?> · Valid till <?= date('d M Y',strtotime($c['valid_until'])) ?>
        <?php if($c['max_uses']): ?> · <?= max(0,$c['max_uses']-$c['used_count']) ?> uses left<?php endif; ?>
      </div>
      <button onclick="navigator.clipboard?.writeText('<?= clean($c['code']) ?>').then(()=>{this.textContent='✅ Copied!';showToast('Code <b><?= clean($c['code']) ?></b> copied!','success');setTimeout(()=>{this.textContent='📋 <?= clean($c['code']) ?>';},2000);})" class="btn btn-dark" style="width:100%;justify-content:center">📋 <?= clean($c['code']) ?></button>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<div id="toastBox"></div>
<?php include 'shared/footer.php'; ?>
