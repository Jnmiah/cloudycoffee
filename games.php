<?php

declare(strict_types=1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/csrf.php";
require_once __DIR__ . "/includes/db.php";

$statement = $pdo->query(

    "SELECT

        game_id,

        opponent,

        game_date,

        venue,

        section,

        price

     FROM games

     ORDER BY game_date"

);

$games = $statement->fetchAll();

/*

 * Match database opponents to logo filenames.

 * Additional NBA teams can be added here later.

 */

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

function escapeHtml(string $value): string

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

    <title>Tickets | Lakers Fan Store</title>

    <link

        rel="stylesheet"

        href="assets/css/style.css?v=100"

    >

    <link rel="stylesheet" href="assets/css/lakers-nba-live.css?v=1">
    <script defer src="assets/js/lakers-nba-live.js?v=1"></script>
    <style>

        /* Lakers ticket store */

        .ticket-page .ticket-grid {

            display: grid;

            grid-template-columns: repeat(3, minmax(0, 1fr));

            gap: 24px;

        }

        .ticket-page .ticket-card {

            display: flex;

            flex-direction: column;

            overflow: hidden;

            border: 2px solid #e8daf2;

            border-radius: 20px;

            background: white;

            box-shadow: 0 12px 28px rgba(85, 37, 131, 0.12);

            transition: transform 0.2s, border-color 0.2s;

        }

        .ticket-page .ticket-card:hover {

            transform: translateY(-5px);

            border-color: #FDB927;

        }

        .ticket-banner {

            padding: 22px;

            background: linear-gradient(

                135deg,

                #311348,

                #552583

            );

            color: white;

        }

        .ticket-home-tag {

            display: block;

            margin-bottom: 20px;

            color: #FDB927;

            font-size: 0.72rem;

            font-weight: 900;

            letter-spacing: 0.12em;

        }

        .ticket-matchup {

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 14px;

            min-height: 125px;

        }

        .ticket-team {

            display: flex;

            flex: 1;

            min-width: 0;

            flex-direction: column;

            align-items: center;

            justify-content: center;

            gap: 12px;

            text-align: center;

        }

        .ticket-team img {

            width: 90px;

            height: 90px;

            object-fit: contain;

        }

        .ticket-team-name {

            color: white;

            font-size: 0.85rem;

            font-weight: 800;

            line-height: 1.3;

        }

        .ticket-vs {

            color: #FDB927;

            font-size: 1.35rem;

            font-weight: 900;

        }

        .ticket-placeholder {

            display: grid;

            width: 90px;

            height: 90px;

            place-items: center;

            font-size: 3rem;

        }

        .ticket-page .ticket-card-body {

            display: flex;

            flex: 1;

            flex-direction: column;

            padding: 24px;

        }

        .ticket-page .ticket-card-body h2 {

            min-height: 56px;

            margin: 0 0 18px;

            color: #201128;

            font-size: 1.35rem;

            line-height: 1.3;

        }

        .ticket-details {

            display: flex;

            flex-direction: column;

            gap: 13px;

        }

        .ticket-detail {

            display: flex;

            align-items: flex-start;

            gap: 10px;

            color: #625968;

            font-size: 0.92rem;

            line-height: 1.5;

        }

        .ticket-detail-icon {

            flex-shrink: 0;

        }

        .ticket-price-area {

            margin-top: auto;

            padding-top: 24px;

        }

        .ticket-price-caption {

            color: #766d7b;

            font-size: 0.78rem;

        }

        .ticket-page .ticket-price {

            margin: 7px 0 18px;

            color: #552583;

            font-size: 2rem;

            font-weight: 900;

        }

        .ticket-page .ticket-buy-form {

            margin: 0;

        }

        .ticket-page .ticket-buy-button {

            width: 100%;

            min-height: 48px;

            border: 1px solid #552583;

            border-radius: 10px;

            background: #552583;

            color: white;

            font-weight: 800;

            cursor: pointer;

        }

        .ticket-page .ticket-buy-button:hover {

            border-color: #FDB927;

            background: #FDB927;

            color: #111;

        }

        .ticket-empty {

            padding: 45px;

            border: 2px dashed #d5c2e5;

            border-radius: 18px;

            background: white;

            text-align: center;

        }

        @media (max-width: 950px) {

            .ticket-page .ticket-grid {

                grid-template-columns: repeat(2, minmax(0, 1fr));

            }

        }

        @media (max-width: 650px) {

            .ticket-page .ticket-grid {

                grid-template-columns: 1fr;

            }

            .ticket-team img,

            .ticket-placeholder {

                width: 80px;

                height: 80px;

            }

        }


        /* Purchase audio and confirmation UI (does not change ticket cards). */
        .ticket-auto-sound-wrap {
            display: inline-flex; align-items: center; gap: 9px;
            margin: 0 0 25px; padding: 10px 15px;
            border: 1px solid #dbc7ea; border-radius: 10px;
            background: #fff; color: #552583; font-size: .9rem;
            font-weight: 700; cursor: pointer;
        }
        .ticket-auto-sound-wrap input { accent-color: #552583; width: 17px; height: 17px; }
        .ticket-buy-button:disabled { opacity: .55; cursor: progress; }
        .ticket-buy-feedback {
            position: fixed; z-index: 10030; left: 50%; bottom: 18px;
            transform: translateX(-50%); width: min(520px, 92vw);
            border: 2px solid #fdb927; border-radius: 13px;
            padding: 14px 20px; background: #321447;
            color: white; font-weight: 700; text-align: center;
            box-shadow: 0 12px 35px #22102d55;
        }
        .ticket-buy-feedback.is-error { border-color: #e18b8b; }
        .ticket-buy-feedback a { color: #fdb927; }
        .ticket-purchase-overlay {
            position: fixed; z-index: 10020; inset: 0; display: grid;
            place-items: center; overflow: hidden;
            background: radial-gradient(circle at center, #67318f, #28103c);
            color: #fff; text-align: center;
        }
        .ticket-purchase-overlay-message { position: relative; z-index: 2; padding: 20px; }
        .ticket-purchase-overlay-icon { display: block; font-size: 4.5rem; margin-bottom: 15px; }
        .ticket-purchase-overlay-message strong {
            display: block; font-size: clamp(2.6rem, 8vw, 5rem);
            color: #fdb927; line-height: 1.1;
        }
        .ticket-purchase-overlay-message p { font-size: 1.25rem; }
        .ticket-purchase-confetti {
            position: absolute; z-index: 1; top: -24px;
            width: 12px; height: 18px; border-radius: 2px;
            animation: ticket-fall 2.6s linear both;
        }
        @keyframes ticket-fall {
            from { transform: translate3d(0, -20px, 0) rotate(0); }
            to { transform: translate3d(100px, 110vh, 0) rotate(700deg); }
        }
        @media (prefers-reduced-motion: reduce) {
            .ticket-purchase-confetti { animation: none; display: none; }
        }
    </style>

</head>

<body>

<?php require __DIR__ . "/includes/header.php"; ?>

<main class="page-shell ticket-page">

    <section class="page-heading">

        <div>

            <p class="eyebrow">

                Lakers Tickets

            </p>

            <h1>

                Lakers Schedule &amp; Demo Tickets

            </h1>

            <p>

                Real Lakers fixtures above; simulated student-project purchases below.

            </p>

        </div>

    </section>

    <section class="nba-live-zone nba-live-preview" aria-labelledby="real-lakers-title">
        <div class="nba-live-preview-head">
            <div>
                <span class="nba-kicker">Real NBA data • Current season</span>
                <h2 id="real-lakers-title">Real Lakers schedule &amp; results</h2>
                <p>Real regular-season matchups and results, refreshed from ESPN. Times are Pacific.</p>
            </div>
            <a class="nba-view-all" href="nba-live.php">All 30 teams, live scores &amp; standings →</a>
        </div>
        <div id="nba-lakers-preview" role="status" aria-live="polite"><p>Loading Lakers schedule…</p></div>
        <p id="nba-preview-updated" class="nba-meta"></p>
    </section>

    <section class="nba-live-zone nba-demo-heading">
        <h2>Demo ticket reservations</h2>
        <p>The cards below use sample games and prices from your MySQL database, not real NBA inventory or officially available tickets. Purchases here are only simulated.</p>
    </section>

    <label class="ticket-auto-sound-wrap">
        <input type="checkbox" id="ticket-auto-sound" checked>
        🔊 Play arena sound after a successful demo purchase
    </label>

    <?php if (empty($games)): ?>

        <div class="ticket-empty">

            <h2>No games available</h2>

            <p>Please check back later for new games.</p>

        </div>

    <?php else: ?>

        <section class="class-grid ticket-grid">

            <?php foreach ($games as $game): ?>

                <?php

                $opponent = trim((string) $game["opponent"]);

                $opponentKey = strtolower($opponent);

                $opponentLogo = $teamLogos[$opponentKey] ?? null;

                ?>

                <article class="class-card ticket-card">

                    <div class="ticket-banner">

                        <span class="ticket-home-tag">

                            DEMO MATCHUP

                        </span>

                        <div class="ticket-matchup">

                            <div class="ticket-team">

                                <img

                                    src="assets/images/lakers-logo.png"

                                    alt="Lakers logo"

                                >

                                <span class="ticket-team-name">

                                    LA Lakers

                                </span>

                            </div>

                            <span class="ticket-vs">

                                VS

                            </span>

                            <div class="ticket-team">

                                <?php if ($opponentLogo !== null): ?>

                                    <img

                                        src="assets/images/<?= escapeHtml($opponentLogo) ?>"

                                        alt="<?= escapeHtml($opponent) ?> logo"

                                    >

                                <?php else: ?>

                                    <div class="ticket-placeholder">

                                        🏀

                                    </div>

                                <?php endif; ?>

                                <span class="ticket-team-name">

                                    <?= escapeHtml($opponent) ?>

                                </span>

                            </div>

                        </div>

                    </div>

                    <div class="class-card-body ticket-card-body">

                        <h2>

                            Lakers vs.

                            <?= escapeHtml($opponent) ?>

                        </h2>

                        <div class="ticket-details">

                            <div class="ticket-detail">

                                <span class="ticket-detail-icon">🏟️</span>

                                <span>

                                    <?= escapeHtml((string) $game["venue"]) ?>

                                </span>

                            </div>

                            <div class="ticket-detail">

                                <span class="ticket-detail-icon">🎟️</span>

                                <span>

                                    <?= escapeHtml((string) $game["section"]) ?>

                                </span>

                            </div>

                            <div class="ticket-detail">

                                <span class="ticket-detail-icon">📅</span>

                                <span>

                                    <?= escapeHtml(

                                        date(

                                            "F j, Y · g:i A",

                                            strtotime($game["game_date"])

                                        )

                                    ) ?>

                                </span>

                            </div>

                        </div>

                        <div class="ticket-price-area">

                            <div class="ticket-price-caption">

                                Demo Price

                            </div>

                            <div class="ticket-price">

                                $<?= number_format(

                                    (float) $game["price"],

                                    2

                                ) ?>

                            </div>

                            <form

                                class="ticket-buy-form"

                                method="post"

                                action="buy-ticket.php"

                            >
                            <input
    type="hidden"
    name="csrf_token"
    value="<?= escapeHtml(csrfToken()) ?>"
>

                                <input

                                    type="hidden"

                                    name="game_id"

                                    value="<?= (int) $game["game_id"] ?>"

                                >

                                <button

                                    class="ticket-buy-button"

                                    type="submit"

                                >

                                    Buy Ticket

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

<script defer src="assets/js/lakers-ticket-checkout.js?v=1"></script>
</body>

</html>
