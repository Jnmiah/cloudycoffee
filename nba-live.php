<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/session.php";

$todayLA = new DateTimeImmutable('now', new DateTimeZone('America/Los_Angeles'));
$yearLA = (int) $todayLA->format('Y');
$seasonEnd = (int) $todayLA->format('n') >= 8 ? $yearLA + 1 : $yearLA;
$seasonLabel = ($seasonEnd - 1) . '–' . substr((string) $seasonEnd, -2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NBA Live | Lakers Fan Store</title>
    <link rel="stylesheet" href="assets/css/style.css?v=100">
    <link rel="stylesheet" href="assets/css/lakers-nba-live.css?v=3">
    <script defer src="assets/js/lakers-nba-live.js?v=3"></script>
</head>
<body>
<?php require __DIR__ . "/includes/header.php"; ?>
<main class="page-shell nba-live-zone">
    <header class="nba-hub-hero">
        <span class="nba-kicker nba-kicker--light"><?= htmlspecialchars($seasonLabel, ENT_QUOTES, "UTF-8") ?> season • Real basketball data</span>
        <h1>NBA LIVE.</h1>
        <p>Real NBA schedules, game results, and standings from the ESPN sports feed. All 30 teams, both conferences, and updated game-day scores — separate from the simulated fan-store purchases.</p>
    </header>

    <section class="nba-section" aria-labelledby="nba-team-title">
        <div class="nba-section-title">
            <h2 id="nba-team-title">Team schedule</h2>
            <div class="nba-field">
                <label for="nba-team-select">NBA team</label>
                <select id="nba-team-select"></select>
            </div>
        </div>
        <div id="nba-team-schedule" role="status" aria-live="polite"><p>Loading schedule…</p></div>
    </section>

    <section class="nba-section" aria-labelledby="nba-score-title">
        <div class="nba-section-title">
            <h2 id="nba-score-title">Games &amp; scores by date</h2>
            <div class="nba-field">
                <label for="nba-score-date">Date</label>
                <button data-date-shift="-1" type="button" title="Previous day">−1</button>
                <input type="date" id="nba-score-date">
                <button data-date-shift="1" type="button" title="Next day">+1</button>
                <button data-date-shift="today" type="button">Today</button>
            </div>
        </div>
        <div class="nba-live-controls" aria-label="Live scoreboard options">
            <strong id="nba-live-indicator" class="nba-live-indicator">AUTO UPDATES · 25s</strong>
            <span id="nba-refresh-time" class="nba-refresh-time">Checking scores…</span>
            <button id="nba-refresh-now" class="nba-refresh-now" type="button">Refresh now</button>
            <label class="nba-auto-control" for="nba-auto-refresh"><input type="checkbox" id="nba-auto-refresh" checked> Auto-refresh</label>
        </div>
        <div id="nba-scoreboard" role="status" aria-live="off"><p>Loading games…</p></div>
    </section>

    <section class="nba-section" aria-labelledby="nba-standing-title">
        <div class="nba-section-title">
            <h2 id="nba-standing-title">NBA standings</h2>
            <small id="nba-standings-count">Regular season • Eastern &amp; Western conferences</small>
        </div>
        <div id="nba-standings" class="nba-standings-grid" role="status" aria-live="polite"><p>Loading real standings…</p></div>
    </section>
    <p id="nba-live-stamp" class="nba-meta"></p>
    <p class="nba-fineprint">Source: ESPN public NBA feeds (unofficial access, subject to availability and changes). Times shown in Los Angeles (Pacific Time). These are real games and results, <strong>not tickets being offered for sale</strong>. The separate <a class="nba-link" href="games.php">demo ticket reservation</a> feature uses sample records in your MySQL database. For the authoritative source, visit <a class="nba-link" href="https://www.nba.com/games" target="_blank" rel="noopener noreferrer">NBA.com Games</a> and <a class="nba-link" href="https://www.nba.com/standings" target="_blank" rel="noopener noreferrer">NBA standings</a>.</p>
</main>
<?php require __DIR__ . "/includes/footer.php"; ?>
</body>
</html>
