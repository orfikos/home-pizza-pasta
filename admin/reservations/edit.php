<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\AuthService;
use App\AvailabilityService;
use App\CsrfService;
use App\Database;
use App\ReservationRulesService;
use App\ReservationService;
use App\TableAllocator;


$pdo = Database::connection();

$auth = new AuthService($pdo);

if (!$auth->check()) {
    header('Location: ../login.php');
    exit;
}

// -----------------------------------------------------------------------------
// Reservation services
//
// Editing a reservation uses the same proven availability and table-allocation
// engine as reservation creation. The ReservationService performs the final
// availability check and table reassignment inside a database transaction.
// -----------------------------------------------------------------------------

$rulesService = new ReservationRulesService($pdo);

$tableAllocator = new TableAllocator($pdo);

$availabilityService = new AvailabilityService(
    $pdo,
    $rulesService,
    $tableAllocator
);

$reservationService = new ReservationService(
    $pdo,
    $availabilityService
);

$error = null;

$reservationId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (int) ($_POST['reservation_id'] ?? 0)
    : (int) ($_GET['id'] ?? 0);

if ($reservationId < 1) {
    http_response_code(400);
    exit('Invalid reservation ID.');
}

/*
 * Load the reservation and its currently assigned tables.
 */
$statement = $pdo->prepare(
    '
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

    WHERE r.id = :id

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
    '
);

$statement->execute([
    'id' => $reservationId,
]);

$reservation = $statement->fetch();

if (!$reservation) {
    http_response_code(404);
    exit('Reservation not found.');
}

// -----------------------------------------------------------------------------
// Save edited reservation
// -----------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!CsrfService::validate($_POST['_csrf'] ?? null)) {

        $error = 'Invalid request. Please try again.';

    } else {

        /*
         * Keep the submitted values available so that, if validation or table
         * availability fails, the owner does not lose everything they entered.
         */
        $submitted = [
            'reservation_date' =>
                trim((string) ($_POST['date'] ?? '')),

            'reservation_time' =>
                trim((string) ($_POST['time'] ?? '')),

            'guest_count' =>
                (int) ($_POST['guest_count'] ?? 0),

            'customer_name' =>
                trim((string) ($_POST['customer_name'] ?? '')),

            'phone' =>
                trim((string) ($_POST['phone'] ?? '')),

            'email' =>
                trim((string) ($_POST['email'] ?? '')),

            'notes' =>
                trim((string) ($_POST['notes'] ?? '')),
        ];

        try {

            $reservationService->updateReservation(
                $reservationId,
                [
                    'date' =>
                        $submitted['reservation_date'],

                    'time' =>
                        $submitted['reservation_time'],

                    'guest_count' =>
                        $submitted['guest_count'],

                    'customer_name' =>
                        $submitted['customer_name'],

                    'phone' =>
                        $submitted['phone'],

                    'email' =>
                        $submitted['email'],

                    'notes' =>
                        $submitted['notes'],
                ]
            );

            /*
             * Post/Redirect/Get:
             *
             * Prevents accidental duplicate submission if the owner refreshes
             * the browser after successfully saving the reservation.
             */
            header(
                'Location: edit.php?id='
                . $reservationId
                . '&updated=1'
            );

            exit;

        } catch (RuntimeException $exception) {

            $error = $exception->getMessage();

            /*
             * Replace the displayed editable values with what the owner
             * submitted, while preserving read-only metadata such as booking
             * reference, source and current table.
             */
            $reservation = array_merge(
                $reservation,
                $submitted
            );

        } catch (Throwable $exception) {

            $appDebug = filter_var(
                $_ENV['APP_DEBUG'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            $error = $appDebug
                ? $exception->getMessage()
                : 'The reservation could not be updated.';

            $reservation = array_merge(
                $reservation,
                $submitted
            );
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

    <title>
        Edit Reservation — Home Pizza & Pasta
    </title>

    <link rel="stylesheet" href="../assets/css/admin.css">

</head>

<body>

<main class="admin-main admin-main--form">

    <a
        href="index.php"
        class="back-link"
    >
        ← Back to Reservations
    </a>

    <h1>
        Edit Reservation
    </h1>

    <div class="meta">

        <p>
            <strong>Booking:</strong>
            <?= htmlspecialchars(
                $reservation['booking_reference'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <p>
            <strong>Current table:</strong>
            <?= htmlspecialchars(
                $reservation['assigned_tables']
                    ?? 'Not assigned',
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <p>
            <strong>Source:</strong>
            <?= htmlspecialchars(
                ucfirst($reservation['source']),
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

    </div>

    <?php if (isset($_GET['updated'])): ?>

        <div class="success-message">
            Reservation updated successfully.
        </div>

    <?php endif; ?>


    <?php if ($error !== null): ?>

        <div
            class="error-message"
            role="alert"
        >
            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

    <?php endif; ?>

    <form
        method="post"
        class="reservation-form"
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

        <div class="form-row">

            <div class="form-group">

                <label for="date">
                    Date
                </label>

                <input
                    type="date"
                    id="date"
                    name="date"
                    value="<?= htmlspecialchars(
                        $reservation['reservation_date'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

            <div class="form-group">

                <label for="time">
                    Time
                </label>

                <input
                    type="time"
                    id="time"
                    name="time"
                    value="<?= htmlspecialchars(
                        substr(
                            $reservation['reservation_time'],
                            0,
                            5
                        ),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

        </div>


        <div class="form-group">

            <label for="guest-count">
                Guests
            </label>

            <input
                type="number"
                id="guest-count"
                name="guest_count"
                min="1"
                value="<?= (int) $reservation['guest_count'] ?>"
            >

        </div>


        <div class="form-group">

            <label for="customer-name">
                Customer Name
            </label>

            <input
                type="text"
                id="customer-name"
                name="customer_name"
                value="<?= htmlspecialchars(
                    $reservation['customer_name'],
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
                type="tel"
                id="phone"
                name="phone"
                value="<?= htmlspecialchars(
                    $reservation['phone'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

        </div>


        <div class="form-group">

            <label for="email">
                Email
            </label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars(
                    $reservation['email'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

        </div>


        <div class="form-group">

            <label for="notes">
                Notes
            </label>

            <textarea
                id="notes"
                name="notes"
            ><?= htmlspecialchars(
                $reservation['notes'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            ) ?></textarea>

        </div>


        <div class="form-group">

            <label for="status">
                Status
            </label>

            <select id="status">

                <?php
                $statuses = [
                    'confirmed' => 'Confirmed',
                    'arrived' => 'Arrived',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
                    'no_show' => 'No-show',
                ];
                ?>

                <?php foreach ($statuses as $value => $label): ?>

                    <option
                        value="<?= htmlspecialchars(
                            $value,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        <?= $reservation['status'] === $value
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

        <button
            type="submit"
            class="save-button"
        >
            Save Changes
        </button>

    </form>

</main>

</body>

</html>