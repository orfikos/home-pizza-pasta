<?php

declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

use App\Database;
use App\ReservationRulesService;

$service = new ReservationRulesService(
    Database::connection()
);

$date = date('Y-m-d');

try {

    $rules = $service->resolveForDate($date);

    echo '<h1>Reservation Rules Test</h1>';

    echo '<pre>';

    print_r($rules);

    echo '</pre>';

} catch (Throwable $exception) {

    echo '<h1>Test Failed</h1>';

    echo '<pre>';

    echo htmlspecialchars(
        $exception->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );

    echo '</pre>';
}