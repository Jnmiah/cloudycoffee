<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

$statement = $pdo->prepare(
    "SELECT
        o.order_id,
        o.quantity,
        o.ordered_at,
        p.product_name,
        p.description,
        p.price,
        p.image_name
     FROM orders o
     INNER JOIN products p
        ON p.product_id = o.product_id
     WHERE o.user_id = :user_id
     ORDER BY o.ordered_at DESC, o.order_id DESC"
);

$statement->execute([
    "user_id" => $_SESSION["user_id"]
]);

$orders = $statement->fetchAll();

require_once __DIR__.'/includes/view.php';
pageStart('My orders'); ?>
<main class="wrap"><div class="page-heading"><p class="eyebrow">Your coffee history</p><h1>My orders</h1><p>View your previous demo orders.</p></div>
<?php if (!$orders): ?><section class="panel"><h2>No orders yet</h2><a class="button" href="shop.php">Explore the menu</a></section><?php else: ?><div class="order-list"><?php foreach ($orders as $o): ?><article class="panel order-row"><div><small>Order #<?= (int)$o['order_id'] ?> · <?= e($o['ordered_at']) ?></small><h2><?= e($o['product_name']) ?></h2><p>Quantity: <?= (int)$o['quantity'] ?></p></div><strong><?= money((float)$o['price']*(int)$o['quantity']) ?></strong></article><?php endforeach; ?></div><p class="muted">Totals reflect the current menu prices.</p><?php endif; ?></main><?php pageEnd(); ?>
