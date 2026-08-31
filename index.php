<?php

declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

use App\Database;

try {
    $pdo = Database::connection();

    $statement = $pdo->query(
        'SELECT COUNT(*) AS total FROM restaurant_tables'
    );

    $result = $statement->fetch();

    echo '<h1>Home Pizza & Pasta</h1>';
    echo '<p>Database connection: OK</p>';
    echo '<p>Restaurant tables: '
        . htmlspecialchars((string) $result['total'], ENT_QUOTES, 'UTF-8')
        . '</p>';

} catch (Throwable $exception) {

    echo '<h1>Application Error</h1>';
    echo '<p>Database connection failed.</p>';

    /*
     * Detailed exception information is displayed only during local
     * development. Production must never expose database internals.
     */
    if (filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        echo '<pre>'
            . htmlspecialchars(
                $exception->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            )
            . '</pre>';
    }
}