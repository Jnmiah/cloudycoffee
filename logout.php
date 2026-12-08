<?php

declare(strict_types=1);

require_once __DIR__ . "/includes/session.php";
require_once __DIR__ . "/includes/csrf.php";

header("Cache-Control: no-store");

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!csrfIsValid($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("Invalid security token.");
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {

        $params = session_get_cookie_params();

        setcookie(session_name(), "", [
            "expires" => time() - 42000,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => "Lax"
        ]);
    }

    session_destroy();

    header("Location: login.php", true, 303);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    exit("Method not allowed.");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Log Out | Lakers Fan Store</title>

    <link rel="stylesheet"
          href="assets/css/style.css?v=100">
</head>

<body class="login-page">

<main class="form-page">

    <section class="form-card">

        <img
            class="auth-logo lakers-auth-logo"
            src="assets/images/lakers-logo.png"
            alt="Los Angeles Lakers"
        >

        <p class="eyebrow">LAKESHOW FOREVER</p>

        <h1>Log out?</h1>

        <p>Are you sure you want to log out?</p>

        <form method="post" action="logout.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    csrfToken(),
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
            >

            <button class="button full-width"
                    type="submit">
                Log Out
            </button>

        </form>

        <p class="form-link">
            <a href="dashboard.php">Cancel</a>
        </p>

    </section>

</main>

</body>
</html>
