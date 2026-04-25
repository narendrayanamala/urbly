<?php
$page_title='Add Product'; $adminPage='add_product';
include 'admin_header.php';
$cats=fetch_all("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order");
$errors=[]; $flash=flash_get();
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['name']??''); $brand=trim($_POST['brand']??'URBLY'); $cat_id=(int)($_POST['cat_id']??0);
  $desc=trim($_POST['description']??''); $price=(float)($_POST['price']??0); $sale_p=(float)($_POST['sale_price']??0);
  $stock=(int)($_POST['stock_qty']??0); $sku=trim($_POST['sku']??'')?:null;
  $tags=trim($_POST['tags']??''); $sizes=trim($_POST['sizes']??''); $colors=trim($_POST['colors']??'');
  $feat=isset($_POST['is_featured'])?1:0;
  if(!$name)    $errors['name']='Product name is required';
  if(!$cat_id)  $errors['cat_id']='Category is required';
  if($price<=0) $errors['price']='Price must be > 0';
  if($sale_p>0&&$sale_p>=$price) $errors['sale_price']='Sale price must be less than original price';
  $img_name=null;
  if(!empty($_FILES['img']['name'])&&$_FILES['img']['error']===0){
    $ext=strtolower(pathinfo($_FILES['img']['name'],PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png','webp'])&&$_FILES['img']['size']<=4*1024*1024){
      $img_name=uniqid('prod_').'.'.$ext;
      move_uploaded_file($_FILES['img']['tmp_name'],'../uploads/products/'.$img_name);
    } else $errors['img']='Invalid image. JPG/PNG/WebP under 4MB';
  } elseif(!empty($_POST['img_url'])){
    $img_name=trim($_POST['img_url']);
  }
  if(!$errors){
    $slug_base=make_slug($name); $slug=$slug_base; $n=1;
    while(fetch_row("SELECT product_id FROM products WHERE slug=?","s",[$slug])){ $slug=$slug_base.'-'.$n++; }
    run_query("INSERT INTO products (cat_id,name,slug,description,brand,sku,price,sale_price,stock_qty,img_url,sizes,colors,tags,is_featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
      "issssssdissssi",[(int)$cat_id,$name,$slug,$desc,$brand,$sku,(float)$price,$sale_p>0?(float)$sale_p:null,(int)$stock,$img_name,$sizes?:null,$colors?:null,$tags?:null,(int)$feat]);
    flash_set('success','Product "'.$name.'" added!'); redirect('products.php');
  }
}
?>
<div style="margin-bottom:1rem"><a href="products.php" class="btn btn-outline-dark btn-sm">← Back</a></div>
<div class="page-title">Add <span>New Product</span></div>
<p class="page-sub">Fill in the details to list a new clothing product</p>
<?php if($flash): ?><div class="alert-box alert-<?= $flash['type'] ?>"><?= clean($flash['msg']) ?></div><?php endif; ?>
<form method="POST" enctype="multipart/form-data" data-val novalidate>
<div class="grid-2" style="align-items:start;gap:1.5rem">
  <div>
    <div class="card-box card-box-body" style="margin-bottom:1.25rem">
      <h4 style="margin-bottom:1.25rem">Basic Info</h4>
      <div class="f-group"><label class="f-label">Product Name *</label><input class="f-input <?= isset($errors['name'])?'f-invalid':'' ?>" type="text" name="name" value="<?= clean($_POST['name']??'') ?>" placeholder="e.g. Slim Fit Cotton Kurta" data-v="req" data-label="Product name" data-err="ap1"><span class="err-msg" id="ap1"><?= $errors['name']??'' ?></span></div>
      <div class="grid-2" style="gap:.75rem">
        <div class="f-group"><label class="f-label">Brand</label><input class="f-input" type="text" name="brand" value="<?= clean($_POST['brand']??'URBLY') ?>" placeholder="URBLY"></div>
        <div class="f-group"><label class="f-label">Category *</label><select class="f-select <?= isset($errors['cat_id'])?'f-invalid':'' ?>" name="cat_id" data-v="req" data-label="Category" data-err="ap2"><option value="">-- Select --</option><?php foreach($cats as $c): ?><option value="<?= $c['cat_id'] ?>" <?= ($_POST['cat_id']??'')==$c['cat_id']?'selected':'' ?>><?= clean($c['name']) ?></option><?php endforeach; ?></select><span class="err-msg" id="ap2"><?= $errors['cat_id']??'' ?></span></div>
      </div>
      <div class="f-group"><label class="f-label">SKU</label><input class="f-input" type="text" name="sku" value="<?= clean($_POST['sku']??'') ?>" placeholder="optional"></div>
      <div class="f-group"><label class="f-label">Description</label><textarea class="f-textarea" name="description"><?= clean($_POST['description']??'') ?></textarea></div>
      <div class="grid-2" style="gap:.75rem">
        <div class="f-group"><label class="f-label">Sizes (comma separated)</label><input class="f-input" type="text" name="sizes" value="<?= clean($_POST['sizes']??'') ?>" placeholder="S, M, L, XL, XXL"></div>
        <div class="f-group"><label class="f-label">Colors (comma separated)</label><input class="f-input" type="text" name="colors" value="<?= clean($_POST['colors']??'') ?>" placeholder="Red, Blue, Black"></div>
      </div>
      <div class="f-group"><label class="f-label">Tags</label><input class="f-input" type="text" name="tags" value="<?= clean($_POST['tags']??'') ?>" placeholder="cotton, summer, casual"></div>
    </div>
  </div>
  <div>
    <div class="card-box card-box-body" style="margin-bottom:1.25rem">
      <h4 style="margin-bottom:1.25rem">Pricing & Stock</h4>
      <div class="f-group"><label class="f-label">Original Price (₹) *</label><input class="f-input <?= isset($errors['price'])?'f-invalid':'' ?>" type="number" name="price" value="<?= clean($_POST['price']??'') ?>" placeholder="1499" step="0.01" min="0.01" data-v="req|pos" data-label="Price" data-err="ap3"><span class="err-msg" id="ap3"><?= $errors['price']??'' ?></span></div>
      <div class="f-group"><label class="f-label">Sale Price (₹) <span style="font-weight:400;color:var(--text-3)">optional</span></label><input class="f-input <?= isset($errors['sale_price'])?'f-invalid':'' ?>" type="number" name="sale_price" value="<?= clean($_POST['sale_price']??'') ?>" placeholder="999" step="0.01" min="0" id="spInput"><div class="f-hint" id="discHint"></div><span class="err-msg"><?= $errors['sale_price']??'' ?></span></div>
      <div class="f-group"><label class="f-label">Stock Quantity *</label><input class="f-input <?= isset($errors['stock_qty'])?'f-invalid':'' ?>" type="number" name="stock_qty" value="<?= clean($_POST['stock_qty']??'0') ?>" placeholder="50" min="0" data-v="req|num" data-label="Stock" data-err="ap4"><span class="err-msg" id="ap4"><?= $errors['stock_qty']??'' ?></span></div>
      <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer"><input type="checkbox" name="is_featured" <?= isset($_POST['is_featured'])?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--accent)"><span class="f-label" style="margin:0">Mark as Featured</span></label>
    </div>
    <div class="card-box card-box-body" style="margin-bottom:1.25rem">
      <h4 style="margin-bottom:1.25rem">Product Image</h4>
      <div id="imgPrev" style="display:none;margin-bottom:.75rem"><img id="imgPrevImg" style="max-width:160px;border-radius:var(--radius-sm);border:2px solid var(--accent)"></div>
      <div class="f-group"><label class="f-label">Upload Image</label><input class="f-input <?= isset($errors['img'])?'f-invalid':'' ?>" type="file" name="img" id="imgFile" accept="image/jpeg,image/png,image/webp"><div class="f-hint">Max 4MB · JPG, PNG, WebP</div><span class="err-msg"><?= $errors['img']??'' ?></span></div>
      <div class="f-group"><label class="f-label">Or Image URL</label><input class="f-input" type="text" name="img_url" value="<?= clean($_POST['img_url']??'') ?>" placeholder="https://..."></div>
    </div>
    <div style="display:flex;gap:.75rem"><button type="submit" class="btn btn-primary btn-lg" style="flex:1;justify-content:center"><i class="fas fa-plus"></i> Add Product</button><a href="products.php" class="btn btn-outline-dark btn-lg">Cancel</a></div>
  </div>
</div>
</form>
<?php include 'admin_footer.php'; ?>
<script>
document.getElementById('imgFile')?.addEventListener('change',function(){const f=this.files[0];if(!f)return;if(f.size>4194304){alert('Max 4MB');this.value='';return;}const r=new FileReader();r.onload=e=>{document.getElementById('imgPrevImg').src=e.target.result;document.getElementById('imgPrev').style.display='block';};r.readAsDataURL(f);});
const pEl=document.querySelector('[name="price"]'),sEl=document.getElementById('spInput'),dH=document.getElementById('discHint');
function ud(){const p=parseFloat(pEl?.value),s=parseFloat(sEl?.value);dH.textContent=(p>0&&s>0&&s<p)?'✓ '+Math.round(((p-s)/p)*100)+'% discount will be shown':'';}
pEl?.addEventListener('input',ud);sEl?.addEventListener('input',ud);
</script>
