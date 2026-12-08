<?php
declare(strict_types=1);
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/csrf.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/view.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfIsValid($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Invalid security token.'); }
    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $qty = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>20]]);
    if (!$id || !$qty) { http_response_code(400); exit('Invalid product or quantity.'); }
    $q = $pdo->prepare('SELECT product_id, product_name, price FROM products WHERE product_id = :id');
    $q->execute(['id'=>$id]); $p=$q->fetch();
    if (!$p) { http_response_code(404); exit('Product not found.'); }
    $q=$pdo->prepare('INSERT INTO orders (user_id, product_id, quantity) VALUES (:uid, :pid, :qty)');
    $q->execute(['uid'=>$_SESSION['user_id'],'pid'=>$id,'qty'=>$qty]);
    $_SESSION['coffee_confirmation']=['id'=>(int)$pdo->lastInsertId(),'name'=>$p['product_name'],'total'=>(float)$p['price']*$qty,'qty'=>$qty];
    header('Location: buy-product.php?success=1',true,303); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit('Method not allowed.'); }
$c=$_SESSION['coffee_confirmation']??null; unset($_SESSION['coffee_confirmation']);
if (!$c) { header('Location: orders.php'); exit; }
pageStart('Order confirmation'); ?>
<main class="wrap"><section class="form-card confirmation"><p class="eyebrow">Order received</p><h1>Thanks for your order!</h1><p>Order #<?= (int)$c['id'] ?></p><h2><?= e($c['name']) ?> × <?= (int)$c['qty'] ?></h2><p class="price"><?= money($c['total']) ?></p><p>This is a demo order. No payment was collected.</p><a class="button" href="orders.php">My orders</a> <a href="shop.php">Back to menu</a></section></main><?php pageEnd(); ?>
