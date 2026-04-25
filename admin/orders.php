<?php
$page_title='Orders'; $adminPage='orders';
include 'admin_header.php';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['update_status'])){
  $oid=(int)$_POST['order_id']; $ns=trim($_POST['new_status']??''); $note=trim($_POST['note']??''); $trk=trim($_POST['tracking']??'');
  $valid=['Pending','Processing','Shipped','Delivered','Cancelled','Returned'];
  if(in_array($ns,$valid)){
    $old=fetch_row("SELECT status FROM orders WHERE order_id=?","i",[$oid])['status']??'';
    if($trk) run_query("UPDATE orders SET status=?,tracking_no=?,updated_at=NOW() WHERE order_id=?","ssi",[$ns,$trk,$oid]);
    else run_query("UPDATE orders SET status=?,updated_at=NOW() WHERE order_id=?","si",[$ns,$oid]);
    run_query("INSERT INTO order_history (order_id,old_status,new_status,note,changed_by) VALUES (?,?,?,?,?)","isssi",[$oid,$old,$ns,$note?:null,(int)$_SESSION['user_id']]);
    if($ns==='Delivered'){$o=fetch_row("SELECT payment_method FROM orders WHERE order_id=?","i",[$oid]); if($o['payment_method']==='COD') run_query("UPDATE orders SET payment_status='Paid' WHERE order_id=?","i",[$oid]);}
    flash_set('success',"Order status updated to $ns.");
  }
  redirect('orders.php'.(isset($_GET['view'])?'?view='.(int)$_GET['view']:''));
}
$view_id=(int)($_GET['view']??0);
if($view_id){ $ord=fetch_row("SELECT o.*,u.full_name,u.email,u.phone FROM orders o JOIN users u ON o.user_id=u.user_id WHERE o.order_id=?","i",[$view_id]); $oitems=fetch_all("SELECT * FROM order_items WHERE order_id=?","i",[$view_id]); $ohist=fetch_all("SELECT * FROM order_history WHERE order_id=? ORDER BY changed_at ASC","i",[$view_id]); }
$search=trim($_GET['q']??''); $status=trim($_GET['status']??''); $page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
$where='1=1'; $params=[]; $types='';
if($search){ $s="%$search%"; $where.=" AND (o.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)"; $params=array_merge($params,[$s,$s,$s]); $types.='sss'; }
if($status){ $where.=" AND o.status=?"; $params[]=$status; $types.='s'; }
$tot=$params?fetch_row("SELECT COUNT(*) c FROM orders o JOIN users u ON o.user_id=u.user_id WHERE $where",$types,$params)['c']:fetch_row("SELECT COUNT(*) c FROM orders o JOIN users u ON o.user_id=u.user_id WHERE $where")['c'];
$pages=ceil($tot/$limit);
$orders=$params?fetch_all("SELECT o.*,u.full_name FROM orders o JOIN users u ON o.user_id=u.user_id WHERE $where ORDER BY o.created_at DESC LIMIT $limit OFFSET $offset",$types,$params):fetch_all("SELECT o.*,u.full_name FROM orders o JOIN users u ON o.user_id=u.user_id WHERE $where ORDER BY o.created_at DESC LIMIT $limit OFFSET $offset");
$statuses=['Pending','Processing','Shipped','Delivered','Cancelled','Returned'];
$flash=flash_get();
?>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>

<?php if($view_id && !empty($ord)): ?>
<div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem"><a href="orders.php" class="btn btn-outline-dark btn-sm">← Back</a><div class="page-title" style="margin:0">Order <span>#<?= clean($ord['order_number']) ?></span></div></div>
<div class="grid-2" style="gap:1.5rem;align-items:start">
  <div>
    <div class="card-box card-box-body" style="margin-bottom:1.25rem">
      <h4 style="margin-bottom:1rem">Items Ordered</h4>
      <?php foreach($oitems as $i): ?>
      <div style="display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px solid var(--border);font-size:.87rem">
        <span><?= clean($i['product_name']) ?><?= $i['size']?" (S:{$i['size']})":'' ?><?= $i['color']?" C:{$i['color']}":'' ?> ×<?= $i['quantity'] ?></span>
        <strong><?= price($i['total_price']) ?></strong>
      </div>
      <?php endforeach; ?>
      <div class="cart-total-row" style="margin-top:.75rem"><span>Subtotal</span><span><?= price($ord['subtotal']) ?></span></div>
      <?php if($ord['discount_amt']>0): ?><div class="cart-total-row" style="color:var(--green)"><span>Discount<?= $ord['coupon_code']?" ({$ord['coupon_code']})":'' ?></span><span>-<?= price($ord['discount_amt']) ?></span></div><?php endif; ?>
      <div class="cart-total-row"><span>Shipping</span><span><?= $ord['shipping_cost']>0?price($ord['shipping_cost']):'Free' ?></span></div>
      <div class="cart-total-row cart-grand"><span>Total</span><span><?= price($ord['total_amount']) ?></span></div>
    </div>
    <div class="card-box card-box-body">
      <h4 style="margin-bottom:.75rem">Customer</h4>
      <strong><?= clean($ord['full_name']) ?></strong><br>
      <span style="font-size:.85rem;color:var(--text-2)"><?= clean($ord['email']) ?></span><br>
      <span style="font-size:.85rem;color:var(--text-2)"><?= clean($ord['phone']??'') ?></span>
      <hr style="margin:1rem 0">
      <h4 style="margin-bottom:.75rem">Delivery Address</h4>
      <p style="font-size:.88rem;line-height:2;color:var(--text-2)"><?= clean($ord['ship_name']) ?><br><?= clean($ord['ship_phone']) ?><br><?= clean($ord['ship_street']) ?><br><?= clean($ord['ship_city']) ?>, <?= clean($ord['ship_state']) ?> — <?= clean($ord['ship_pin']) ?></p>
    </div>
  </div>
  <div>
    <div class="card-box card-box-body" style="margin-bottom:1.25rem">
      <h4 style="margin-bottom:1rem">Update Status</h4>
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
        <span class="badge badge-<?= strtolower($ord['status']) ?>"><?= $ord['status'] ?></span>
        <span class="badge badge-<?= strtolower($ord['payment_status']) ?>"><?= $ord['payment_status'] ?></span>
        <span style="font-size:.8rem;color:var(--text-3)"><?= clean($ord['payment_method']) ?></span>
      </div>
      <form method="POST" data-val novalidate>
        <input type="hidden" name="update_status" value="1">
        <input type="hidden" name="order_id" value="<?= $ord['order_id'] ?>">
        <div class="f-group"><label class="f-label">New Status *</label><select class="f-select" name="new_status" data-v="req" data-label="Status" data-err="os1"><?php foreach($statuses as $st): ?><option value="<?= $st ?>" <?= $ord['status']===$st?'selected':'' ?>><?= $st ?></option><?php endforeach; ?></select><span class="err-msg" id="os1"></span></div>
        <div class="f-group"><label class="f-label">Tracking Number</label><input class="f-input" type="text" name="tracking" value="<?= clean($ord['tracking_no']??'') ?>" placeholder="e.g. DL1234567890IN"></div>
        <div class="f-group"><label class="f-label">Note (optional)</label><textarea class="f-textarea" name="note" style="min-height:70px" placeholder="Note about this status change"></textarea></div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Update Status</button>
      </form>
    </div>
    <?php if(!empty($ohist)): ?>
    <div class="card-box card-box-body">
      <h4 style="margin-bottom:1rem">Status History</h4>
      <?php foreach($ohist as $h): ?>
      <div style="display:flex;gap:.75rem;margin-bottom:.65rem;align-items:flex-start">
        <div style="width:10px;height:10px;border-radius:50%;background:var(--accent);margin-top:4px;flex-shrink:0"></div>
        <div><div style="font-weight:700;font-size:.85rem"><?= clean($h['new_status']) ?></div><div style="font-size:.75rem;color:var(--text-3)"><?= date('d M Y g:ia',strtotime($h['changed_at'])) ?></div><?php if($h['note']): ?><div style="font-size:.78rem;color:var(--text-2)"><?= clean($h['note']) ?></div><?php endif; ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php else: ?>
<div class="flex-between" style="margin-bottom:1.5rem"><div><div class="page-title">All <span>Orders</span></div><p class="page-sub"><?= $tot ?> orders</p></div></div>
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
  <a href="orders.php" class="btn btn-sm <?= !$status?'btn-dark':'btn-outline-dark' ?>">All</a>
  <?php foreach($statuses as $st): ?><a href="?status=<?= $st ?>" class="btn btn-sm <?= $status===$st?'btn-dark':'btn-outline-dark' ?>"><?= $st ?></a><?php endforeach; ?>
</div>
<div class="tbl-wrap">
  <div class="tbl-head">
    <form method="GET" style="display:flex;gap:.5rem;align-items:center">
      <div class="search-box"><i class="fas fa-search" style="color:var(--text-3)"></i><input type="text" name="q" placeholder="Order # or customer…" value="<?= clean($search) ?>"></div>
      <input type="hidden" name="status" value="<?= clean($status) ?>">
      <button type="submit" class="btn btn-dark btn-sm">Search</button>
    </form>
    <span style="font-size:.82rem;color:var(--text-3)"><?= $tot ?> results</span>
  </div>
  <div class="tbl-overflow"><table class="data-tbl">
    <thead><tr><th>Order #</th><th>Customer</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach($orders as $o): ?>
    <tr><td style="font-weight:700;color:var(--accent)"><?= clean($o['order_number']) ?></td><td><?= clean($o['full_name']) ?></td><td style="font-size:.82rem"><?= date('d M Y',strtotime($o['created_at'])) ?></td><td style="font-weight:700"><?= price($o['total_amount']) ?></td><td><span class="badge badge-<?= strtolower($o['payment_status']) ?>"><?= $o['payment_status'] ?></span><br><small style="color:var(--text-3)"><?= clean($o['payment_method']) ?></small></td><td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td><td><a href="?view=<?= $o['order_id'] ?>" class="act-btn act-edit">View →</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php
  $pg_url="?page=%d&q=".urlencode($search)."&status=".urlencode($status);
  echo render_pagination(paginate($tot,$limit,$page,$pg_url));
?>
</div>
<?php endif; ?>
<?php include 'admin_footer.php'; ?>
