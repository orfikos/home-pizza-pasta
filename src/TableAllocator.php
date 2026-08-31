<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * TableAllocator
 *
 * Selects the most appropriate physical table or valid table combination
 * for a reservation.
 *
 * IMPORTANT:
 * This class does not determine which tables are occupied at a particular
 * date/time. AvailabilityService is responsible for that.
 *
 * Instead, TableAllocator receives a list of table IDs that are currently
 * unavailable and determines the best remaining allocation.
 *
 * Allocation strategy:
 *
 * 1. Prefer a suitable single table.
 * 2. Among suitable single tables, prefer the smallest sufficient capacity.
 * 3. Use a configured merge only when no suitable single table exists.
 * 4. Never create arbitrary table combinations.
 *
 * This prevents unnecessary capacity waste. For example, a reservation for
 * two guests should use a 2-3 person table before consuming a 5-person table.
 */
final class TableAllocator
{
    public function __construct(
        private PDO $pdo
    ) {
    }

    /**
     * Finds the best table allocation for a party.
     *
     * @param int   $guestCount
     *     Number of guests requiring seating.
     *
     * @param int[] $unavailableTableIds
     *     IDs of tables already occupied or otherwise unavailable during
     *     the requested reservation period.
     *
     * @return array|null
     *     Allocation information or null when no valid allocation exists.
     *
     * Example single-table result:
     *
     * [
     *     'type' => 'single',
     *     'table_ids' => [3],
     *     'table_names' => ['Table 3'],
     *     'capacity' => 3
     * ]
     *
     * Example merged result:
     *
     * [
     *     'type' => 'merged',
     *     'table_ids' => [5, 6],
     *     'table_names' => ['Table 5', 'Table 6'],
     *     'capacity' => 5
     * ]
     */
    public function allocate(
        int $guestCount,
        array $unavailableTableIds = []
    ): ?array {
        if ($guestCount < 1) {
            return null;
        }

        /*
         * Normalize IDs before using them.
         *
         * This keeps comparisons predictable even if IDs arrive as strings
         * from database results or HTTP input.
         */
        $unavailableTableIds = array_values(
            array_unique(
                array_map('intval', $unavailableTableIds)
            )
        );

        // First choice: one suitable physical table.
        $singleTable = $this->findBestSingleTable(
            $guestCount,
            $unavailableTableIds
        );

        if ($singleTable !== null) {
            return [
                'type' => 'single',

                'table_ids' => [
                    (int) $singleTable['id'],
                ],

                'table_names' => [
                    $singleTable['name'],
                ],

                'capacity' =>
                    (int) $singleTable['max_capacity'],
            ];
        }

        /*
         * Second choice: an explicitly configured table connection.
         *
         * We only reach this point when no appropriate single table remains.
         */
        $mergedTables = $this->findBestMerge(
            $guestCount,
            $unavailableTableIds
        );

        if ($mergedTables !== null) {
            return [
                'type' => 'merged',

                'table_ids' => [
                    (int) $mergedTables['table_a_id'],
                    (int) $mergedTables['table_b_id'],
                ],

                'table_names' => [
                    $mergedTables['table_a_name'],
                    $mergedTables['table_b_name'],
                ],

                'capacity' =>
                    (int) $mergedTables['combined_capacity'],
            ];
        }

        return null;
    }

    /**
     * Finds the smallest active single table capable of seating the party.
     *
     * Ordering by max_capacity ASC is important:
     *
     * A party of two should not consume a five-person table while a
     * three-person table remains available.
     */
    private function findBestSingleTable(
        int $guestCount,
        array $unavailableTableIds
    ): ?array {
        $sql = '
            SELECT
                id,
                name,
                min_capacity,
                max_capacity,
                mergeable
            FROM restaurant_tables
            WHERE active = 1
            AND min_capacity <= :guest_count_min
            AND max_capacity >= :guest_count_max
        ';

        $parameters = [
            'guest_count_min' => $guestCount,
            'guest_count_max' => $guestCount,
        ];

        /*
         * Exclude tables already occupied during the requested period.
         *
         * PDO placeholders are generated dynamically because the number of
         * unavailable tables varies between reservation requests.
         */
        if ($unavailableTableIds !== []) {

            $placeholders = [];

            foreach (
                $unavailableTableIds as $index => $tableId
            ) {
                $placeholder = ':unavailable_' . $index;

                $placeholders[] = $placeholder;

                $parameters[
                    'unavailable_' . $index
                ] = $tableId;
            }

            $sql .= '
                AND id NOT IN (' .
                implode(', ', $placeholders) .
                ')
            ';
        }

        /*
         * Smallest sufficient table wins.
         *
         * min_capacity DESC acts as a secondary preference for a table whose
         * intended seating range more closely matches the requested party.
         *
         * display_order provides deterministic behaviour when capacities are
         * identical.
         */
        $sql .= '
            ORDER BY
                max_capacity ASC,
                min_capacity DESC,
                display_order ASC,
                id ASC
            LIMIT 1
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->execute($parameters);

        $table = $statement->fetch();

        return $table ?: null;
    }

    /**
     * Finds the smallest valid configured table connection for the party.
     *
     * Both physical tables must:
     * - Be active.
     * - Be marked as mergeable.
     * - Be currently available.
     *
     * The connection itself must also be active.
     *
     * Arbitrary combinations are intentionally impossible. If Table 5 and
     * Table 7 are not connected in table_connections, this allocator will
     * never combine them.
     */
    private function findBestMerge(
        int $guestCount,
        array $unavailableTableIds
    ): ?array {
        $sql = '
            SELECT
                tc.id AS connection_id,
                tc.combined_capacity,

                ta.id AS table_a_id,
                ta.name AS table_a_name,

                tb.id AS table_b_id,
                tb.name AS table_b_name

            FROM table_connections tc

            INNER JOIN restaurant_tables ta
                ON ta.id = tc.table_a_id

            INNER JOIN restaurant_tables tb
                ON tb.id = tc.table_b_id

            WHERE tc.active = 1

              AND ta.active = 1
              AND tb.active = 1

              AND ta.mergeable = 1
              AND tb.mergeable = 1

              AND tc.combined_capacity >= :guest_count
        ';

        $parameters = [
            'guest_count' => $guestCount,
        ];

        /*
         * A merge is invalid if either participating table is unavailable.
         */
        if ($unavailableTableIds !== []) {

            /*
            * Native PDO prepared statements require every named placeholder
            * occurrence to have a unique name.
            *
            * Because the unavailable-table list must be checked independently
            * against both sides of the merge, we generate two placeholder sets.
            */
            $tableAPlaceholders = [];
            $tableBPlaceholders = [];

            foreach ($unavailableTableIds as $index => $tableId) {

                $tableAKey = 'unavailable_a_' . $index;
                $tableBKey = 'unavailable_b_' . $index;

                $tableAPlaceholders[] = ':' . $tableAKey;
                $tableBPlaceholders[] = ':' . $tableBKey;

                $parameters[$tableAKey] = $tableId;
                $parameters[$tableBKey] = $tableId;
            }

            $sql .= '
                AND ta.id NOT IN (' .
                implode(', ', $tableAPlaceholders) .
                ')
                AND tb.id NOT IN (' .
                implode(', ', $tableBPlaceholders) .
                ')
            ';
        }

        /*
         * Prefer the smallest sufficient combined capacity.
         *
         * connection ID makes selection deterministic when multiple
         * equivalent combinations exist.
         */
        $sql .= '
            ORDER BY
                tc.combined_capacity ASC,
                tc.id ASC
            LIMIT 1
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->execute($parameters);

        $merge = $statement->fetch();

        return $merge ?: null;
    }
}