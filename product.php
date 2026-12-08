<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/functions.php';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$st=$pdo->prepare('SELECT * FROM products WHERE id=? AND is_active=1');
$st->execute([$id?:0]);
$product=$st->fetch();
$variants=[];
if($product){$v=$pdo->prepare('SELECT * FROM product_variants WHERE product_id=? AND stock>0 ORDER BY size_label,colour');$v->execute([$product['id']]);$variants=$v->fetchAll();}
$pageTitle=$product?$product['name']:'Product not found';
require __DIR__.'/includes/header.php';
?>
<?php if(!$product): ?>
<div class="panel empty"><h2>Product not found</h2><a class="btn" href="index.php">Return to shop</a></div>
<?php else: ?>
<nav class="product-breadcrumb"><a href="index.php">Home</a><span>›</span><a href="index.php?category=<?=urlencode($product['category'])?>#catalogue"><?=escape($product['category'])?></a><span>›</span><strong><?=escape($product['name'])?></strong></nav>
<section class="product-detail-card">
    <div class="product-photo"><img src="<?=escape(campusProductImage($product))?>" alt="<?=escape($product['name'])?>"></div>
    <div class="product-detail-info">
        <span class="tag"><?=escape($product['category'])?></span>
        <h1><?=escape($product['name'])?></h1>
        <p class="product-description"><?=nl2br(escape($product['description']))?></p>
        <div class="detail-price"><?=money($product['price'])?></div>
        <div class="detail-stock <?= $variants?'in-stock':'out-stock' ?>"><?= $variants?'In stock and ready to order':'Currently out of stock' ?></div>
        <?php if($variants): ?>
        <form method="post" action="add_to_cart.php" class="purchase-form">
            <input type="hidden" name="csrf_token" value="<?=escape($_SESSION['csrf_token'])?>">
            <input type="hidden" name="product_id" value="<?=(int)$product['id']?>">
            <div class="form-group"><label for="variant_id">Choose size and colour</label><select id="variant_id" name="variant_id" required><option value="">Select an available option</option><?php foreach($variants as $v): ?><option value="<?=(int)$v['id']?>"><?=escape($v['size_label'])?> / <?=escape($v['colour'])?> — <?=(int)$v['stock']?> available</option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="quantity">Quantity</label><input id="quantity" type="number" name="quantity" value="1" min="1" max="10" required></div>
            <div class="purchase-actions"><button class="btn add-to-cart-cta" name="checkout_now" value="0">Add to cart</button><button class="btn buy-now-cta" name="checkout_now" value="1">Buy now</button></div>
        </form>
        <?php endif; ?>
        <div class="delivery-promise"><strong>Delivery options</strong><span>Free around Maseno · KSh 300 outside Maseno</span><small>Choose your delivery area and address at checkout.</small></div>
    </div>
</section>
<?php
$related=$pdo->prepare('SELECT p.*,COALESCE((SELECT SUM(v.stock) FROM product_variants v WHERE v.product_id=p.id),p.stock) AS available_stock FROM products p WHERE p.category=? AND p.id<>? AND p.is_active=1 ORDER BY p.featured DESC,p.id DESC LIMIT 4');
$related->execute([$product['category'],$product['id']]);
$relatedRows=$related->fetchAll();
if($relatedRows): ?>
<section class="related-products"><div class="section-title"><h2>You may also like</h2><a href="index.php?category=<?=urlencode($product['category'])?>#catalogue">See more</a></div><div class="product-grid related-grid">
<?php foreach($relatedRows as $r): ?><article class="product-card"><a class="product-image" href="product.php?id=<?=(int)$r['id']?>"><img src="<?=escape(campusProductImage($r))?>" alt="<?=escape($r['name'])?>" loading="lazy"></a><div class="product-info"><a class="product-name" href="product.php?id=<?=(int)$r['id']?>"><?=escape($r['name'])?></a><div class="product-price"><?=money($r['price'])?></div><a class="add-cart-button" href="product.php?id=<?=(int)$r['id']?>">View product</a></div></article><?php endforeach; ?>
</div></section>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
