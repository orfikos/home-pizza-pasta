<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

$today = (new DateTimeImmutable('today'))->format('Y-m-d');

$pageTitle = 'Book a Table — Home Antiparos';

$pageDescription =
    'Reserve a table at Home Pizza & Pasta in Antiparos.';

$publicCurrentPage = 'reservations';

require __DIR__ . '/partials/header.php';

?>

<main class="site-main">

    <section class="reservation-page">

        <section class="reservation-card">

            <header class="reservation-header">

                <p class="eyebrow">
                    Home Pizza & Pasta — Antiparos
                </p>

                <h1>
                    Book a Table
                </h1>

                <p>
                    Choose your date and party size to see the
                    available reservation times.
                </p>

            </header>


            <form
                id="reservation-search-form"
                class="reservation-search-form"
            >

                <div class="form-group">

                    <label for="reservation-date">
                        Date
                    </label>

                    <input
                        type="date"
                        id="reservation-date"
                        name="date"
                        min="<?= htmlspecialchars(
                            $today,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="guest-count">
                        Guests
                    </label>

                    <select
                        id="guest-count"
                        name="guests"
                        required
                    >

                        <option value="">
                            Select guests
                        </option>

                        <option value="1">1 guest</option>
                        <option value="2">2 guests</option>
                        <option value="3">3 guests</option>
                        <option value="4">4 guests</option>
                        <option value="5">5 guests</option>

                    </select>

                </div>


                <button
                    type="submit"
                    class="primary-button"
                >
                    Check Availability
                </button>

            </form>


            <p class="large-group-message">
                For groups larger than 5 guests,
                please contact us directly.
            </p>


            <section
                id="availability-result"
                class="availability-result"
                aria-live="polite"
            ></section>


            <section
                id="reservation-details-section"
                class="reservation-details-section"
                hidden
            >

                <h2>
                    Your Details
                </h2>

                <p id="reservation-summary"></p>


                <form id="reservation-details-form">

                    <input
                        type="hidden"
                        id="selected-date"
                        name="date"
                    >

                    <input
                        type="hidden"
                        id="selected-guests"
                        name="guest_count"
                    >

                    <input
                        type="hidden"
                        id="selected-time"
                        name="time"
                    >


                    <div class="form-group">

                        <label for="customer-name">
                            Full name
                        </label>

                        <input
                            type="text"
                            id="customer-name"
                            name="customer_name"
                            autocomplete="name"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="customer-phone">
                            Phone
                        </label>

                        <input
                            type="tel"
                            id="customer-phone"
                            name="phone"
                            autocomplete="tel"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="customer-email">
                            Email
                            <span class="optional-label">
                                Optional
                            </span>
                        </label>

                        <input
                            type="email"
                            id="customer-email"
                            name="email"
                            autocomplete="email"
                        >

                    </div>


                    <div class="form-group">

                        <label for="customer-notes">
                            Special requests
                            <span class="optional-label">
                                Optional
                            </span>
                        </label>

                        <textarea
                            id="customer-notes"
                            name="notes"
                            rows="4"
                        ></textarea>

                    </div>


                    <button
                        type="submit"
                        class="primary-button"
                    >
                        Confirm Reservation
                    </button>

                </form>

            </section>

        </section>

    </section>

</main>


<script src="/home-pizza-pasta/public/assets/js/reservations.js"></script>

<?php require __DIR__ . '/partials/footer.php'; ?>