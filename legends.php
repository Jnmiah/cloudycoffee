<?php
declare(strict_types=1);

$moments = [
    ['icon'=>'🏀','title'=>'2002 WCF Game 7 — Fourth-Quarter Drama','detail'=>'Lakers vs. Kings with live game audio, 01:38–02:41 from the uploaded recording. Announcer identity not independently verified.','file'=>'chick-hearn-opening.mp4','kind'=>'video','tag'=>'Live game excerpt'],
    ['icon'=>'⏱️','title'=>'2002 WCF Game 7 — Overtime Begins','detail'=>'End of regulation and start of overtime, 14:52–16:04. Gameplay and original broadcast audio.','file'=>'chick-hearn-middle.mp4','kind'=>'video','tag'=>'Live game excerpt'],
    ['icon'=>'🏆','title'=>'2002 WCF Game 7 — Lakers Finish Strong','detail'=>'Final game action and celebration, 34:10–35:32. No postgame interviewer footage.','file'=>'chick-hearn-finish.mp4','kind'=>'video','tag'=>'Game finish'],
    ['icon'=>'🐍','title'=>"Kobe Bryant — Job’s Not Finished",'detail'=>'Kobe Bryant postgame interview following Game 2 of the 2009 NBA Finals. Full uploaded clip.','file'=>'kobe-jobs-not-finished.mp4','kind'=>'video','tag'=>'Interview'],
    ['icon'=>'🐍','title'=>'Kobe Bryant — Interview','detail'=>'Excerpt from your uploaded Kobe Bryant interview, 00:20–01:10.','file'=>'kobe-interview.mp4','kind'=>'video','tag'=>'Interview excerpt'],
    ['icon'=>'🏆','title'=>'Dr. Jerry Buss — Lakers Legacy','detail'=>'Tribute with Kobe Bryant and Magic Johnson commentary. Excerpt: 00:35–01:20.','file'=>'jerry-buss.mp4','kind'=>'video','tag'=>'Tribute excerpt'],
    ['icon'=>'💥','title'=>'Lakers Playoff Highlights','detail'=>'Excerpt from your Lakers top ten playoff highlights video, 00:10–00:55.','file'=>'lakers-dunks.mp4','kind'=>'video','tag'=>'Game highlights'],
    ['icon'=>'🙌','title'=>'Inside a Lakers Playoff Game','detail'=>'Crowd and arena atmosphere from your uploaded recording. Excerpt: 00:35–01:10.','file'=>'lakers-playoff-game.mp4','kind'=>'video','tag'=>'Arena atmosphere'],
    ['icon'=>'🎙️','title'=>'2002 WCF Game 7 — Final Game Audio','detail'=>'Audio from the final game sequence, 34:18–35:02. The source upload identifies the broadcast as Chick Hearn; voice attribution has not been independently checked.','file'=>'chick-hearn.mp3','kind'=>'audio','tag'=>'Broadcast audio'],
];
function legendEscape(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lakers Legends | Lakers Fan Store</title>
<link rel="stylesheet" href="assets/css/style.css?v=15">
<link rel="stylesheet" href="assets/css/lakers-arena.css?v=5">
</head>
<body>
<?php require __DIR__ . "/includes/header.php"; ?>
<main class="page-shell lakers-legends">
    <section class="page-heading"><div>
        <p class="eyebrow">Purple &amp; Gold History</p>
        <h1>Lakers Legends</h1>
        <p>Historic commentary, interviews, and the sounds of the arena.</p>
    </div></section>
    <p class="legend-intro">We replaced the earlier random cuts with on-court action from the 2002 Western Conference Finals Game 7 Lakers vs. Kings recording you supplied. The original upload is titled “Chick Hearn,” but we have not independently verified the announcer’s voice. These are game-audio excerpts, not interviewer footage. Videos play when selected; this is an unofficial student demo.</p>
    <section class="legend-official" style="padding:18px 22px;margin:0 0 24px;border:2px solid #e8daf2;border-radius:14px;background:#fff;">
        <strong style="color:#552583;">🎙️ Verified Chick Hearn highlights</strong>
        <p>For authenticated Chick Hearn calls, watch the NBA’s official compilation: <a href="https://www.nba.com/watch/video/lakers-top-10-chick-hearn-moments" target="_blank" rel="noopener noreferrer">Lakers Top 10: Chick Hearn Moments ↗</a>.</p>
    </section>
    <section class="legend-grid">
    <?php foreach ($moments as $moment): ?>
        <?php
        $diskPath = __DIR__ . '/assets/media/' . $moment['file'];
        $url = 'assets/media/' . rawurlencode($moment['file']);
        ?>
        <article class="legend-card">
            <span class="legend-tag"><?= legendEscape($moment['tag']) ?></span>
            <h2><?= legendEscape($moment['icon'] . ' ' . $moment['title']) ?></h2>
            <p><?= legendEscape($moment['detail']) ?></p>
            <div class="legend-local">
            <?php if (is_file($diskPath)): ?>
                <?php if ($moment['kind'] === 'video'): ?>
                    <video controls playsinline preload="none">
                        <source src="<?= legendEscape($url) ?>" type="video/mp4">
                        This browser does not support MP4 playback.
                    </video>
                <?php else: ?>
                    <audio controls preload="none">
                        <source src="<?= legendEscape($url) ?>" type="audio/mpeg">
                        This browser does not support MP3 playback.
                    </audio>
                <?php endif; ?>
            <?php else: ?>
                <p class="legend-footnote">Media not installed: <code><?= legendEscape($moment['file']) ?></code></p>
            <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </section>
    <p class="legend-footnote">All clips shown here are edited previews. Keep the original uploads as your source files. Confirm that permissions cover the particular edited content and any public distribution before publishing the site.</p>
</main>
<?php require __DIR__ . "/includes/footer.php"; ?>
</body>
</html>
