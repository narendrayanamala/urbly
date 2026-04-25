<?php
$page_title='Coupons'; $adminPage='coupons';
include 'admin_header.php';
if(isset($_GET['delete'])){ run_query("DELETE FROM coupons WHERE coupon_id=?","i",[(int)$_GET['delete']]); flash_set('success','Deleted.'); redirect('coupons.php'); }
if(isset($_GET['toggle'])){ run_query("UPDATE coupons SET is_active=1-is_active WHERE coupon_id=?","i",[(int)$_GET['toggle']]); redirect('coupons.php'); }
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){ $code=strtoupper(trim($_POST['code']??'')); $desc=trim($_POST['description']??''); $type=trim($_POST['type']??'percent'); $val=(float)($_POST['value']??0); $min=(float)($_POST['min_order']??0); $max=intval($_POST['max_uses']??0)?:null; $from=trim($_POST['valid_from']??''); $until=trim($_POST['valid_until']??'');
if(!$code) $errors['code']='Code required'; if($val<=0) $errors['value']='Value required'; if(!$from||!$until) $errors['valid_from']='Dates required';
if(!$errors){ run_query("INSERT INTO coupons (code,description,type,value,min_order,max_uses,valid_from,valid_until) VALUES (?,?,?,?,?,?,?,?)","sssddiss",[$code,$desc,$type,$val,$min,$max,$from,$until]); flash_set('success',"Coupon $code created!"); redirect('coupons.php'); } }
$coupons=fetch_all("SELECT * FROM coupons ORDER BY created_at DESC");
$flash=flash_get();
?>
<div class="flex-between" style="margin-bottom:1.5rem"><div><div class="page-title">Manage <span>Coupons</span></div></div><button onclick="document.getElementById('addCoupon').classList.toggle('hidden')" class="btn btn-primary">+ New Coupon</button></div>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
<div id="addCoupon" class="card-box card-box-body hidden" style="margin-bottom:1.25rem;max-width:600px">
  <h4 style="margin-bottom:1.25rem">Create Coupon</h4>
  <form method="POST" data-val novalidate>
    <div class="grid-2" style="gap:.75rem">
      <div class="f-group"><label class="f-label">Code *</label><input class="f-input" type="text" name="code" placeholder="SUMMER20" data-v="req" data-label="Code" data-err="cc1"><span class="err-msg" id="cc1"><?= $errors['code']??'' ?></span></div>
      <div class="f-group"><label class="f-label">Type *</label><select class="f-select" name="type"><option value="percent">Percentage (%)</option><option value="fixed">Fixed Amount (₹)</option></select></div>
    </div>
    <div class="grid-2" style="gap:.75rem">
      <div class="f-group"><label class="f-label">Value *</label><input class="f-input" type="number" name="value" step="0.01" placeholder="20" data-v="req|pos" data-label="Value" data-err="cc2"><span class="err-msg" id="cc2"><?= $errors['value']??'' ?></span></div>
      <div class="f-group"><label class="f-label">Min. Order (₹)</label><input class="f-input" type="number" name="min_order" step="0.01" placeholder="0" value="0"></div>
    </div>
    <div class="f-group"><label class="f-label">Description</label><input class="f-input" type="text" name="description" placeholder="10% off first order"></div>
    <div class="f-group"><label class="f-label">Max Uses (blank = unlimited)</label><input class="f-input" type="number" name="max_uses" placeholder="Leave blank for unlimited"></div>
    <div class="grid-2" style="gap:.75rem">
      <div class="f-group"><label class="f-label">Valid From *</label><input class="f-input" type="date" name="valid_from" value="<?= date('Y-m-d') ?>" data-v="req" data-label="Start" data-err="cc3"><span class="err-msg" id="cc3"></span></div>
      <div class="f-group"><label class="f-label">Valid Until *</label><input class="f-input" type="date" name="valid_until" data-v="req" data-label="End" data-err="cc4"><span class="err-msg" id="cc4"><?= $errors['valid_from']??'' ?></span></div>
    </div>
    <button type="submit" class="btn btn-primary">Create Coupon</button>
  </form>
</div>
<div class="tbl-wrap"><div class="tbl-overflow"><table class="data-tbl">
  <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Uses</th><th>Valid Until</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach($coupons as $c): ?>
  <tr><td style="font-weight:800;color:var(--accent);font-size:1rem"><?= clean($c['code']) ?><?php if($c['description']): ?><br><small style="color:var(--text-3);font-weight:400"><?= clean($c['description']) ?></small><?php endif; ?></td><td style="font-weight:700"><?= $c['type']==='percent'?$c['value'].'%':'₹'.$c['value'] ?></td><td><?= $c['min_order']>0?'₹'.number_format($c['min_order']):'—' ?></td><td><?= $c['used_count'] ?><?= $c['max_uses']?' / '.$c['max_uses']:' (∞)' ?></td><td style="font-size:.82rem"><?= date('d M Y',strtotime($c['valid_until'])) ?></td><td><span class="badge <?= $c['is_active']&&strtotime($c['valid_until'])>=time()?'badge-delivered':'badge-cancelled' ?>"><?= $c['is_active']&&strtotime($c['valid_until'])>=time()?'Active':'Inactive' ?></span></td><td><div style="display:flex;gap:.35rem"><a href="?toggle=<?= $c['coupon_id'] ?>" class="act-btn act-warn"><?= $c['is_active']?'Disable':'Enable' ?></a><a href="?delete=<?= $c['coupon_id'] ?>" class="act-btn act-del" data-confirm="Delete coupon <?= clean($c['code']) ?>?">🗑</a></div></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<style>.hidden{display:none!important}</style>
<?php include 'admin_footer.php'; ?>
