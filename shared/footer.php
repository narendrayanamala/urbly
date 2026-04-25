<?php $base = $base ?? ''; ?>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-col footer-brand">
      <div class="footer-logo">URB<span>LY</span></div>
      <p>Premium clothing for every occasion. Where street style meets fashion. Made with ❤️ in India.</p>
      <div class="footer-social">
        <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
        <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
        <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
      </div>
    </div>
    <div class="footer-col">
      <h4>Shop</h4>
      <a href="<?= $base ?>products.php?cat=men">Men's Wear</a>
      <a href="<?= $base ?>products.php?cat=women">Women's Wear</a>
      <a href="<?= $base ?>products.php?cat=kids">Kids</a>
      <a href="<?= $base ?>products.php?cat=ethnic">Ethnic Wear</a>
      <a href="<?= $base ?>products.php?cat=sale">Sale</a>
    </div>
    <div class="footer-col">
      <h4>Help</h4>
      <a href="<?= $base ?>user/dashboard.php?s=orders">Track Order</a>
      <a href="<?= $base ?>coupons.php">Offers & Coupons</a>
      <a href="<?= $base ?>contact.php">Contact Us</a>
      <a href="<?= $base ?>user/dashboard.php">My Account</a>
    </div>
    <div class="footer-col">
      <h4>Contact</h4>
      <a href="mailto:support@urbly.com"><i class="fas fa-envelope"></i> support@urbly.com</a>
      <a href="tel:+919876543210"><i class="fas fa-phone"></i> +91 98765 43210</a>
      <a href="#"><i class="fas fa-map-marker-alt"></i> Rajkot, Gujarat</a>
      <a href="#"><i class="fas fa-clock"></i> Mon–Sat, 9am–6pm</a>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© <?= date('Y') ?> URBLY. All rights reserved.</span>
    <span>Designed with ❤️ in India</span>
  </div>
</footer>

<!-- Global JS Validation Engine -->
<script>
/* ── JS FORM VALIDATION ───────────────────────────────── */
document.querySelectorAll('form[data-val]').forEach(function(form){
  form.setAttribute('novalidate','');
  form.addEventListener('submit',function(e){
    var ok=true;
    // clear old errors
    this.querySelectorAll('.err-msg').forEach(function(el){el.textContent='';el.style.display='none';});
    this.querySelectorAll('.f-input,.f-select,.f-textarea').forEach(function(el){el.classList.remove('f-invalid');});

    this.querySelectorAll('[data-v]').forEach(function(inp){
      var rules=inp.getAttribute('data-v').split('|');
      var label=inp.getAttribute('data-label')||inp.name||'Field';
      var errId=inp.getAttribute('data-err');
      var errEl=errId?document.getElementById(errId):null;
      var val=inp.value.trim();
      var msg='';

      for(var i=0;i<rules.length;i++){
        var parts=rules[i].split(':');
        var rule=parts[0]; var param=parts[1]||'';
        if(rule==='req'&&!val){msg=label+' is required';break;}
        if(rule==='email'&&val&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)){msg='Enter a valid email address';break;}
        if(rule==='min'&&val&&val.length<parseInt(param)){msg=label+' must be at least '+param+' characters';break;}
        if(rule==='match'){var t=document.getElementById(param);if(t&&val!==t.value.trim()){msg='Passwords do not match';break;}}
        if(rule==='num'&&val&&isNaN(val)){msg=label+' must be a number';break;}
        if(rule==='pos'&&val&&parseFloat(val)<=0){msg=label+' must be greater than 0';break;}
        if(rule==='phone'&&val&&!/^\+?[\d\s\-]{7,15}$/.test(val)){msg='Enter a valid phone number';break;}
      }
      if(msg){
        ok=false;
        inp.classList.add('f-invalid');
        if(errEl){errEl.textContent=msg;errEl.style.display='block';}
      }
    });
    if(!ok) e.preventDefault();
  });
  // live clear
  form.querySelectorAll('[data-v]').forEach(function(inp){
    inp.addEventListener('input',function(){
      if(this.value.trim()){
        this.classList.remove('f-invalid');
        var errEl=document.getElementById(this.getAttribute('data-err'));
        if(errEl){errEl.textContent='';}
      }
    });
  });
});

/* ── PW TOGGLE ────────────────────────────────────────── */
document.querySelectorAll('[data-pwtoggle]').forEach(function(btn){
  btn.addEventListener('click',function(){
    var inp=document.getElementById(this.getAttribute('data-pwtoggle'));
    if(!inp)return;
    inp.type=inp.type==='password'?'text':'password';
    this.classList.toggle('fa-eye');
    this.classList.toggle('fa-eye-slash');
  });
});

/* ── CONFIRM DELETE ───────────────────────────────────── */
document.querySelectorAll('[data-confirm]').forEach(function(el){
  el.addEventListener('click',function(e){
    if(!confirm(this.getAttribute('data-confirm')||'Are you sure?'))e.preventDefault();
  });
});

/* ── AUTO HIDE ALERTS ─────────────────────────────────── */
document.querySelectorAll('.alert-box').forEach(function(el){
  setTimeout(function(){el.style.transition='opacity .5s';el.style.opacity='0';setTimeout(function(){el.remove();},500);},5000);
});
</script>
<?php if(isset($extra_js)) echo $extra_js; ?>
</body>
</html>
