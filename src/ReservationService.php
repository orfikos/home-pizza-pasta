<?php

declare(strict_types=1);

namespace App;

use PDO;
use Throwable;
use RuntimeException;

/**
 * ReservationService
 *
 * Creates reservations and persists their table assignments.
 *
 * This service owns the critical reservation transaction.
 *
 * Reservation creation flow:
 *
 * 1. Begin database transaction.
 * 2. Lock the active restaurant table rows.
 * 3. Re-check availability while the lock is held.
 * 4. Insert the reservation.
 * 5. Insert the assigned table(s).
 * 6. Commit the transaction.
 *
 * Why the table lock matters:
 *
 * Two customers may submit a reservation at almost exactly the same time.
 * Without locking, both requests could:
 *
 * - See the same final available table.
 * - Both decide that it is available.
 * - Both create reservations using it.
 *
 * Locking the active table rows serializes the critical allocation section.
 *
 * For this restaurant's small number of physical tables, this deliberately
 * simple locking strategy is preferable to a more complicated concurrency
 * mechanism.
 */
final class ReservationService
{
    public function __construct(
        private PDO $pdo,
        private AvailabilityService $availabilityService
    ) {
    }

    /**
     * Creates a reservation submitted through the public website.
     *
     * @param array{
     *     date: string,
     *     time: string,
     *     guest_count: int,
     *     customer_name: string,
     *     phone: string,
     *     email?: string|null,
     *     notes?: string|null
     * } $data
     *
     * @return array{
     *     id: int,
     *     booking_reference: string,
     *     reservation_date: string,
     *     reservation_time: string,
     *     reservation_end: string,
     *     guest_count: int,
     *     customer_name: string,
     *     phone: string,
     *     email: ?string,
     *     notes: ?string,
     *     status: string,
     *     source: string,
     *     allocation: array
     * }
     *
     * @throws RuntimeException When validation or availability fails.
     */
    public function createOnline(array $data): array
    {
        $date = trim((string) ($data['date'] ?? ''));
        $time = trim((string) ($data['time'] ?? ''));

        $guestCount = (int) ($data['guest_count'] ?? 0);

        $customerName = trim(
            (string) ($data['customer_name'] ?? '')
        );

        $phone = trim(
            (string) ($data['phone'] ?? '')
        );

        $email = isset($data['email'])
            ? trim((string) $data['email'])
            : null;

        $notes = isset($data['notes'])
            ? trim((string) $data['notes'])
            : null;


        // ---------------------------------------------------------------------
        // Basic server-side validation
        //
        // A dedicated ValidationService will later centralize the complete
        // public form validation rules. These checks remain here as a final
        // defensive boundary: ReservationService must never persist obviously
        // invalid core reservation data.
        // ---------------------------------------------------------------------

        if ($date === '' || $time === '') {
            throw new RuntimeException(
                'Reservation date and time are required.'
            );
        }

        if ($guestCount < 1) {
            throw new RuntimeException(
                'Guest count must be greater than zero.'
            );
        }

        if ($customerName === '') {
            throw new RuntimeException(
                'Customer name is required.'
            );
        }

        if ($phone === '') {
            throw new RuntimeException(
                'Phone number is required.'
            );
        }

        if (
            $email !== null
            && $email !== ''
            && filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new RuntimeException(
                'Email address is invalid.'
            );
        }

        /*
         * Store optional empty values as NULL rather than empty strings.
         */
        $email = $email === ''
            ? null
            : $email;

        $notes = $notes === ''
            ? null
            : $notes;


        try {
            $this->pdo->beginTransaction();


            // -----------------------------------------------------------------
            // Concurrency lock
            //
            // Lock every active physical restaurant table for the short
            // critical section in which availability is re-checked and the
            // reservation is persisted.
            //
            // A competing reservation creation request must wait until this
            // transaction commits or rolls back.
            // -----------------------------------------------------------------

            $this->lockActiveTables();


            // -----------------------------------------------------------------
            // FINAL availability check
            //
            // This check intentionally happens inside the transaction and after
            // obtaining the table locks.
            //
            // Never trust an availability result previously shown to the
            // customer's browser. Availability may have changed between page
            // display and form submission.
            // -----------------------------------------------------------------

            $availability = $this->availabilityService->check(
                $date,
                $time,
                $guestCount
            );

            if (!$availability['available']) {

                $this->pdo->rollBack();

                throw new RuntimeException(
                    $this->availabilityFailureMessage(
                        $availability['reason']
                    )
                );
            }

            $allocation = $availability['allocation'];

            if (
                !is_array($allocation)
                || empty($allocation['table_ids'])
            ) {
                $this->pdo->rollBack();

                throw new RuntimeException(
                    'No valid table allocation was returned.'
                );
            }


            // -----------------------------------------------------------------
            // Booking reference
            //
            // This is the public reference shown to customers.
            //
            // It is intentionally different from the internal database ID.
            // -----------------------------------------------------------------

            $bookingReference = $this->generateBookingReference();


            // -----------------------------------------------------------------
            // Reservation record
            // -----------------------------------------------------------------

            $statement = $this->pdo->prepare(
                '
                INSERT INTO reservations (
                    booking_reference,
                    reservation_date,
                    reservation_time,
                    reservation_end,
                    guest_count,
                    customer_name,
                    phone,
                    email,
                    notes,
                    status,
                    source
                )
                VALUES (
                    :booking_reference,
                    :reservation_date,
                    :reservation_time,
                    :reservation_end,
                    :guest_count,
                    :customer_name,
                    :phone,
                    :email,
                    :notes,
                    \'confirmed\',
                    \'website\'
                )
                '
            );

            $statement->execute([
                'booking_reference' => $bookingReference,
                'reservation_date' => $availability['date'],
                'reservation_time' =>
                    $this->databaseTime($availability['time']),
                'reservation_end' =>
                    $this->databaseTime($availability['end_time']),
                'guest_count' => $guestCount,
                'customer_name' => $customerName,
                'phone' => $phone,
                'email' => $email,
                'notes' => $notes,
            ]);

            $reservationId = (int) $this->pdo->lastInsertId();


            // -----------------------------------------------------------------
            // Physical table assignments
            //
            // One reservation may generate:
            //
            // 1 row -> single table
            // 2 rows -> configured merged table pair
            // -----------------------------------------------------------------

            $tableStatement = $this->pdo->prepare(
                '
                INSERT INTO reservation_tables (
                    reservation_id,
                    table_id
                )
                VALUES (
                    :reservation_id,
                    :table_id
                )
                '
            );

            foreach ($allocation['table_ids'] as $tableId) {

                $tableStatement->execute([
                    'reservation_id' => $reservationId,
                    'table_id' => (int) $tableId,
                ]);
            }


            $this->pdo->commit();


            return [
                'id' => $reservationId,
                'booking_reference' => $bookingReference,

                'reservation_date' =>
                    $availability['date'],

                'reservation_time' =>
                    $availability['time'],

                'reservation_end' =>
                    $availability['end_time'],

                'guest_count' => $guestCount,

                'customer_name' => $customerName,
                'phone' => $phone,
                'email' => $email,
                'notes' => $notes,

                'status' => 'confirmed',
                'source' => 'website',

                'allocation' => $allocation,
            ];

        } catch (Throwable $exception) {

            /*
             * If any operation after beginTransaction() fails, make sure the
             * database is returned to its original state.
             */
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Creates a reservation entered manually by restaurant staff.
     *
     * This currently uses the same automatic table-allocation engine as online
     * reservations, which makes it suitable for normal parties that fit the
     * standard table configuration.
     *
     * Larger / exceptional parties will be handled separately through manual
     * table assignment because staff may decide to arrange the restaurant in a
     * way that should not be available to public online booking.
     *
     * @param array{
     *     date: string,
     *     time: string,
     *     guest_count: int,
     *     customer_name: string,
     *     phone: string,
     *     email?: string|null,
     *     notes?: string|null,
     *     source?: string
     * } $data
     *
     * @return array
     */
    public function createManual(array $data): array
    {
        $source = (string) ($data['source'] ?? 'manual');

        /*
        * Manual reservations may originate from a telephone call or direct
        * staff entry. Do not allow arbitrary source values into the database.
        */
        if (!in_array($source, ['phone', 'manual'], true)) {
            throw new RuntimeException(
                'Invalid manual reservation source.'
            );
        }

        $date = trim((string) ($data['date'] ?? ''));
        $time = trim((string) ($data['time'] ?? ''));
        $guestCount = (int) ($data['guest_count'] ?? 0);

        $customerName = trim(
            (string) ($data['customer_name'] ?? '')
        );

        $phone = trim(
            (string) ($data['phone'] ?? '')
        );

        $email = isset($data['email'])
            ? trim((string) $data['email'])
            : null;

        $notes = isset($data['notes'])
            ? trim((string) $data['notes'])
            : null;

        if ($date === '' || $time === '') {
            throw new RuntimeException(
                'Reservation date and time are required.'
            );
        }

        if ($guestCount < 1) {
            throw new RuntimeException(
                'Guest count must be greater than zero.'
            );
        }

        if ($customerName === '') {
            throw new RuntimeException(
                'Customer name is required.'
            );
        }

        if ($phone === '') {
            throw new RuntimeException(
                'Phone number is required.'
            );
        }

        if (
            $email !== null
            && $email !== ''
            && filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new RuntimeException(
                'Email address is invalid.'
            );
        }

        $email = $email === '' ? null : $email;
        $notes = $notes === '' ? null : $notes;

        try {
            $this->pdo->beginTransaction();

            /*
            * Use the same concurrency lock as website reservations so a telephone
            * booking and a website booking cannot claim the same final table at
            * the same time.
            */
            $this->lockActiveTables();

            /*
            * For the first manual-reservation version we deliberately reuse the
            * proven availability engine.
            *
            * Therefore this automatic path currently handles standard parties
            * within the configured online party-size limit.
            *
            * Exceptional larger parties will use explicit admin table assignment
            * rather than weakening the public allocator.
            */
            $availability = $this->availabilityService->check(
                $date,
                $time,
                $guestCount,
                false
            );

            if (!$availability['available']) {
                $this->pdo->rollBack();

                throw new RuntimeException(
                    $this->availabilityFailureMessage(
                        $availability['reason']
                    )
                );
            }

            $allocation = $availability['allocation'];

            if (
                !is_array($allocation)
                || empty($allocation['table_ids'])
            ) {
                $this->pdo->rollBack();

                throw new RuntimeException(
                    'No valid table allocation was returned.'
                );
            }

            $bookingReference = $this->generateBookingReference();

            $statement = $this->pdo->prepare(
                '
                INSERT INTO reservations (
                    booking_reference,
                    reservation_date,
                    reservation_time,
                    reservation_end,
                    guest_count,
                    customer_name,
                    phone,
                    email,
                    notes,
                    status,
                    source
                )
                VALUES (
                    :booking_reference,
                    :reservation_date,
                    :reservation_time,
                    :reservation_end,
                    :guest_count,
                    :customer_name,
                    :phone,
                    :email,
                    :notes,
                    \'confirmed\',
                    :source
                )
                '
            );

            $statement->execute([
                'booking_reference' => $bookingReference,
                'reservation_date' => $availability['date'],
                'reservation_time' =>
                    $this->databaseTime($availability['time']),
                'reservation_end' =>
                    $this->databaseTime($availability['end_time']),
                'guest_count' => $guestCount,
                'customer_name' => $customerName,
                'phone' => $phone,
                'email' => $email,
                'notes' => $notes,
                'source' => $source,
            ]);

            $reservationId = (int) $this->pdo->lastInsertId();

            $tableStatement = $this->pdo->prepare(
                '
                INSERT INTO reservation_tables (
                    reservation_id,
                    table_id
                )
                VALUES (
                    :reservation_id,
                    :table_id
                )
                '
            );

            foreach ($allocation['table_ids'] as $tableId) {
                $tableStatement->execute([
                    'reservation_id' => $reservationId,
                    'table_id' => (int) $tableId,
                ]);
            }

            $this->pdo->commit();

            return [
                'id' => $reservationId,
                'booking_reference' => $bookingReference,
                'reservation_date' => $availability['date'],
                'reservation_time' => $availability['time'],
                'reservation_end' => $availability['end_time'],
                'guest_count' => $guestCount,
                'customer_name' => $customerName,
                'phone' => $phone,
                'email' => $email,
                'notes' => $notes,
                'status' => 'confirmed',
                'source' => $source,
                'allocation' => $allocation,
            ];

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Updates an existing reservation and safely recalculates its table allocation.
     *
     * The reservation being edited is excluded from the availability conflict
     * check, otherwise it would incorrectly conflict with its own currently
     * assigned table(s).
     *
     * The complete operation runs inside one database transaction:
     *
     * 1. Lock active restaurant tables.
     * 2. Confirm that the reservation exists.
     * 3. Re-check availability while excluding this reservation.
     * 4. Update reservation details.
     * 5. Remove the previous table assignment(s).
     * 6. Store the newly calculated table assignment(s).
     * 7. Commit everything together.
     *
     * If any step fails, the transaction is rolled back so the reservation can
     * never be left with mismatched reservation data and table assignments.
     *
     * @param array{
     *     date: string,
     *     time: string,
     *     guest_count: int,
     *     customer_name: string,
     *     phone: string,
     *     email?: string|null,
     *     notes?: string|null
     * } $data
     *
     * @return array{
     *     id: int,
     *     reservation_date: string,
     *     reservation_time: string,
     *     reservation_end: string,
     *     guest_count: int,
     *     customer_name: string,
     *     phone: string,
     *     email: ?string,
     *     notes: ?string,
     *     allocation: array
     * }
     */
    public function updateReservation(
        int $reservationId,
        array $data
    ): array {
        if ($reservationId < 1) {
            throw new RuntimeException(
                'Invalid reservation ID.'
            );
        }

        $date = trim((string) ($data['date'] ?? ''));
        $time = trim((string) ($data['time'] ?? ''));

        $guestCount = (int) ($data['guest_count'] ?? 0);

        $customerName = trim(
            (string) ($data['customer_name'] ?? '')
        );

        $phone = trim(
            (string) ($data['phone'] ?? '')
        );

        $email = isset($data['email'])
            ? trim((string) $data['email'])
            : null;

        $notes = isset($data['notes'])
            ? trim((string) $data['notes'])
            : null;


        // -------------------------------------------------------------------------
        // Defensive server-side validation
        // -------------------------------------------------------------------------

        if ($date === '' || $time === '') {
            throw new RuntimeException(
                'Reservation date and time are required.'
            );
        }

        if ($guestCount < 1) {
            throw new RuntimeException(
                'Guest count must be greater than zero.'
            );
        }

        if ($customerName === '') {
            throw new RuntimeException(
                'Customer name is required.'
            );
        }

        if ($phone === '') {
            throw new RuntimeException(
                'Phone number is required.'
            );
        }

        if (
            $email !== null
            && $email !== ''
            && filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            ) === false
        ) {
            throw new RuntimeException(
                'Email address is invalid.'
            );
        }

        $email = $email === ''
            ? null
            : $email;

        $notes = $notes === ''
            ? null
            : $notes;


        try {

            $this->pdo->beginTransaction();


            // ---------------------------------------------------------------------
            // Lock restaurant tables
            //
            // This uses the same concurrency protection as reservation creation.
            // Another reservation cannot claim the final suitable table while this
            // reservation is being recalculated.
            // ---------------------------------------------------------------------

            $this->lockActiveTables();


            // ---------------------------------------------------------------------
            // Confirm reservation still exists
            // ---------------------------------------------------------------------

            $existingStatement = $this->pdo->prepare(
                '
                SELECT id
                FROM reservations
                WHERE id = :id
                LIMIT 1
                '
            );

            $existingStatement->execute([
                'id' => $reservationId,
            ]);

            if ($existingStatement->fetchColumn() === false) {

                $this->pdo->rollBack();

                throw new RuntimeException(
                    'Reservation not found.'
                );
            }


            // ---------------------------------------------------------------------
            // Re-check availability
            //
            // false:
            // This is a staff/admin operation, so public online restrictions such
            // as the online cut-off and maximum online party size do not apply.
            //
            // $reservationId:
            // Exclude the reservation currently being edited from overlap checks.
            // ---------------------------------------------------------------------

            $availability = $this->availabilityService->check(
                $date,
                $time,
                $guestCount,
                false,
                $reservationId
            );

            if (!$availability['available']) {

                $this->pdo->rollBack();

                throw new RuntimeException(
                    $this->availabilityFailureMessage(
                        $availability['reason']
                    )
                );
            }

            $allocation = $availability['allocation'];

            if (
                !is_array($allocation)
                || empty($allocation['table_ids'])
            ) {
                $this->pdo->rollBack();

                throw new RuntimeException(
                    'No valid table allocation was returned.'
                );
            }


            // ---------------------------------------------------------------------
            // Update reservation data
            // ---------------------------------------------------------------------

            $updateStatement = $this->pdo->prepare(
                '
                UPDATE reservations
                SET
                    reservation_date = :reservation_date,
                    reservation_time = :reservation_time,
                    reservation_end = :reservation_end,
                    guest_count = :guest_count,
                    customer_name = :customer_name,
                    phone = :phone,
                    email = :email,
                    notes = :notes
                WHERE id = :id
                '
            );

            $updateStatement->execute([
                'reservation_date' =>
                    $availability['date'],

                'reservation_time' =>
                    $this->databaseTime(
                        $availability['time']
                    ),

                'reservation_end' =>
                    $this->databaseTime(
                        $availability['end_time']
                    ),

                'guest_count' =>
                    $guestCount,

                'customer_name' =>
                    $customerName,

                'phone' =>
                    $phone,

                'email' =>
                    $email,

                'notes' =>
                    $notes,

                'id' =>
                    $reservationId,
            ]);


            // ---------------------------------------------------------------------
            // Remove previous table assignment(s)
            // ---------------------------------------------------------------------

            $deleteTablesStatement = $this->pdo->prepare(
                '
                DELETE FROM reservation_tables
                WHERE reservation_id = :reservation_id
                '
            );

            $deleteTablesStatement->execute([
                'reservation_id' =>
                    $reservationId,
            ]);


            // ---------------------------------------------------------------------
            // Store new table assignment(s)
            // ---------------------------------------------------------------------

            $insertTableStatement = $this->pdo->prepare(
                '
                INSERT INTO reservation_tables (
                    reservation_id,
                    table_id
                )
                VALUES (
                    :reservation_id,
                    :table_id
                )
                '
            );

            foreach ($allocation['table_ids'] as $tableId) {

                $insertTableStatement->execute([
                    'reservation_id' =>
                        $reservationId,

                    'table_id' =>
                        (int) $tableId,
                ]);
            }


            // ---------------------------------------------------------------------
            // Everything succeeded
            // ---------------------------------------------------------------------

            $this->pdo->commit();

            return [
                'id' =>
                    $reservationId,

                'reservation_date' =>
                    $availability['date'],

                'reservation_time' =>
                    $availability['time'],

                'reservation_end' =>
                    $availability['end_time'],

                'guest_count' =>
                    $guestCount,

                'customer_name' =>
                    $customerName,

                'phone' =>
                    $phone,

                'email' =>
                    $email,

                'notes' =>
                    $notes,

                'allocation' =>
                    $allocation,
            ];

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Locks active physical table rows until the current transaction finishes.
     *
     * The result itself is irrelevant; SELECT ... FOR UPDATE exists purely
     * to obtain row-level locks.
     */
    private function lockActiveTables(): void
    {
        $statement = $this->pdo->query(
            '
            SELECT id
            FROM restaurant_tables
            WHERE active = 1
            ORDER BY id
            FOR UPDATE
            '
        );

        /*
         * Fetch the result so the statement is fully consumed before further
         * SQL statements are executed on the same connection.
         */
        $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Generates a customer-facing booking reference.
     *
     * Example:
     *
     * HPP-26-A4F91C
     *
     * HPP = Home Pizza & Pasta
     * 26  = current two-digit year
     * Remaining characters = secure random identifier
     */
    private function generateBookingReference(): string
    {
        /*
         * A database UNIQUE constraint also protects booking_reference.
         *
         * The random space is sufficiently large for this application, but
         * retry a few times in the extremely unlikely event of a collision.
         */
        for ($attempt = 0; $attempt < 5; $attempt++) {

            $reference =
                'HPP-'
                . date('y')
                . '-'
                . strtoupper(
                    bin2hex(random_bytes(3))
                );

            $statement = $this->pdo->prepare(
                '
                SELECT 1
                FROM reservations
                WHERE booking_reference = :booking_reference
                LIMIT 1
                '
            );

            $statement->execute([
                'booking_reference' => $reference,
            ]);

            if ($statement->fetchColumn() === false) {
                return $reference;
            }
        }

        throw new RuntimeException(
            'Unable to generate a unique booking reference.'
        );
    }

    /**
     * Maps internal availability failure codes to a service-level message.
     *
     * Public controllers will later translate these into polished Greek and
     * English customer-facing messages.
     */
    private function availabilityFailureMessage(
        ?string $reason
    ): string {
        return match ($reason) {

            'online_reservations_disabled' =>
                'Online reservations are unavailable for this date.',

            'invalid_guest_count' =>
                'The requested party size is not available for online booking.',

            'invalid_reservation_time' =>
                'The requested reservation time is invalid.',

            'slot_blocked' =>
                'The requested reservation time is unavailable.',

            'no_table_available' =>
                'No suitable table is available for the requested time.',

            default =>
                'The reservation could not be created.',
        };
    }

    /**
     * Converts application HH:MM time into MySQL TIME format.
     */
    private function databaseTime(string $time): string
    {
        return $time . ':00';
    }

    /**
     * Update the status of an existing reservation.
     */
    public function updateStatus(
        int $reservationId,
        string $status
    ): bool {
        $allowedStatuses = [
            'confirmed',
            'arrived',
            'completed',
            'cancelled',
            'no_show',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new \InvalidArgumentException(
                'Invalid reservation status.'
            );
        }

        $stmt = $this->pdo->prepare(
            'UPDATE reservations
            SET status = :status
            WHERE id = :id'
        );

        $stmt->execute([
            'status' => $status,
            'id' => $reservationId,
        ]);

        return $stmt->rowCount() > 0;
    }
}