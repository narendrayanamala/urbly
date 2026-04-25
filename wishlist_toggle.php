<?php
session_start(); require_once 'db_config.php';
header('Content-Type: application/json');
if(!is_logged_in()){ echo json_encode(['redirect'=>'login.php?msg=login_required']); exit(); }
$pid=(int)($_POST['product_id']??0);
$uid=$_SESSION['user_id'];
if(!$pid){ echo json_encode(['error'=>'Invalid']); exit(); }
$ex=fetch_row("SELECT wish_id FROM wishlist WHERE user_id=? AND product_id=?","ii",[$uid,$pid]);
if($ex){ run_query("DELETE FROM wishlist WHERE wish_id=?","i",[$ex['wish_id']]); echo json_encode(['added'=>false,'msg'=>'Removed from wishlist']); }
else { run_query("INSERT IGNORE INTO wishlist (user_id,product_id) VALUES (?,?)","ii",[$uid,$pid]); echo json_encode(['added'=>true,'msg'=>'Added to wishlist ❤️']); }
