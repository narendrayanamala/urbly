<?php
session_start();
require_once 'db_config.php';
track_visitor();
if(is_logged_in()) redirect(is_admin()?'admin/dashboard.php':'index.php');
$page_title='Login'; $base=''; $mode=$_GET['mode']??'login';
$errors=[]; $success='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $act=$_POST['act']??'';

  if($act==='forgot'){
    $id=trim($_POST['identifier']??'');
    $np=trim($_POST['new_pass']??'');
    $cp=trim($_POST['confirm_pass']??'');
    if(!$id) $errors['identifier']='Username or email is required';
    if(!$np) $errors['new_pass']='New password is required';
    elseif(strlen($np)<8) $errors['new_pass']='Minimum 8 characters';
    if($np!==$cp) $errors['confirm_pass']='Passwords do not match';
    if(!$errors){
      $u=fetch_row("SELECT user_id FROM users WHERE email=? OR username=?","ss",[$id,$id]);
      if(!$u) $errors['identifier']='No account found';
      else{
        run_query("UPDATE users SET password_hash=? WHERE user_id=?","si",[hash_pw($np),$u['user_id']]);
        $success='Password reset! You can now sign in.'; $mode='login';
      }
    } else $mode='forgot';
  }

  if($act==='login'){
    $id=trim($_POST['identifier']??'');
    $pw=trim($_POST['password']??'');
    if(!$id) $errors['identifier']='Username or email is required';
    if(!$pw) $errors['password']='Password is required';
    if(!$errors){
      $u=fetch_row("SELECT * FROM users WHERE (email=? OR username=?) AND is_active=1","ss",[$id,$id]);
      if($u && check_pw($pw,$u['password_hash'])){
        $_SESSION['user_id']=$u['user_id'];
        $_SESSION['full_name']=$u['full_name'];
        $_SESSION['email']=$u['email'];
        $_SESSION['role']=$u['role'];
        session_regenerate_id(true);
        redirect($u['role']==='admin'?'admin/dashboard.php':'index.php');
      } else $errors['password']='Invalid username/email or password';
    }
  }
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $mode==='forgot'?'Reset Password':'Login' ?> | URBLY</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'shared/header.php'; ?>
<div class="auth-page">
<div class="auth-card">
  <a href="index.php" class="auth-logo">URB<span>LY</span></a>

  <!-- Tabs -->
  <div style="display:flex;background:var(--bg-2);border-radius:var(--radius-sm);padding:3px;margin-bottom:1.75rem">
    <a href="?mode=login" style="flex:1;text-align:center;padding:.55rem;border-radius:5px;font-size:.85rem;font-weight:700;color:<?= $mode!=='forgot'?'var(--primary)':'var(--text-3)' ?>;background:<?= $mode!=='forgot'?'var(--white)':'transparent' ?>;text-decoration:none;box-shadow:<?= $mode!=='forgot'?'var(--shadow-sm)':'' ?>">Sign In</a>
    <a href="?mode=forgot" style="flex:1;text-align:center;padding:.55rem;border-radius:5px;font-size:.85rem;font-weight:700;color:<?= $mode==='forgot'?'var(--primary)':'var(--text-3)' ?>;background:<?= $mode==='forgot'?'var(--white)':'transparent' ?>;text-decoration:none;box-shadow:<?= $mode==='forgot'?'var(--shadow-sm)':'' ?>">Reset Password</a>
  </div>

  <?php if($success): ?><div class="alert-box alert-success">✅ <?= clean($success) ?> <a href="login.php">Sign in →</a></div><?php endif; ?>
  <?php if(!empty($_GET['msg'])): ?>
    <?php $msgs=['login_required'=>['info','Please sign in to continue.'],'unauthorized'=>['error','Admin access required.'],'loggedout'=>['success','You have been signed out.'],'timeout'=>['warning','⏱️ Your session expired due to inactivity. Please sign in again.']]; ?>
    <?php if(isset($msgs[$_GET['msg']])): [$t,$m]=$msgs[$_GET['msg']]; ?><div class="alert-box alert-<?= $t ?>"><?= $m ?></div><?php endif; ?>
  <?php endif; ?>

  <?php if($mode==='forgot'): ?>
  <div class="auth-title">Reset Password</div>
  <p class="auth-sub">Enter your username or email and choose a new password</p>
  <div class="auth-divider"></div>
  <form method="POST" action="login.php?mode=forgot" data-val novalidate>
    <input type="hidden" name="act" value="forgot">
    <div class="f-group">
      <label class="f-label">Username or Email *</label>
      <input class="f-input <?= isset($errors['identifier'])?'f-invalid':'' ?>" type="text" name="identifier" value="<?= clean($_POST['identifier']??'') ?>" placeholder="your@email.com or username" data-v="req" data-label="Username or Email" data-err="e1">
      <span class="err-msg" id="e1"><?= $errors['identifier']??'' ?></span>
    </div>
    <div class="f-group">
      <label class="f-label">New Password *</label>
      <div class="pw-wrap">
        <input class="f-input <?= isset($errors['new_pass'])?'f-invalid':'' ?>" type="password" name="new_pass" id="np1" placeholder="Min 8 characters" data-v="req|min:8" data-label="Password" data-err="e2">
        <i class="fas fa-eye pw-eye" data-pwtoggle="np1"></i>
      </div>
      <span class="err-msg" id="e2"><?= $errors['new_pass']??'' ?></span>
    </div>
    <div class="f-group">
      <label class="f-label">Confirm Password *</label>
      <div class="pw-wrap">
        <input class="f-input <?= isset($errors['confirm_pass'])?'f-invalid':'' ?>" type="password" name="confirm_pass" id="cp1" placeholder="Re-enter password" data-v="req|match:np1" data-label="Confirm" data-err="e3">
        <i class="fas fa-eye pw-eye" data-pwtoggle="cp1"></i>
      </div>
      <span class="err-msg" id="e3"><?= $errors['confirm_pass']??'' ?></span>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:.8rem">Reset Password →</button>
  </form>

  <?php else: ?>
  <div class="auth-title">Welcome Back</div>
  <p class="auth-sub">Sign in to your URBLY account</p>
  <div class="auth-divider"></div>
  <?php if(isset($errors['password']) && !isset($errors['identifier'])): ?>
    <div class="alert-box alert-error">⚠️ <?= clean($errors['password']) ?></div>
  <?php endif; ?>
  <form method="POST" action="login.php" data-val novalidate>
    <input type="hidden" name="act" value="login">
    <div class="f-group">
      <label class="f-label">Username or Email *</label>
      <input class="f-input <?= isset($errors['identifier'])?'f-invalid':'' ?>" type="text" name="identifier" value="<?= clean($_POST['identifier']??'') ?>" placeholder="Enter email or username" data-v="req" data-label="Username or Email" data-err="el1" autocomplete="username">
      <span class="err-msg" id="el1"><?= $errors['identifier']??'' ?></span>
    </div>
    <div class="f-group">
      <label class="f-label">Password *</label>
      <div class="pw-wrap">
        <input class="f-input" type="password" name="password" id="lpw" placeholder="Enter your password" data-v="req" data-label="Password" data-err="el2" autocomplete="current-password">
        <i class="fas fa-eye pw-eye" data-pwtoggle="lpw"></i>
      </div>
      <span class="err-msg" id="el2"><?= $errors['password']??'' ?></span>
    </div>
    <div style="text-align:right;margin:-0.5rem 0 1.25rem">
      <a href="?mode=forgot" style="font-size:.82rem;color:var(--accent);font-weight:600;text-decoration:none">Forgot password?</a>
    </div>
    <button type="submit" class="btn btn-dark" style="width:100%;justify-content:center;padding:.8rem">Sign In →</button>
  </form>
  <div class="auth-footer">New to URBLY? <a href="register.php">Create an account</a></div>
  <?php endif; ?>
</div>
</div>
<div id="toastBox"></div>
<?php include 'shared/footer.php'; ?>
</body></html>
