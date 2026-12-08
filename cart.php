<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/functions.php';
$_SESSION['cart']=$_SESSION['cart']??[];
$cart=$_SESSION['cart'];$items=[];$subtotal=0;
if($cart){$ids=array_filter(array_map('intval',array_keys($cart)));if($ids){$ph=implode(',',array_fill(0,count($ids),'?'));$st=$pdo->prepare("SELECT v.id variant_id,v.size_label,v.colour,v.stock,p.id product_id,p.name,p.price,p.image,p.category FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id IN ($ph) AND p.is_active=1");$st->execute($ids);foreach($st->fetchAll() as $r){$r['quantity']=(int)$cart[$r['variant_id']];$r['line_total']=$r['quantity']*(float)$r['price'];$subtotal+=$r['line_total'];$items[]=$r;}}}
$pageTitle='Your shopping cart';require __DIR__.'/includes/header.php';
?>
<div class="checkout-progress" aria-label="Checkout progress"><div class="progress-step active"><i>1</i><span>Cart</span></div><b></b><div class="progress-step"><i>2</i><span>Delivery</span></div><b></b><div class="progress-step"><i>3</i><span>Payment</span></div></div>
<div class="cart-heading"><div><h1>Shopping cart</h1><p class="muted">Review your items before continuing to delivery.</p></div><a href="index.php#catalogue">Continue shopping</a></div>
<?php if(!$items): ?>
<div class="empty-cart panel"><div class="empty-cart-icon">🛒</div><h2>Your cart is empty</h2><p class="muted">Find a pair you love and it will appear here.</p><a class="btn" href="index.php#catalogue">Start shopping</a></div>
<?php else: ?>
<div class="cart-layout"><section class="cart-items-panel">
<?php foreach($items as $it): ?>
<article class="cart-item">
  <a class="cart-item-image" href="product.php?id=<?=(int)$it['product_id']?>"><img src="<?=escape(campusProductImage($it))?>" alt="<?=escape($it['name'])?>"></a>
  <div class="cart-item-details"><span class="tag"><?=escape($it['category'])?></span><a class="cart-item-name" href="product.php?id=<?=(int)$it['product_id']?>"><?=escape($it['name'])?></a><div class="cart-variant">Size <?=escape($it['size_label'])?> <span>·</span> <?=escape($it['colour'])?></div><div class="cart-stock">In stock</div><form method="post" action="remove_from_cart.php"><input type="hidden" name="csrf_token" value="<?=escape($_SESSION['csrf_token'])?>"><input type="hidden" name="variant_id" value="<?=(int)$it['variant_id']?>"><button class="remove-item" type="submit">Remove</button></form></div>
  <div class="cart-item-quantity"><label for="quantity-<?=(int)$it['variant_id']?>">Qty</label><form method="post" action="update_cart.php"><input type="hidden" name="csrf_token" value="<?=escape($_SESSION['csrf_token'])?>"><input type="hidden" name="variant_id" value="<?=(int)$it['variant_id']?>"><select id="quantity-<?=(int)$it['variant_id']?>" name="quantity" onchange="this.form.submit()" aria-label="Quantity for <?=escape($it['name'])?>"><?php for($i=0;$i<=min(10,(int)$it['stock']);$i++):?><option value="<?=$i?>" <?=$i===(int)$it['quantity']?'selected':''?>><?=$i===0?'Remove':$i?></option><?php endfor;?></select><noscript><button class="btn secondary" type="submit">Update</button></noscript></form></div>
  <strong class="cart-item-price"><?=money($it['line_total'])?></strong>
</article>
<?php endforeach; ?>
</section>
<aside class="order-summary-panel"><h2>Order summary</h2><div class="row"><span>Items (<?=cartCount()?>)</span><strong><?=money($subtotal)?></strong></div><div class="row"><span>Delivery</span><strong>Calculated next</strong></div><div class="row total"><span>Subtotal</span><strong><?=money($subtotal)?></strong></div><p class="hint">Free delivery around Maseno. KSh 300 outside Maseno. Confirm your location at checkout.</p><a class="btn checkout-continue" href="checkout.php">Continue to delivery</a><div class="secure-note">Secure M-Pesa checkout</div></aside></div>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
