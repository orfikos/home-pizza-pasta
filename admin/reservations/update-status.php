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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (!CsrfService::validate($_POST['_csrf'] ?? null)) {
    http_response_code(403);
    exit('Invalid request.');
}

$reservationId = (int) ($_POST['reservation_id'] ?? 0);
$status = trim((string) ($_POST['status'] ?? ''));

if ($reservationId < 1 || $status === '') {
    header('Location: index.php?view=today&status_error=1');
    exit;
}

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

try {

    $reservationService->updateStatus(
        $reservationId,
        $status
    );

    /*
     * Return the owner to the same reservations view whenever possible.
     */
    $returnView = $_POST['return_view'] ?? 'today';

    if (
        !in_array(
            $returnView,
            ['today', 'tomorrow', 'upcoming'],
            true
        )
    ) {
        $returnView = 'today';
    }

    header(
        'Location: index.php?view='
        . urlencode($returnView)
        . '&status_updated=1'
    );

    exit;

} catch (\InvalidArgumentException $exception) {

    header(
        'Location: index.php?view=today&status_error=1'
    );

    exit;

} catch (Throwable $exception) {

    $appDebug = filter_var(
        $_ENV['APP_DEBUG'] ?? false,
        FILTER_VALIDATE_BOOLEAN
    );

    if ($appDebug) {
        throw $exception;
    }

    header(
        'Location: index.php?view=today&status_error=1'
    );

    exit;
}