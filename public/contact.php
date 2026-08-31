<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = 'Contact — Home Antiparos';

$pageDescription =
    'Contact Home Antiparos, find us on the island and book your table.';

$publicCurrentPage = 'contact';

require __DIR__ . '/partials/header.php';

?>

<main class="contact-page">

    <section class="contact-hero">

        <div class="contact-hero-inner">

            <div>

                <p class="site-eyebrow">
                    Contact
                </p>

                <h1>
                    Find us in
                    <br>
                    Antiparos.
                </h1>

            </div>

            <div class="contact-intro">

                <p>
                    Planning dinner with us?
                    Find our location, contact details
                    and opening information below.
                </p>

                <a
                    href="/home-pizza-pasta/public/reservations.php"
                    class="button-primary"
                >
                    Book a Table
                </a>

            </div>

        </div>

    </section>


    <section class="contact-details">

        <div class="contact-details-grid">

            <article class="contact-detail">

                <p class="contact-label">
                    Location
                </p>

                <h2>
                    Main Street, Antiparos
                </h2>

                <p>
                    Antiparos 840 07, Greece
                </p>

            </article>


            <article class="contact-detail">

                <p class="contact-label">
                    Phone
                </p>

                <h2>
                    <a href="tel:+302284061736">
                        +30 22840 61736
                    </a>
                </h2>

            </article>


            <article class="contact-detail">

                <p class="contact-label">
                    Email
                </p>

                <h2>
                    <a href="mailto:info@example.com">
                        info@example.com
                    </a>
                </h2>

            </article>


            <article class="contact-detail">

                <p class="contact-label">
                    Social
                </p>

                <h2>
                    <a
                        href="#"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Instagram
                    </a>
                </h2>

            </article>

        </div>

    </section>


    <section class="contact-hours-map">

        <div class="contact-hours">

            <p class="site-eyebrow">
                Opening Hours
            </p>

            <h2>
                When to visit.
            </h2>

            <div class="opening-hours-list">

                <div>
                    <span>Monday</span>
                    <span>17:00 — 01:00</span>
                </div>

                <div>
                    <span>Tuesday</span>
                    <span>17:00 — 01:00</span>
                </div>

                <div>
                    <span>Wednesday</span>
                    <span>17:00 — 01:00</span>
                </div>

                <div>
                    <span>Thursday</span>
                    <span>17:00 — 01:00</span>
                </div>

                <div>
                    <span>Friday</span>
                    <span>17:00 — 01:00</span>
                </div>

                <div>
                    <span>Saturday</span>
                    <span>17:00 — 01:00</span>
                </div>

                <div>
                    <span>Sunday</span>
                    <span>17:00 — 01:00</span>
                </div>

            </div>

            <p class="contact-hours-note">
                Opening hours may vary during the season.
            </p>

            <p class="contact-hours-note">
                Reservation hours may differ from restaurant opening hours.
            </p>

        </div>


        <a
            class="contact-map-link"
            href="https://www.google.com/maps/place//data=!4m2!3m1!1s0x1498655b5324408f:0xc0f8c23cf6820b6e"
            target="_blank"
            rel="noopener noreferrer"
        >
            <div class="contact-map-placeholder">

                <div class="contact-map-content">

                    <span class="contact-map-label">
                        Home Pizza & Pasta
                    </span>

                    <strong>
                        Main Street
                        <br>
                        Antiparos 840 07
                    </strong>

                    <span class="contact-map-action">
                        Open in Google Maps →
                    </span>

                </div>

            </div>
        </a>

    </section>


    <section class="contact-cta">

        <div>

            <p class="site-eyebrow">
                Dinner
            </p>

            <h2>
                See you at Home.
            </h2>

        </div>

        <a
            href="/home-pizza-pasta/public/reservations.php"
            class="button-primary"
        >
            Book a Table
        </a>

    </section>

</main>

<?php require __DIR__ . '/partials/footer.php'; ?>