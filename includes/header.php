<?php require_once __DIR__ . '/session.php'; ?>
<header class="site-header"><div class="nav-wrap">
<a class="brand" href="index.php"><img src="assets/images/logo.svg" alt=""><span>Cloudy Coffee <small>SHOP</small></span></a>
<nav class="main-nav" aria-label="Main navigation"><a href="index.php">Home</a><a href="shop.php">Menu</a>
<?php if (isset($_SESSION['user_id'])): ?>
<a href="dashboard.php">Account</a><a href="orders.php">My Orders</a><a href="logout.php">Log Out</a>
<?php else: ?><a href="login.php">Log In</a><a class="button" href="register.php">Create Account</a><?php endif; ?>
</nav></div></header>
