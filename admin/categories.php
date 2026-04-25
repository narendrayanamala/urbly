<?php
$page_title='Categories'; $adminPage='categories';
include 'admin_header.php';
if(isset($_GET['delete'])){ run_query("DELETE FROM categories WHERE cat_id=?","i",[(int)$_GET['delete']]); flash_set('success','Deleted.'); redirect('categories.php'); }
if(isset($_GET['toggle'])){ run_query("UPDATE categories SET is_active=1-is_active WHERE cat_id=?","i",[(int)$_GET['toggle']]); redirect('categories.php'); }
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){ $name=trim($_POST['name']??''); $edit=(int)($_POST['edit_id']??0); if(!$name) $errors['name']='Required'; if(!$errors){ $s=make_slug($name); if($edit) run_query("UPDATE categories SET name=? WHERE cat_id=?","si",[$name,$edit]); else run_query("INSERT INTO categories (name,slug) VALUES (?,?)","ss",[$name,$s]); flash_set('success',$edit?'Updated.':'Category added.'); redirect('categories.php'); } }
$cats=fetch_all("SELECT c.*,(SELECT COUNT(*) FROM products WHERE cat_id=c.cat_id AND is_active=1) prods FROM categories c ORDER BY c.sort_order,c.name");
$flash=flash_get();
?>
<div class="flex-between" style="margin-bottom:1.5rem"><div><div class="page-title">Manage <span>Categories</span></div></div><button onclick="document.getElementById('addCat').classList.toggle('hidden')" class="btn btn-primary">+ Add Category</button></div>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
<div id="addCat" class="card-box card-box-body hidden" style="margin-bottom:1.25rem;max-width:500px">
  <h4 style="margin-bottom:1.25rem">Add Category</h4>
  <form method="POST" data-val novalidate><input type="hidden" name="edit_id" value="0">
    <div class="f-group"><label class="f-label">Name *</label><input class="f-input" type="text" name="name" data-v="req" data-label="Name" data-err="cn1"><span class="err-msg" id="cn1"><?= $errors['name']??'' ?></span></div>
    <button type="submit" class="btn btn-primary">Save</button>
  </form>
</div>
<div class="tbl-wrap"><div class="tbl-overflow"><table class="data-tbl">
  <thead><tr><th>Name</th><th>Slug</th><th>Products</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach($cats as $c): ?>
  <tr><td><strong><?= clean($c['name']) ?></strong></td><td><code style="font-size:.78rem;background:var(--bg-2);padding:.15rem .4rem;border-radius:4px"><?= clean($c['slug']) ?></code></td><td><?= $c['prods'] ?></td><td><span class="badge <?= $c['is_active']?'badge-delivered':'badge-hidden' ?>"><?= $c['is_active']?'Active':'Hidden' ?></span></td>
  <td><div style="display:flex;gap:.35rem"><a href="?toggle=<?= $c['cat_id'] ?>" class="act-btn act-warn"><?= $c['is_active']?'🙈 Hide':'👁 Show' ?></a><?php if($c['prods']==0): ?><a href="?delete=<?= $c['cat_id'] ?>" class="act-btn act-del" data-confirm="Delete '<?= clean($c['name']) ?>'?">🗑</a><?php endif; ?></div></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<style>.hidden{display:none!important}</style>
<?php include 'admin_footer.php'; ?>
