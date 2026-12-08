<?php
require_once __DIR__.'/functions.php';
$pageTitle=$pageTitle??'Campus Kicks';
$currentUser=isLoggedIn()?(string)($_SESSION['user_name']??'My account'):'';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Campus Kicks — footwear for campus life. Free delivery around Maseno and KSh 300 outside Maseno.">
<title><?=escape($pageTitle)?> | Campus Kicks</title>
<link rel="stylesheet" href="assets/style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>
<div class="topbar"><div class="topbar-inner">
  <div class="delivery-note"><span class="topbar-highlight">CAMPUS KICKS</span><span>Free delivery around Maseno · KSh 300 outside</span></div>
  <div class="topbar-contact"><a href="mailto:support@campuskicks.co.ke">Help: support@campuskicks.co.ke</a><a href="tel:0708123456">0708 123 456</a></div>
</div></div>
<header class="masthead">
  <a class="brand" href="index.php" aria-label="Campus Kicks home"><span class="brand-shoe">👟</span><span class="brand-wordmark"><span>Campus <b>Kicks</b></span><small>Step in Style</small></span></a>
  <form class="search-form" action="index.php" method="get"><input type="search" name="q" placeholder="Search sneakers, casual and official shoes" value="<?=escape((string)($_GET['q']??''))?>"><button type="submit" aria-label="Search">⌕</button></form>
  <div class="header-actions">
    <?php if(isLoggedIn()): ?><a href="account.php" class="account-link"><span class="action-icon">♟</span><span><?=escape($currentUser)?></span></a><?php else: ?><a href="login.php" class="account-link"><span class="action-icon">♟</span><span>Sign in</span></a><?php endif; ?>
    <a href="cart.php" class="cart-link"><span class="cart-icon">🛒</span><span>Cart</span><i><?=cartCount()?></i></a>
  </div>
</header>
<div class="nav-strip"><nav class="main-nav" aria-label="Shop navigation">
  <a href="index.php">Home</a><a href="index.php?category=Sneakers#catalogue">Sneakers</a><a href="index.php?category=Official%20Shoes#catalogue">Official Shoes</a><a href="index.php?category=Casual%20Shoes#catalogue">Casual Shoes</a><a href="about.php">About</a><a href="contact.php">Contact</a>
  <?php if(isLoggedIn()&&($_SESSION['user_role']??'')==='admin'): ?><a class="admin-nav-link" href="admin/index.php">⚙ Admin</a><?php endif; ?>
  <?php if(isLoggedIn()): ?><a class="mobile-account" href="logout.php">Sign out</a><?php endif; ?>
</nav></div>
<main class="container">
<?php if(!empty($_SESSION['flash'])): ?><div class="flash"><?=escape((string)$_SESSION['flash'])?></div><?php unset($_SESSION['flash']); endif; ?>
