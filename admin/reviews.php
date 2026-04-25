<?php
$page_title='Reviews'; $adminPage='reviews';
include 'admin_header.php';
if(isset($_GET['approve'])){ run_query("UPDATE reviews SET status='approved' WHERE review_id=?","i",[(int)$_GET['approve']]); flash_set('success','Review approved.'); redirect('reviews.php'); }
if(isset($_GET['reject'])){ run_query("UPDATE reviews SET status='rejected' WHERE review_id=?","i",[(int)$_GET['reject']]); flash_set('success','Review rejected.'); redirect('reviews.php'); }
if(isset($_GET['delete'])){ run_query("DELETE FROM reviews WHERE review_id=?","i",[(int)$_GET['delete']]); flash_set('success','Review deleted.'); redirect('reviews.php'); }
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['reply'])){
  $rid=(int)$_POST['review_id']; $reply=trim($_POST['reply_text']??'');
  if($reply){ run_query("UPDATE reviews SET admin_reply=?,replied_at=NOW(),status='approved' WHERE review_id=?","si",[$reply,$rid]); flash_set('success','Reply posted & review approved.'); }
  redirect('reviews.php?f='.($_GET['f']??'pending'));
}
$f=$_GET['f']??'pending';
$where=$f==='all'?'1=1':"r.status='$f'";
$rev_page=max(1,(int)($_GET['page']??1)); $rev_limit=15; $rev_offset=($rev_page-1)*$rev_limit;
$rev_total=fetch_row("SELECT COUNT(*) c FROM reviews r WHERE $where")['c']??0;
$revs=fetch_all("SELECT r.*,u.full_name,p.name pname,p.product_id FROM reviews r JOIN users u ON r.user_id=u.user_id JOIN products p ON r.product_id=p.product_id WHERE $where ORDER BY r.created_at DESC LIMIT $rev_limit OFFSET $rev_offset");
$cnts=['pending'=>0,'approved'=>0,'rejected'=>0];
foreach(fetch_all("SELECT status,COUNT(*) c FROM reviews GROUP BY status") as $row) $cnts[$row['status']]=(int)$row['c'];
$flash=flash_get();
?>
<div class="page-title">Manage <span>Reviews</span></div><p class="page-sub">Approve, reject, or reply to customer reviews</p>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
<div style="display:flex;gap:.5rem;margin-bottom:1.5rem">
  <?php foreach(['pending'=>'⏳ Pending','approved'=>'✅ Approved','rejected'=>'❌ Rejected','all'=>'All'] as $k=>$l): ?>
  <a href="?f=<?= $k ?>" class="btn btn-sm <?= $f===$k?'btn-dark':'btn-outline-dark' ?>"><?= $l ?><?php if(isset($cnts[$k])&&$cnts[$k]>0): ?> <span style="background:rgba(255,255,255,.2);border-radius:999px;padding:.08rem .4rem;font-size:.7rem"><?= $cnts[$k] ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</div>
<?php if(empty($revs)): ?><div class="tbl-wrap"><div class="empty-state"><div class="empty-icon">⭐</div><h3>No reviews found</h3></div></div>
<?php else: ?>
<?php foreach($revs as $rv): ?>
<div class="card-box card-box-body" style="margin-bottom:1rem">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1.5rem;flex-wrap:wrap">
    <div style="flex:1">
      <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:.6rem">
        <div class="td-avatar" style="width:32px;height:32px;font-size:.8rem"><?= strtoupper(substr($rv['full_name'],0,1)) ?></div>
        <strong><?= clean($rv['full_name']) ?></strong> on <a href="../product.php?id=<?= $rv['product_id'] ?>" target="_blank" style="color:var(--accent)"><?= clean($rv['pname']) ?></a>
        <span class="badge <?= $rv['status']==='approved'?'badge-approved':($rv['status']==='rejected'?'badge-rej':'badge-pending') ?>"><?= ucfirst($rv['status']) ?></span>
        <span style="font-size:.75rem;color:var(--text-3);margin-left:auto"><?= date('d M Y g:ia',strtotime($rv['created_at'])) ?></span>
      </div>
      <div class="stars" style="margin-bottom:.5rem"><?php for($i=1;$i<=5;$i++) echo $i<=$rv['rating']?'<i class="fas fa-star" style="color:#f59e0b;font-size:.82rem"></i>':'<i class="far fa-star" style="color:#ccc;font-size:.82rem"></i>'; ?></div>
      <?php if($rv['title']): ?><div style="font-weight:700;color:var(--primary);margin-bottom:.3rem"><?= clean($rv['title']) ?></div><?php endif; ?>
      <div style="font-size:.875rem;color:var(--text-2);line-height:1.7"><?= nl2br(clean(substr($rv['body']??'',0,200))) ?><?= strlen($rv['body']??'')>200?'…':'' ?></div>
      <?php if($rv['admin_reply']): ?><div class="admin-reply-box" style="margin-top:.75rem"><strong style="font-size:.75rem;color:var(--accent)">URBLY Reply:</strong> <?= clean($rv['admin_reply']) ?></div><?php endif; ?>
      <details style="margin-top:.75rem">
        <summary style="cursor:pointer;font-size:.82rem;font-weight:700;color:var(--accent);list-style:none;display:inline-flex;align-items:center;gap:.3rem">💬 <?= $rv['admin_reply']?'Edit Reply':'Add Reply' ?></summary>
        <form method="POST" style="margin-top:.75rem" data-val novalidate>
          <input type="hidden" name="review_id" value="<?= $rv['review_id'] ?>">
          <textarea class="f-textarea" name="reply_text" style="min-height:80px" placeholder="Type your reply…" data-v="req" data-label="Reply" data-err="rr<?= $rv['review_id'] ?>"><?= clean($rv['admin_reply']??'') ?></textarea>
          <span class="err-msg" id="rr<?= $rv['review_id'] ?>"></span>
          <button type="submit" name="reply" class="btn btn-primary btn-sm" style="margin-top:.5rem">💬 Post Reply</button>
        </form>
      </details>
    </div>
    <div style="display:flex;flex-direction:column;gap:.4rem;flex-shrink:0">
      <?php if($rv['status']==='pending'): ?><a href="?approve=<?= $rv['review_id'] ?>&f=<?= $f ?>" class="act-btn act-green">✓ Approve</a><a href="?reject=<?= $rv['review_id'] ?>&f=<?= $f ?>" class="act-btn act-edit">✗ Reject</a>
      <?php elseif($rv['status']==='rejected'): ?><a href="?approve=<?= $rv['review_id'] ?>&f=<?= $f ?>" class="act-btn act-green">✓ Approve</a>
      <?php else: ?><a href="?reject=<?= $rv['review_id'] ?>&f=<?= $f ?>" class="act-btn act-edit">✗ Reject</a><?php endif; ?>
      <a href="?delete=<?= $rv['review_id'] ?>&f=<?= $f ?>" class="act-btn act-del" data-confirm="Delete this review?">🗑 Delete</a>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
<?php
$pg_url="?f=".urlencode($f)."&page=%d";
echo render_pagination(paginate($rev_total,$rev_limit,$rev_page,$pg_url));
?>
<?php include 'admin_footer.php'; ?>
