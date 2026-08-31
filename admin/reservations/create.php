<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\AuthService;
use App\AvailabilityService;
use App\Database;
use App\ReservationRulesService;
use App\ReservationService;
use App\TableAllocator;
use App\CsrfService;

$pdo = Database::connection();


// -----------------------------------------------------------------------------
// Authentication
//
// This page is part of the private administration area.
// Never allow unauthenticated visitors to create staff reservations.
// -----------------------------------------------------------------------------

$auth = new AuthService($pdo);

if (!$auth->check()) {
    header('Location: ../login.php');
    exit;
}


// -----------------------------------------------------------------------------
// Services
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


// -----------------------------------------------------------------------------
// Default form values
// -----------------------------------------------------------------------------

$today = new DateTimeImmutable('today');

$form = [
    'date' => $today->format('Y-m-d'),
    'time' => '',
    'guest_count' => '',
    'customer_name' => '',
    'phone' => '',
    'email' => '',
    'notes' => '',
    'source' => 'phone',
];

$error = null;


// -----------------------------------------------------------------------------
// Form submission
// -----------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!CsrfService::validate($_POST['_csrf'] ?? null)) {
        $error = 'Invalid request. Please try again.';
    } else {

        /*
        * Preserve submitted values so the owner does not have to re-enter
        * everything if validation or availability fails.
        */
        $form = [
            'date' => trim((string) ($_POST['date'] ?? '')),
            'time' => trim((string) ($_POST['time'] ?? '')),
            'guest_count' => trim((string) ($_POST['guest_count'] ?? '')),
            'customer_name' => trim((string) ($_POST['customer_name'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'source' => trim((string) ($_POST['source'] ?? 'phone')),
        ];

        try {

            // ---------------------------------------------------------------------
            // Create staff reservation
            //
            // ReservationService performs the final table availability check and
            // persists both the reservation and its table assignment inside the
            // same database transaction.
            // ---------------------------------------------------------------------

            $reservation = $reservationService->createManual([
                'date' => $form['date'],
                'time' => $form['time'],
                'guest_count' => (int) $form['guest_count'],
                'customer_name' => $form['customer_name'],
                'phone' => $form['phone'],
                'email' => $form['email'],
                'notes' => $form['notes'],
                'source' => $form['source'],
            ]);

            /*
            * Redirect after a successful POST.
            *
            * This prevents accidental duplicate reservations if the owner
            * refreshes the page after submitting the form.
            */
            header(
                'Location: index.php?view=today&created='
                . urlencode($reservation['booking_reference'])
            );

            exit;

        } catch (RuntimeException $exception) {

            /*
            * Business/validation errors are safe to display to the administrator.
            *
            * Examples:
            * - Missing customer name
            * - Invalid email
            * - No suitable table available
            */
            $error = $exception->getMessage();

        } catch (Throwable $exception) {

            /*
            * Never expose database or internal PHP errors in production.
            */
            $appDebug = filter_var(
                $_ENV['APP_DEBUG'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            $error = $appDebug
                ? $exception->getMessage()
                : 'The reservation could not be created.';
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
        Add Reservation — Home Pizza & Pasta
    </title>

    <link rel="stylesheet" href="../assets/css/admin.css">

</head>

<body>

<main class="admin-main admin-main--form">

    <header class="page-header">

        <a
            href="index.php"
            class="back-link"
        >
            ← Back to Reservations
        </a>

        <h1>
            Add Reservation
        </h1>

        <p>
            Add a reservation received by phone or directly by staff.
        </p>

    </header>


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
                        $form['date'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    required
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
                        $form['time'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    required
                >

            </div>

        </div>


        <div class="form-row">

            <div class="form-group">

                <label for="guest-count">
                    Guests
                </label>

                <input
                    type="number"
                    id="guest-count"
                    name="guest_count"
                    min="1"
                    max="20"
                    value="<?= htmlspecialchars(
                        $form['guest_count'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    required
                >

                <p class="help-text">
                    Standard automatic table allocation currently supports
                    normal table configurations.
                </p>

            </div>


            <div class="form-group">

                <label for="source">
                    Reservation Source
                </label>

                <select
                    id="source"
                    name="source"
                >

                    <option
                        value="phone"
                        <?= $form['source'] === 'phone'
                            ? 'selected'
                            : '' ?>
                    >
                        Phone
                    </option>

                    <option
                        value="manual"
                        <?= $form['source'] === 'manual'
                            ? 'selected'
                            : '' ?>
                    >
                        Manual
                    </option>

                </select>

            </div>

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
                    $form['customer_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                autocomplete="name"
                required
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
                    $form['phone'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                autocomplete="tel"
                required
            >

        </div>


        <div class="form-group">

            <label for="email">
                Email — Optional
            </label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars(
                    $form['email'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                autocomplete="email"
            >

        </div>


        <div class="form-group">

            <label for="notes">
                Notes — Optional
            </label>

            <textarea
                id="notes"
                name="notes"
            ><?= htmlspecialchars(
                $form['notes'],
                ENT_QUOTES,
                'UTF-8'
            ) ?></textarea>

        </div>


        <button
            type="submit"
            class="submit-button"
        >
            Add Reservation
        </button>

    </form>

</main>

</body>

</html>