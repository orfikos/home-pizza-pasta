<?php

declare(strict_types=1);

$pageTitle = $pageTitle
    ?? 'Home Antiparos';

$pageDescription = $pageDescription
    ?? 'Handmade pizza and fresh pasta in Antiparos, Greece.';

$publicCurrentPage = $publicCurrentPage ?? '';

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        <?= htmlspecialchars(
            $pageTitle,
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </title>

    <meta
        name="description"
        content="<?= htmlspecialchars(
            $pageDescription,
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
    >

    <!-- Global public site styles -->
    <link
        rel="stylesheet"
        href="/home-pizza-pasta/public/assets/css/site.css"
    >

    <!-- Page-specific styles -->
    <?php if ($publicCurrentPage === 'reservations'): ?>

        <link
            rel="stylesheet"
            href="/home-pizza-pasta/public/assets/css/reservations.css"
        >

    <?php endif; ?>

</head>

<body>

<?php require __DIR__ . '/nav.php'; ?>