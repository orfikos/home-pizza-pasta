<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\AuthService;
use App\Database;

$pdo = Database::connection();

$auth = new AuthService($pdo);

if (!$auth->check()) {
    header('Location: ../login.php');
    exit;
}


// -----------------------------------------------------------------------------
// Filters
// -----------------------------------------------------------------------------

$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));
$name = trim((string) ($_GET['name'] ?? ''));
$phone = trim((string) ($_GET['phone'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$source = trim((string) ($_GET['source'] ?? ''));


// -----------------------------------------------------------------------------
// Base query
//
// Reservation History is intentionally separate from operational Today /
// Tomorrow / Upcoming views.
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

    WHERE r.reservation_date < CURDATE()
';

$params = [];


// -----------------------------------------------------------------------------
// Optional filters
// -----------------------------------------------------------------------------

if ($dateFrom !== '') {
    $sql .= '
        AND r.reservation_date >= :date_from
    ';

    $params['date_from'] = $dateFrom;
}

if ($dateTo !== '') {
    $sql .= '
        AND r.reservation_date <= :date_to
    ';

    $params['date_to'] = $dateTo;
}

if ($name !== '') {
    $sql .= '
        AND r.customer_name LIKE :name
    ';

    $params['name'] = '%' . $name . '%';
}

if ($phone !== '') {
    $sql .= '
        AND r.phone LIKE :phone
    ';

    $params['phone'] = '%' . $phone . '%';
}

$allowedStatuses = [
    'confirmed',
    'arrived',
    'completed',
    'cancelled',
    'no_show',
];

if (
    $status !== ''
    && in_array($status, $allowedStatuses, true)
) {
    $sql .= '
        AND r.status = :status
    ';

    $params['status'] = $status;
}

$allowedSources = [
    'website',
    'phone',
    'manual',
    'walk_in',
];

if (
    $source !== ''
    && in_array($source, $allowedSources, true)
) {
    $sql .= '
        AND r.source = :source
    ';

    $params['source'] = $source;
}


// -----------------------------------------------------------------------------
// Grouping / order
// -----------------------------------------------------------------------------

$sql .= '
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
        r.reservation_date DESC,
        r.reservation_time DESC
';

$statement = $pdo->prepare($sql);

$statement->execute($params);

$reservations = $statement->fetchAll();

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
        Reservation History — Home Pizza & Pasta
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css"
    >

</head>

<body>

<main class="admin-main admin-main--wide">

    <h1>
        Reservation History
    </h1>

    <p>
        Past reservations and historical booking records.
    </p>

    <?php

    $adminCurrentPage = 'history';

    require dirname(__DIR__) . '/partials/nav.php';

    ?>

    <form
        method="get"
        class="filters"
    >

        <div class="form-group">

            <label for="date-from">
                From
            </label>

            <input
                type="date"
                id="date-from"
                name="date_from"
                value="<?= htmlspecialchars(
                    $dateFrom,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

        </div>


        <div class="form-group">

            <label for="date-to">
                To
            </label>

            <input
                type="date"
                id="date-to"
                name="date_to"
                value="<?= htmlspecialchars(
                    $dateTo,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

        </div>


        <div class="form-group">

            <label for="name">
                Customer Name
            </label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= htmlspecialchars(
                    $name,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

        </div>


        <div class="form-group">

            <label for="phone">
                Phone
            </label>

            <input
                type="text"
                id="phone"
                name="phone"
                value="<?= htmlspecialchars(
                    $phone,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

        </div>


        <div class="form-group">

            <label for="status">
                Status
            </label>

            <select
                id="status"
                name="status"
            >

                <option value="">
                    All
                </option>

                <?php
                $statusLabels = [
                    'confirmed' => 'Confirmed',
                    'arrived' => 'Arrived',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
                    'no_show' => 'No-show',
                ];
                ?>

                <?php foreach (
                    $statusLabels
                    as $value => $label
                ): ?>

                    <option
                        value="<?= htmlspecialchars(
                            $value,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        <?= $status === $value
                            ? 'selected'
                            : '' ?>
                    >
                        <?= htmlspecialchars(
                            $label,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="form-group">

            <label for="source">
                Source
            </label>

            <select
                id="source"
                name="source"
            >

                <option value="">
                    All
                </option>

                <?php
                $sourceLabels = [
                    'website' => 'Website',
                    'phone' => 'Phone',
                    'manual' => 'Manual',
                    'walk_in' => 'Walk-in',
                ];
                ?>

                <?php foreach (
                    $sourceLabels
                    as $value => $label
                ): ?>

                    <option
                        value="<?= htmlspecialchars(
                            $value,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        <?= $source === $value
                            ? 'selected'
                            : '' ?>
                    >
                        <?= htmlspecialchars(
                            $label,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="filter-actions">

            <button type="submit">
                Filter
            </button>

            <a href="history.php">
                Clear
            </a>

        </div>

    </form>


    <?php if (!$reservations): ?>

        <div class="empty-state">
            No past reservations match these filters.
        </div>

    <?php else: ?>

        <div class="history-list">

            <?php foreach ($reservations as $reservation): ?>

                <article class="reservation-card">

                    <div class="reservation-header">

                        <div>

                            <div class="reservation-time">

                                <?= htmlspecialchars(
                                    substr(
                                        $reservation[
                                            'reservation_time'
                                        ],
                                        0,
                                        5
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </div>

                            <strong>
                                <?= htmlspecialchars(
                                    $reservation[
                                        'customer_name'
                                    ],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>

                        </div>


                        <span class="status">

                            <?= htmlspecialchars(
                                ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $reservation[
                                            'status'
                                        ]
                                    )
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </span>

                    </div>


                    <div class="reservation-details">

                        <div>
                            <strong>Date:</strong>
                            <?= htmlspecialchars(
                                $reservation[
                                    'reservation_date'
                                ],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                        <div>
                            <strong>Guests:</strong>
                            <?= (int) $reservation[
                                'guest_count'
                            ] ?>
                        </div>

                        <div>
                            <strong>Table:</strong>
                            <?= htmlspecialchars(
                                $reservation[
                                    'assigned_tables'
                                ] ?? 'Not assigned',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                        <div>
                            <strong>Phone:</strong>
                            <?= htmlspecialchars(
                                $reservation['phone'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                        <div>
                            <strong>Source:</strong>
                            <?= htmlspecialchars(
                                ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $reservation[
                                            'source'
                                        ]
                                    )
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                        <div>
                            <strong>Booking:</strong>
                            <?= htmlspecialchars(
                                $reservation[
                                    'booking_reference'
                                ],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>

                    </div>


                    <?php if (
                        !empty($reservation['notes'])
                    ): ?>

                        <div class="reservation-notes">

                            <strong>Notes:</strong>

                            <?= htmlspecialchars(
                                $reservation['notes'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </div>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>

</html>