<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/csrf.php";
require_once __DIR__ . "/includes/db.php";

// Preserve the original insert logic. This script also supports an optional
// AJAX response so sounds can be played while the original Shop page is open.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrfIsValid($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("Invalid security token. Refresh the page and try again.");
    }

    $productId = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);

    if ($productId === false || $productId === null || $productId < 1) {
        http_response_code(400);
        exit("Invalid product.");
    }

    $productStatement = $pdo->prepare(
        "SELECT product_id, product_name, description, price, image_name
         FROM products
         WHERE product_id = :product_id"
    );
    $productStatement->execute(["product_id" => $productId]);
    $product = $productStatement->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        exit("Product not found.");
    }

    $insertStatement = $pdo->prepare(
        "INSERT INTO orders (user_id, product_id, quantity)
         VALUES (:user_id, :product_id, 1)"
    );
    $insertStatement->execute([
        "user_id" => $_SESSION["user_id"],
        "product_id" => $productId
    ]);

    // A confirmation exists only after a successful INSERT. We store a price
    // snapshot for this confirmation; the existing orders page is unchanged.
    $_SESSION["lakers_merch_confirmation"] = [
        "order_id" => (int) $pdo->lastInsertId(),
        "product_name" => (string) $product["product_name"],
        "description" => (string) ($product["description"] ?? ""),
        "image_name" => (string) ($product["image_name"] ?? ""),
        "price" => (float) $product["price"],
        "quantity" => 1
    ];

    $ajax = strtolower((string) ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "")) === "xmlhttprequest"
        && str_contains((string) ($_SERVER["HTTP_ACCEPT"] ?? ""), "application/json");

    if ($ajax) {
        header("Content-Type: application/json; charset=UTF-8");
        header("Cache-Control: no-store");
        header("X-Content-Type-Options: nosniff");
        echo json_encode([
            "ok" => true,
            "redirect" => "buy-product.php?success=1"
        ], JSON_THROW_ON_ERROR);
        exit;
    }

    header("Location: buy-product.php?success=1", true, 303);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET" || !isset($_GET["success"])) {
    header("Location: shop.php");
    exit;
}

$purchase = $_SESSION["lakers_merch_confirmation"] ?? null;
unset($_SESSION["lakers_merch_confirmation"]);

if (!is_array($purchase)) {
    header("Location: orders.php");
    exit;
}

function merchEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

$imageName = basename((string) $purchase["image_name"]);
$hasImage = preg_match('/^[a-zA-Z0-9._-]+\.(?:png|jpg|jpeg|webp)$/i', $imageName) === 1
    && is_file(__DIR__ . "/assets/images/" . $imageName);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed | Lakers Fan Store</title>
    <link rel="stylesheet" href="assets/css/style.css?v=16">
    <style>
      .merch-confirm { min-height: 78vh; padding: 65px 18px 90px; color: #21152c;
        background: radial-gradient(circle at 16% 17%, #eee0fa, transparent 42%),
                    radial-gradient(circle at 85% 30%, #fff0bb, transparent 42%), #faf7fd; }
      .merch-confirm * { box-sizing: border-box; }
      .merch-confirm-shell { max-width: 850px; margin: 0 auto; }
      .merch-confirm-intro { text-align: center; }
      .merch-confirm-medal { display: grid; place-items: center; width: 82px; height: 82px;
        margin: 0 auto 18px; font-size: 2.1rem; border: 3px solid #fdb927; border-radius: 50%;
        background: #552583; box-shadow: 0 13px 28px #55258333; animation: merch-pop .6s both; }
      .merch-confirm-eyebrow { color: #552583; font-size: .8rem; font-weight: 900; letter-spacing: .14em; text-transform: uppercase; }
      .merch-confirm-intro h1 { margin: 12px 0; color: #281336; font-size: clamp(2.4rem, 6vw, 4.4rem); letter-spacing: -.05em; }
      .merch-confirm-intro p:last-child { margin: 0 0 32px; color: #6b5979; line-height: 1.65; }
      .merch-confirm-card { display: grid; grid-template-columns: minmax(220px, .9fr) minmax(0, 1.1fr);
        overflow: hidden; border: 2px solid #e7d6f0; border-radius: 22px; background: #fff;
        box-shadow: 0 18px 44px #55258324; animation: merch-rise .65s .12s both; }
      .merch-confirm-product { position: relative; display: grid; place-items: center; min-height: 335px;
        padding: 28px; background: linear-gradient(145deg, #321448, #63318e); overflow: hidden; }
      .merch-confirm-product::before { content: ''; position: absolute; width: 285px; height: 285px;
        border: 1px solid #fdb92755; border-radius: 50%; box-shadow: 0 0 0 32px #ffffff09, 0 0 0 64px #ffffff06; }
      .merch-confirm-product img { z-index: 1; width: 100%; max-width: 240px; max-height: 265px;
        object-fit: contain; filter: drop-shadow(0 12px 14px #11001d55); animation: merch-float 3.3s ease-in-out infinite; }
      .merch-confirm-fallback { position: relative; z-index: 1; font-size: 6rem; }
      .merch-confirm-tag { position: absolute; bottom: 15px; color: #fdb927; font-size: .75rem;
        font-weight: 900; letter-spacing: .12em; }
      .merch-confirm-details { min-width: 0; padding: 37px 31px; }
      .merch-confirm-details h2 { margin: 12px 0; font-size: clamp(1.4rem, 3vw, 1.85rem); color: #281336; line-height: 1.3; }
      .merch-confirm-description { color: #6b5979; line-height: 1.55; margin-bottom: 25px; }
      .merch-confirm-details dl { display: grid; grid-template-columns: 106px minmax(0, 1fr);
        gap: 12px; padding: 20px 0; margin: 0; border-top: 1px solid #eee3f4; border-bottom: 1px solid #eee3f4; }
      .merch-confirm-details dt { color: #75687e; }
      .merch-confirm-details dd { margin: 0; font-weight: 800; overflow-wrap: anywhere; }
      .merch-confirm-total { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 22px; }
      .merch-confirm-total span { color: #75687e; }
      .merch-confirm-total strong { color: #552583; font-size: 2rem; }
      .merch-confirm-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 28px; }
      .merch-confirm-actions a, .merch-confirm-actions button { padding: 14px 20px; border-radius: 10px;
        font: inherit; font-weight: 900; cursor: pointer; text-decoration: none; border: 2px solid #552583; }
      .merch-confirm-primary { color: #281336; background: #fdb927; border-color: #fdb927!important; }
      .merch-confirm-secondary { color: white; background: #552583; }
      .merch-confirm-sound { color: #552583; background: white; }
      .merch-confirm-note { text-align: center; color: #776c80; font-size: .83rem; margin-top: 22px; }
      .merch-confetti-layer { position: fixed; inset: 0; pointer-events: none; z-index: 500; overflow: hidden; }
      .merch-confetti-piece { position: absolute; top: -20px; width: 11px; height: 16px;
        opacity: .85; animation: merch-fall var(--dur) ease-in var(--delay) forwards; }
      @keyframes merch-pop { from { opacity: 0; transform: scale(.55) rotate(-15deg); } to { opacity: 1; transform: scale(1); } }
      @keyframes merch-rise { from { opacity: 0; transform: translateY(25px); } to { opacity: 1; transform: translateY(0); } }
      @keyframes merch-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
      @keyframes merch-fall { 0% { transform: translateY(-25px) rotate(0deg); } 100% { transform: translateY(110vh) rotate(650deg); opacity: 0; } }
      @media (max-width: 670px) { .merch-confirm { padding: 35px 12px 60px; }
        .merch-confirm-card { grid-template-columns: 1fr; } .merch-confirm-product { min-height: 240px; }
        .merch-confirm-product img { max-height: 200px; } .merch-confirm-details { padding: 26px 21px; }
        .merch-confirm-actions { flex-direction: column; } .merch-confirm-actions a, .merch-confirm-actions button { width: 100%; text-align: center; }
      }
      @media (prefers-reduced-motion: reduce) { .merch-confirm-medal, .merch-confirm-card, .merch-confirm-product img { animation: none; } .merch-confetti-layer { display: none; } }
    </style>
</head>
<body>
<?php require __DIR__ . "/includes/header.php"; ?>
<main class="merch-confirm">
    <div class="merch-confirm-shell">
        <div class="merch-confirm-intro">
            <div class="merch-confirm-medal" aria-hidden="true">🏆</div>
            <p class="merch-confirm-eyebrow">Purple &amp; Gold • Lakers Fan Store</p>
            <h1>LakeShow Delivered! 🎉</h1>
            <p>Your demo merchandise order has been successfully recorded.</p>
        </div>
        <article class="merch-confirm-card">
            <div class="merch-confirm-product">
                <?php if ($hasImage): ?>
                    <img src="assets/images/<?= merchEscape($imageName) ?>" alt="<?= merchEscape((string) $purchase["product_name"]) ?>">
                <?php else: ?>
                    <span class="merch-confirm-fallback" aria-hidden="true">👕</span>
                <?php endif; ?>
                <span class="merch-confirm-tag">PURPLE • GOLD • FOREVER</span>
            </div>
            <div class="merch-confirm-details">
                <p class="merch-confirm-eyebrow">Demo purchase recorded</p>
                <h2><?= merchEscape((string) $purchase["product_name"]) ?></h2>
                <p class="merch-confirm-description"><?= merchEscape((string) $purchase["description"]) ?></p>
                <dl>
                    <dt>Order number</dt><dd>#<?= (int) $purchase["order_id"] ?></dd>
                    <dt>Quantity</dt><dd><?= (int) $purchase["quantity"] ?> item</dd>
                    <dt>Status</dt><dd>Demo order recorded</dd>
                </dl>
                <div class="merch-confirm-total">
                    <span>Demo total</span>
                    <strong>$<?= number_format((float) $purchase["price"], 2) ?></strong>
                </div>
            </div>
        </article>
        <div class="merch-confirm-actions">
            <a class="merch-confirm-primary" href="orders.php">🛍️ View My Orders</a>
            <button type="button" class="merch-confirm-sound" id="merch-play-celebration">🔊 Replay Celebration</button>
            <a class="merch-confirm-secondary" href="shop.php">Continue Shopping →</a>
        </div>
        <p class="merch-confirm-note">Unofficial educational project. No payment was processed and no real merchandise was shipped.</p>
    </div>
</main>
<?php require __DIR__ . "/includes/footer.php"; ?>
<script>
(() => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduceMotion) {
    const layer = document.createElement('div');
    layer.className = 'merch-confetti-layer';
    layer.setAttribute('aria-hidden', 'true');
    document.body.appendChild(layer);
    const colors = ['#FDB927', '#552583', '#ffffff'];
    for (let i = 0; i < 62; i++) {
      const bit = document.createElement('span');
      bit.className = 'merch-confetti-piece';
      bit.style.left = (Math.random() * 100) + 'vw';
      bit.style.backgroundColor = colors[i % colors.length];
      bit.style.setProperty('--dur', (2.2 + Math.random() * 2.1) + 's');
      bit.style.setProperty('--delay', (Math.random() * .85) + 's');
      layer.appendChild(bit);
    }
    setTimeout(() => layer.remove(), 5400);
  }
  document.getElementById('merch-play-celebration').addEventListener('click', () => {
    const swish = new Audio('assets/media/basketball-swish.mp3');
    swish.volume = .8;
    swish.play().catch(() => {});
    setTimeout(() => {
      const crowd = new Audio('assets/media/arena-crowd.mp3');
      crowd.volume = .85;
      crowd.play().catch(() => {});
    }, 550);
  });
})();
</script>
</body>
</html>