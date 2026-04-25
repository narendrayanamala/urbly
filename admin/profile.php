<?php
$page_title='My Profile'; $adminPage='profile';
include 'admin_header.php';
$uid=$_SESSION['user_id'];
$user=fetch_row("SELECT * FROM users WHERE user_id=?","i",[$uid]);
$success=$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $act=$_POST['act']??'';

  if($act==='profile'){
    $name=trim($_POST['full_name']??'');
    $new_email=trim($_POST['email']??'');
    $phone=trim($_POST['phone']??'');
    $bio=trim($_POST['bio']??'');
    if(!$name){ $error='Full name is required.'; }
    elseif(!$new_email || !filter_var($new_email,FILTER_VALIDATE_EMAIL)){ $error='Valid email required.'; }
    else {
      if($new_email !== $user['email']){
        $ex=fetch_row("SELECT user_id FROM users WHERE email=? AND user_id!=?","si",[$new_email,$uid]);
        if($ex){ $error='Email already in use by another account.'; }
      }
      if(!$error){
        $pic=$user['profile_pic'];
        if(!empty($_FILES['profile_pic']['name'])){
          $up=upload_image('profile_pic','avatars',$pic);
          if($up['ok']) $pic=$up['filename'];
          else $error=$up['error'];
        }
        if(!empty($_POST['remove_pic'])) { if($pic && file_exists(__DIR__.'/../uploads/avatars/'.$pic)) @unlink(__DIR__.'/../uploads/avatars/'.$pic); $pic=null; }
        if(!$error){
          run_query("UPDATE users SET full_name=?,email=?,phone=?,bio=?,profile_pic=? WHERE user_id=?","sssssi",[$name,$new_email,$phone?:null,$bio?:null,$pic?:null,$uid]);
          $_SESSION['full_name']=$name;
          $_SESSION['email']=$new_email;
          $user=fetch_row("SELECT * FROM users WHERE user_id=?","i",[$uid]);
          $success='Profile updated successfully!';
        }
      }
    }
  }

  if($act==='password'){
    $old=$_POST['old_pw']??''; $new=$_POST['new_pw']??''; $con=$_POST['con_pw']??'';
    if(!check_pw($old,$user['password_hash'])){ $error='Current password is incorrect.'; }
    elseif(strlen($new)<8){ $error='New password must be at least 8 characters.'; }
    elseif($new!==$con){ $error='Passwords do not match.'; }
    else{ run_query("UPDATE users SET password_hash=? WHERE user_id=?","si",[hash_pw($new),$uid]); $success='Password changed successfully!'; }
  }
}
?>
<div class="flex-between" style="margin-bottom:2rem">
  <div><div class="page-title">My <span>Profile</span></div><p class="page-sub">Manage your admin account details</p></div>
</div>

<?php if($success): ?><div class="alert-box alert-success" style="margin-bottom:1.5rem">✅ <?= clean($success) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert-box alert-error" style="margin-bottom:1.5rem">⚠️ <?= clean($error) ?></div><?php endif; ?>

<div class="grid-2" style="gap:1.5rem;align-items:start">
  <!-- Profile Edit -->
  <div class="card-box card-box-body">
    <h4 style="margin-bottom:1.5rem">Profile Information</h4>
    <form method="POST" enctype="multipart/form-data" data-val novalidate>
      <input type="hidden" name="act" value="profile">
      <!-- Avatar -->
      <div class="f-group" style="display:flex;align-items:center;gap:1.25rem;margin-bottom:1.5rem">
        <div id="avatarPreview" style="width:80px;height:80px;border-radius:50%;overflow:hidden;border:3px solid var(--accent);flex-shrink:0">
          <?= render_avatar($user,80,'../') ?>
        </div>
        <div>
          <label class="f-label" style="margin-bottom:.4rem">Profile Picture <span style="color:var(--text-3);font-weight:400">(optional)</span></label>
          <input type="file" name="profile_pic" id="avatarInput" accept="image/*" style="display:none" onchange="previewAvatar(this)">
          <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <button type="button" onclick="document.getElementById('avatarInput').click()" class="btn btn-outline-dark btn-sm">📷 Change Photo</button>
            <?php if($user['profile_pic']): ?>
            <button type="button" onclick="removeAvatar()" class="btn btn-sm" style="color:var(--red);border:1px solid var(--red);background:none">✕ Remove</button>
            <input type="hidden" name="remove_pic" id="removePicField" value="">
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="f-group">
        <label class="f-label">Full Name *</label>
        <input class="f-input" type="text" name="full_name" value="<?= clean($user['full_name']) ?>" data-v="req" data-label="Name" data-err="pf1">
        <span class="err-msg" id="pf1"></span>
      </div>
      <div class="f-group">
        <label class="f-label">Email Address *</label>
        <input class="f-input" type="email" name="email" value="<?= clean($user['email']) ?>" data-v="req|email" data-label="Email" data-err="pf2">
        <span class="err-msg" id="pf2"></span>
        <div style="font-size:.76rem;color:var(--text-3);margin-top:.3rem">⚠️ Changing email updates your login credentials.</div>
      </div>
      <div class="f-group">
        <label class="f-label">Phone</label>
        <input class="f-input" type="text" name="phone" value="<?= clean($user['phone']??'') ?>" placeholder="+91 xxxxx xxxxx">
      </div>
      <div class="f-group">
        <label class="f-label">Bio <span style="color:var(--text-3);font-weight:400">(optional)</span></label>
        <textarea class="f-textarea" name="bio" style="min-height:80px" placeholder="A short bio…"><?= clean($user['bio']??'') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Save Profile</button>
    </form>
  </div>

  <!-- Change Password -->
  <div class="card-box card-box-body">
    <h4 style="margin-bottom:1.5rem">Change Password</h4>
    <form method="POST" data-val novalidate>
      <input type="hidden" name="act" value="password">
      <div class="f-group">
        <label class="f-label">Current Password *</label>
        <div class="pw-wrap"><input class="f-input" type="password" name="old_pw" id="op" data-v="req" data-label="Current password" data-err="sp1"><i class="fas fa-eye pw-eye" data-pwtoggle="op"></i></div>
        <span class="err-msg" id="sp1"></span>
      </div>
      <div class="f-group">
        <label class="f-label">New Password *</label>
        <div class="pw-wrap"><input class="f-input" type="password" name="new_pw" id="np2" data-v="req|min:8" data-label="New password" data-err="sp2"><i class="fas fa-eye pw-eye" data-pwtoggle="np2"></i></div>
        <span class="err-msg" id="sp2"></span>
      </div>
      <div class="f-group">
        <label class="f-label">Confirm New Password *</label>
        <div class="pw-wrap"><input class="f-input" type="password" name="con_pw" id="cp3" data-v="req|match:np2" data-label="Confirm" data-err="sp3"><i class="fas fa-eye pw-eye" data-pwtoggle="cp3"></i></div>
        <span class="err-msg" id="sp3"></span>
      </div>
      <button type="submit" class="btn btn-dark">Change Password</button>
    </form>

    <!-- Account Info -->
    <div style="margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--border)">
      <h4 style="margin-bottom:1rem">Account Details</h4>
      <div style="font-size:.87rem;line-height:2;color:var(--text-2)">
        <div><strong>Role:</strong> <span class="badge badge-processing">Administrator</span></div>
        <div><strong>Member Since:</strong> <?= date('d M Y', strtotime($user['created_at'])) ?></div>
        <div><strong>User ID:</strong> #<?= $user['user_id'] ?></div>
        <div><strong>Last Active:</strong> Just now</div>
      </div>
    </div>
  </div>
</div>

<script>
function previewAvatar(input){
  if(input.files&&input.files[0]){
    var r=new FileReader();
    r.onload=function(e){ document.getElementById('avatarPreview').innerHTML='<img src="'+e.target.result+'" style="width:80px;height:80px;object-fit:cover;border-radius:50%">'; };
    r.readAsDataURL(input.files[0]);
  }
}
function removeAvatar(){
  var f=document.getElementById('removePicField');
  if(f) f.value='1';
  document.getElementById('avatarPreview').innerHTML='<div style="width:80px;height:80px;border-radius:50%;background:var(--accent);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:800"><?= strtoupper(substr($user['full_name'],0,1)) ?></div>';
  document.getElementById('avatarInput').value='';
}
</script>
<?php include 'admin_footer.php'; ?>
