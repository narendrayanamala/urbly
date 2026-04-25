<?php
$page_title='Messages'; $adminPage='messages';
include 'admin_header.php';
if(isset($_GET['read'])){ run_query("UPDATE messages SET status='read' WHERE msg_id=?","i",[(int)$_GET['read']]); redirect('messages.php'); }
if(isset($_GET['delete'])){ run_query("DELETE FROM messages WHERE msg_id=?","i",[(int)$_GET['delete']]); flash_set('success','Deleted.'); redirect('messages.php'); }
if(isset($_GET['readall'])){ run_query("UPDATE messages SET status='read' WHERE status='unread'","",""); redirect('messages.php'); }
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['reply_msg'])){ $mid=(int)$_POST['msg_id']; $reply=trim($_POST['reply_text']??''); if($reply){ run_query("UPDATE messages SET reply_text=?,replied_at=NOW(),status='replied' WHERE msg_id=?","si",[$reply,$mid]); flash_set('success','Reply saved.'); } redirect('messages.php?f='.($_GET['f']??'all')); }
$f=$_GET['f']??'all';
$where=$f==='unread'?"status='unread'":($f==='read'?"status='read'":($f==='replied'?"status='replied'":'1=1'));
$msgs=fetch_all("SELECT * FROM messages WHERE $where ORDER BY created_at DESC");
$unread_n=fetch_row("SELECT COUNT(*) c FROM messages WHERE status='unread'")['c']??0;
$flash=flash_get();
?>
<div class="flex-between" style="margin-bottom:1.5rem"><div><div class="page-title">Customer <span>Messages</span></div><p class="page-sub"><?= count($msgs) ?> messages · <?= $unread_n ?> unread</p></div><?php if($unread_n>0): ?><a href="?readall=1" class="btn btn-outline-dark btn-sm">✓ Mark All Read</a><?php endif; ?></div>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
<div style="display:flex;gap:.5rem;margin-bottom:1.25rem">
  <?php foreach(['all'=>'All','unread'=>'🔴 Unread','read'=>'✅ Read','replied'=>'💬 Replied'] as $k=>$l): ?>
  <a href="?f=<?= $k ?>" class="btn btn-sm <?= $f===$k?'btn-dark':'btn-outline-dark' ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>
<?php if(empty($msgs)): ?><div class="tbl-wrap"><div class="empty-state"><div class="empty-icon">💬</div><h3>No messages</h3></div></div>
<?php else: ?>
<?php foreach($msgs as $m): ?>
<div class="card-box card-box-body" style="margin-bottom:1rem;<?= $m['status']==='unread'?'border-left:4px solid var(--accent);background:#fffef7':'' ?>">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap">
    <div style="flex:1">
      <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:.5rem">
        <strong><?= clean($m['name']) ?></strong><span style="font-size:.82rem;color:var(--text-3)"><?= clean($m['email']) ?></span>
        <span class="badge badge-<?= $m['status']==='unread'?'unread':'read' ?>"><?= ucfirst($m['status']) ?></span>
        <span style="font-size:.75rem;color:var(--text-3);margin-left:auto"><?= date('d M Y g:ia',strtotime($m['created_at'])) ?></span>
      </div>
      <div style="font-weight:700;color:var(--primary);margin-bottom:.4rem">📌 <?= clean($m['subject']) ?></div>
      <div style="font-size:.875rem;color:var(--text-2);line-height:1.7"><?= nl2br(clean($m['message'])) ?></div>
      <?php if($m['reply_text']): ?><div class="admin-reply-box" style="margin-top:.75rem"><strong style="font-size:.75rem;color:var(--accent)">Our Reply</strong><p style="margin-top:.3rem"><?= nl2br(clean($m['reply_text'])) ?></p></div><?php endif; ?>
      <details style="margin-top:.75rem">
        <summary style="cursor:pointer;font-size:.82rem;font-weight:700;color:var(--accent);list-style:none;display:inline-flex;align-items:center;gap:.3rem">💬 <?= $m['reply_text']?'Edit Reply':'Reply' ?></summary>
        <form method="POST" style="margin-top:.75rem" data-val novalidate>
          <input type="hidden" name="reply_msg" value="1"><input type="hidden" name="msg_id" value="<?= $m['msg_id'] ?>">
          <textarea class="f-textarea" name="reply_text" style="min-height:80px" placeholder="Your reply…" data-v="req" data-label="Reply" data-err="mr<?= $m['msg_id'] ?>"><?= clean($m['reply_text']??'') ?></textarea>
          <span class="err-msg" id="mr<?= $m['msg_id'] ?>"></span>
          <button type="submit" class="btn btn-primary btn-sm" style="margin-top:.5rem">💬 Save Reply</button>
        </form>
      </details>
    </div>
    <div style="display:flex;flex-direction:column;gap:.4rem;flex-shrink:0">
      <?php if($m['status']==='unread'): ?><a href="?read=<?= $m['msg_id'] ?>&f=<?= $f ?>" class="act-btn act-green">✓ Mark Read</a><?php endif; ?>
      <a href="?delete=<?= $m['msg_id'] ?>&f=<?= $f ?>" class="act-btn act-del" data-confirm="Delete this message?">🗑</a>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
<?php include 'admin_footer.php'; ?>
