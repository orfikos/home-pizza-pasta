<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;
use RuntimeException;

/**
 * AvailabilityService
 *
 * Determines whether a reservation can actually be accommodated at a
 * requested date and time.
 *
 * Responsibilities:
 *
 * - Resolve the reservation rules for the requested date.
 * - Validate that the requested time is an allowed reservation slot.
 * - Respect manually blocked slots.
 * - Calculate the reservation end time.
 * - Find tables occupied by overlapping reservations.
 * - Ask TableAllocator for the best remaining table allocation.
 *
 * This service does NOT create reservations.
 *
 * Reservation creation is handled separately by ReservationService so that
 * the final availability check and database insert can later be performed
 * safely inside one transaction.
 */
final class AvailabilityService
{
    public function __construct(
        private PDO $pdo,
        private ReservationRulesService $rulesService,
        private TableAllocator $tableAllocator
    ) {
    }

    /**
     * Checks whether a reservation can be accommodated.
     *
     * @return array{
     *     available: bool,
     *     reason: ?string,
     *     date: string,
     *     time: string,
     *     end_time: ?string,
     *     guest_count: int,
     *     allocation: ?array
     * }
     */
    public function check(
        string $date,
        string $time,
        int $guestCount,
        bool $isOnlineRequest = true,
        ?int $excludeReservationId = null
    ): array {
        $dateObject = $this->parseDate($date);
        $timeObject = $this->parseTime($time);

        $normalizedDate = $dateObject->format('Y-m-d');
        $normalizedTime = $timeObject->format('H:i');

        /*
         * Resolve all weekly / seasonal / special-date rules first.
         */
        $rules = $this->rulesService->resolveForDate(
            $normalizedDate
        );

        // Online reservations may be disabled globally or for this date.
        if (
            $isOnlineRequest
            && !$rules['online_enabled']
        ) {
            return $this->unavailableResult(
                $normalizedDate,
                $normalizedTime,
                $guestCount,
                'online_reservations_disabled'
            );
        }

        /*
         * Online party-size limit.
         *
         * Large groups may still be handled manually by restaurant staff,
         * but the public online system intentionally does not accept them.
         */
        if ($guestCount < 1) {
            return $this->unavailableResult(
                $normalizedDate,
                $normalizedTime,
                $guestCount,
                'invalid_guest_count'
            );
        }

        if (
            $isOnlineRequest
            && $guestCount > $rules['max_online_guests']
        ) {
            return $this->unavailableResult(
                $normalizedDate,
                $normalizedTime,
                $guestCount,
                'invalid_guest_count'
            );
        }

        /*
        * Reservation-hour restrictions belong only to public online bookings.
        *
        * Staff may enter a manual reservation at any valid clock time.
        */
        if (
            $isOnlineRequest
            && !$this->isValidSlot($normalizedTime, $rules)
        ) {
            return $this->unavailableResult(
                $normalizedDate,
                $normalizedTime,
                $guestCount,
                'slot_blocked'
            );
        }

        /*
         * An individual slot can be blocked by the restaurant owner without
         * disabling reservations for the entire day.
         */
        if (
            $this->rulesService->isSlotBlocked(
                $normalizedDate,
                $normalizedTime
            )
        ) {
            return $this->unavailableResult(
                $normalizedDate,
                $normalizedTime,
                $guestCount,
                'slot_blocked'
            );
        }

        /*
         * Calculate when this reservation releases its table(s).
         */
        $endTime = $timeObject
            ->modify(
                '+' . $rules['duration_minutes'] . ' minutes'
            )
            ->format('H:i');

        /*
         * Find every physical table occupied by reservations whose time
         * intervals overlap the requested interval.
         */
        $unavailableTableIds = $this->findOccupiedTableIds(
            $normalizedDate,
            $normalizedTime,
            $endTime,
            $excludeReservationId
        );

        /*
         * TableAllocator now decides whether the remaining physical layout
         * can accommodate this party.
         */
        $allocation = $this->tableAllocator->allocate(
            $guestCount,
            $unavailableTableIds
        );

        if ($allocation === null) {
            return [
                'available' => false,
                'reason' => 'no_table_available',
                'date' => $normalizedDate,
                'time' => $normalizedTime,
                'end_time' => $endTime,
                'guest_count' => $guestCount,
                'allocation' => null,
            ];
        }

        return [
            'available' => true,
            'reason' => null,
            'date' => $normalizedDate,
            'time' => $normalizedTime,
            'end_time' => $endTime,
            'guest_count' => $guestCount,
            'allocation' => $allocation,
        ];
    }

    /**
     * Returns table IDs occupied by reservations overlapping the requested
     * time period.
     *
     * Two intervals overlap when:
     *
     * existing_start < requested_end
     * AND
     * existing_end > requested_start
     *
     * Notice the strict < and > operators.
     *
     * Therefore:
     *
     * Existing 16:00-18:00
     * Requested 18:00-20:00
     *
     * does NOT overlap. The table becomes available exactly at 18:00.
     *
     * Cancelled reservations do not consume table availability.
     */
    private function findOccupiedTableIds(
        string $date,
        string $startTime,
        string $endTime,
        ?int $excludeReservationId = null   
    ): array {
        $sql = '
            SELECT DISTINCT rt.table_id

            FROM reservations r

            INNER JOIN reservation_tables rt
                ON rt.reservation_id = r.id

            WHERE r.reservation_date = :reservation_date

            AND r.status IN (
                \'confirmed\',
                \'arrived\'
            )

            AND r.reservation_time < :requested_end
            AND r.reservation_end > :requested_start
        ';

        $params = [
            'reservation_date' => $date,
            'requested_end' => $this->toDatabaseTime($endTime),
            'requested_start' => $this->toDatabaseTime($startTime),
        ];

        /*
        * When editing an existing reservation, exclude that reservation from the
        * overlap query. Otherwise it would conflict with its own currently assigned
        * table(s).
        */
        if ($excludeReservationId !== null) {
            $sql .= '
                AND r.id <> :exclude_reservation_id
            ';

            $params['exclude_reservation_id'] = $excludeReservationId;
        }

        $sql .= '
            ORDER BY rt.table_id
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->execute($params);

        return array_map(
            'intval',
            $statement->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    /**
     * Checks whether a requested time belongs to the configured reservation
     * slot grid.
     */
    private function isValidSlot(
        string $requestedTime,
        array $rules
    ): bool {
        $requested = $this->minutesSinceMidnight(
            $requestedTime
        );

        $first = $this->minutesSinceMidnight(
            $rules['first_time']
        );

        $last = $this->minutesSinceMidnight(
            $rules['last_time']
        );

        $interval = (int) $rules['slot_interval_minutes'];

        if ($interval <= 0) {
            throw new RuntimeException(
                'Reservation slot interval is invalid.'
            );
        }

        if (
            $requested < $first
            || $requested > $last
        ) {
            return false;
        }

        return (($requested - $first) % $interval) === 0;
    }

    /**
     * Converts HH:MM to the number of minutes since midnight.
     */
    private function minutesSinceMidnight(string $time): int
    {
        $timeObject = $this->parseTime($time);

        return
            ((int) $timeObject->format('H') * 60)
            + (int) $timeObject->format('i');
    }

    /**
     * Strictly validates a reservation date.
     */
    private function parseDate(string $date): DateTimeImmutable
    {
        $dateObject = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        $errors = DateTimeImmutable::getLastErrors();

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
     * Strictly validates an HH:MM reservation time.
     */
    private function parseTime(string $time): DateTimeImmutable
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

        return $timeObject;
    }

    /**
     * Converts HH:MM to MySQL TIME format.
     */
    private function toDatabaseTime(string $time): string
    {
        return $this->parseTime($time)
            ->format('H:i:s');
    }

    /**
     * Creates a consistent unavailable response.
     */
    private function unavailableResult(
        string $date,
        string $time,
        int $guestCount,
        string $reason
    ): array {
        return [
            'available' => false,
            'reason' => $reason,
            'date' => $date,
            'time' => $time,
            'end_time' => null,
            'guest_count' => $guestCount,
            'allocation' => null,
        ];
    }
}