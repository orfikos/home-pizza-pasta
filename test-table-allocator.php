<?php

declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

use App\Database;
use App\TableAllocator;

$allocator = new TableAllocator(
    Database::connection()
);

/**
 * Small helper used only by this development test page.
 */
function runTest(
    TableAllocator $allocator,
    string $title,
    int $guests,
    array $unavailable = []
): void {
    echo '<h2>'
        . htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
        . '</h2>';

    echo '<p>Guests: '
        . $guests
        . '</p>';

    echo '<p>Unavailable table IDs: '
        . htmlspecialchars(
            $unavailable === []
                ? 'None'
                : implode(', ', $unavailable),
            ENT_QUOTES,
            'UTF-8'
        )
        . '</p>';

    echo '<pre>';

    print_r(
        $allocator->allocate(
            $guests,
            $unavailable
        )
    );

    echo '</pre>';

    echo '<hr>';
}


echo '<h1>Table Allocator Tests</h1>';


runTest(
    $allocator,
    'TEST A — 2 guests',
    2
);


runTest(
    $allocator,
    'TEST B — 3 guests',
    3
);


runTest(
    $allocator,
    'TEST C — 5 guests',
    5
);


/*
 * Dedicated five-person tables 1 and 2 are unavailable.
 *
 * The allocator should now fall back to the first configured merge:
 * Table 5 + Table 6.
 */
runTest(
    $allocator,
    'TEST D — 5 guests, large tables occupied',
    5,
    [1, 2]
);


/*
 * Tables 1 and 2 are unavailable.
 * Table 5 is also unavailable, invalidating the 5+6 connection.
 *
 * The next valid merge should therefore be 7+8.
 */
runTest(
    $allocator,
    'TEST E — first merge also unavailable',
    5,
    [1, 2, 5]
);


/*
 * Remove every possible five-person allocation.
 *
 * No valid allocation should remain.
 */
runTest(
    $allocator,
    'TEST F — no valid allocation',
    5,
    [
        1,
        2,
        5,
        7,
        9,
    ]
);