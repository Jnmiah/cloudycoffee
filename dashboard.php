<?php

declare(strict_types=1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

$userId = (int) $_SESSION["user_id"];

/* Next purchased game */
$nextStatement = $pdo->prepare(
    "SELECT
        g.opponent,
        g.game_date,
        g.venue,
        g.section,
        g.price,
        g.image_name
     FROM tickets t
     INNER JOIN games g
        ON g.game_id = t.game_id
     WHERE t.user_id = :user_id
       AND g.game_date >= NOW()
     ORDER BY g.game_date
     LIMIT 1"
);

$nextStatement->execute([
    "user_id" => $userId
]);

$nextGame = $nextStatement->fetch();

/* Ticket count */
$ticketStatement = $pdo->prepare(
    "SELECT COUNT(*)
     FROM tickets
     WHERE user_id = :user_id"
);

$ticketStatement->execute([
    "user_id" => $userId
]);

$totalTickets = (int) $ticketStatement->fetchColumn();

/* Merchandise order count */
$orderStatement = $pdo->prepare(
    "SELECT COUNT(*)
     FROM orders
     WHERE user_id = :user_id"
);

$orderStatement->execute([
    "user_id" => $userId
]);

$totalOrders = (int) $orderStatement->fetchColumn();

/* Recent tickets */
$recentStatement = $pdo->prepare(
    "SELECT
        g.opponent,
        g.game_date
     FROM tickets t
     INNER JOIN games g
        ON g.game_id = t.game_id
     WHERE t.user_id = :user_id
     ORDER BY t.purchased_at DESC
     LIMIT 2"
);

$recentStatement->execute([
    "user_id" => $userId
]);

$recentTickets = $recentStatement->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Dashboard | Lakers Fan Store</title>

    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >

</head>

<body>

<?php require __DIR__ . "/includes/header.php"; ?>

<main class="dashboard-shell">

    <section class="dashboard-welcome">

        <div>

            <p class="eyebrow">
                Lakers Fan Dashboard
            </p>

            <h1>
                Hello,
                <?= htmlspecialchars($_SESSION["user_name"]) ?>!
            </h1>

            <p>
                Browse tickets and merchandise.
            </p>

        </div>

    </section>


    <?php if ($nextGame): ?>

        <section class="next-class-card">

            <div>

                <p class="next-label">
                    Next Game
                </p>

                <h2>
                    Lakers vs.
                    <?= htmlspecialchars($nextGame["opponent"]) ?>
                </h2>

                <p>
                    <?= htmlspecialchars(
                        date(
                            "F j, Y · g:i A",
                            strtotime($nextGame["game_date"])
                        )
                    ) ?>
                </p>

                <p>
                    <?= htmlspecialchars($nextGame["venue"]) ?>
                </p>

                <p>
                    <?= htmlspecialchars($nextGame["section"]) ?>
                </p>

            </div>

        </section>

    <?php else: ?>

        <section class="next-class-card no-next-class">

            <div>

                <p class="next-label">
                    Next Game
                </p>

                <h2>
                    No tickets purchased yet
                </h2>

                <p>
                    Your next Lakers ticket will appear here.
                </p>

            </div>

        </section>

    <?php endif; ?>


    <section class="dashboard-section">

        <h2>Quick Actions</h2>

        <div class="quick-action-grid">

            <a
                class="quick-action-card"
                href="games.php"
            >

                <span class="quick-icon">🏀</span>

                <strong>
                    Game Tickets
                </strong>

                <small>
                    Browse available games
                </small>

            </a>


            <a
                class="quick-action-card"
                href="shop.php"
            >

                <span class="quick-icon">👕</span>

                <strong>
                    Team Shop
                </strong>

                <small>
                    Browse jerseys and merchandise
                </small>

            </a>


            <a
                class="quick-action-card"
                href="logout.php"
            >

                <span class="quick-icon">👤</span>

                <strong>
                    Log Out
                </strong>

                <small>
                    Sign out of your account
                </small>

            </a>

        </div>

    </section>


    <section class="dashboard-section">

        <h2>Your Account</h2>

        <div class="progress-grid">

            <article class="progress-card">

                <span>🎟️</span>

                <div>

                    <small>
                        Tickets Purchased
                    </small>

                    <strong>
                        <?= $totalTickets ?>
                    </strong>

                </div>

            </article>


            <article class="progress-card">

                <span>🛍️</span>

                <div>

                    <small>
                        Merchandise Orders
                    </small>

                    <strong>
                        <?= $totalOrders ?>
                    </strong>

                </div>

            </article>

        </div>

    </section>


    <section class="dashboard-section">

        <h2>Recent Tickets</h2>

        <div class="recent-list">

            <?php if (!$recentTickets): ?>

                <p class="empty-dashboard-message">
                    You haven't purchased any tickets yet.
                </p>

            <?php else: ?>

                <?php foreach ($recentTickets as $ticket): ?>

                    <article class="recent-item">

                        <span class="recent-icon">
                            ✓
                        </span>

                        <div>

                            <strong>
                                Lakers vs.
                                <?= htmlspecialchars($ticket["opponent"]) ?>
                            </strong>

                            <small>
                                <?= htmlspecialchars(
                                    date(
                                        "F j, Y · g:i A",
                                        strtotime($ticket["game_date"])
                                    )
                                ) ?>
                            </small>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </section>

</main>

<?php require __DIR__ . "/includes/footer.php"; ?>

</body>

</html>