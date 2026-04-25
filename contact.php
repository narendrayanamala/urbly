<?php
session_start(); require_once 'db_config.php';
track_visitor();
$page_title='Contact'; $active_page='contact'; $base='';
$errors=[]; $success='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['name']??''); $email=trim($_POST['email']??'');
  $subject=trim($_POST['subject']??''); $message=trim($_POST['message']??'');
  if(!$name) $errors['name']='Name is required';
  if(!$email||!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors['email']='Valid email required';
  if(!$subject) $errors['subject']='Subject is required';
  if(!$message||strlen($message)<10) $errors['message']='Message must be at least 10 characters';
  if(!$errors){
    run_query("INSERT INTO messages (name,email,subject,message) VALUES (?,?,?,?)","ssss",[$name,$email,$subject,$message]);
    // PHP mail to admin
    $site_email=get_setting('site_email')?:'support@urbly.com';
    $mail_subject="New Contact Message: ".substr($subject,0,80);
    $mail_body  ="You have a new contact message from URBLY.\n\n";
    $mail_body .="Name   : $name\nEmail  : $email\nSubject: $subject\n\nMessage:\n$message\n\n-- URBLY Contact Form";
    $headers    ="From: URBLY <$site_email>\r\nReply-To: $email\r\nContent-Type: text/plain; charset=UTF-8";
    @mail($site_email, $mail_subject, $mail_body, $headers);
    // Auto-reply to sender
    $reply_body ="Hi $name,\n\nThank you for reaching out to URBLY! We've received your message and will get back to you within 24 hours.\n\nYour message:\n\"$message\"\n\nWarm regards,\nThe URBLY Team\nsupport@urbly.com";
    @mail($email,"Thank you for contacting URBLY",$reply_body,"From: URBLY <$site_email>\r\nContent-Type: text/plain; charset=UTF-8");
    $success='Thank you '.$name.'! Your message has been sent. We\'ll respond within 24 hours.';
  }
}
include 'shared/header.php';
?>
<div class="page-hdr" style="padding-top:68px"><div class="page-hdr-inner"><h1>📧 Contact Us</h1><p>We'd love to hear from you</p></div></div>
<section style="padding:3rem 0 5rem;background:var(--bg-2)"><div class="container-sm">
  <div class="grid-2" style="gap:2.5rem;align-items:start">
    <div style="background:linear-gradient(135deg,var(--primary),var(--primary-2));border-radius:var(--radius-xl);padding:3rem 2rem;color:#fff">
      <h2 style="font-family:var(--font-display);font-size:2rem;font-weight:800;margin-bottom:.75rem">Get in <span style="color:var(--accent)">Touch</span></h2>
      <div style="width:2.5rem;height:3px;background:var(--accent);border-radius:2px;margin-bottom:1.5rem"></div>
      <p style="color:rgba(255,255,255,.6);margin-bottom:2rem;line-height:1.8">Send us a message and we'll respond within 24 hours.</p>
      <?php foreach([['📍','Address','Rajkot, Gujarat, India'],['📧','Email','support@urbly.com'],['📞','Phone','+91 98765 43210'],['⏰','Hours','Mon–Sat, 9am–6pm IST']] as[$ic,$l,$v]): ?>
      <div style="display:flex;align-items:center;gap:.875rem;margin-bottom:1.25rem">
        <div style="width:40px;height:40px;background:rgba(255,255,255,.08);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0"><?= $ic ?></div>
        <div><div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--accent);margin-bottom:.1rem"><?= $l ?></div><div style="font-size:.87rem;color:rgba(255,255,255,.75)"><?= $v ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="card-box card-box-body">
      <h3 style="font-family:var(--font-display);font-size:1.6rem;font-weight:800;margin-bottom:1.5rem">Send a Message</h3>
      <?php if($success): ?><div class="alert-box alert-success">✅ <?= clean($success) ?></div><?php else: ?>
      <form method="POST" data-val novalidate>
        <div class="grid-2" style="gap:.75rem">
          <div class="f-group"><label class="f-label">Name *</label><input class="f-input <?= isset($errors['name'])?'f-invalid':'' ?>" type="text" name="name" value="<?= clean($_POST['name']??(is_logged_in()?$_SESSION['full_name']:'')) ?>" placeholder="Full name" data-v="req" data-label="Name" data-err="m1"><span class="err-msg" id="m1"><?= $errors['name']??'' ?></span></div>
          <div class="f-group"><label class="f-label">Email *</label><input class="f-input <?= isset($errors['email'])?'f-invalid':'' ?>" type="text" name="email" value="<?= clean($_POST['email']??($_SESSION['email']??'')) ?>" placeholder="you@example.com" data-v="req|email" data-label="Email" data-err="m2"><span class="err-msg" id="m2"><?= $errors['email']??'' ?></span></div>
        </div>
        <div class="f-group"><label class="f-label">Subject *</label><input class="f-input <?= isset($errors['subject'])?'f-invalid':'' ?>" type="text" name="subject" value="<?= clean($_POST['subject']??'') ?>" placeholder="What's this about?" data-v="req" data-label="Subject" data-err="m3"><span class="err-msg" id="m3"><?= $errors['subject']??'' ?></span></div>
        <div class="f-group"><label class="f-label">Message *</label><textarea class="f-textarea <?= isset($errors['message'])?'f-invalid':'' ?>" name="message" placeholder="Write your message…" data-v="req" data-label="Message" data-err="m4"><?= clean($_POST['message']??'') ?></textarea><span class="err-msg" id="m4"><?= $errors['message']??'' ?></span></div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:.85rem">Send Message →</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div></section>
<?php include 'shared/footer.php'; ?>
