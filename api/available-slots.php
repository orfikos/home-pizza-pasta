<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

use App\AvailabilityService;
use App\Database;
use App\ReservationRulesService;
use App\TableAllocator;

header('Content-Type: application/json; charset=utf-8');

/**
 * Sends a JSON response and stops execution.
 */
function respond(array $data, int $status = 200): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

try {

    // ---------------------------------------------------------------------
    // INPUT
    // ---------------------------------------------------------------------

    $date = trim((string) ($_GET['date'] ?? ''));
    $guestCount = (int) ($_GET['guests'] ?? 0);

    if ($date === '') {
        respond([
            'success' => false,
            'error' => 'missing_date',
        ], 422);
    }

    if ($guestCount < 1) {
        respond([
            'success' => false,
            'error' => 'invalid_guest_count',
        ], 422);
    }


    // ---------------------------------------------------------------------
    // DATE VALIDATION
    //
    // Reject malformed dates and prevent the API from returning reservation
    // slots for dates that have already passed.
    // ---------------------------------------------------------------------

    $requestedDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    $dateErrors = DateTimeImmutable::getLastErrors();

    $hasDateErrors = is_array($dateErrors)
        && (
            $dateErrors['warning_count'] > 0
            || $dateErrors['error_count'] > 0
        );

    if (
        $requestedDate === false
        || $hasDateErrors
        || $requestedDate->format('Y-m-d') !== $date
    ) {
        respond([
            'success' => false,
            'error' => 'invalid_date',
        ], 422);
    }

    $today = new DateTimeImmutable('today');

    if ($requestedDate < $today) {
        respond([
            'success' => true,
            'date' => $date,
            'guest_count' => $guestCount,
            'available_slots' => [],
            'reason' => 'past_date',
        ]);
    }


    // ---------------------------------------------------------------------
    // SERVICES
    // ---------------------------------------------------------------------

    $pdo = Database::connection();

    $rulesService = new ReservationRulesService($pdo);

    $tableAllocator = new TableAllocator($pdo);

    $availabilityService = new AvailabilityService(
        $pdo,
        $rulesService,
        $tableAllocator
    );


    // ---------------------------------------------------------------------
    // RESERVATION RULES FOR REQUESTED DATE
    // ---------------------------------------------------------------------

    $rules = $rulesService->resolveForDate($date);

    if (!$rules['online_enabled']) {
        respond([
            'success' => true,
            'date' => $date,
            'guest_count' => $guestCount,
            'available_slots' => [],
            'reason' => 'online_reservations_disabled',
        ]);
    }

    if ($guestCount > (int) $rules['max_online_guests']) {
        respond([
            'success' => true,
            'date' => $date,
            'guest_count' => $guestCount,
            'available_slots' => [],
            'reason' => 'invalid_guest_count',
        ]);
    }


    // ---------------------------------------------------------------------
    // GENERATE POSSIBLE SLOTS
    // ---------------------------------------------------------------------

    $firstTime = $rules['first_time'];
    $lastTime = $rules['last_time'];

    $interval = (int) $rules['slot_interval_minutes'];

    if ($interval <= 0) {
        throw new RuntimeException(
            'Invalid reservation slot interval.'
        );
    }

    $current = new DateTimeImmutable(
        $date . ' ' . $firstTime
    );

    $last = new DateTimeImmutable(
        $date . ' ' . $lastTime
    );

    $availableSlots = [];


    // ---------------------------------------------------------------------
    // CHECK EACH SLOT THROUGH AvailabilityService
    //
    // Important:
    // We do NOT duplicate table-allocation logic here.
    //
    // AvailabilityService remains the single source of truth.
    // ---------------------------------------------------------------------

    while ($current <= $last) {

        $time = $current->format('H:i');

        /*
        * If the requested date is today, do not return reservation slots
        * whose start time has already passed.
        */
        $now = new DateTimeImmutable();

        if (
            $requestedDate->format('Y-m-d') === $now->format('Y-m-d')
            && $current <= $now
        ) {
            $current = $current->modify(
                '+' . $interval . ' minutes'
            );

            continue;
        }

        $availability = $availabilityService->check(
            $date,
            $time,
            $guestCount
        );

        if ($availability['available']) {

            $availableSlots[] = [
                'time' => $time,
                'end_time' => $availability['end_time'],
            ];
        }

        $current = $current->modify(
            '+' . $interval . ' minutes'
        );
    }


    // ---------------------------------------------------------------------
    // RESPONSE
    // ---------------------------------------------------------------------

    respond([
        'success' => true,

        'date' => $date,
        'guest_count' => $guestCount,

        'available_slots' => $availableSlots,

        'settings' => [
            'first_time' => $firstTime,
            'last_time' => $lastTime,
            'slot_interval_minutes' => $interval,
            'duration_minutes' =>
                (int) $rules['duration_minutes'],
            'max_online_guests' =>
                (int) $rules['max_online_guests'],
        ],
    ]);

} catch (Throwable $exception) {

    respond([
        'success' => false,
        'error' => 'server_error',

        /*
         * Development only.
         * We will remove this before production.
         */
        'message' => $exception->getMessage(),

    ], 500);
}