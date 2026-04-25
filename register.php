<?php
session_start();
require_once 'db_config.php';
track_visitor();
if(is_logged_in()) redirect('user/dashboard.php');
$page_title='Register'; $base=''; $errors=[]; $success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['full_name']??'');
  $email=trim($_POST['email']??'');
  $uname=trim($_POST['username']??'');
  $pw=trim($_POST['password']??'');
  $cpw=trim($_POST['confirm_password']??'');
  $phone=trim($_POST['phone']??'');
  $gender=trim($_POST['gender']??'');
  if(!$name) $errors['full_name']='Full name is required';
  if(!$email||!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors['email']='Valid email is required';
  if(!$pw) $errors['password']='Password is required';
  elseif(strlen($pw)<8) $errors['password']='Minimum 8 characters';
  if($pw!==$cpw) $errors['confirm_password']='Passwords do not match';
  if(!$errors){
    $chk=fetch_row("SELECT user_id FROM users WHERE email=?","s",[$email]);
    if($chk){ $errors['email']='Email already registered'; }
    else {
      if($uname){ $cu=fetch_row("SELECT user_id FROM users WHERE username=?","s",[$uname]); if($cu) $errors['username']='Username taken'; }
      if(!$errors){
        run_query("INSERT INTO users (full_name,email,username,phone,gender,password_hash,role) VALUES (?,?,?,?,?,?,?)",
          "sssssss",[$name,$email,$uname?:null,$phone?:null,$gender?:null,hash_pw($pw),'user']);
        $success='Account created! You can now sign in.';
        echo "<script>setTimeout(()=>{window.location.href='login.php';},1500);</script>";
      }
    }
  }
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register | URBLY</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php include 'shared/header.php'; ?>
<div class="auth-page">
<div class="auth-card" style="max-width:500px">
  <a href="index.php" class="auth-logo">URB<span>LY</span></a>
  <div class="auth-title">Create Account</div>
  <p class="auth-sub">Join the URBLY community today</p>
  <div class="auth-divider"></div>
  <?php if($success): ?><div class="alert-box alert-success">✅ <?= clean($success) ?> <a href="login.php">Sign in →</a></div><?php endif; ?>
  <form method="POST" data-val novalidate>
    <div class="grid-2" style="gap:.75rem">
      <div class="f-group">
        <label class="f-label">Full Name *</label>
        <input class="f-input <?= isset($errors['full_name'])?'f-invalid':'' ?>" type="text" name="full_name" value="<?= clean($_POST['full_name']??'') ?>" placeholder="Your name" data-v="req" data-label="Full name" data-err="r1">
        <span class="err-msg" id="r1"><?= $errors['full_name']??'' ?></span>
      </div>
      <div class="f-group">
        <label class="f-label">Username</label>
        <input class="f-input <?= isset($errors['username'])?'f-invalid':'' ?>" type="text" name="username" value="<?= clean($_POST['username']??'') ?>" placeholder="optional">
        <span class="err-msg"><?= $errors['username']??'' ?></span>
      </div>
    </div>
    <div class="f-group">
      <label class="f-label">Email *</label>
      <input class="f-input <?= isset($errors['email'])?'f-invalid':'' ?>" type="email" name="email" value="<?= clean($_POST['email']??'') ?>" placeholder="you@example.com" data-v="req|email" data-label="Email" data-err="r2">
      <span class="err-msg" id="r2"><?= $errors['email']??'' ?></span>
    </div>
    <div class="grid-2" style="gap:.75rem">
      <div class="f-group">
        <label class="f-label">Phone</label>
        <input class="f-input" type="text" name="phone" value="<?= clean($_POST['phone']??'') ?>" placeholder="+91 xxxxx xxxxx">
      </div>
      <div class="f-group">
        <label class="f-label">Gender</label>
        <select class="f-select" name="gender">
          <option value="">-- Select --</option>
          <?php foreach(['Male','Female','Other'] as $g): ?><option <?= ($_POST['gender']??'')===$g?'selected':'' ?>><?= $g ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="f-group">
      <label class="f-label">Password *</label>
      <div class="pw-wrap">
        <input class="f-input <?= isset($errors['password'])?'f-invalid':'' ?>" type="password" name="password" id="rpw" placeholder="Min 8 characters" data-v="req|min:8" data-label="Password" data-err="r3">
        <i class="fas fa-eye pw-eye" data-pwtoggle="rpw"></i>
      </div>
      <span class="err-msg" id="r3"><?= $errors['password']??'' ?></span>
      <div id="strWrap" style="display:none;margin-top:.4rem">
        <div class="str-row"><div class="str-bar" id="sb1"></div><div class="str-bar" id="sb2"></div><div class="str-bar" id="sb3"></div><div class="str-bar" id="sb4"></div></div>
        <span id="strTxt" style="font-size:.74rem;font-weight:600;margin-top:3px;display:block"></span>
      </div>
    </div>
    <div class="f-group">
      <label class="f-label">Confirm Password *</label>
      <div class="pw-wrap">
        <input class="f-input <?= isset($errors['confirm_password'])?'f-invalid':'' ?>" type="password" name="confirm_password" id="rcpw" placeholder="Re-enter password" data-v="req|match:rpw" data-label="Confirm" data-err="r4">
        <i class="fas fa-eye pw-eye" data-pwtoggle="rcpw"></i>
      </div>
      <span class="err-msg" id="r4"><?= $errors['confirm_password']??'' ?></span>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:.8rem;margin-top:.25rem">Create Account →</button>
  </form>
  <div class="auth-footer">Already have an account? <a href="login.php">Sign in</a></div>
</div>
</div>
<div id="toastBox"></div>
<script>
document.getElementById('rpw')?.addEventListener('input',function(){
  var v=this.value,w=document.getElementById('strWrap');
  if(!v){w.style.display='none';return;}w.style.display='block';
  var s=0;if(v.length>=8)s++;if(/[A-Z]/.test(v))s++;if(/[0-9]/.test(v))s++;if(/[^A-Za-z0-9]/.test(v))s++;
  var cols=['#ef4444','#f59e0b','#3b82f6','#22c55e'],labs=['Weak','Fair','Good','Strong'];
  for(var i=1;i<=4;i++){document.getElementById('sb'+i).style.background=i<=s?cols[Math.min(s-1,3)]:'var(--border)';}
  var t=document.getElementById('strTxt');t.textContent=labs[Math.min(s-1,3)]||'Too short';t.style.color=cols[Math.min(s-1,3)];
});
</script>
<?php include 'shared/footer.php'; ?>
</body></html>
