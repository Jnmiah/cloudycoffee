<?php

declare(strict_types=1);

require_once __DIR__ . "/includes/session.php";
require_once __DIR__ . "/includes/db.php";

header("Cache-Control: no-store");

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$email = "";

if (empty($_SESSION["login_csrf"])) {
    $_SESSION["login_csrf"] = bin2hex(random_bytes(32));
}

// Reserve an attempt before verifying credentials. A database lock prevents
// concurrent requests from exceeding the limit for the same IP address.
function reserveLoginAttempt(PDO $pdo, string $ip): bool
{
    $lockName = 'ls_login_' . substr(hash('sha256', $ip), 0, 48);
    $lock = $pdo->prepare('SELECT GET_LOCK(:lock_name, 3)');
    $lock->execute(['lock_name' => $lockName]);
    if ((int) $lock->fetchColumn() !== 1) {
        throw new RuntimeException('Login limiter unavailable.');
    }
    $lock->closeCursor();

    try {
        // Keep only recent attempt records for this IP.
        $cleanup = $pdo->prepare(
            'DELETE FROM login_attempts
             WHERE ip_address = :ip
             AND attempted_at <= CURRENT_TIMESTAMP - INTERVAL 5 MINUTE'
        );
        $cleanup->execute(['ip' => $ip]);

        $count = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = :ip
             AND attempted_at > CURRENT_TIMESTAMP - INTERVAL 5 MINUTE'
        );
        $count->execute(['ip' => $ip]);
        if ((int) $count->fetchColumn() >= 5) {
            return false;
        }

        $insert = $pdo->prepare(
            'INSERT INTO login_attempts (ip_address) VALUES (:ip)'
        );
        $insert->execute(['ip' => $ip]);
        return true;
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
        $release->execute(['lock_name' => $lockName]);
        $release->closeCursor();
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $emailInput = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $email = is_string($emailInput) ? trim($emailInput) : "";

    if (!is_string($token) ||
        !hash_equals($_SESSION["login_csrf"], $token)) {
        $error = "Invalid request. Please try again.";
    } else {
        try {
            // Use the server's client address, not user-supplied proxy headers.
            $ip = $_SERVER["REMOTE_ADDR"] ?? "";
            if (!is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
                throw new RuntimeException('Client address unavailable.');
            }
            $ip = inet_ntop(inet_pton($ip));

            if (!reserveLoginAttempt($pdo, $ip)) {
                http_response_code(429);
                header("Retry-After: 300");
                $error = "Too many login attempts. Try again in 5 minutes.";
            } elseif (
                strlen($email) > 254 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                !is_string($password) ||
                strlen($password) > 4096 ||
                strpos($password, "\0") !== false
            ) {
                $error = "Incorrect email or password.";
            } else {
                $statement = $pdo->prepare(
                    "SELECT user_id, name, email, password_hash
                     FROM users WHERE email = :email"
                );
                $statement->execute(["email" => $email]);
                $user = $statement->fetch();

                if ($user && password_verify($password, $user["password_hash"])) {
                    if (session_regenerate_id(true)) {
                        $_SESSION = [
                            "user_id" => (int) $user["user_id"],
                            "user_name" => $user["name"]
                        ];
                        header("Location: dashboard.php", true, 303);
                        exit;
                    }
                    $error = "Unable to log in. Please try again.";
                } else {
                    $error = "Incorrect email or password.";
                }
            }
        } catch (PDOException | RuntimeException $exception) {
            error_log("Lakers Fan Store: Login operation unavailable.");
            http_response_code(503);
            $error = "Login temporarily unavailable. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In | Lakers Fan Store</title>
    <link rel="stylesheet" href="assets/css/style.css?v=100">
</head>
<body class="login-page">

<?php require __DIR__ . "/includes/header.php"; ?>

<main class="form-page">
    <section class="form-card">
        <img class="auth-logo lakers-auth-logo"
             src="assets/images/lakers-logo.png"
             alt="Los Angeles Lakers">
        <p class="eyebrow">Welcome back</p>
        <h1>Log in</h1>

        <?php if (isset($_GET["registered"])): ?>
            <div class="alert alert-success">
                Account created. You can log in now.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION["login_csrf"], ENT_QUOTES, "UTF-8") ?>">
            <div class="form-group">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email"
                       value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?>"
                       autocomplete="email" maxlength="254" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" name="password" type="password"
                       autocomplete="current-password" required>
            </div>
            <button class="button full-width" type="submit">Log In</button>
        </form>
        <p class="form-link">Need an account? <a href="register.php">Register</a></p>
    </section>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>

</body>
</html>