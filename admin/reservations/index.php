<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\AuthService;
use App\Database;
use App\CsrfService;

$pdo = Database::connection();

$auth = new AuthService($pdo);

if (!$auth->check()) {
    header('Location: ../login.php');
    exit;
}

$today = new DateTimeImmutable('today');
$tomorrow = $today->modify('+1 day');

$view = $_GET['view'] ?? 'today';

$allowedViews = [
    'today',
    'tomorrow',
    'upcoming',
];

if (!in_array($view, $allowedViews, true)) {
    $view = 'today';
}


// -----------------------------------------------------------------------------
// Determine date filtering
// -----------------------------------------------------------------------------

$whereSql = '';
$parameters = [];

switch ($view) {

    case 'tomorrow':

        $whereSql = '
            r.reservation_date = :reservation_date
        ';

        $parameters['reservation_date'] =
            $tomorrow->format('Y-m-d');

        break;


    case 'upcoming':

        $whereSql = '
            r.reservation_date > :today
        ';

        $parameters['today'] =
            $today->format('Y-m-d');

        break;


    case 'today':
    default:

        $whereSql = '
            r.reservation_date = :reservation_date
        ';

        $parameters['reservation_date'] =
            $today->format('Y-m-d');

        break;
}


// -----------------------------------------------------------------------------
// Load reservations with assigned table names
//
// GROUP_CONCAT is used because one reservation may occupy one or multiple
// physical tables.
// -----------------------------------------------------------------------------

$sql = '
    SELECT
        r.id,
        r.booking_reference,
        r.reservation_date,
        r.reservation_time,
        r.reservation_end,
        r.guest_count,
        r.customer_name,
        r.phone,
        r.email,
        r.notes,
        r.status,
        r.source,

        GROUP_CONCAT(
            t.name
            ORDER BY t.id
            SEPARATOR \' + \'
        ) AS assigned_tables

    FROM reservations r

    LEFT JOIN reservation_tables rt
        ON rt.reservation_id = r.id

    LEFT JOIN restaurant_tables t
        ON t.id = rt.table_id

    WHERE ' . $whereSql . '

    GROUP BY
        r.id,
        r.booking_reference,
        r.reservation_date,
        r.reservation_time,
        r.reservation_end,
        r.guest_count,
        r.customer_name,
        r.phone,
        r.email,
        r.notes,
        r.status,
        r.source

    ORDER BY
        r.reservation_date ASC,
        r.reservation_time ASC,
        r.id ASC
';

$statement = $pdo->prepare($sql);
$statement->execute($parameters);

$reservations = $statement->fetchAll();


// -----------------------------------------------------------------------------
// Dashboard statistics
// -----------------------------------------------------------------------------

$totalReservations = count($reservations);

$totalGuests = array_sum(
    array_map(
        static fn(array $reservation): int =>
            (int) $reservation['guest_count'],
        $reservations
    )
);

$pageTitle = match ($view) {
    'tomorrow' => 'Tomorrow',
    'upcoming' => 'Upcoming',
    default => 'Today',
};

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
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        Reservations — Home Pizza & Pasta
    </title>

    <link rel="stylesheet" href="../assets/css/admin.css">

</head>

<body>

<main class="admin-main admin-main--reservations">

    <header>
        <h1>
            <?= htmlspecialchars(
                $pageTitle,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
            Reservations
        </h1>

        <p>
            Home Pizza & Pasta — Admin
        </p>
    </header>


    <?php

    $adminCurrentPage = $view;

    require dirname(__DIR__) . '/partials/nav.php';

    ?>


    <section class="stats">

        <div class="stat-card">
            <strong>Reservations</strong>

            <div>
                <?= $totalReservations ?>
            </div>
        </div>


        <div class="stat-card">
            <strong>Reserved Guests</strong>

            <div>
                <?= $totalGuests ?>
            </div>
        </div>

    </section>


    <section class="reservation-list">

        <?php if ($reservations === []): ?>

            <div class="empty-state">
                No reservations scheduled for this view.
            </div>

        <?php else: ?>

            <?php foreach ($reservations as $reservation): ?>

                <article class="reservation-card">

                    <div class="reservation-top">

                        <div>

                            <div class="reservation-time">
                                <?= htmlspecialchars(
                                    substr(
                                        $reservation['reservation_time'],
                                        0,
                                        5
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </div>

                            <div class="reservation-name">
                                <?= htmlspecialchars(
                                    $reservation['customer_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </div>

                        </div>


                        <span class="status">
                            <?= htmlspecialchars(
                                str_replace(
                                    '_',
                                    ' ',
                                    $reservation['status']
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </span>

                        <form
                            method="post"
                            action="update-status.php"
                            class="status-form"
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

                            <input
                                type="hidden"
                                name="reservation_id"
                                value="<?= (int) $reservation['id'] ?>"
                            >

                            <input
                                type="hidden"
                                name="return_view"
                                value="<?= htmlspecialchars(
                                    $view,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >

                            <label>
                                Change status

                                <select name="status">

                                    <option
                                        value="confirmed"
                                        <?= $reservation['status'] === 'confirmed'
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        Confirmed
                                    </option>

                                    <option
                                        value="arrived"
                                        <?= $reservation['status'] === 'arrived'
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        Arrived
                                    </option>

                                    <option
                                        value="completed"
                                        <?= $reservation['status'] === 'completed'
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        Completed
                                    </option>

                                    <option
                                        value="cancelled"
                                        <?= $reservation['status'] === 'cancelled'
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        Cancelled
                                    </option>

                                    <option
                                        value="no_show"
                                        <?= $reservation['status'] === 'no_show'
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        No-show
                                    </option>

                                </select>
                            </label>

                            <button type="submit">
                                Update
                            </button>

                            <a
                                href="edit.php?id=<?= (int) $reservation['id'] ?>"
                                class="button"
                            >
                                Edit
                            </a>

                        </form>

                    </div>


                    <div class="reservation-meta">

                        <div>
                            <strong>Guests:</strong>
                            <?= (int) $reservation['guest_count'] ?>
                        </div>


                        <div>
                            <strong>Table:</strong>

                            <?= htmlspecialchars(
                                $reservation['assigned_tables']
                                    ?? 'Not assigned',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>


                        <div>
                            <strong>Phone:</strong>

                            <a
                                href="tel:<?= htmlspecialchars(
                                    $reservation['phone'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >
                                <?= htmlspecialchars(
                                    $reservation['phone'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </a>
                        </div>


                        <div>
                            <strong>Source:</strong>

                            <?= htmlspecialchars(
                                ucfirst($reservation['source']),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>


                        <?php if ($view === 'upcoming'): ?>

                            <div>
                                <strong>Date:</strong>

                                <?= htmlspecialchars(
                                    $reservation['reservation_date'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </div>

                        <?php endif; ?>

                    </div>


                    <?php if (!empty($reservation['notes'])): ?>

                        <div class="notes">

                            <strong>Notes:</strong>

                            <?= nl2br(
                                htmlspecialchars(
                                    $reservation['notes'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                )
                            ) ?>

                        </div>

                    <?php endif; ?>


                    <p>
                        <small>
                            Booking:
                            <?= htmlspecialchars(
                                $reservation['booking_reference'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </small>
                    </p>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

</body>
</html>