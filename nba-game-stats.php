<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/session.php";

$now = new DateTimeImmutable('now', new DateTimeZone('America/Los_Angeles'));
$endYear = (int)$now->format('n') >= 8 ? (int)$now->format('Y') + 1 : (int)$now->format('Y');
$season = ($endYear - 1) . '–' . substr((string)$endYear, -2);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#24172f">
    <title>NBA Game Stats & Box Scores | Lakers Fan Store</title>
    <meta name="description" content="Explore game-by-game NBA player box scores across all 30 teams.">
    <link rel="stylesheet" href="assets/css/style.css?v=100">
    <link rel="stylesheet" href="assets/css/lakers-nba-game-stats.css?v=1">
    <script defer src="assets/js/lakers-nba-game-stats.js?v=1"></script>
</head>
<body>
<?php require __DIR__ . '/includes/header.php'; ?>
<main class="page-shell gs-page">
    <section class="gs-hero">
        <p class="gs-kicker">LAKESHOW DATABASE / <?= htmlspecialchars($season, ENT_QUOTES, 'UTF-8') ?> SEASON</p>
        <h1>THE GAME<br><span>REPORT.</span></h1>
        <p>Real NBA box scores. Pick any of the 30 teams, choose a game, and inspect every available player's performance.</p>
        <div class="gs-hero-links"><a href="nba-live.php">Live scores &amp; standings ↗</a><a href="nba-players.php">Player Center ↗</a></div>
    </section>
    <section class="gs-panel" aria-labelledby="gs-title">
        <div class="gs-section-head"><h2 id="gs-title">MATCHUP ARCHIVE</h2><span>Official game statistics supplied through ESPN's public feeds</span></div>
        <div class="gs-tools">
            <div class="gs-field"><label for="gs-team">Select an NBA team</label><select id="gs-team"></select></div>
            <div class="gs-field"><label for="gs-view">Games to show</label><select id="gs-view"><option value="recent">Latest games</option><option value="all">Full season schedule</option></select></div>
            <button type="button" id="gs-refresh" class="gs-refresh">Refresh stats ↻</button>
        </div>
        <div id="gs-games-status" class="gs-status" role="status" aria-live="polite">Loading NBA matchups…</div>
        <div id="gs-games" class="gs-games" aria-label="Select an NBA game"></div>
    </section>
    <section id="gs-boxscore" class="gs-panel gs-boxscore" aria-labelledby="gs-box-title" hidden>
        <div class="gs-section-head"><h2 id="gs-box-title">PLAYER BOX SCORE</h2><span id="gs-updated"></span></div>
        <div id="gs-game-head"></div>
        <div id="gs-box-status" role="status" aria-live="polite"></div>
        <div id="gs-tables" class="gs-tables"></div>
    </section>
    <p class="gs-disclaimer">This fan-made student project uses ESPN public basketball data, which is unofficial and may be delayed or unavailable. A box score shows published game statistics only; unplayed games have no stat lines. Any photo displayed is served by the NBA or ESPN CDN. All live sports information is separate from simulated ticket and merchandise purchases.</p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
