<?php

declare(strict_types=1);

/*
 * Shared navigation for the Home Pizza & Pasta admin panel.
 *
 * $adminCurrentPage can optionally be defined by the page
 * before including this partial.
 */

$adminCurrentPage = $adminCurrentPage ?? '';

?>

<nav class="admin-nav" aria-label="Admin navigation">

    <a
        href="/home-pizza-pasta/admin/reservations/index.php?view=today"
        <?= $adminCurrentPage === 'today'
            ? 'aria-current="page"'
            : '' ?>
    >
        Today
    </a>

    <a
        href="/home-pizza-pasta/admin/reservations/index.php?view=tomorrow"
        <?= $adminCurrentPage === 'tomorrow'
            ? 'aria-current="page"'
            : '' ?>
    >
        Tomorrow
    </a>

    <a
        href="/home-pizza-pasta/admin/reservations/index.php?view=upcoming"
        <?= $adminCurrentPage === 'upcoming'
            ? 'aria-current="page"'
            : '' ?>
    >
        Upcoming
    </a>

    <a
        href="/home-pizza-pasta/admin/reservations/history.php"
        <?= $adminCurrentPage === 'history'
            ? 'aria-current="page"'
            : '' ?>
    >
        History
    </a>

    <a
        href="/home-pizza-pasta/admin/reservations/settings.php"
        <?= $adminCurrentPage === 'settings'
            ? 'aria-current="page"'
            : '' ?>
    >
        Settings
    </a>

    <a
        href="/home-pizza-pasta/admin/reservations/create.php"
        <?= $adminCurrentPage === 'add-reservation'
            ? 'aria-current="page"'
            : '' ?>
    >
        + Add Reservation
    </a>

    <form
        method="post"
        action="/home-pizza-pasta/admin/logout.php"
        class="admin-nav-logout"
    >
        <input
            type="hidden"
            name="_csrf"
            value="<?= htmlspecialchars(
                \App\CsrfService::token(),
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <button type="submit">
            Logout
        </button>
    </form>

</nav>