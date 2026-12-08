<?php

declare(strict_types=1);

require_once __DIR__ . "/session.php";

?>
<header class="site-header">
    <div class="nav-wrap">

        <a class="brand" href="index.php">
            <span>Lakers Fan Store</span>
        </a>

        <nav class="main-nav" aria-label="Main navigation">

            <?php if (isset($_SESSION["user_id"])): ?>

                <a href="index.php">Home</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="games.php">Tickets</a>
                <a href="nba-live.php">NBA Live &amp; Standings</a>
                <a href="nba-players.php">NBA Players</a>
                <a href="nba-game-stats.php">Game Stats</a>
                <a href="tickets.php">My Tickets</a>
                <a href="shop.php">Shop</a>
                <a href="orders.php">My Orders</a>
                <a href="legends.php">🏆 Lakers Legends</a>
                <a href="logout.php">Log Out</a>

            <?php else: ?>

                <a href="index.php">Home</a>
                <a href="legends.php">🏆 Lakers Legends</a>
                <a href="nba-live.php">NBA Live &amp; Standings</a>
                <a href="nba-players.php">NBA Players</a>
                <a href="nba-game-stats.php">Game Stats</a>
                <a href="login.php">Log In</a>
                <a class="nav-button" href="register.php">
                    Create Account
                </a>

            <?php endif; ?>

        </nav>

    </div>
</header>
