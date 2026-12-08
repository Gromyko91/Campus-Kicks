<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$categories = [
    ['name'=>'Sneakers','image'=>'assets/images/category-1.jpg'],
    ['name'=>'Casual Shoes','image'=>'assets/images/category-2.jpg'],
    ['name'=>'Official Shoes','image'=>'assets/images/category-3.jpg'],
];
$q = trim((string)($_GET['q'] ?? ''));
$cat = trim((string)($_GET['category'] ?? 'Official Shoes'));
$sort = (string)($_GET['sort'] ?? 'recommended');
$minPrice = trim((string)($_GET['min_price'] ?? ''));
$maxPrice = trim((string)($_GET['max_price'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 16;
$validCategories = array_column($categories, 'name');
if ($cat !== '' && !in_array($cat, $validCategories, true)) $cat = '';
$orderOptions = [
    'recommended' => 'p.featured DESC, p.created_at DESC, p.id DESC',
    'newest' => 'p.created_at DESC, p.id DESC',
    'price_low' => 'p.price ASC, p.id DESC',
    'price_high' => 'p.price DESC, p.id DESC',
    'name' => 'p.name ASC'
];
if (!isset($orderOptions[$sort])) $sort = 'recommended';
$conditions = ['p.is_active = 1'];
$params = [];
if ($cat !== '') { $conditions[] = 'p.category = ?'; $params[] = $cat; }
if ($q !== '') {
    $conditions[] = '(p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ? OR EXISTS (SELECT 1 FROM product_variants sv WHERE sv.product_id=p.id AND sv.colour LIKE ?))';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($minPrice !== '' && is_numeric($minPrice) && (float)$minPrice >= 0) { $conditions[] = 'p.price >= ?'; $params[] = (float)$minPrice; }
if ($maxPrice !== '' && is_numeric($maxPrice) && (float)$maxPrice >= 0) { $conditions[] = 'p.price <= ?'; $params[] = (float)$maxPrice; }
$where = implode(' AND ', $conditions);
$count = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $where");
$count->execute($params);
$totalProducts = (int)$count->fetchColumn();
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$sql = "SELECT p.*, COALESCE((SELECT SUM(v.stock) FROM product_variants v WHERE v.product_id=p.id),p.stock) AS available_stock FROM products p WHERE $where ORDER BY {$orderOptions[$sort]} LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$counts = [];
$countRows = $pdo->query("SELECT category, COUNT(*) AS total FROM products WHERE is_active=1 GROUP BY category")->fetchAll();
foreach ($countRows as $row) $counts[$row['category']] = (int)$row['total'];
$featured = $pdo->query("SELECT p.*, COALESCE((SELECT SUM(v.stock) FROM product_variants v WHERE v.product_id=p.id),p.stock) AS available_stock FROM products p WHERE p.is_active=1 AND p.featured=1 ORDER BY p.created_at DESC,p.id DESC LIMIT 7")->fetchAll();
if (!$featured && !$q && !$cat) $featured = array_slice($products, 0, 7);

function campusShopUrl(array $changes = []): string {
    $query = $_GET;
    foreach ($changes as $key => $value) {
        if ($value === null || $value === '') unset($query[$key]); else $query[$key] = $value;
    }
    return 'index.php' . ($query ? '?' . http_build_query($query) : '') . '#catalogue';
}
function campusImage(?string $image): string {
    $image = trim((string)$image);
    return $image !== '' ? $image : 'assets/images/sneaker-01.jpg';
}
function campusProductCard(array $p): void { ?>
<article class="product-card">
    <a class="product-image" href="product.php?id=<?= (int)$p['id'] ?>"><img src="<?= escape(campusProductImage($p)) ?>" alt="<?= escape($p['name']) ?>" loading="lazy"></a>
    <div class="product-info">
        <span class="tag"><?= escape($p['category']) ?></span>
        <a href="product.php?id=<?= (int)$p['id'] ?>" class="product-name"><?= escape($p['name']) ?></a>
        <div class="product-price"><?= money($p['price']) ?></div>
        <div class="stock-line <?= (int)$p['available_stock'] > 0 ? 'in-stock' : 'out-stock' ?>"><?= (int)$p['available_stock'] > 0 ? 'In stock' : 'Out of stock' ?></div>
        <a class="add-cart-button" href="product.php?id=<?= (int)$p['id'] ?>"><?= (int)$p['available_stock'] > 0 ? 'View options' : 'View details' ?></a>
    </div>
</article>
<?php }
$pageTitle = 'Campus Kicks — Footwear for Campus Life';
require __DIR__ . '/includes/header.php';
?>

<?php if (!$q && !$cat): ?>
<section class="hero-banner">
    <div class="hero-overlay"></div>
    <div class="hero-content"><h1>Campus <span>Kicks</span></h1><h2>Walk the Trend, Own the Style</h2><p>Premium Footwear <b>•</b> Great Prices <b>•</b> Trusted by Students</p><a class="shop-now" href="#catalogue">Shop Now <span>→</span></a></div>
</section>
<?php endif; ?>

<nav class="app-category-shortcuts" aria-label="Shop categories"><a href="index.php?category=Sneakers#catalogue">Sneakers</a><a href="index.php?category=Official%20Shoes#catalogue">Official Shoes</a><a href="index.php?category=Casual%20Shoes#catalogue">Casual Shoes</a></nav>

<section class="category-section" id="categories">
    <div class="section-title"><h2>Shop by Category</h2><span class="product-count">Find your perfect style</span></div>
    <div class="category-grid">
        <?php foreach ($categories as $c): ?>
        <a class="category-card" href="<?= escape(campusShopUrl(['category'=>$c['name'],'page'=>1])) ?>">
            <div class="category-photo"><img src="<?= escape($c['image']) ?>" alt="<?= escape($c['name']) ?>" loading="lazy"></div>
            <strong><?= escape($c['name']) ?></strong><small><?= $counts[$c['name']] ?? 0 ?> products</small>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="shopping-benefits" aria-label="Shopping benefits"><div><span>✓</span><strong>Easy ordering</strong><small>Choose your size and colour</small></div><div><span>↗</span><strong>Local delivery</strong><small>Free around Maseno</small></div><div><span>▣</span><strong>Secure payment</strong><small>Pay by M-Pesa</small></div></section>

<?php if (!$q && !$cat && $featured): ?>
<section class="products-section">
    <div class="section-title"><h2>Featured Products</h2><a href="#catalogue">View All Products <span>→</span></a></div>
    <div class="product-grid featured-grid"><?php foreach ($featured as $p) campusProductCard($p); ?></div>
</section>
<?php endif; ?>

<section class="products-section" id="catalogue">
    <div class="section-title">
        <div><h2><?= $q !== '' ? 'Search Results' : ($cat !== '' ? escape($cat) : 'Shop All Footwear') ?></h2><span class="product-count"><?= number_format($totalProducts) ?> product(s) available</span></div>
        <form method="get" action="index.php" class="catalogue-sort">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= escape($q) ?>"><?php endif; ?>
            <?php if ($cat !== ''): ?><input type="hidden" name="category" value="<?= escape($cat) ?>"><?php endif; ?>
            <?php if ($minPrice !== ''): ?><input type="hidden" name="min_price" value="<?= escape($minPrice) ?>"><?php endif; ?>
            <?php if ($maxPrice !== ''): ?><input type="hidden" name="max_price" value="<?= escape($maxPrice) ?>"><?php endif; ?>
            <label for="sort">Sort by</label>
            <select name="sort" id="sort" onchange="this.form.submit()">
                <option value="recommended" <?= $sort==='recommended'?'selected':'' ?>>Recommended</option>
                <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest</option>
                <option value="price_low" <?= $sort==='price_low'?'selected':'' ?>>Price: Low to High</option>
                <option value="price_high" <?= $sort==='price_high'?'selected':'' ?>>Price: High to Low</option>
                <option value="name" <?= $sort==='name'?'selected':'' ?>>Name</option>
            </select>
        </form>
    </div>
    <form class="catalogue-filters" method="get" action="index.php#catalogue">
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= escape($q) ?>"><?php endif; ?>
        <?php if ($cat !== ''): ?><input type="hidden" name="category" value="<?= escape($cat) ?>"><?php endif; ?>
        <label>Min price <input type="number" min="0" name="min_price" placeholder="KSh" value="<?= escape($minPrice) ?>"></label>
        <label>Max price <input type="number" min="0" name="max_price" placeholder="KSh" value="<?= escape($maxPrice) ?>"></label>
        <input type="hidden" name="sort" value="<?= escape($sort) ?>">
        <button type="submit" class="btn">Apply filters</button>
        <a class="btn secondary" href="<?= escape('index.php'.($cat!==''?'?category='.urlencode($cat):'').'#catalogue') ?>">Clear</a>
    </form>
    <?php if ($products): ?>
        <div class="product-grid"><?php foreach ($products as $p) campusProductCard($p); ?></div>
        <?php if ($totalPages > 1): ?>
        <div class="catalogue-pagination">
            <?php if ($page > 1): ?><a class="btn secondary" href="<?= escape(campusShopUrl(['page'=>$page-1])) ?>">← Previous</a><?php endif; ?>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?><a class="btn" href="<?= escape(campusShopUrl(['page'=>$page+1])) ?>">Next →</a><?php endif; ?>
        </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state"><h3>No products found</h3><p>Try a different search term or clear your filters.</p><a class="shop-now" href="index.php">View all products</a></div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
