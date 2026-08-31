<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

use App\AvailabilityService;
use App\Database;
use App\ReservationRulesService;
use App\ReservationService;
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond([
        'success' => false,
        'error' => 'method_not_allowed',
    ], 405);
}

try {

    // ---------------------------------------------------------------------
    // Read JSON request body
    // ---------------------------------------------------------------------

    $rawBody = file_get_contents('php://input');

    $payload = json_decode(
        $rawBody ?: '',
        true
    );

    if (!is_array($payload)) {
        respond([
            'success' => false,
            'error' => 'invalid_request',
        ], 400);
    }


    // ---------------------------------------------------------------------
    // Services
    // ---------------------------------------------------------------------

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


    // ---------------------------------------------------------------------
    // Create reservation
    //
    // ReservationService performs the final server-side availability check
    // inside the database transaction before inserting anything.
    // ---------------------------------------------------------------------

    $reservation = $reservationService->createOnline([
        'date' => $payload['date'] ?? '',
        'time' => $payload['time'] ?? '',
        'guest_count' => (int) ($payload['guest_count'] ?? 0),

        'customer_name' =>
            $payload['customer_name'] ?? '',

        'phone' =>
            $payload['phone'] ?? '',

        'email' =>
            $payload['email'] ?? null,

        'notes' =>
            $payload['notes'] ?? null,
    ]);


    // ---------------------------------------------------------------------
    // Public response
    //
    // Do NOT expose internal table IDs or database internals to customers.
    // ---------------------------------------------------------------------

    respond([
        'success' => true,

        'reservation' => [
            'booking_reference' =>
                $reservation['booking_reference'],

            'date' =>
                $reservation['reservation_date'],

            'time' =>
                $reservation['reservation_time'],

            'guest_count' =>
                $reservation['guest_count'],

            'customer_name' =>
                $reservation['customer_name'],
        ],
    ], 201);

} catch (RuntimeException $exception) {

    respond([
        'success' => false,
        'error' => 'reservation_failed',
        'message' => $exception->getMessage(),
    ], 422);

} catch (Throwable $exception) {

    /*
     * Production users must never see SQL errors, stack traces or database
     * internals. Detailed logging will be added separately.
     */
    $response = [
        'success' => false,
        'error' => 'server_error',
        'message' =>
            'The reservation could not be completed. Please try again.',
    ];

    if (
        filter_var(
            $_ENV['APP_DEBUG'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        )
    ) {
        $response['debug'] = $exception->getMessage();
    }

    respond($response, 500);
}