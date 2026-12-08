<?php

declare(strict_types=1);

require_once __DIR__ . "/includes/session.php";
require_once __DIR__ . "/includes/db.php";

header("Cache-Control: no-store");

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$errors = [];
$name = "";
$email = "";

if (empty($_SESSION["register_csrf"])) {
    $_SESSION["register_csrf"] = bin2hex(random_bytes(32));
}

$_SESSION["register_attempts"] = array_values(
    array_filter(
        $_SESSION["register_attempts"] ?? [],
        static fn($time) => $time > time() - 300
    )
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";
    $nameInput = $_POST["name"] ?? "";
    $emailInput = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    $name = is_string($nameInput) ? trim($nameInput) : "";
    $email = is_string($emailInput) ? trim($emailInput) : "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["register_csrf"], $token)
    ) {
        $errors[] = "Invalid request. Please try again.";

    } elseif (count($_SESSION["register_attempts"]) >= 5) {

        $errors[] = "Too many attempts. Try again in 5 minutes.";

    } else {

        $_SESSION["register_attempts"][] = time();

        if (
            !mb_check_encoding($name, "UTF-8") ||
            mb_strlen($name, "UTF-8") < 2 ||
            mb_strlen($name, "UTF-8") > 100
        ) {
            $errors[] = "Enter a name between 2 and 100 characters.";
        }

        if (
            strlen($email) > 254 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $errors[] = "Enter a valid email address.";
        }

        if (
            !is_string($password) ||
            !mb_check_encoding($password, "UTF-8") ||
            mb_strlen($password, "UTF-8") < 12 ||
            strlen($password) > 72 ||
            strpos($password, "\0") !== false
        ) {
            $errors[] = "Use a password of at least 12 characters and no more than 72 bytes.";
        }

        if (
            !is_string($confirmPassword) ||
            $password !== $confirmPassword
        ) {
            $errors[] = "The passwords do not match.";
        }

        if (!$errors) {

            try {

                $checkStatement = $pdo->prepare(
                    "SELECT user_id FROM users
                     WHERE email = :email"
                );

                $checkStatement->execute([
                    "email" => $email
                ]);

                if ($checkStatement->fetch()) {

                    $errors[] = "Unable to create account with that email.";

                } else {

                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $insertStatement = $pdo->prepare(
                        "INSERT INTO users (
                            name,
                            email,
                            password_hash
                        )
                        VALUES (
                            :name,
                            :email,
                            :password_hash
                        )"
                    );

                    $insertStatement->execute([
                        "name" => $name,
                        "email" => $email,
                        "password_hash" => $passwordHash
                    ]);

                    unset($_SESSION["register_csrf"]);

                    header("Location: login.php?registered=1");
                    exit;
                }

            } catch (PDOException $exception) {

                error_log("Registration database operation failed.");

                $errors[] = "Unable to create account. Please try again.";
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Create Account | Lakers Fan Store</title>

    <link rel="stylesheet"
          href="assets/css/style.css?v=100">

</head>

<body class="login-page">

<?php require __DIR__ . "/includes/header.php"; ?>

<main class="form-page">

    <section class="form-card">

        <img
            class="auth-logo lakers-auth-logo"
            src="assets/images/lakers-logo.png"
            alt="Los Angeles Lakers"
        >

        <p class="eyebrow">JOIN LAKERS FAN STORE</p>

        <h1>Create your account</h1>

        <p>
            This is an educational demo.
            Please use a test email and a unique demo password.
        </p>

        <?php if ($errors): ?>

            <div class="alert alert-error" role="alert">

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li>
                            <?= htmlspecialchars(
                                $error,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <form id="registrationForm"
              method="post"
              action="register.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION["register_csrf"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
            >

            <div class="form-group">

                <label for="name">Full name</label>

                <input
                    id="name"
                    name="name"
                    type="text"
                    minlength="2"
                    maxlength="100"
                    value="<?= htmlspecialchars(
                        $name,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    autocomplete="name"
                    required
                >

            </div>

            <div class="form-group">

                <label for="email">Email address</label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    maxlength="254"
                    value="<?= htmlspecialchars(
                        $email,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    autocomplete="email"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    minlength="12"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >

                <small>Use at least 12 characters.</small>

            </div>

            <div class="form-group">

                <label for="confirmPassword">
                    Confirm password
                </label>

                <input
                    id="confirmPassword"
                    name="confirm_password"
                    type="password"
                    minlength="12"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >

            </div>

            <button class="button full-width" type="submit">
                Create Account
            </button>

        </form>

        <p class="form-link">
            Already registered?
            <a href="login.php">Log in</a>
        </p>

    </section>

</main>

<?php require __DIR__ . "/includes/footer.php"; ?>

</body>
</html>
