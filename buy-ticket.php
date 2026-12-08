<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/csrf.php";
require_once __DIR__ . "/includes/db.php";

// Save the demo purchase first; then redirect to a separate GET confirmation.
// Refreshing the confirmation will never submit the purchase again.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if (!csrfIsValid($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("Invalid security token. Refresh the page and try again.");
    }
    $gameId = filter_input(INPUT_POST, "game_id", FILTER_VALIDATE_INT);

    if ($gameId === false || $gameId === null || $gameId < 1) {
        exit("Invalid game.");
    }

    $gameStatement = $pdo->prepare(
        "SELECT game_id, opponent, game_date, venue, section, price
         FROM games
         WHERE game_id = :game_id"
    );
    $gameStatement->execute(["game_id" => $gameId]);
    $game = $gameStatement->fetch(PDO::FETCH_ASSOC);

    if (!$game) {
        exit("Game not found.");
    }

    $insertStatement = $pdo->prepare(
        "INSERT INTO tickets (user_id, game_id, quantity)
         VALUES (:user_id, :game_id, 1)"
    );
    $insertStatement->execute([
        "user_id" => $_SESSION["user_id"],
        "game_id" => $gameId
    ]);

    // This message exists only after a successful database INSERT.
    $_SESSION["lakers_ticket_confirmation"] = [
        "ticket_id" => (int) $pdo->lastInsertId(),
        "opponent" => (string) $game["opponent"],
        "game_date" => (string) $game["game_date"],
        "venue" => (string) $game["venue"],
        "section" => (string) $game["section"],
        "price" => (float) $game["price"]
    ];

    // Enhanced checkout returns JSON without consuming the confirmation.
    // The normal HTML form still uses the same POST -> 303 -> GET flow.
    $isAjaxCheckout =
        strtolower((string) ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "")) === "xmlhttprequest"
        && str_contains((string) ($_SERVER["HTTP_ACCEPT"] ?? ""), "application/json");

    if ($isAjaxCheckout) {
        header("Content-Type: application/json; charset=UTF-8");
        header("Cache-Control: no-store");
        header("X-Content-Type-Options: nosniff");
        echo json_encode([
            "ok" => true,
            "redirect" => "buy-ticket.php?success=1"
        ], JSON_THROW_ON_ERROR);
        exit;
    }

    header("Location: buy-ticket.php?success=1", true, 303);
    exit;
}

// Only a user who just completed a purchase can view this confirmation.
if ($_SERVER["REQUEST_METHOD"] !== "GET" || !isset($_GET["success"])) {
    header("Location: games.php");
    exit;
}

$purchase = $_SESSION["lakers_ticket_confirmation"] ?? null;
unset($_SESSION["lakers_ticket_confirmation"]);

if (!is_array($purchase)) {
    header("Location: tickets.php");
    exit;
}

function ticketSuccessEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

$opponent = (string) $purchase["opponent"];
$teamLogos = [
    "golden state" => "warriors-logo.png",
    "golden state warriors" => "warriors-logo.png",
    "warriors" => "warriors-logo.png",
    "boston" => "celtics-logo.png",
    "boston celtics" => "celtics-logo.png",
    "celtics" => "celtics-logo.png",
    "phoenix" => "suns-logo.png",
    "phoenix suns" => "suns-logo.png",
    "suns" => "suns-logo.png"
];
$opponentLogo = $teamLogos[strtolower(trim($opponent))] ?? null;
if ($opponentLogo !== null && !is_file(__DIR__ . "/assets/images/" . $opponentLogo)) {
    $opponentLogo = null;
}

$gameTime = strtotime((string) $purchase["game_date"]);
$formattedGameDate = $gameTime !== false
    ? date("F j, Y · g:i A", $gameTime)
    : (string) $purchase["game_date"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Added! | Lakers Fan Store</title>
    <link rel="stylesheet" href="assets/css/style.css?v=15">
    <script defer src="assets/js/lakers-arena.js?v=7"></script>
    <style>
        .ls-confirm-page {
            min-height: 78vh;
            padding: 68px 20px 90px;
            background: radial-gradient(circle at 20% 15%, #efe1fc 0, transparent 40%),
                        radial-gradient(circle at 90% 35%, #fff1c6 0, transparent 42%),
                        #faf7fd;
            color: #24122f;
        }
        .ls-confirm-shell { width: min(900px, 100%); margin: 0 auto; }
        .ls-confirm-heading { text-align: center; margin-bottom: 32px; }
        .ls-confirm-medal {
            display: grid; place-items: center;
            width: 82px; height: 82px; margin: 0 auto 18px;
            border: 3px solid #fdb927; border-radius: 50%;
            background: #552583; font-size: 2.2rem;
            box-shadow: 0 14px 30px rgba(85,37,131,.2);
            animation: ls-pop .65s both;
        }
        .ls-confirm-overline {
            margin: 0; color: #552583; font-size: .78rem;
            font-weight: 900; letter-spacing: .13em; text-transform: uppercase;
        }
        .ls-confirm-heading h1 {
            margin: 10px 0 12px; color: #29143a;
            font-size: clamp(2.7rem, 7vw, 4.6rem); letter-spacing: -.055em;
        }
        .ls-confirm-heading > p:last-child {
            margin: 0; color: #635771; line-height: 1.7;
        }
        .ls-confirm-ticket {
            display: grid; grid-template-columns: 255px minmax(0,1fr);
            overflow: hidden; border: 2px solid #eadcf1; border-radius: 22px;
            background: #fff; box-shadow: 0 20px 50px rgba(85,37,131,.13);
            animation: ls-rise .7s .12s both;
        }
        .ls-confirm-team-panel {
            display: flex; flex-direction: column; align-items: center;
            justify-content: center; gap: 19px; padding: 32px 20px;
            background: linear-gradient(145deg,#321447,#66318f);
            text-align: center; color: #fff;
        }
        .ls-confirm-team-panel > strong { font-size: .8rem; color: #fdb927; letter-spacing: .1em; }
        .ls-confirm-logos { display: flex; align-items: center; gap: 12px; }
        .ls-confirm-logos img { width: 84px; height: 84px; object-fit: contain; }
        .ls-confirm-logos span { color: #fdb927; font-size: 1.3rem; font-weight: 900; }
        .ls-confirm-team-panel small { color: #eee0f5; font-size: .82rem; }
        .ls-confirm-details { padding: 30px 34px; min-width: 0; }
        .ls-confirm-details h2 { margin: 8px 0 20px; color: #24122f; font-size: 1.7rem; }
        .ls-confirm-details dl {
            display: grid; grid-template-columns: 110px 1fr;
            gap: 13px 12px; margin: 0;
        }
        .ls-confirm-details dt { color: #6c6076; font-size: .86rem; }
        .ls-confirm-details dd { margin: 0; font-size: .92rem; font-weight: 700; overflow-wrap: anywhere; }
        .ls-confirm-total {
            display: flex; justify-content: space-between; align-items: center;
            gap: 14px; margin-top: 24px; padding-top: 20px;
            border-top: 1px solid #eadcf1;
        }
        .ls-confirm-total span { font-size: .85rem; color: #6c6076; }
        .ls-confirm-total strong { font-size: 1.6rem; color: #552583; }
        .ls-confirm-actions {
            display: flex; justify-content: center; flex-wrap: wrap;
            gap: 12px; margin-top: 28px;
        }
        .ls-confirm-actions a, .ls-confirm-actions button {
            display: inline-flex; align-items: center; justify-content: center;
            min-height: 48px; padding: 13px 20px; border-radius: 10px;
            border: 2px solid #552583; font: inherit; font-weight: 900;
            text-decoration: none; cursor: pointer; transition: transform .2s, box-shadow .2s;
        }
        .ls-confirm-actions a:hover, .ls-confirm-actions button:hover {
            transform: translateY(-2px); box-shadow: 0 8px 22px rgba(85,37,131,.16);
        }
        .ls-confirm-primary { background: #fdb927; color: #24122f; border-color: #fdb927!important; }
        .ls-confirm-secondary { background: #552583; color: white; }
        .ls-confirm-cheer { background: #fff; color: #552583; }
        .ls-confirm-note { margin: 23px 0 0; color: #75687e; font-size: .82rem; text-align: center; }
        @keyframes ls-pop { from { opacity:0; transform:scale(.55) rotate(-15deg); } to { opacity:1; transform:scale(1); } }
        @keyframes ls-rise { from { opacity:0; transform:translateY(25px); } to { opacity:1; transform:translateY(0); } }
        @media(max-width:620px) {
            .ls-confirm-page { padding: 42px 15px 60px; }
            .ls-confirm-ticket { grid-template-columns:1fr; }
            .ls-confirm-details { padding:26px 20px; }
            .ls-confirm-details dl { grid-template-columns: 100px 1fr; }
            .ls-confirm-logos img { width:72px; height:72px; }
            .ls-confirm-actions { flex-direction:column; }
            .ls-confirm-actions a, .ls-confirm-actions button { width:100%; }
        }
        @media(prefers-reduced-motion: reduce) {
            .ls-confirm-medal, .ls-confirm-ticket { animation:none; }
            .ls-confirm-actions a, .ls-confirm-actions button { transition:none; }
        }
    </style>
</head>
<body>
<?php require __DIR__ . "/includes/header.php"; ?>
<main class="ls-confirm-page">
    <div class="ls-confirm-shell">
        <div class="ls-confirm-heading">
            <div class="ls-confirm-medal" aria-hidden="true">🏆</div>
            <p class="ls-confirm-overline">Purple & Gold • Game Night</p>
            <h1>You're in! 🏀</h1>
            <p>Your demo ticket was successfully added to <strong>My Tickets</strong>.</p>
        </div>

        <article class="ls-confirm-ticket">
            <div class="ls-confirm-team-panel">
                <strong>LOS ANGELES LAKERS</strong>
                <div class="ls-confirm-logos">
                    <img src="assets/images/lakers-logo.png" alt="Lakers logo">
                    <span>VS</span>
                    <?php if ($opponentLogo !== null): ?>
                        <img src="assets/images/<?= ticketSuccessEscape($opponentLogo) ?>" alt="<?= ticketSuccessEscape($opponent) ?> logo">
                    <?php else: ?>
                        <span aria-label="Opponent">🏀</span>
                    <?php endif; ?>
                </div>
                <small>THE LAKESHOW EXPERIENCE</small>
            </div>
            <div class="ls-confirm-details">
                <p class="ls-confirm-overline">Ticket purchase recorded</p>
                <h2>Lakers vs. <?= ticketSuccessEscape($opponent) ?></h2>
                <dl>
                    <dt>Game date</dt>
                    <dd><?= ticketSuccessEscape($formattedGameDate) ?></dd>
                    <dt>Arena</dt>
                    <dd><?= ticketSuccessEscape((string) $purchase["venue"]) ?></dd>
                    <dt>Section</dt>
                    <dd><?= ticketSuccessEscape((string) $purchase["section"]) ?></dd>
                    <dt>Quantity</dt>
                    <dd>1 demo ticket</dd>
                    <dt>Ticket record</dt>
                    <dd>#<?= (int) $purchase["ticket_id"] ?></dd>
                </dl>
                <div class="ls-confirm-total">
                    <span>Demo ticket price</span>
                    <strong>$<?= number_format((float) $purchase["price"], 2) ?></strong>
                </div>
            </div>
        </article>

        <div class="ls-confirm-actions">
            <a class="ls-confirm-primary" href="tickets.php">🎟️ View My Tickets</a>
            <button type="button" class="ls-confirm-cheer" id="ls-cheer">🙌 Play Arena Celebration</button>
            <a class="ls-confirm-secondary" href="games.php">Browse More Games →</a>
        </div>
        <p class="ls-confirm-note">Unofficial educational project • No real ticket purchased or money charged.</p>
    </div>
</main>
<?php require __DIR__ . "/includes/footer.php"; ?>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Celebrate only after the database confirmed the demo purchase.
        setTimeout(function () {
            if (window.LakersArena) window.LakersArena.celebrate();
        }, 250);

        document.getElementById('ls-cheer').addEventListener('click', function () {
            if (!window.LakersArena) return;
            window.LakersArena.celebrate();
            window.LakersArena.play('swish');
            setTimeout(function () {
                window.LakersArena.play('crowd');
            }, 750);
        });
    });
</script>
</body>
</html>
