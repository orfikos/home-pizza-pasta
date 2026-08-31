<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;
use RuntimeException;

/**
 * ReservationRulesService
 *
 * Resolves the reservation rules that apply to a specific calendar date.
 *
 * Reservation scheduling has multiple configuration layers:
 *
 * 1. Global reservation settings
 * 2. Weekly rules
 * 3. Seasonal rules
 * 4. Specific-date overrides
 *
 * More specific rules override more general rules.
 *
 * Operational closures such as "Stop Reservations for Today" are handled
 * separately because they temporarily disable reservations without changing
 * the restaurant's normal schedule configuration.
 *
 * This service does NOT:
 * - Calculate table availability.
 * - Allocate tables.
 * - Create reservations.
 *
 * Those responsibilities belong to AvailabilityService, TableAllocator and
 * ReservationService respectively.
 */
final class ReservationRulesService
{
    public function __construct(
        private PDO $pdo
    ) {
    }

    /**
     * Resolves the effective reservation configuration for a date.
     *
     * The returned structure represents the final rules after applying
     * configuration precedence.
     *
     * Rule precedence:
     *
     * special date
     *     ↓
     * seasonal rule
     *     ↓
     * weekly rule
     *     ↓
     * global defaults
     *
     * @return array{
     *     date: string,
     *     online_enabled: bool,
     *     first_time: string,
     *     last_time: string,
     *     slot_interval_minutes: int,
     *     duration_minutes: int,
     *     max_online_guests: int,
     *     source: string
     * }
     */
    public function resolveForDate(string $date): array
    {
        $dateObject = $this->parseDate($date);

        $settings = $this->getGlobalSettings();

        /*
         * Start with global defaults.
         *
         * More specific rules below are allowed to replace these values.
         */
        $resolved = [
            'date' => $dateObject->format('Y-m-d'),

            'online_enabled' =>
                (bool) $settings['online_reservations_enabled'],

            'first_time' =>
                $this->normalizeTime($settings['default_first_time']),

            'last_time' =>
                $this->normalizeTime($settings['default_last_time']),

            'slot_interval_minutes' =>
                (int) $settings['slot_interval_minutes'],

            'duration_minutes' =>
                (int) $settings['reservation_duration_minutes'],

            'max_online_guests' =>
                (int) $settings['max_online_guests'],

            'source' => 'global',
        ];


        // ---------------------------------------------------------------------
        // Weekly rule
        //
        // PHP DateTime format "N":
        // 1 = Monday
        // ...
        // 7 = Sunday
        // ---------------------------------------------------------------------

        $weeklyRule = $this->findWeeklyRule(
            (int) $dateObject->format('N')
        );

        if ($weeklyRule !== null) {

            $resolved['online_enabled'] =
                (bool) $weeklyRule['enabled'];

            if ($weeklyRule['first_time'] !== null) {
                $resolved['first_time'] =
                    $this->normalizeTime($weeklyRule['first_time']);
            }

            if ($weeklyRule['last_time'] !== null) {
                $resolved['last_time'] =
                    $this->normalizeTime($weeklyRule['last_time']);
            }

            $resolved['source'] = 'weekly';
        }


        // ---------------------------------------------------------------------
        // Seasonal rule
        //
        // A seasonal rule overrides the weekly configuration when the
        // requested date falls inside its configured date range.
        //
        // If multiple seasonal rules overlap, the rule with the highest
        // priority wins. Ties are resolved by the latest database ID to keep
        // the result deterministic.
        // ---------------------------------------------------------------------

        $seasonalRule = $this->findSeasonalRule(
            $dateObject->format('Y-m-d')
        );

        if ($seasonalRule !== null) {

            $resolved['online_enabled'] =
                (bool) $seasonalRule['enabled'];

            if ($seasonalRule['first_time'] !== null) {
                $resolved['first_time'] =
                    $this->normalizeTime($seasonalRule['first_time']);
            }

            if ($seasonalRule['last_time'] !== null) {
                $resolved['last_time'] =
                    $this->normalizeTime($seasonalRule['last_time']);
            }

            $resolved['source'] = 'seasonal';
        }


        // ---------------------------------------------------------------------
        // Specific-date override
        //
        // This is the highest-priority schedule configuration.
        //
        // NULL fields mean:
        // "inherit the value from the lower-level rule".
        // ---------------------------------------------------------------------

        $specialRule = $this->findSpecialDateRule(
            $dateObject->format('Y-m-d')
        );

        if ($specialRule !== null) {

            if ($specialRule['online_reservations_enabled'] !== null) {
                $resolved['online_enabled'] =
                    (bool) $specialRule['online_reservations_enabled'];
            }

            if ($specialRule['first_time'] !== null) {
                $resolved['first_time'] =
                    $this->normalizeTime($specialRule['first_time']);
            }

            if ($specialRule['last_time'] !== null) {
                $resolved['last_time'] =
                    $this->normalizeTime($specialRule['last_time']);
            }

            $resolved['source'] = 'special_date';
        }


        // ---------------------------------------------------------------------
        // Global online-reservation master switch
        //
        // The global switch is intentionally authoritative.
        //
        // A special-date rule must never silently reactivate the entire
        // website when the restaurant owner has explicitly switched online
        // reservations OFF globally.
        // ---------------------------------------------------------------------

        if (!(bool) $settings['online_reservations_enabled']) {
            $resolved['online_enabled'] = false;
        }


        // ---------------------------------------------------------------------
        // Operational day closure
        //
        // "Stop Reservations for Today" or another temporary closure overrides
        // the normal schedule without modifying permanent rules.
        // ---------------------------------------------------------------------

        if ($this->isDayClosed($dateObject->format('Y-m-d'))) {
            $resolved['online_enabled'] = false;
            $resolved['source'] = 'day_closure';
        }

        return $resolved;
    }

    /**
     * Returns whether an individual reservation slot has been manually blocked.
     */
    public function isSlotBlocked(
        string $date,
        string $time
    ): bool {
        $dateObject = $this->parseDate($date);

        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM blocked_reservation_slots
             WHERE reservation_date = :reservation_date
               AND reservation_time = :reservation_time
             LIMIT 1'
        );

        $statement->execute([
            'reservation_date' => $dateObject->format('Y-m-d'),
            'reservation_time' => $this->toDatabaseTime($time),
        ]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Returns whether online reservations have been operationally stopped
     * for an entire date.
     */
    public function isDayClosed(string $date): bool
    {
        $dateObject = $this->parseDate($date);

        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM reservation_day_closures
             WHERE closure_date = :closure_date
             LIMIT 1'
        );

        $statement->execute([
            'closure_date' => $dateObject->format('Y-m-d'),
        ]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Loads the singleton reservation_settings row.
     *
     * The application expects exactly one row with id = 1.
     */
    private function getGlobalSettings(): array
    {
        $statement = $this->pdo->query(
            'SELECT
                online_reservations_enabled,
                default_first_time,
                default_last_time,
                slot_interval_minutes,
                reservation_duration_minutes,
                max_online_guests
             FROM reservation_settings
             WHERE id = 1
             LIMIT 1'
        );

        $settings = $statement->fetch();

        if (!$settings) {
            throw new RuntimeException(
                'Reservation settings have not been configured.'
            );
        }

        return $settings;
    }

    /**
     * Finds the configured weekly rule for a weekday.
     */
    private function findWeeklyRule(int $weekday): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                enabled,
                first_time,
                last_time
             FROM weekly_reservation_rules
             WHERE weekday = :weekday
             LIMIT 1'
        );

        $statement->execute([
            'weekday' => $weekday,
        ]);

        $rule = $statement->fetch();

        return $rule ?: null;
    }

    /**
     * Finds the highest-priority seasonal reservation rule for a date.
     */
    private function findSeasonalRule(string $date): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                enabled,
                first_time,
                last_time,
                priority
             FROM seasonal_reservation_rules
             WHERE :reservation_date BETWEEN start_date AND end_date
             ORDER BY priority DESC, id DESC
             LIMIT 1'
        );

        $statement->execute([
            'reservation_date' => $date,
        ]);

        $rule = $statement->fetch();

        return $rule ?: null;
    }

    /**
     * Finds a specific-date reservation override.
     */
    private function findSpecialDateRule(string $date): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                online_reservations_enabled,
                first_time,
                last_time,
                note
             FROM special_reservation_dates
             WHERE reservation_date = :reservation_date
             LIMIT 1'
        );

        $statement->execute([
            'reservation_date' => $date,
        ]);

        $rule = $statement->fetch();

        return $rule ?: null;
    }

    /**
     * Parses and strictly validates a Y-m-d date.
     *
     * DateTime can otherwise accept invalid-looking values and normalize
     * them automatically, which we do not want for reservation input.
     */
    private function parseDate(string $date): DateTimeImmutable
    {
        $dateObject = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        $errors = DateTimeImmutable::getLastErrors();

        /*
         * getLastErrors() returns false when no warnings/errors exist in
         * newer PHP versions.
         */
        $hasErrors = is_array($errors)
            && (
                $errors['warning_count'] > 0
                || $errors['error_count'] > 0
            );

        if (
            $dateObject === false
            || $hasErrors
            || $dateObject->format('Y-m-d') !== $date
        ) {
            throw new RuntimeException(
                'Invalid reservation date.'
            );
        }

        return $dateObject;
    }

    /**
     * Converts database TIME values such as "17:00:00" into "17:00"
     * for application-facing responses.
     */
    private function normalizeTime(string $time): string
    {
        return substr($time, 0, 5);
    }

    /**
     * Validates an application time and converts it to database TIME format.
     */
    private function toDatabaseTime(string $time): string
    {
        $timeObject = DateTimeImmutable::createFromFormat(
            '!H:i',
            $time
        );

        $errors = DateTimeImmutable::getLastErrors();

        $hasErrors = is_array($errors)
            && (
                $errors['warning_count'] > 0
                || $errors['error_count'] > 0
            );

        if (
            $timeObject === false
            || $hasErrors
            || $timeObject->format('H:i') !== $time
        ) {
            throw new RuntimeException(
                'Invalid reservation time.'
            );
        }

        return $timeObject->format('H:i:s');
    }
}