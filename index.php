<?php
require_once __DIR__.'/includes/session.php';
require_once __DIR__.'/includes/view.php';
pageStart('Home'); ?>
<main class="wrap home-wrap">
<section class="hero photo-hero">
<div class="hero-copy"><h1>Welcome to Cloudy Coffee</h1><p>Stop by for a coffee, an iced drink or a pastry. Browse our menu and order online.</p><a class="button" href="shop.php">Browse menu</a></div>
<div class="hero-art"><?php coffeePhoto('hero.jpg', 'Coffee served at a cafe', 'hero-photo', false); ?></div>
</section>
<section class="intro"><div class="section-heading"><h2>Menu</h2><a href="shop.php">View all items</a></div><div class="features photo-features">
<?php foreach ([['Hot coffee','Espresso, cappuccinos and lattes.','vanilla-latte.webp','hot'],['Cold drinks','Iced coffee and blended drinks.','strawberry-frappe.webp','cold'],['Bakery','Croissants, cookies and more.','croissant.webp','bakery']] as $category): ?>
<article><a href="shop.php?category=<?= e($category[3]) ?>" class="category-link"><?php coffeePhoto($category[2], $category[0], 'category-photo'); ?><div class="category-copy"><h3><?= e($category[0]) ?></h3><p><?= e($category[1]) ?></p><span>See items &rarr;</span></div></a></article>
<?php endforeach; ?></div></section></main>
<?php pageEnd(); ?>
