<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Database
 *
 * Creates and provides the application's PDO connection.
 *
 * All database access throughout the application should ultimately use
 * this connection instead of creating independent PDO instances.
 *
 * Important PDO configuration:
 *
 * - Exceptions are enabled so database failures cannot silently pass.
 * - Associative arrays are the default fetch mode.
 * - Native prepared statements are preferred over emulated prepares.
 *
 * Database credentials are loaded from environment variables and must
 * never be hard-coded inside this class.
 */
final class Database
{
    private static ?PDO $connection = null;

    /**
     * Returns the shared PDO database connection.
     *
     * The connection is created only once during the current PHP request.
     * Subsequent calls reuse the same PDO instance.
     *
     * @throws RuntimeException When required database configuration is missing
     *                          or the connection cannot be established.
     */
    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = $_ENV['DB_HOST'] ?? null;
        $port = $_ENV['DB_PORT'] ?? '3306';
        $database = $_ENV['DB_NAME'] ?? null;
        $username = $_ENV['DB_USER'] ?? null;
        $password = $_ENV['DB_PASS'] ?? '';

        if (!$host || !$database || $username === null) {
            throw new RuntimeException(
                'Database configuration is incomplete.'
            );
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        try {
            self::$connection = new PDO(
                $dsn,
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

                    /*
                     * Native prepared statements are used when supported.
                     *
                     * Prepared statements are mandatory throughout the
                     * application whenever user-controlled values are involved.
                     */
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $exception) {

            /*
             * Do not include database credentials or the complete PDO
             * exception message in the user-facing exception.
             *
             * Detailed technical errors will later be written to server logs.
             */
            throw new RuntimeException(
                'Unable to connect to the database.',
                0,
                $exception
            );
        }

        return self::$connection;
    }

    /**
     * Prevent instantiation.
     *
     * Database acts as a connection provider and should be accessed through
     * Database::connection().
     */
    private function __construct()
    {
    }
}