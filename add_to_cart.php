<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/functions.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
verifyCsrf();
$variantId=filter_input(INPUT_POST,'variant_id',FILTER_VALIDATE_INT);
$qty=filter_input(INPUT_POST,'quantity',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10]]);
$buyNow=field('checkout_now')==='1';
$st=$pdo->prepare('SELECT v.id,v.stock,v.size_label,v.colour,p.id product_id,p.name FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? AND p.is_active=1');
$st->execute([$variantId?:0]);
$v=$st->fetch();
if(!$v||!$qty){$_SESSION['flash']='Please select a valid size, colour and quantity.';header('Location: product.php?id='.(int)($_POST['product_id']??0));exit;}
$_SESSION['cart']=$_SESSION['cart']??[];
$current=(int)($_SESSION['cart'][$variantId]??0);
if($current+$qty>(int)$v['stock']){
    $_SESSION['flash']='Only '.$v['stock'].' item(s) are available for that size and colour.';
    header('Location: product.php?id='.(int)$v['product_id']);
    exit;
}
$_SESSION['cart'][$variantId]=$current+$qty;
$_SESSION['flash']=$v['name'].' added to your cart.';
header('Location: '.($buyNow?'checkout.php':'cart.php'));
exit;
