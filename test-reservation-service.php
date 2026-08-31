<?php

declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

use App\AvailabilityService;
use App\Database;
use App\ReservationRulesService;
use App\ReservationService;
use App\TableAllocator;

$pdo = Database::connection();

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


/*
 * Remove reservations from previous runs of this development test.
 *
 * reservation_tables rows are automatically removed because their foreign
 * key uses ON DELETE CASCADE.
 */
$cleanup = $pdo->prepare(
    '
    DELETE FROM reservations
    WHERE customer_name LIKE :test_name
    '
);

$cleanup->execute([
    'test_name' => 'DEV TEST%',
]);


function createTestReservation(
    ReservationService $service,
    string $title,
    array $data
): void {
    echo '<h2>'
        . htmlspecialchars(
            $title,
            ENT_QUOTES,
            'UTF-8'
        )
        . '</h2>';

    echo '<pre>';

    try {

        $result = $service->createOnline($data);

        print_r($result);

    } catch (Throwable $exception) {

        echo 'FAILED: '
            . htmlspecialchars(
                $exception->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            );
    }

    echo '</pre><hr>';
}


echo '<h1>Reservation Service Tests</h1>';


/*
 * TEST A
 *
 * First five-person reservation.
 *
 * Expected:
 * Table 1
 *
 * Duration:
 * 17:30 -> 19:30
 */
createTestReservation(
    $reservationService,
    'TEST A — First five-person reservation',
    [
        'date' => '2026-08-28',
        'time' => '17:30',
        'guest_count' => 5,

        'customer_name' =>
            'DEV TEST A',

        'phone' =>
            '+30 6900000001',

        'email' =>
            'test-a@example.com',

        'notes' =>
            'Development reservation test',
    ]
);


/*
 * TEST B
 *
 * This reservation overlaps TEST A.
 *
 * Table 1 must therefore be excluded.
 *
 * Expected:
 * Table 2
 */
createTestReservation(
    $reservationService,
    'TEST B — Overlapping five-person reservation',
    [
        'date' => '2026-08-28',
        'time' => '18:00',
        'guest_count' => 5,

        'customer_name' =>
            'DEV TEST B',

        'phone' =>
            '+30 6900000002',

        'email' =>
            'test-b@example.com',

        'notes' =>
            'Overlap test',
    ]
);


/*
 * TEST C
 *
 * Both dedicated five-person tables are occupied during this interval.
 *
 * Expected:
 * Table 5 + Table 6
 */
createTestReservation(
    $reservationService,
    'TEST C — Fall back to merged tables',
    [
        'date' => '2026-08-28',
        'time' => '18:30',
        'guest_count' => 5,

        'customer_name' =>
            'DEV TEST C',

        'phone' =>
            '+30 6900000003',

        'email' =>
            null,

        'notes' =>
            'Merge allocation test',
    ]
);