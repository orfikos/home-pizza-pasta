<?php

declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

use App\AvailabilityService;
use App\Database;
use App\ReservationRulesService;
use App\TableAllocator;

$pdo = Database::connection();

$rulesService = new ReservationRulesService($pdo);
$tableAllocator = new TableAllocator($pdo);

$availability = new AvailabilityService(
    $pdo,
    $rulesService,
    $tableAllocator
);

function testAvailability(
    AvailabilityService $service,
    string $title,
    string $date,
    string $time,
    int $guests
): void {
    echo '<h2>'
        . htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
        . '</h2>';

    echo '<pre>';

    print_r(
        $service->check(
            $date,
            $time,
            $guests
        )
    );

    echo '</pre><hr>';
}

echo '<h1>Availability Tests</h1>';


testAvailability(
    $availability,
    'TEST A — 2 guests at valid slot',
    '2026-08-26',
    '17:00',
    2
);


testAvailability(
    $availability,
    'TEST B — 5 guests',
    '2026-08-26',
    '18:00',
    5
);


testAvailability(
    $availability,
    'TEST C — invalid slot',
    '2026-08-26',
    '18:15',
    2
);


testAvailability(
    $availability,
    'TEST D — after reservation cut-off',
    '2026-08-26',
    '19:30',
    2
);


testAvailability(
    $availability,
    'TEST E — too many online guests',
    '2026-08-26',
    '18:00',
    7
);