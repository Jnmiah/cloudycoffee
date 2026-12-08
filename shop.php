<?php
declare(strict_types=1);
require_once __DIR__.'/includes/csrf.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/view.php';
$products = $pdo->query('SELECT product_id, product_name, description, price, image_name FROM products ORDER BY product_id')->fetchAll();
$categories = ['all'=>'All items','hot'=>'Hot coffee','cold'=>'Cold drinks','bakery'=>'Bakery'];
$category = $_GET['category'] ?? 'all';
if (!is_string($category) || !isset($categories[$category])) { $category = 'all'; }
function menuCategory(array $p): string {
    $name = strtolower((string)$p['image_name']);
    if (in_array($name, ['brownie.webp','croissant.webp','muffin.webp','cookie.webp'], true)) return 'bakery';
    if (in_array($name, ['iced-coffee.webp','strawberry-frappe.webp'], true)) return 'cold';
    return 'hot';
}
if ($category !== 'all') $products = array_values(array_filter($products, fn($p) => menuCategory($p) === $category));
pageStart('Menu'); ?>
<main class="wrap"><div class="page-heading"><h1>Menu</h1><p>Browse our drinks and bakery items. Demo ordering only.</p></div>
<nav class="menu-tabs" aria-label="Menu categories"><?php foreach ($categories as $key => $label): ?><a href="shop.php?category=<?= e($key) ?>" <?= $key === $category ? 'aria-current="page" class="selected"' : '' ?>><?= e($label) ?></a><?php endforeach; ?></nav>
<div class="product-grid"><?php foreach ($products as $p): ?><article class="product-card"><?php productImage($p); ?><div class="product-body"><h2><?= e($p['product_name']) ?></h2><p><?= e((string)$p['description']) ?></p><strong class="price"><?= money((float)$p['price']) ?></strong>
<?php if (isset($_SESSION['user_id'])): ?><form class="order-form" method="post" action="buy-product.php"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>"><label>Qty <input type="number" name="quantity" min="1" max="20" value="1" required></label><button class="button" type="submit">Place order</button></form><?php else: ?><a class="button" href="login.php">Log in to order</a><?php endif; ?></div></article><?php endforeach; ?></div>
<?php if (!$products): ?><p>No menu items yet.</p><?php endif; ?></main><?php pageEnd(); ?>
