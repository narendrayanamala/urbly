<?php
session_start(); require_once 'db_config.php';
if(!is_logged_in()){ 
  $back=$_POST['back']??$_GET['back']??'products.php';
  flash_set('error','Please sign in to add items to cart.');
  redirect('login.php?msg=login_required&redirect='.urlencode($back));
}
$action =$_POST['action']??'';
$pid    =(int)($_POST['product_id']??0);
$qty    =max(1,(int)($_POST['quantity']??1));
$size   =trim($_POST['size']??'');
$color  =trim($_POST['color']??'');
$uid    =$_SESSION['user_id'];
$back   =$_POST['back']??'products.php';

if($action==='add' && $pid){
  $prod=fetch_row("SELECT * FROM products WHERE product_id=? AND is_active=1","i",[$pid]);
  if(!$prod){ flash_set('error','Product not found.'); redirect($back); }
  if($prod['stock_qty']<1){ flash_set('error','This product is out of stock.'); redirect($back); }
  $ex=fetch_row("SELECT cart_id,quantity FROM cart WHERE user_id=? AND product_id=? AND COALESCE(size,'')=? AND COALESCE(color,'')=?","iiss",[$uid,$pid,$size,$color]);
  if($ex){ run_query("UPDATE cart SET quantity=quantity+? WHERE cart_id=?","ii",[$qty,$ex['cart_id']]); }
  else { run_query("INSERT INTO cart (user_id,product_id,quantity,size,color) VALUES (?,?,?,?,?)","iiiss",[$uid,$pid,$qty,$size?:null,$color?:null]); }
  flash_set('success','✅ "'.htmlspecialchars($prod['name']).'" added to cart!');
  redirect($back);
}
if($action==='remove'){
  $cid=(int)($_POST['cart_id']??0);
  run_query("DELETE FROM cart WHERE cart_id=? AND user_id=?","ii",[$cid,$uid]);
  redirect('cart.php');
}
if($action==='update'){
  $cid=(int)($_POST['cart_id']??0);
  if($qty<1) run_query("DELETE FROM cart WHERE cart_id=? AND user_id=?","ii",[$cid,$uid]);
  else run_query("UPDATE cart SET quantity=? WHERE cart_id=? AND user_id=?","iii",[$qty,$cid,$uid]);
  redirect('cart.php');
}
if($action==='clear'){ run_query("DELETE FROM cart WHERE user_id=?","i",[$uid]); redirect('cart.php'); }
redirect($back);
