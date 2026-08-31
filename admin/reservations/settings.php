<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\AuthService;
use App\CsrfService;
use App\Database;

$pdo = Database::connection();

$auth = new AuthService($pdo);

if (!$auth->check()) {
    header('Location: ../login.php');
    exit;
}

$success = null;
$error = null;

$today = date('Y-m-d');


// -----------------------------------------------------------------------------
// POST actions
// -----------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!CsrfService::validate($_POST['_csrf'] ?? null)) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = trim(
            (string) ($_POST['action'] ?? '')
        );

        try {

            // -----------------------------------------------------------------
            // Save global reservation settings
            // -----------------------------------------------------------------

            if ($action === 'save_global_settings') {

                $onlineEnabled = isset(
                    $_POST['online_reservations_enabled']
                )
                    ? 1
                    : 0;

                $defaultFirstTime = trim(
                    (string) (
                        $_POST['default_first_time']
                        ?? ''
                    )
                );

                $defaultLastTime = trim(
                    (string) (
                        $_POST['default_last_time']
                        ?? ''
                    )
                );

                $slotInterval = (int) (
                    $_POST['slot_interval_minutes']
                    ?? 0
                );

                $duration = (int) (
                    $_POST[
                        'reservation_duration_minutes'
                    ]
                    ?? 0
                );

                $maxOnlineGuests = (int) (
                    $_POST['max_online_guests']
                    ?? 0
                );


                if (
                    !preg_match(
                        '/^\d{2}:\d{2}$/',
                        $defaultFirstTime
                    )
                ) {
                    throw new RuntimeException(
                        'Invalid default first reservation time.'
                    );
                }

                if (
                    !preg_match(
                        '/^\d{2}:\d{2}$/',
                        $defaultLastTime
                    )
                ) {
                    throw new RuntimeException(
                        'Invalid default last reservation time.'
                    );
                }

                if ($slotInterval < 5) {
                    throw new RuntimeException(
                        'Slot interval is too small.'
                    );
                }

                if ($duration < 15) {
                    throw new RuntimeException(
                        'Reservation duration is too small.'
                    );
                }

                if ($maxOnlineGuests < 1) {
                    throw new RuntimeException(
                        'Maximum online guests must be at least 1.'
                    );
                }


                $statement = $pdo->prepare(
                    '
                    UPDATE reservation_settings

                    SET
                        online_reservations_enabled =
                            :online_enabled,

                        default_first_time =
                            :default_first_time,

                        default_last_time =
                            :default_last_time,

                        slot_interval_minutes =
                            :slot_interval_minutes,

                        reservation_duration_minutes =
                            :reservation_duration_minutes,

                        max_online_guests =
                            :max_online_guests

                    WHERE id = 1
                    '
                );

                $statement->execute([
                    'online_enabled' =>
                        $onlineEnabled,

                    'default_first_time' =>
                        $defaultFirstTime . ':00',

                    'default_last_time' =>
                        $defaultLastTime . ':00',

                    'slot_interval_minutes' =>
                        $slotInterval,

                    'reservation_duration_minutes' =>
                        $duration,

                    'max_online_guests' =>
                        $maxOnlineGuests,
                ]);

                $success =
                    'Global reservation settings updated.';
            }


            // -----------------------------------------------------------------
            // Save weekly reservation rules
            // -----------------------------------------------------------------

            elseif ($action === 'save_weekly_rules') {

                $pdo->beginTransaction();

                $statement = $pdo->prepare(
                    '
                    UPDATE weekly_reservation_rules

                    SET
                        enabled = :enabled,
                        first_time = :first_time,
                        last_time = :last_time

                    WHERE weekday = :weekday
                    '
                );

                for ($weekday = 1; $weekday <= 7; $weekday++) {

                    $enabled = isset(
                        $_POST['enabled'][$weekday]
                    )
                        ? 1
                        : 0;

                    $firstTime = trim(
                        (string) (
                            $_POST['first_time'][$weekday]
                            ?? ''
                        )
                    );

                    $lastTime = trim(
                        (string) (
                            $_POST['last_time'][$weekday]
                            ?? ''
                        )
                    );


                    /*
                     * Empty weekly times mean:
                     * inherit global default reservation times.
                     */
                    $firstTime = $firstTime !== ''
                        ? $firstTime . ':00'
                        : null;

                    $lastTime = $lastTime !== ''
                        ? $lastTime . ':00'
                        : null;


                    $statement->execute([
                        'enabled' =>
                            $enabled,

                        'first_time' =>
                            $firstTime,

                        'last_time' =>
                            $lastTime,

                        'weekday' =>
                            $weekday,
                    ]);
                }

                $pdo->commit();

                $success =
                    'Weekly reservation rules updated.';
            }


            // -----------------------------------------------------------------
            // Stop online reservations today
            // -----------------------------------------------------------------

            elseif ($action === 'stop_today') {

                $statement = $pdo->prepare(
                    '
                    INSERT INTO special_reservation_dates (
                        reservation_date,
                        online_reservations_enabled,
                        note
                    )

                    VALUES (
                        :reservation_date,
                        0,
                        :note
                    )

                    ON DUPLICATE KEY UPDATE
                        online_reservations_enabled = 0,
                        note = :update_note
                    '
                );

                $statement->execute([
                    'reservation_date' =>
                        $today,

                    'note' =>
                        'Online reservations stopped manually by admin.',

                    'update_note' =>
                        'Online reservations stopped manually by admin.',
                ]);

                $success =
                    'Online reservations have been stopped for today.';
            }


            // -----------------------------------------------------------------
            // Resume online reservations today
            // -----------------------------------------------------------------

            elseif ($action === 'resume_today') {

                /*
                 * If a special-date rule already exists for today,
                 * explicitly enable online reservations.
                 *
                 * Existing custom first/last times remain untouched.
                 */
                $statement = $pdo->prepare(
                    '
                    INSERT INTO special_reservation_dates (
                        reservation_date,
                        online_reservations_enabled,
                        note
                    )

                    VALUES (
                        :reservation_date,
                        1,
                        :note
                    )

                    ON DUPLICATE KEY UPDATE
                        online_reservations_enabled = 1,
                        note = :update_note
                    '
                );

                $statement->execute([
                    'reservation_date' =>
                        $today,

                    'note' =>
                        'Online reservations resumed manually by admin.',

                    'update_note' =>
                        'Online reservations resumed manually by admin.',
                ]);

                $success =
                    'Online reservations are enabled for today.';
            }


            else {

                throw new RuntimeException(
                    'Unknown settings action.'
                );
            }

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $appDebug = filter_var(
                $_ENV['APP_DEBUG'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            $error = $appDebug
                ? $exception->getMessage()
                : 'The settings could not be updated.';
        }
    }
}


// -----------------------------------------------------------------------------
// Load global reservation settings
// -----------------------------------------------------------------------------

$statement = $pdo->query(
    '
    SELECT
        id,
        online_reservations_enabled,
        default_first_time,
        default_last_time,
        slot_interval_minutes,
        reservation_duration_minutes,
        max_online_guests

    FROM reservation_settings

    WHERE id = 1

    LIMIT 1
    '
);

$settings = $statement->fetch();

if (!$settings) {
    throw new RuntimeException(
        'Reservation settings row was not found.'
    );
}


// -----------------------------------------------------------------------------
// Load weekly reservation rules
// -----------------------------------------------------------------------------

$statement = $pdo->query(
    '
    SELECT
        weekday,
        enabled,
        first_time,
        last_time

    FROM weekly_reservation_rules

    ORDER BY weekday
    '
);

$weeklyRules = $statement->fetchAll();


// -----------------------------------------------------------------------------
// Load today's special-date override
// -----------------------------------------------------------------------------

$statement = $pdo->prepare(
    '
    SELECT
        online_reservations_enabled,
        first_time,
        last_time,
        note

    FROM special_reservation_dates

    WHERE reservation_date = :reservation_date

    LIMIT 1
    '
);

$statement->execute([
    'reservation_date' => $today,
]);

$todayOverride = $statement->fetch();


// -----------------------------------------------------------------------------
// Weekday labels
// -----------------------------------------------------------------------------

$weekdayLabels = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday',
];

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Reservation Settings — Home Pizza & Pasta
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css"
    >

</head>

<body>

<main class="admin-main admin-main--wide">

    <h1 class="admin-page-title">
        Reservation Settings
    </h1>

    <p class="admin-page-subtitle">
        Manage online reservations, booking times and weekly availability.
    </p>


    <?php

    $adminCurrentPage = 'settings';

    require dirname(__DIR__) . '/partials/nav.php';

    ?>


    <?php if ($success !== null): ?>

        <div class="admin-success">

            <?= htmlspecialchars(
                $success,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== null): ?>

        <div
            class="admin-error"
            role="alert"
        >

            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>


    <!-- ================================================================
         TODAY QUICK CONTROL
         ================================================================ -->

    <section class="admin-card settings-section">

        <h2>
            Today
        </h2>

        <p>
            <strong>Date:</strong>
            <?= htmlspecialchars(
                $today,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>


        <?php if ($todayOverride): ?>

            <p>
                <strong>Special override:</strong>

                <?php if (
                    $todayOverride[
                        'online_reservations_enabled'
                    ] === null
                ): ?>

                    Inherits normal rules

                <?php elseif (
                    (int) $todayOverride[
                        'online_reservations_enabled'
                    ] === 1
                ): ?>

                    Online reservations enabled

                <?php else: ?>

                    Online reservations stopped

                <?php endif; ?>

            </p>

        <?php else: ?>

            <p>
                No special override is set for today.
            </p>

        <?php endif; ?>


        <div class="settings-actions">

            <form method="post">

                <input
                    type="hidden"
                    name="_csrf"
                    value="<?= htmlspecialchars(
                        CsrfService::token(),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="stop_today"
                >

                <button
                    type="submit"
                    class="admin-button"
                >
                    Stop Reservations Today
                </button>

            </form>


            <form method="post">

                <input
                    type="hidden"
                    name="_csrf"
                    value="<?= htmlspecialchars(
                        CsrfService::token(),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="resume_today"
                >

                <button
                    type="submit"
                    class="admin-button"
                >
                    Resume Reservations Today
                </button>

            </form>

        </div>

    </section>


    <!-- ================================================================
         GLOBAL SETTINGS
         ================================================================ -->

    <section class="admin-card settings-section">

        <h2>
            Global Settings
        </h2>


        <form method="post">

            <input
                type="hidden"
                name="_csrf"
                value="<?= htmlspecialchars(
                    CsrfService::token(),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="save_global_settings"
            >


            <div class="settings-checkbox">

                <label>

                    <input
                        type="checkbox"
                        name="online_reservations_enabled"
                        value="1"
                        <?= (int) $settings[
                            'online_reservations_enabled'
                        ] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    Online reservations enabled

                </label>

            </div>


            <div class="settings-grid">

                <div class="form-group">

                    <label for="default-first-time">
                        Default First Time
                    </label>

                    <input
                        type="time"
                        id="default-first-time"
                        name="default_first_time"
                        value="<?= htmlspecialchars(
                            substr(
                                $settings[
                                    'default_first_time'
                                ],
                                0,
                                5
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="default-last-time">
                        Default Last Time
                    </label>

                    <input
                        type="time"
                        id="default-last-time"
                        name="default_last_time"
                        value="<?= htmlspecialchars(
                            substr(
                                $settings[
                                    'default_last_time'
                                ],
                                0,
                                5
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="slot-interval">
                        Slot Interval (minutes)
                    </label>

                    <input
                        type="number"
                        id="slot-interval"
                        name="slot_interval_minutes"
                        min="5"
                        step="5"
                        value="<?= (int) $settings[
                            'slot_interval_minutes'
                        ] ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="duration">
                        Reservation Duration (minutes)
                    </label>

                    <input
                        type="number"
                        id="duration"
                        name="reservation_duration_minutes"
                        min="15"
                        step="15"
                        value="<?= (int) $settings[
                            'reservation_duration_minutes'
                        ] ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="max-guests">
                        Maximum Online Guests
                    </label>

                    <input
                        type="number"
                        id="max-guests"
                        name="max_online_guests"
                        min="1"
                        value="<?= (int) $settings[
                            'max_online_guests'
                        ] ?>"
                        required
                    >

                </div>

            </div>


            <div class="settings-save">

                <button
                    type="submit"
                    class="admin-button"
                >
                    Save Global Settings
                </button>

            </div>

        </form>

    </section>


    <!-- ================================================================
         WEEKLY RULES
         ================================================================ -->

    <section class="admin-card settings-section">

        <h2>
            Weekly Reservation Rules
        </h2>

        <p>
            Empty times inherit the global default reservation times.
        </p>


        <form method="post">

            <input
                type="hidden"
                name="_csrf"
                value="<?= htmlspecialchars(
                    CsrfService::token(),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="save_weekly_rules"
            >


            <div class="weekly-rules">

                <?php foreach ($weeklyRules as $rule): ?>

                    <?php

                    $weekday = (int) $rule['weekday'];

                    ?>

                    <div class="weekly-rule">

                        <div class="weekly-day">

                            <strong>
                                <?= htmlspecialchars(
                                    $weekdayLabels[
                                        $weekday
                                    ] ?? 'Unknown',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>

                            <label>

                                <input
                                    type="checkbox"
                                    name="enabled[<?= $weekday ?>]"
                                    value="1"
                                    <?= (int) $rule[
                                        'enabled'
                                    ] === 1
                                        ? 'checked'
                                        : '' ?>
                                >

                                Enabled

                            </label>

                        </div>


                        <div class="form-group">

                            <label>
                                First Time
                            </label>

                            <input
                                type="time"
                                name="first_time[<?= $weekday ?>]"
                                value="<?= htmlspecialchars(
                                    $rule['first_time']
                                        ? substr(
                                            $rule[
                                                'first_time'
                                            ],
                                            0,
                                            5
                                        )
                                        : '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >

                        </div>


                        <div class="form-group">

                            <label>
                                Last Time
                            </label>

                            <input
                                type="time"
                                name="last_time[<?= $weekday ?>]"
                                value="<?= htmlspecialchars(
                                    $rule['last_time']
                                        ? substr(
                                            $rule[
                                                'last_time'
                                            ],
                                            0,
                                            5
                                        )
                                        : '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


            <div class="settings-save">

                <button
                    type="submit"
                    class="admin-button"
                >
                    Save Weekly Rules
                </button>

            </div>

        </form>

    </section>

</main>

</body>

</html>