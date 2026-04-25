<?php
$page_title='Edit Product'; $adminPage='edit_product';
include 'admin_header.php';
$id=(int)($_GET['id']??0); if(!$id){ redirect('products.php'); }
$prod=fetch_row("SELECT * FROM products WHERE product_id=?","i",[$id]);
if(!$prod){ flash_set('error','Product not found.'); redirect('products.php'); }
$cats=fetch_all("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order");
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['name']??''); $brand=trim($_POST['brand']??''); $cat_id=(int)($_POST['cat_id']??0);
  $desc=trim($_POST['description']??''); $price=(float)($_POST['price']??0); $sale_p=(float)($_POST['sale_price']??0);
  $stock=(int)($_POST['stock_qty']??0); $sku=trim($_POST['sku']??'')?:null;
  $tags=trim($_POST['tags']??''); $sizes=trim($_POST['sizes']??''); $colors=trim($_POST['colors']??'');
  $feat=isset($_POST['is_featured'])?1:0; $active=isset($_POST['is_active'])?1:0;
  if(!$name)    $errors['name']='Required';
  if(!$cat_id)  $errors['cat_id']='Required';
  if($price<=0) $errors['price']='Must be > 0';
  if($sale_p>0&&$sale_p>=$price) $errors['sale_price']='Must be less than price';
  $img_name=$prod['img_url'];
  if(!empty($_POST['img_url'])){ $img_name=trim($_POST['img_url']); }
  if(!empty($_FILES['img']['name'])&&$_FILES['img']['error']===0){
    $ext=strtolower(pathinfo($_FILES['img']['name'],PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png','webp'])&&$_FILES['img']['size']<=4*1024*1024){
      $img_name=uniqid('prod_').'.'.$ext;
      move_uploaded_file($_FILES['img']['tmp_name'],'../uploads/products/'.$img_name);
    }
  }
  if(!$errors){
    run_query("UPDATE products SET cat_id=?,name=?,description=?,brand=?,sku=?,price=?,sale_price=?,stock_qty=?,img_url=?,sizes=?,colors=?,tags=?,is_featured=?,is_active=? WHERE product_id=?",
      "issssddsssssiii",[(int)$cat_id,$name,$desc,$brand,$sku,(float)$price,$sale_p>0?(float)$sale_p:null,(int)$stock,$img_name,$sizes?:null,$colors?:null,$tags?:null,(int)$feat,(int)$active,(int)$id]);
    flash_set('success','Product updated!'); redirect('products.php');
  }
}
$flash=flash_get();
?>
<div style="margin-bottom:1rem"><a href="products.php" class="btn btn-outline-dark btn-sm">← Back</a></div>
<div class="page-title">Edit <span>Product</span></div>
<p class="page-sub">Editing: <?= clean($prod['name']) ?></p>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
<form method="POST" enctype="multipart/form-data" data-val novalidate>
<div class="grid-2" style="align-items:start;gap:1.5rem">
  <div>
    <div class="card-box card-box-body" style="margin-bottom:1.25rem">
      <h4 style="margin-bottom:1.25rem">Basic Info</h4>
      <div class="f-group"><label class="f-label">Name *</label><input class="f-input" type="text" name="name" value="<?= clean($prod['name']) ?>" data-v="req" data-label="Name" data-err="ep1"><span class="err-msg" id="ep1"><?= $errors['name']??'' ?></span></div>
      <div class="grid-2" style="gap:.75rem">
        <div class="f-group"><label class="f-label">Brand</label><input class="f-input" type="text" name="brand" value="<?= clean($prod['brand']??'') ?>"></div>
        <div class="f-group"><label class="f-label">Category *</label><select class="f-select" name="cat_id" data-v="req" data-label="Category" data-err="ep2"><option value="">-- Select --</option><?php foreach($cats as $c): ?><option value="<?= $c['cat_id'] ?>" <?= $prod['cat_id']==$c['cat_id']?'selected':'' ?>><?= clean($c['name']) ?></option><?php endforeach; ?></select><span class="err-msg" id="ep2"><?= $errors['cat_id']??'' ?></span></div>
      </div>
      <div class="f-group"><label class="f-label">SKU</label><input class="f-input" type="text" name="sku" value="<?= clean($prod['sku']??'') ?>"></div>
      <div class="f-group"><label class="f-label">Description</label><textarea class="f-textarea" name="description"><?= clean($prod['description']??'') ?></textarea></div>
      <div class="grid-2" style="gap:.75rem">
        <div class="f-group"><label class="f-label">Sizes</label><input class="f-input" type="text" name="sizes" value="<?= clean($prod['sizes']??'') ?>" placeholder="S, M, L, XL"></div>
        <div class="f-group"><label class="f-label">Colors</label><input class="f-input" type="text" name="colors" value="<?= clean($prod['colors']??'') ?>" placeholder="Red, Blue"></div>
      </div>
      <div class="f-group"><label class="f-label">Tags</label><input class="f-input" type="text" name="tags" value="<?= clean($prod['tags']??'') ?>"></div>
    </div>
  </div>
  <div>
    <div class="card-box card-box-body" style="margin-bottom:1.25rem">
      <h4 style="margin-bottom:1.25rem">Pricing & Stock</h4>
      <div class="f-group"><label class="f-label">Original Price (₹) *</label><input class="f-input" type="number" name="price" value="<?= $prod['price'] ?>" step="0.01" data-v="req|pos" data-label="Price" data-err="ep3"><span class="err-msg" id="ep3"><?= $errors['price']??'' ?></span></div>
      <div class="f-group"><label class="f-label">Sale Price (₹)</label><input class="f-input" type="number" name="sale_price" id="spE" value="<?= $prod['sale_price']??'' ?>" step="0.01" min="0"><div class="f-hint" id="dH2"><?php if($prod['sale_price']&&$prod['sale_price']<$prod['price']): $d=round((($prod['price']-$prod['sale_price'])/$prod['price'])*100); echo "Current: $d% discount"; endif; ?></div></div>
      <div class="f-group"><label class="f-label">Stock Quantity *</label><input class="f-input" type="number" name="stock_qty" value="<?= $prod['stock_qty'] ?>" min="0" data-v="req|num" data-label="Stock" data-err="ep4"><span class="err-msg" id="ep4"><?= $errors['stock_qty']??'' ?></span></div>
      <div style="display:flex;flex-direction:column;gap:.5rem">
        <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer"><input type="checkbox" name="is_featured" <?= $prod['is_featured']?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--accent)"><span class="f-label" style="margin:0">Featured Product</span></label>
        <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer"><input type="checkbox" name="is_active" <?= $prod['is_active']?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--green)"><span class="f-label" style="margin:0">Active (visible in store)</span></label>
      </div>
    </div>
    <div class="card-box card-box-body" style="margin-bottom:1.25rem">
      <h4 style="margin-bottom:1.25rem">Product Image</h4>
      <?php if($prod['img_url']): ?><div style="margin-bottom:.75rem"><small style="color:var(--text-3)">Current:</small><br><img src="<?= str_starts_with($prod['img_url'],'http')?clean($prod['img_url']):'../uploads/products/'.clean($prod['img_url']) ?>" style="max-width:150px;border-radius:var(--radius-sm);border:1px solid var(--border);margin-top:.35rem"></div><?php endif; ?>
      <div id="newPrev" style="display:none;margin-bottom:.75rem"><img id="newPrevImg" style="max-width:150px;border-radius:var(--radius-sm);border:2px solid var(--accent)"></div>
      <div class="f-group"><label class="f-label">Upload New Image</label><input class="f-input" type="file" name="img" id="imgFileE" accept="image/jpeg,image/png,image/webp"><div class="f-hint">Replaces current · Max 4MB</div></div>
      <div class="f-group"><label class="f-label">Or Image URL</label><input class="f-input" type="text" name="img_url" value="" placeholder="https://..."></div>
    </div>
    <div style="display:flex;gap:.75rem"><button type="submit" class="btn btn-primary btn-lg" style="flex:1;justify-content:center">💾 Save Changes</button><a href="products.php" class="btn btn-outline-dark btn-lg">Cancel</a></div>
  </div>
</div>
</form>
<?php include 'admin_footer.php'; ?>
<script>
document.getElementById('imgFileE')?.addEventListener('change',function(){const f=this.files[0];if(!f)return;const r=new FileReader();r.onload=e=>{document.getElementById('newPrevImg').src=e.target.result;document.getElementById('newPrev').style.display='block';};r.readAsDataURL(f);});
const pE=document.querySelector('[name="price"]'),sE=document.getElementById('spE'),dH=document.getElementById('dH2');
function upd(){const p=parseFloat(pE?.value),s=parseFloat(sE?.value);dH.textContent=(p>0&&s>0&&s<p)?'✓ '+Math.round(((p-s)/p)*100)+'% discount':'';}
pE?.addEventListener('input',upd);sE?.addEventListener('input',upd);
</script>
