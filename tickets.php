<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

$statement = $pdo->prepare(
    "SELECT
        t.ticket_id,
        t.quantity,
        t.purchased_at,
        g.opponent,
        g.game_date,
        g.venue,
        g.section,
        g.price
     FROM tickets t
     INNER JOIN games g
        ON g.game_id = t.game_id
     WHERE t.user_id = :user_id
     ORDER BY g.game_date, t.ticket_id"
);

$statement->execute([
    "user_id" => $_SESSION["user_id"]
]);

$tickets = $statement->fetchAll();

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

function ticketEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

function ticketDate(string $value): string
{
    $timestamp = strtotime($value);

    return $timestamp !== false
        ? date("F j, Y · g:i A", $timestamp)
        : $value;
}

$totalTickets = 0;

foreach ($tickets as $ticket) {
    $totalTickets += (int) $ticket["quantity"];
}

$totalPurchases = count($tickets);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Tickets | Lakers Fan Store</title>

    <link
        rel="stylesheet"
        href="assets/css/style.css?v=15"
    >

    <style>
        /* LAKERS DIGITAL TICKET PAGE */

        .tickets-page .tickets-summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .tickets-stat {
            padding: 24px;
            border: 2px solid #e8daf2;
            border-radius: 16px;
            background: white;
        }

        .tickets-stat-label {
            color: #75687e;
            font-size: 0.85rem;
        }

        .tickets-stat-value {
            display: block;
            margin-top: 8px;
            color: #552583;
            font-size: 2rem;
            font-weight: 900;
        }

        .tickets-page .tickets-list {
            display: flex;
            flex-direction: column;
            gap: 26px;
        }

        /* Individual ticket */

        .ticket-pass {
            display: grid;
            grid-template-columns: 285px minmax(0, 1fr) 170px;
            overflow: hidden;
            border: 2px solid #e8daf2;
            border-radius: 20px;
            background: white;
            box-shadow: 0 12px 30px rgba(85,37,131,0.12);
        }

        /* Purple matchup section */

        .ticket-pass-banner {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 22px;
            padding: 24px 18px;
            background: linear-gradient(
                145deg,
                #321447,
                #552583,
                #6c3692
            );
            color: white;
            text-align: center;
        }

        .ticket-pass-label {
            color: #FDB927;
            font-size: 0.72rem;
            font-weight: 900;
            letter-spacing: 0.14em;
        }

        .ticket-pass-matchup {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .ticket-pass-team {
            display: flex;
            flex: 1;
            min-width: 0;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .ticket-pass-team img {
            width: 86px;
            height: 86px;
            object-fit: contain;
        }

        .ticket-pass-team-name {
            color: white;
            font-size: 0.77rem;
            font-weight: 800;
            line-height: 1.4;
        }

        .ticket-pass-vs {
            color: #FDB927;
            font-size: 1.35rem;
            font-weight: 900;
        }

        .ticket-pass-placeholder {
            display: grid;
            width: 86px;
            height: 86px;
            place-items: center;
            font-size: 2.8rem;
        }

        .ticket-pass-brand {
            color: #f0dff9;
            font-size: 0.8rem;
            font-weight: 700;
        }

        /* Game information */

        .ticket-pass-info {
            min-width: 0;
            padding: 28px 24px;
        }

        .ticket-pass-info h2 {
            margin: 10px 0 22px;
            color: #24122f;
            font-size: 1.45rem;
            line-height: 1.35;
        }

        .ticket-pass-eyebrow {
            color: #552583;
            font-size: 0.72rem;
            font-weight: 900;
            letter-spacing: 0.12em;
        }

        .ticket-pass-details {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .ticket-pass-detail {
            display: flex;
            gap: 11px;
            align-items: flex-start;
            color: #62596a;
            font-size: 0.88rem;
            line-height: 1.5;
        }

        .ticket-pass-detail strong {
            color: #24122f;
        }

        .ticket-pass-purchased {
            margin-top: 23px;
            padding-top: 17px;
            border-top: 1px solid #eee5f3;
            color: #75687e;
            font-size: 0.79rem;
            line-height: 1.6;
        }

        /* Ticket stub */

        .ticket-pass-stub {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 10px;
            padding: 22px 14px;
            border-left: 2px dashed #d9c3e9;
            background: #faf5ff;
            text-align: center;
        }

        .ticket-stub-label {
            color: #75687e;
            font-size: 0.76rem;
        }

        .ticket-stub-number {
            color: #552583;
            font-size: 1.6rem;
            font-weight: 900;
        }

        .ticket-stub-price {
            color: #552583;
            font-size: 1.6rem;
            font-weight: 900;
        }

        .ticket-stub-quantity {
            color: #62596a;
            font-size: 0.82rem;
        }

        .ticket-stub-status {
            margin-top: 8px;
            padding: 9px 12px;
            border-radius: 8px;
            background: #552583;
            color: white;
            font-size: 0.73rem;
            font-weight: 800;
        }

        .ticket-stub-demo {
            color: #796d81;
            font-size: 0.69rem;
            line-height: 1.5;
        }

        /* Empty state and link */

        .tickets-empty {
            padding: 45px;
            border: 2px solid #e8daf2;
            border-radius: 20px;
            background: white;
            text-align: center;
        }

        .tickets-browse-link {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            margin-top: 28px;
            padding: 14px 25px;
            border-radius: 10px;
            background: #FDB927;
            color: #24122f;
            font-weight: 900;
            text-decoration: none;
        }

        .tickets-browse-link:hover {
            background: #e8a91b;
        }

        @media (max-width: 1050px) {
            .ticket-pass {
                grid-template-columns: 240px minmax(0, 1fr);
            }

            .ticket-pass-stub {
                grid-column: 1 / -1;
                flex-direction: row;
                flex-wrap: wrap;
                justify-content: space-around;
                border-left: 0;
                border-top: 2px dashed #d9c3e9;
            }
        }

        @media (max-width: 650px) {
            .tickets-page .tickets-summary {
                grid-template-columns: 1fr;
            }

            .ticket-pass {
                grid-template-columns: 1fr;
            }

            .ticket-pass-banner {
                min-height: 240px;
            }

            .ticket-pass-info {
                padding: 24px;
            }

            .ticket-pass-stub {
                grid-column: 1;
            }

            .ticket-pass-team img,
            .ticket-pass-placeholder {
                width: 75px;
                height: 75px;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . "/includes/header.php"; ?>

<main class="page-shell tickets-page">

    <section class="page-heading">
        <div>
            <p class="eyebrow">
                Your Lakers Tickets
            </p>

            <h1>My Tickets</h1>

            <p>
                Your purchased demo game tickets.
            </p>
        </div>
    </section>

    <section class="tickets-summary">

        <div class="tickets-stat">
            <span class="tickets-stat-label">
                Tickets Purchased
            </span>

            <strong class="tickets-stat-value">
                <?= $totalTickets ?>
            </strong>
        </div>

        <div class="tickets-stat">
            <span class="tickets-stat-label">
                Ticket Purchases
            </span>

            <strong class="tickets-stat-value">
                <?= $totalPurchases ?>
            </strong>
        </div>

    </section>

    <?php if (empty($tickets)): ?>

        <section class="tickets-empty">

            <h2>No Tickets Yet</h2>

            <p>
                Choose a game and your demo ticket
                will appear here.
            </p>

            <a class="tickets-browse-link" href="games.php">
                Browse Games
            </a>

        </section>

    <?php else: ?>

        <section class="tickets-list">

            <?php foreach ($tickets as $ticket): ?>

                <?php
                $opponent = trim(
                    (string) $ticket["opponent"]
                );

                $opponentKey = strtolower($opponent);

                $opponentLogo = $teamLogos[$opponentKey]
                    ?? null;

                $quantity = (int) $ticket["quantity"];
                $unitPrice = (float) $ticket["price"];
                $totalPrice = $unitPrice * $quantity;

                $gameDate = ticketDate(
                    (string) $ticket["game_date"]
                );

                $purchaseDate = ticketDate(
                    (string) $ticket["purchased_at"]
                );
                ?>

                <article class="ticket-pass">

                    <div class="ticket-pass-banner">

                        <div class="ticket-pass-label">
                            🏀 LAKERS GAME TICKET
                        </div>

                        <div class="ticket-pass-matchup">

                            <div class="ticket-pass-team">

                                <img
                                    src="assets/images/lakers-logo.png"
                                    alt="Lakers logo"
                                >

                                <span class="ticket-pass-team-name">
                                    LA Lakers
                                </span>

                            </div>

                            <span class="ticket-pass-vs">
                                VS
                            </span>

                            <div class="ticket-pass-team">

                                <?php if ($opponentLogo !== null): ?>

                                    <img
                                        src="assets/images/<?= ticketEscape($opponentLogo) ?>"
                                        alt="<?= ticketEscape($opponent) ?> logo"
                                    >

                                <?php else: ?>

                                    <div class="ticket-pass-placeholder">
                                        🏀
                                    </div>

                                <?php endif; ?>

                                <span class="ticket-pass-team-name">
                                    <?= ticketEscape($opponent) ?>
                                </span>

                            </div>

                        </div>

                        <div class="ticket-pass-brand">
                            PURPLE & GOLD FOREVER
                        </div>

                    </div>

                    <div class="ticket-pass-info">

                        <span class="ticket-pass-eyebrow">
                            GAME DETAILS
                        </span>

                        <h2>
                            Lakers vs.
                            <?= ticketEscape($opponent) ?>
                        </h2>

                        <div class="ticket-pass-details">

                            <div class="ticket-pass-detail">
                                <span>🏟️</span>
                                <span>
                                    <strong>Arena:</strong>
                                    <?= ticketEscape(
                                        (string) $ticket["venue"]
                                    ) ?>
                                </span>
                            </div>

                            <div class="ticket-pass-detail">
                                <span>🎟️</span>
                                <span>
                                    <strong>Seating:</strong>
                                    <?= ticketEscape(
                                        (string) $ticket["section"]
                                    ) ?>
                                </span>
                            </div>

                            <div class="ticket-pass-detail">
                                <span>📅</span>
                                <span>
                                    <strong>Game Date:</strong>
                                    <?= ticketEscape($gameDate) ?>
                                </span>
                            </div>

                            <div class="ticket-pass-detail">
                                <span>🎫</span>
                                <span>
                                    <strong>Quantity:</strong>
                                    <?= $quantity ?>
                                </span>
                            </div>

                        </div>

                        <div class="ticket-pass-purchased">
                            Purchased:
                            <?= ticketEscape($purchaseDate) ?>
                        </div>

                    </div>

                    <div class="ticket-pass-stub">

                        <span class="ticket-stub-label">
                            Ticket Record
                        </span>

                        <strong class="ticket-stub-number">
                            #<?= (int) $ticket["ticket_id"] ?>
                        </strong>

                        <span class="ticket-stub-label">
                            Listed Total
                        </span>

                        <strong class="ticket-stub-price">
                            $<?= number_format($totalPrice, 2) ?>
                        </strong>

                        <span class="ticket-stub-quantity">
                            <?= $quantity ?> ticket(s)
                        </span>

                        <span class="ticket-stub-status">
                            Demo Purchase Recorded
                        </span>

                        <span class="ticket-stub-demo">
                            Unofficial student project.
                            Not valid for arena entry.
                        </span>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

        <a class="tickets-browse-link" href="games.php">
            Browse More Games →
        </a>

    <?php endif; ?>

</main>

<?php require __DIR__ . "/includes/footer.php"; ?>

</body>
</html>
