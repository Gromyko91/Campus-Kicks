<?php
require_once __DIR__.'/includes/auth.php';require_once __DIR__.'/includes/functions.php';if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}verifyCsrf();$id=filter_input(INPUT_POST,'variant_id',FILTER_VALIDATE_INT);if($id)unset($_SESSION['cart'][$id]);$_SESSION['flash']='Item removed from cart.';header('Location: cart.php');exit;
