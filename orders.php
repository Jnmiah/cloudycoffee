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

function orderEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

$orderCount = count($orders);
$orderTotal = 0.0;

foreach ($orders as $order) {
    $orderTotal +=
        (float) $order["price"] *
        (int) $order["quantity"];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Orders | Lakers Fan Store</title>

    <link
        rel="stylesheet"
        href="assets/css/style.css?v=14"
    >

    <style>
        /* LAKERS ORDER HISTORY */

        .orders-page .orders-summary {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }

        .orders-stat {
            padding: 24px;
            border: 2px solid #e8daf2;
            border-radius: 16px;
            background: white;
        }

        .orders-stat-label {
            display: block;
            margin-bottom: 10px;
            color: #776c7e;
            font-size: 0.85rem;
        }

        .orders-stat-value {
            display: block;
            color: #552583;
            font-size: 2rem;
            font-weight: 900;
        }

        .orders-page .orders-list {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .order-card {
            display: grid;
            grid-template-columns: 200px minmax(0, 1fr) auto;
            gap: 28px;
            align-items: center;
            padding: 24px;
            border: 2px solid #e8daf2;
            border-radius: 20px;
            background: white;
            box-shadow: 0 12px 28px rgba(85,37,131,0.1);
            transition: border-color 0.2s;
        }

        .order-card:hover {
            border-color: #FDB927;
        }

        .order-image-area {
            display: flex;
            width: 200px;
            height: 200px;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 14px;
            background: #f4ecfa;
        }

        .order-image-area img {
            width: 100%;
            height: 100%;
            padding: 12px;
            object-fit: contain;
        }

        .order-image-fallback {
            color: #552583;
            font-size: 5rem;
        }

        .order-info {
            min-width: 0;
        }

        .order-label {
            margin: 0 0 12px;
            color: #552583;
            font-size: 0.72rem;
            font-weight: 900;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .order-info h2 {
            margin: 0 0 12px;
            color: #201128;
            font-size: 1.5rem;
            line-height: 1.3;
        }

        .order-description {
            margin-bottom: 18px;
            color: #625968;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .order-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            color: #625968;
            font-size: 0.88rem;
        }

        .order-meta strong {
            color: #21132a;
        }

        .order-price-box {
            min-width: 150px;
            text-align: right;
        }

        .order-price-label {
            color: #776c7e;
            font-size: 0.8rem;
        }

        .order-total {
            margin: 8px 0 12px;
            color: #552583;
            font-size: 1.8rem;
            font-weight: 900;
        }

        .order-unit-price {
            color: #756b7b;
            font-size: 0.83rem;
        }

        .order-status {
            display: inline-block;
            margin-top: 16px;
            padding: 8px 12px;
            border-radius: 8px;
            background: #f2e9fa;
            color: #552583;
            font-size: 0.75rem;
            font-weight: 800;
        }

        .orders-shop-link {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            margin-top: 30px;
            padding: 14px 25px;
            border-radius: 10px;
            background: #FDB927;
            color: #201128;
            font-weight: 900;
            text-decoration: none;
        }

        .orders-shop-link:hover {
            background: #e6a817;
        }

        .orders-empty {
            padding: 45px 25px;
            border: 2px solid #e8daf2;
            border-radius: 20px;
            background: white;
            text-align: center;
        }

        .orders-empty h2 {
            margin-bottom: 12px;
        }

        @media (max-width: 850px) {
            .order-card {
                grid-template-columns: 145px minmax(0, 1fr);
                gap: 20px;
            }

            .order-image-area {
                width: 145px;
                height: 145px;
            }

            .order-price-box {
                grid-column: 2;
                min-width: 0;
                text-align: left;
            }
        }

        @media (max-width: 560px) {
            .orders-page .orders-summary {
                grid-template-columns: 1fr;
            }

            .order-card {
                grid-template-columns: 1fr;
                padding: 18px;
            }

            .order-image-area {
                width: 100%;
                height: 220px;
            }

            .order-price-box {
                grid-column: 1;
            }

            .order-info h2 {
                font-size: 1.3rem;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . "/includes/header.php"; ?>

<main class="page-shell orders-page">

    <section class="page-heading">
        <div>
            <p class="eyebrow">
                Your Lakers Collection
            </p>

            <h1>My Orders</h1>

            <p>
                View your merchandise order history.
            </p>
        </div>
    </section>

    <section class="orders-summary">

        <div class="orders-stat">
            <span class="orders-stat-label">
                Total Orders
            </span>

            <strong class="orders-stat-value">
                <?= $orderCount ?>
            </strong>
        </div>

        <div class="orders-stat">
            <span class="orders-stat-label">
                Total Demo Spending
            </span>

            <strong class="orders-stat-value">
                $<?= number_format($orderTotal, 2) ?>
            </strong>
        </div>

    </section>

    <?php if (empty($orders)): ?>

        <section class="orders-empty">

            <h2>No Orders Yet</h2>

            <p>
                Your Lakers merchandise orders
                will appear here after purchase.
            </p>

            <a class="orders-shop-link" href="shop.php">
                Browse Merchandise
            </a>

        </section>

    <?php else: ?>

        <section class="orders-list">

            <?php foreach ($orders as $order): ?>

                <?php
                $name = (string) $order["product_name"];
                $description = (string) $order["description"];

                $quantity = (int) $order["quantity"];
                $unitPrice = (float) $order["price"];
                $total = $unitPrice * $quantity;

                $imageName = basename(
                    (string) ($order["image_name"] ?? "")
                );

                $hasImage = $imageName !== ""
                    && preg_match(
                        '/\.(png|jpg|jpeg|webp|gif)$/i',
                        $imageName
                    )
                    && is_file(
                        __DIR__ . "/assets/images/" . $imageName
                    );

                $imageUrl = "assets/images/"
                    . rawurlencode($imageName);

                $timestamp = strtotime(
                    (string) $order["ordered_at"]
                );

                $orderDate = $timestamp !== false
                    ? date("F j, Y · g:i A", $timestamp)
                    : (string) $order["ordered_at"];
                ?>

                <article class="order-card">

                    <div class="order-image-area">

                        <?php if ($hasImage): ?>

                            <img
                                src="<?= orderEscape($imageUrl) ?>"
                                alt="<?= orderEscape($name) ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <span class="order-image-fallback">
                                🛍️
                            </span>

                        <?php endif; ?>

                    </div>

                    <div class="order-info">

                        <p class="order-label">
                            Lakers Merchandise Order
                        </p>

                        <h2>
                            <?= orderEscape($name) ?>
                        </h2>

                        <p class="order-description">
                            <?= orderEscape($description) ?>
                        </p>

                        <div class="order-meta">

                            <span>
                                <strong>Order #:</strong>
                                <?= (int) $order["order_id"] ?>
                            </span>

                            <span>
                                <strong>Quantity:</strong>
                                <?= $quantity ?>
                            </span>

                            <span>
                                <strong>Ordered:</strong>
                                <?= orderEscape($orderDate) ?>
                            </span>

                        </div>

                    </div>

                    <div class="order-price-box">

                        <div class="order-price-label">
                            Order Total
                        </div>

                        <div class="order-total">
                            $<?= number_format($total, 2) ?>
                        </div>

                        <div class="order-unit-price">
                            $<?= number_format($unitPrice, 2) ?>
                            per item
                        </div>

                        <span class="order-status">
                            Demo Order Recorded
                        </span>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

        <a class="orders-shop-link" href="shop.php">
            Continue Shopping →
        </a>

    <?php endif; ?>

</main>

<?php require __DIR__ . "/includes/footer.php"; ?>

</body>
</html>
