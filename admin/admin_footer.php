</div><!-- end admin-content -->
</div><!-- end admin-wrap -->
<script>
const Toast={show(msg,type='success',dur=3500){const c=document.getElementById('toastBox');if(!c)return;const t=document.createElement('div');t.className='toast toast-'+type;t.innerHTML=msg;c.appendChild(t);requestAnimationFrame(()=>requestAnimationFrame(()=>t.classList.add('show')));setTimeout(()=>{t.classList.remove('show');setTimeout(()=>t.remove(),400)},dur);}};
window.Toast=Toast;
document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',function(e){if(!confirm(this.dataset.confirm||'Are you sure?'))e.preventDefault();}));
document.querySelectorAll('form[data-val]').forEach(function(form){
  form.setAttribute('novalidate','');
  form.addEventListener('submit',function(e){
    var ok=true;
    this.querySelectorAll('.err-msg').forEach(function(el){el.textContent='';el.style.display='none';});
    this.querySelectorAll('.f-input,.f-select,.f-textarea').forEach(function(el){el.classList.remove('f-invalid');});
    this.querySelectorAll('[data-v]').forEach(function(inp){
      var rules=inp.getAttribute('data-v').split('|'),label=inp.getAttribute('data-label')||inp.name,errId=inp.getAttribute('data-err'),errEl=errId?document.getElementById(errId):null,val=inp.value.trim(),msg='';
      for(var i=0;i<rules.length;i++){var parts=rules[i].split(':'),rule=parts[0],param=parts[1]||'';
        if(rule==='req'&&!val){msg=label+' is required';break;}
        if(rule==='email'&&val&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)){msg='Valid email required';break;}
        if(rule==='min'&&val&&val.length<parseInt(param)){msg=label+' must be at least '+param+' characters';break;}
        if(rule==='pos'&&val&&parseFloat(val)<=0){msg=label+' must be > 0';break;}
        if(rule==='num'&&val&&isNaN(val)){msg=label+' must be a number';break;}
        if(rule==='match'){var t=document.getElementById(param);if(t&&val!==t.value.trim()){msg='Passwords do not match';break;}}
      }
      if(msg){ok=false;inp.classList.add('f-invalid');if(errEl){errEl.textContent=msg;errEl.style.display='block';}}
    });
    if(!ok)e.preventDefault();
  });
  form.querySelectorAll('[data-v]').forEach(function(i){i.addEventListener('input',function(){if(this.value.trim()){this.classList.remove('f-invalid');var e=document.getElementById(this.getAttribute('data-err'));if(e)e.textContent='';}});});
});
document.querySelectorAll('[data-pwtoggle]').forEach(function(btn){btn.addEventListener('click',function(){var i=document.getElementById(this.getAttribute('data-pwtoggle'));if(!i)return;i.type=i.type==='password'?'text':'password';this.classList.toggle('fa-eye');this.classList.toggle('fa-eye-slash');});});
document.querySelectorAll('.alert-box').forEach(function(el){setTimeout(function(){el.style.transition='opacity .5s';el.style.opacity='0';setTimeout(function(){el.remove();},500);},6000);});
</script>
<?php if(isset($extra_js)) echo $extra_js; ?>
</body></html>
