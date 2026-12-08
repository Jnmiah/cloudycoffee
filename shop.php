<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/csrf.php";
require_once __DIR__ . "/includes/db.php";

$statement = $pdo->query(
    "SELECT
        product_id,
        product_name,
        description,
        price,
        image_name
     FROM products
     ORDER BY product_name"
);

$products = $statement->fetchAll();

function shopEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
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

    <title>Shop | Lakers Fan Store</title>

    <link
        rel="stylesheet"
        href="assets/css/style.css?v=13"
    >

    <style>
        /* LAKERS MERCHANDISE SHOP */

        .shop-page .shop-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
        }

        .shop-card {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 2px solid #e8daf2;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 12px 28px rgba(85, 37, 131, 0.12);
            transition: transform 0.2s, border-color 0.2s;
        }

        .shop-card:hover {
            transform: translateY(-5px);
            border-color: #FDB927;
        }

        .product-visual {
            display: flex;
            height: 270px;
            padding: 24px;
            position: relative;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: linear-gradient(
                135deg,
                #301348,
                #552583
            );
        }

        .product-visual--gold {
            background: linear-gradient(
                135deg,
                #301348,
                #6c3b8e
            );
        }

        .product-visual--purple {
            background: linear-gradient(
                135deg,
                #271039,
                #67358b
            );
        }

        .product-visual--hat {
            background: linear-gradient(
                135deg,
                #2b123e,
                #542583
            );
        }

        .product-visual::before {
            content: "";
            position: absolute;
            width: 210px;
            height: 210px;
            border: 1px solid rgba(253,185,39,0.25);
            border-radius: 50%;
        }

        .product-visual img {
            position: relative;
            z-index: 1;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .product-tag {
            position: absolute;
            top: 15px;
            left: 16px;
            z-index: 2;
            padding: 7px 11px;
            border-radius: 7px;
            background: #FDB927;
            color: #241130;
            font-size: 0.7rem;
            font-weight: 900;
            letter-spacing: 0.07em;
            text-transform: uppercase;
        }

        /* Fallback illustrations until photos are added */

        .jersey-art {
            position: relative;
            z-index: 1;
            display: flex;
            width: 160px;
            height: 190px;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 10px;
            clip-path: polygon(
                22% 0%, 35% 0%,
                41% 9%, 59% 9%,
                65% 0%, 78% 0%,
                100% 23%, 82% 38%,
                82% 100%, 18% 100%,
                18% 38%, 0% 23%
            );
            background: #FDB927;
            color: #552583;
            filter: drop-shadow(0 10px 12px rgba(0,0,0,0.2));
            padding-top: 28px;
        }

        .jersey-art--purple {
            background: #552583;
            color: #FDB927;
            box-shadow: inset 0 0 0 5px #FDB927;
        }

        .jersey-art span {
            font-size: 1rem;
            font-weight: 900;
            letter-spacing: 0.02em;
        }

        .jersey-art strong {
            font-size: 3.3rem;
            line-height: 1;
        }

        .hat-art {
            position: relative;
            z-index: 1;
            font-size: 7rem;
            filter: drop-shadow(0 12px 12px rgba(0,0,0,0.3));
        }

        .shop-card-body {
            display: flex;
            flex: 1;
            flex-direction: column;
            padding: 24px;
        }

        .shop-card .shop-category {
            color: #552583;
            font-size: 0.73rem;
            font-weight: 900;
            letter-spacing: 0.11em;
            text-transform: uppercase;
        }

        .shop-card h2 {
            margin: 14px 0 12px;
            color: #201128;
            font-size: 1.4rem;
            line-height: 1.35;
        }

        .shop-description {
            margin: 0;
            min-height: 65px;
            color: #625968;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .shop-price-area {
            margin-top: auto;
            padding-top: 20px;
        }

        .shop-price-caption {
            color: #766d7b;
            font-size: 0.78rem;
        }

        .shop-price {
            margin: 7px 0 18px;
            color: #552583;
            font-size: 2rem;
            font-weight: 900;
        }

        .shop-buy-form {
            margin: 0;
        }

        .shop-buy-button {
            width: 100%;
            min-height: 48px;
            border: 1px solid #552583;
            border-radius: 10px;
            background: #552583;
            color: white;
            font-weight: 800;
            cursor: pointer;
        }

        .shop-buy-button:hover {
            border-color: #FDB927;
            background: #FDB927;
            color: #111;
        }

        .shop-empty {
            padding: 45px;
            border: 2px dashed #d5c2e5;
            border-radius: 18px;
            background: white;
            text-align: center;
        }

        @media (max-width: 950px) {
            .shop-page .shop-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .shop-page .shop-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . "/includes/header.php"; ?>

<main class="page-shell shop-page">

    <section class="page-heading">
        <div>
            <p class="eyebrow">
                Officially Inspired. Unofficial Fan Store.
            </p>

            <h1>Merchandise</h1>

            <p>
                Browse demo Lakers jerseys and team merchandise.
            </p>
        </div>
    </section>

    <?php if (empty($products)): ?>

        <div class="shop-empty">
            <h2>No merchandise available</h2>
            <p>Check back later for new products.</p>
        </div>

    <?php else: ?>

        <section class="class-grid shop-grid">

            <?php foreach ($products as $product): ?>

                <?php
                $name = (string) $product["product_name"];
                $description = (string) $product["description"];
                $lowerName = strtolower($name);

                $isHat = str_contains($lowerName, "hat")
                    || str_contains($lowerName, "cap");

                $isPurple = str_contains($lowerName, "purple");

                $isGold = str_contains($lowerName, "gold")
                    && !$isPurple;

                $visualType = $isHat
                    ? "hat"
                    : ($isGold ? "gold" : "purple");

                $imageName = basename(
                    (string) ($product["image_name"] ?? "")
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
                ?>

                <article class="class-card shop-card">

                    <div class="product-visual product-visual--<?= $visualType ?>">

                        <span class="product-tag">
                            Lakers Collection
                        </span>

                        <?php if ($hasImage): ?>

                            <img
                                src="<?= shopEscape($imageUrl) ?>"
                                alt="<?= shopEscape($name) ?>"
                                loading="lazy"
                            >

                        <?php elseif ($isHat): ?>

                            <div class="hat-art" aria-label="Cap illustration">
                                🧢
                            </div>

                        <?php else: ?>

                            <div
                                class="jersey-art <?= $isPurple ? 'jersey-art--purple' : '' ?>"
                                aria-label="Jersey illustration"
                            >
                                <span>LAKERS</span>
                                <strong>24</strong>
                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="class-card-body shop-card-body">

                        <div class="shop-category">
                            Lakers Merchandise
                        </div>

                        <h2>
                            <?= shopEscape($name) ?>
                        </h2>

                        <p class="shop-description">
                            <?= shopEscape($description) ?>
                        </p>

                        <div class="shop-price-area">

                            <div class="shop-price-caption">
                                Product Price
                            </div>

                            <div class="shop-price">
                                $<?= number_format(
                                    (float) $product["price"],
                                    2
                                ) ?>
                            </div>

                            <form
                                class="shop-buy-form"
                                method="post"
                                action="buy-product.php"
                            >
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= shopEscape(csrfToken()) ?>"
                                >


                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int) $product["product_id"] ?>"
                                >

                                <button
                                    class="shop-buy-button"
                                    type="submit"
                                >
                                    Buy Item
                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

</main>

<?php require __DIR__ . "/includes/footer.php"; ?>

<script defer src="assets/js/lakers-merch-checkout.js?v=1"></script>

</body>
</html>