<?php
declare(strict_types=1);
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/view.php';
$q=$pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = :uid'); $q->execute(['uid'=>$_SESSION['user_id']]); $count=(int)$q->fetchColumn();
pageStart('Account'); ?>
<main class="wrap"><div class="page-heading"><p class="eyebrow">Your Cloudy account</p><h1>Welcome, <?= e((string)($_SESSION['user_name']??'coffee lover')) ?>.</h1><p>Ready for another cup?</p></div><div class="features"><article><h2><?= $count ?></h2><p>Orders placed</p><a class="button" href="orders.php">View orders</a></article><article><h2>Explore our menu</h2><p>Find something delicious today.</p><a class="button" href="shop.php">Browse menu</a></article></div></main><?php pageEnd(); ?>
