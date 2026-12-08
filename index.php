<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/session.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#211824">
    <meta name="description" content="LakeShow After Hours: an independent Lakers fan project with demo game tickets, merchandise, and a curated Lakers media archive.">
    <title>LakeShow After Hours | Lakers Fan Store</title>

    <!-- Shared project styles and independent editorial homepage styles. -->
    <link rel="stylesheet" href="assets/css/style.css?v=100">
    <link rel="stylesheet" href="assets/css/lakeshow-afterhours.css?v=1">
    <script defer src="assets/js/lakers-arena.js?v=7"></script>
    <script defer src="assets/js/lakeshow-afterhours.js?v=1"></script>
</head>
<body class="lakeshow-afterhours">
<?php require __DIR__ . "/includes/header.php"; ?>

<main id="main-content" class="ls-page">
    <div class="ls-edition-strip">
        <div class="ls-wrap ls-edition-inner">
            <span>INDEPENDENT LAKERS FAN PROJECT</span>
            <span>LOS ANGELES, CA <b class="ls-star">✳</b> EST. 2026</span>
        </div>
    </div>

    <section class="ls-hero" aria-labelledby="ls-main-heading">
        <div class="ls-hero-copy">
            <div class="ls-hero-inner">
                <p class="ls-eyebrow ls-eyebrow-gold">The purple &amp; gold chronicles <span class="ls-issue">/ ISSUE NO. 24</span></p>
                <h1 id="ls-main-heading">THIS IS<br>THE <em>LAKE</em><br>SHOW<span class="ls-period">.</span></h1>
                <div class="ls-hero-rule" aria-hidden="true"></div>
                <p class="ls-hero-deck">Part fan store. Part time capsule. All heart. Step into the moments, gear, and game nights that make Lakers basketball unforgettable.</p>
                <div class="ls-hero-links">
                    <a class="ls-button ls-button-gold" href="games.php">Find your game <span aria-hidden="true">↗</span></a>
                    <a class="ls-button ls-button-outline-light" href="shop.php">Shop the colors <span aria-hidden="true">↗</span></a>
                </div>
                <p class="ls-hero-fine">Demo ticket reservations and merchandise orders. No real payments.</p>
            </div>
        </div>
        <div class="ls-hero-photo">
            <img src="assets/images/editorial-kobe.jpg" alt="Archival Lakers playoff footage showing Kobe Bryant in his gold number 24 jersey" fetchpriority="high">
            <div class="ls-hero-photo-shade" aria-hidden="true"></div>
            <span class="ls-hero-giant" aria-hidden="true">24</span>
            <div class="ls-image-credit"><span class="ls-credit-line"></span> THE PLAYOFF ARCHIVES <span> / NO. 24</span></div>
            <a class="ls-photo-link" href="#ls-archive">Explore the archive <span aria-hidden="true">↘</span></a>
        </div>
    </section>

    <nav class="ls-route-bar" aria-label="Explore LakeShow sections">
        <div class="ls-wrap ls-route-inner">
            <a href="games.php"><span>01 /</span> Upcoming games <span aria-hidden="true">↗</span></a>
            <a href="shop.php"><span>02 /</span> Fan merchandise <span aria-hidden="true">↗</span></a>
            <a href="legends.php"><span>03 /</span> The Lakers archive <span aria-hidden="true">↗</span></a>
        </div>
    </nav>

    <section class="ls-merch" id="ls-merch" aria-labelledby="ls-merch-title">
        <div class="ls-wrap">
            <div class="ls-section-top">
                <div>
                    <p class="ls-eyebrow">THE FAN UNIFORM <span>/ 01</span></p>
                    <h2 id="ls-merch-title">Wear the colors.<br><i>Carry the history.</i></h2>
                </div>
                <div class="ls-section-side">
                    <p>From iconic No. 24 jerseys to game-day essentials. Curated for fans of the purple and gold.</p>
                    <a class="ls-text-link" href="shop.php">Shop all merchandise <span aria-hidden="true">↗</span></a>
                </div>
            </div>

            <div class="ls-merch-grid">
                <a class="ls-product ls-product-gold" href="shop.php" aria-label="Shop Kobe Bryant gold jersey">
                    <div class="ls-product-photo"><img src="assets/images/gold-jersey.png" alt="Gold Kobe Bryant number 24 Lakers jersey" loading="lazy"></div>
                    <div class="ls-product-caption"><div><span>CLASSIC / 24</span><strong>The Gold No. 24</strong></div><span class="ls-product-arrow" aria-hidden="true">↗</span></div>
                </a>
                <a class="ls-product ls-product-purple" href="shop.php" aria-label="Shop Kobe Bryant purple jersey">
                    <div class="ls-product-photo"><img src="assets/images/purple-jersey.jpg" alt="Purple Kobe Bryant number 24 Lakers jersey" loading="lazy"></div>
                    <div class="ls-product-caption"><div><span>AWAY / 24</span><strong>The Purple No. 24</strong></div><span class="ls-product-arrow" aria-hidden="true">↗</span></div>
                </a>
                <a class="ls-product ls-product-cap" href="shop.php" aria-label="Shop Lakers gold and purple cap">
                    <div class="ls-product-photo"><img src="assets/images/hat.jpg" alt="Gold and purple Lakers baseball cap" loading="lazy"></div>
                    <div class="ls-product-caption"><div><span>GAME DAY / 01</span><strong>Courtside Essentials</strong></div><span class="ls-product-arrow" aria-hidden="true">↗</span></div>
                </a>
            </div>
        </div>
    </section>

    <section class="ls-archive" id="ls-archive" aria-labelledby="ls-archive-title">
        <div class="ls-wrap">
            <div class="ls-archive-top">
                <div>
                    <p class="ls-eyebrow ls-eyebrow-gold">THE VAULT <span>/ 02</span></p>
                    <h2 id="ls-archive-title">Greatness has<br>an <i>echo.</i></h2>
                </div>
                <div class="ls-archive-intro">
                    <p>Not just scores. The voices, the moments, the legacy. Browse your collection of historic Lakers footage right here.</p>
                    <a class="ls-text-link ls-text-link-light" href="legends.php">Enter the Lakers Legends archive <span aria-hidden="true">↗</span></a>
                </div>
            </div>

            <div class="ls-vault-grid">
                <article class="ls-vault-feature">
                    <div class="ls-video-wrap ls-video-feature">
                        <video id="ls-kobe-video" controls preload="none" playsinline poster="assets/images/home-kobe.jpg" aria-label="Kobe Bryant postgame interview, Job's Not Finished">
                            <source src="assets/media/kobe-jobs-not-finished.mp4" type="video/mp4">
                            Your browser does not support this video.
                        </video>
                    </div>
                    <div class="ls-vault-copy">
                        <span class="ls-vault-index">01 &nbsp; / &nbsp; THE MAMBA MENTALITY</span>
                        <h3>“Job's Not Finished.”</h3>
                        <p>Kobe Bryant's unforgettable 2009 Finals interview.</p>
                    </div>
                </article>
                <div class="ls-vault-secondary">
                    <article class="ls-vault-small">
                        <div class="ls-video-wrap"><video controls preload="none" playsinline poster="assets/images/home-ot.jpg" aria-label="Lakers versus Kings 2002 Western Conference Finals game footage"><source src="assets/media/chick-hearn-middle.mp4" type="video/mp4">Your browser does not support this video.</video></div>
                        <div class="ls-vault-copy"><span class="ls-vault-index">02 / PLAYOFF REWIND</span><h3>The overtime years.</h3><p>Lakers–Kings, Game 7. Live game footage.</p></div>
                    </article>
                    <article class="ls-vault-small">
                        <div class="ls-video-wrap"><video controls preload="none" playsinline poster="assets/images/home-buss.jpg" aria-label="Jerry Buss tribute featuring Kobe Bryant and Magic Johnson"><source src="assets/media/jerry-buss.mp4" type="video/mp4">Your browser does not support this video.</video></div>
                        <div class="ls-vault-copy"><span class="ls-vault-index">03 / THE LAKERS LEGACY</span><h3>Remembering Dr. Buss.</h3><p>A tribute to the man behind an era.</p></div>
                    </article>
                </div>
            </div>
            <p class="ls-vault-footnote">Video playback is optional. The identity of the commentator in the 2002 game excerpt has not been independently verified.</p>
        </div>
    </section>

    <section class="ls-sounds" id="ls-sounds" aria-labelledby="ls-sounds-title">
        <div class="ls-wrap ls-sounds-grid">
            <div class="ls-sounds-heading"><p class="ls-eyebrow">THE SOUND CHECK <span>/ 03</span></p><h2 id="ls-sounds-title">Hear the<br><i>LakeShow.</i></h2><p>One click. A whole arena. Your uploaded game sounds and music, whenever you want them.</p></div>
            <div class="ls-sounds-controls" aria-label="Play Lakers arena effects">
                <button type="button" data-ls-sound="swish"><span>01</span> Net swish <b aria-hidden="true">↗</b></button>
                <button type="button" data-ls-sound="dunk"><span>02</span> Dunk impact <b aria-hidden="true">↗</b></button>
                <button type="button" data-ls-sound="crowd"><span>03</span> Crowd roar <b aria-hidden="true">↗</b></button>
                <button type="button" data-ls-sound="chick"><span>04</span> Game call <b aria-hidden="true">↗</b></button>
                <button type="button" data-ls-music><span>05</span> Arena music <b aria-hidden="true">♫</b></button>
                <div class="ls-sounds-small"><span>ALL SOUNDS ARE OPTIONAL</span><button type="button" data-ls-open-controls>Open audio settings ↗</button></div>
            </div>
        </div>
    </section>

    <section class="ls-endcap" aria-label="Explore the fan store">
        <div class="ls-wrap ls-endcap-row">
            <div><span>THE NEXT CHAPTER STARTS HERE</span><h2>YOUR SEAT.<br>YOUR STORY.</h2></div>
            <div class="ls-endcap-actions"><a href="games.php">Browse demo tickets <span aria-hidden="true">↗</span></a><a href="dashboard.php">Your fan dashboard <span aria-hidden="true">↗</span></a><button type="button" data-ls-celebrate>Celebrate the LakeShow <span aria-hidden="true">✳</span></button></div>
        </div>
    </section>
    <p class="ls-disclaimer">Independent educational fan project. Not affiliated with the Los Angeles Lakers or NBA. All ticket reservations and merchandise purchases are simulated; no real payments are processed.</p>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
</body>
</html>