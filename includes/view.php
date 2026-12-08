<?php
declare(strict_types=1);
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(float $n): string { return '$' . number_format($n, 2); }
require_once __DIR__.'/photos.php';
function productImage(array $p): void { coffeePhoto(basename((string)($p['image_name'] ?? '')), 'Illustrative photo of '.$p['product_name'], 'product-image'); }
function pageStart(string $title): void { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($title) ?> | Cloudy Coffee Shop</title><link rel="stylesheet" href="assets/css/style.css?v=9"></head><body>
<?php require __DIR__.'/header.php'; }
function pageEnd(): void { require __DIR__.'/footer.php'; echo '</body></html>'; }
