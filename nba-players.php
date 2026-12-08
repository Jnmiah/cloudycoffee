<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/session.php";

$today = new DateTimeImmutable('now', new DateTimeZone('America/Los_Angeles'));
$year = (int) $today->format('Y');
$season = (int) $today->format('n') >= 8 ? $year + 1 : $year;
$seasonLabel = ($season - 1) . '–' . substr((string) $season, -2);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NBA Player Center | Lakers Fan Store</title>
    <meta name="description" content="Explore NBA team rosters, player headshots and current season basketball statistics.">
    <link rel="stylesheet" href="assets/css/style.css?v=100">
    <link rel="stylesheet" href="assets/css/lakers-nba-players.css?v=2">
    <script defer src="assets/js/lakers-nba-players.js?v=2"></script>
</head>
<body>
<?php require __DIR__ . '/includes/header.php'; ?>
<main class="page-shell lp-center">
    <section class="lp-hero">
        <div>
            <p class="lp-kicker">LAKESHOW DATABASE / <?= htmlspecialchars($seasonLabel, ENT_QUOTES, 'UTF-8') ?> SEASON</p>
            <h1>THE PLAYER<br><span>FILES.</span></h1>
            <p>Explore all 30 NBA rosters. See official player photos, season averages, individual game logs, and complete box scores.</p>
            <div class="lp-hero-links"><a href="nba-live.php">NBA Live &amp; Standings ↗</a><a href="nba-game-stats.php">All Teams Game Stats ↗</a><a href="games.php">Demo Tickets ↗</a></div>
        </div>
        <div class="lp-hero-number" aria-hidden="true">24</div>
    </section>

    <section class="lp-section" aria-labelledby="lp-roster-title">
        <div class="lp-head-row"><h2 id="lp-roster-title">TEAM ROSTERS</h2><span class="lp-source">Current NBA roster data</span></div>
        <div class="lp-tools">
            <div class="lp-control"><label for="lp-team">NBA team</label><select id="lp-team"></select></div>
            <div class="lp-control lp-search"><label for="lp-search">Find a player on this roster</label><input id="lp-search" type="search" placeholder="Search by name or position…" autocomplete="off"></div>
            <div class="lp-count" id="lp-count" aria-live="polite">Loading…</div>
        </div>
        <div class="lp-team-header" id="lp-team-header" aria-live="polite"></div>
        <p class="lp-note" id="lp-message" role="status" aria-live="polite">Loading Lakers roster…</p>
        <div id="lp-roster" class="lp-roster"></div>
    </section>

    <section id="lp-detail" class="lp-detail" aria-labelledby="lp-detail-title" hidden>
        <div class="lp-detail-top"><div class="lp-detail-label">PLAYER SCOUTING CARD / REAL SEASON DATA</div><button id="lp-close" class="lp-close" type="button" aria-label="Close player details">Close ×</button></div>
        <div id="lp-player-profile"></div>
        <div id="lp-player-stats" aria-live="polite"></div>
        <div id="lp-game-log" aria-live="polite"></div>
    </section>

    <p class="lp-disclaimer">Data source: ESPN public NBA roster and player feeds (unofficial, subject to availability). Player headshots use <a href="https://www.nba.com/players" target="_blank" rel="noopener noreferrer">NBA.com</a>'s CDN where an NBA player ID can be matched, with ESPN images as a fallback. Stats can lag live games and early-season figures may be unavailable. This is an unofficial student project, not affiliated with the NBA or Lakers. Real data is separate from demo transactions.</p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
