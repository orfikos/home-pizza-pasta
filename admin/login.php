<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

use App\AuthService;
use App\Database;
use App\CsrfService;

$auth = new AuthService(Database::connection());

if ($auth->check()) {
    header('Location: index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!CsrfService::validate($_POST['_csrf'] ?? null)) {
        $error = 'Invalid request. Please try again.';
    } else {

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Please enter your email and password.';
        } elseif ($auth->login($email, $password)) {
            CsrfService::regenerate();

            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <link
        rel="stylesheet"
        href="/home-pizza-pasta/admin/assets/css/admin.css"
    >

    <title>Admin Login — Home Pizza & Pasta</title>
</head>

<body class="admin-login-page">

    <main class="admin-login-card">

        <p class="admin-login-brand">
            Home Pizza & Pasta — Antiparos
        </p>

        <h1>Admin Login</h1>

        <p class="admin-login-subtitle">
            Sign in to manage reservations.
        </p>

        <?php if (!empty($error)): ?>
            <div class="admin-login-error">
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>
        <?php endif; ?>

        <form
            method="post"
            class="admin-login-form"
        >

            <input
                type="hidden"
                name="_csrf"
                value="<?= htmlspecialchars(
                    CsrfService::token(),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <div class="admin-login-field">
                <label for="email">Email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="admin-login-field">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button
                type="submit"
                class="admin-login-button"
            >
                Login
            </button>

        </form>

    </main>

</body>
</html>