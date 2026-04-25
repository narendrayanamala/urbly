<?php
$page_title='Users'; $adminPage='users';
include 'admin_header.php';
// ONLY role toggle allowed
if(isset($_GET['toggle_role'])){ $tid=(int)$_GET['toggle_role']; if($tid!==$_SESSION['user_id']){ $u=fetch_row("SELECT role FROM users WHERE user_id=?","i",[$tid]); if($u){ $nr=$u['role']==='admin'?'user':'admin'; run_query("UPDATE users SET role=? WHERE user_id=?","si",[$nr,$tid]); flash_set('success',"Role changed to $nr."); } } else flash_set('error','Cannot change your own role.'); redirect('users.php'); }
if(isset($_GET['toggle_active'])){ $tid=(int)$_GET['toggle_active']; if($tid!==$_SESSION['user_id']) run_query("UPDATE users SET is_active=1-is_active WHERE user_id=?","i",[$tid]); redirect('users.php'); }
if(isset($_GET['delete'])){ $tid=(int)$_GET['delete']; if($tid!==$_SESSION['user_id']){ run_query("DELETE FROM users WHERE user_id=?","i",[$tid]); flash_set('success','User deleted.'); } redirect('users.php'); }
$search=trim($_GET['q']??''); $role=trim($_GET['role']??''); $page=max(1,(int)($_GET['page']??1)); $limit=20; $offset=($page-1)*$limit;
$where='1=1'; $params=[]; $types='';
if($search){ $s="%$search%"; $where.=" AND (full_name LIKE ? OR email LIKE ? OR username LIKE ?)"; $params=array_merge($params,[$s,$s,$s]); $types.='sss'; }
if($role){ $where.=" AND role=?"; $params[]=$role; $types.='s'; }
$tot=$params?fetch_row("SELECT COUNT(*) c FROM users WHERE $where",$types,$params)['c']:fetch_row("SELECT COUNT(*) c FROM users WHERE $where")['c'];
$pages=ceil($tot/$limit);
$users=$params?fetch_all("SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset",$types,$params):fetch_all("SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$flash=flash_get();
?>
<div class="flex-between" style="margin-bottom:1.5rem"><div><div class="page-title">Manage <span>Users</span></div><p class="page-sub"><?= $tot ?> accounts</p></div></div>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
  <a href="users.php" class="btn btn-sm <?= !$role?'btn-dark':'btn-outline-dark' ?>">All</a>
  <a href="?role=user"  class="btn btn-sm <?= $role==='user' ?'btn-dark':'btn-outline-dark' ?>">👤 Users</a>
  <a href="?role=admin" class="btn btn-sm <?= $role==='admin'?'btn-primary':'btn-outline-dark' ?>">⭐ Admins</a>
</div>
<div class="tbl-wrap">
  <div class="tbl-head">
    <form method="GET" style="display:flex;gap:.5rem;align-items:center">
      <div class="search-box"><i class="fas fa-search" style="color:var(--text-3)"></i><input type="text" name="q" placeholder="Search name, email…" value="<?= clean($search) ?>"></div>
      <input type="hidden" name="role" value="<?= clean($role) ?>">
      <button type="submit" class="btn btn-dark btn-sm">Search</button>
      <?php if($search||$role): ?><a href="users.php" class="btn btn-outline-dark btn-sm">Clear</a><?php endif; ?>
    </form>
    <span style="font-size:.82rem;color:var(--text-3)"><?= $tot ?> results</span>
  </div>
  <?php if(empty($users)): ?><div class="empty-state"><div class="empty-icon">👥</div><h3>No users found</h3></div>
  <?php else: ?>
  <div class="tbl-overflow"><table class="data-tbl">
    <thead><tr><th></th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($users as $u): $isSelf=($u['user_id']==$_SESSION['user_id']); ?>
    <tr <?= $isSelf?'style="background:#fffbeb"':'' ?>>
      <td><div class="td-avatar" style="background:<?= $u['role']==='admin'?'#f59e0b':'var(--accent)' ?>"><?= strtoupper(substr($u['full_name'],0,1)) ?></div></td>
      <td><strong><?= clean($u['full_name']) ?></strong><?php if($isSelf): ?> <span class="badge badge-processing" style="font-size:.62rem">You</span><?php endif; ?><?php if($u['username']): ?><br><small style="color:var(--text-3)">@<?= clean($u['username']) ?></small><?php endif; ?></td>
      <td style="font-size:.85rem;color:var(--text-2)"><?= clean($u['email']) ?></td>
      <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
      <td><span class="badge <?= $u['is_active']?'badge-delivered':'badge-cancelled' ?>"><?= $u['is_active']?'Active':'Inactive' ?></span></td>
      <td style="font-size:.8rem;color:var(--text-3)"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
      <td>
        <?php if(!$isSelf): ?>
        <div style="display:flex;gap:.35rem;flex-wrap:wrap">
          <a href="?toggle_role=<?= $u['user_id'] ?>&q=<?= urlencode($search) ?>&role=<?= clean($role) ?>" class="act-btn <?= $u['role']==='admin'?'act-edit':'act-green' ?>" data-confirm="Change '<?= clean($u['full_name']) ?>' to <?= $u['role']==='admin'?'User':'Admin' ?>?"><?= $u['role']==='admin'?'👤 Make User':'⭐ Make Admin' ?></a>
          <a href="?toggle_active=<?= $u['user_id'] ?>" class="act-btn act-warn"><?= $u['is_active']?'🚫 Suspend':'✅ Activate' ?></a>
          <a href="?delete=<?= $u['user_id'] ?>" class="act-btn act-del" data-confirm="Delete '<?= clean($u['full_name']) ?>'?">🗑</a>
        </div>
        <?php else: ?><span style="font-size:.78rem;color:var(--text-3)">Your account</span><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php
$pg_url="?page=%d&q=".urlencode($search)."&role=".urlencode($role);
echo render_pagination(paginate($tot,$limit,$page,$pg_url));
?>
  <?php endif; ?>
</div>
<?php include 'admin_footer.php'; ?>
