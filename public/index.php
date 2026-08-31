<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = 'Home Antiparos — Pizza & Fresh Pasta';

$pageDescription =
    'Handmade pizza, fresh pasta and Mediterranean flavours in Antiparos, Greece.';

$publicCurrentPage = 'home';

require __DIR__ . '/partials/header.php';

?>

<main>

    <!-- ================================================================
         HERO
         ================================================================ -->

    <section class="home-hero">

        <div class="home-hero-inner">

            <div class="home-hero-content">

                <p class="site-eyebrow">
                    Home · Antiparos
                </p>

                <h1 class="home-hero-title">
                    Pizza & pasta,
                    <br>
                    made like home.
                </h1>

                <p class="home-hero-text">
                    Handmade pizza dough, fresh pasta and simple
                    Mediterranean flavours served in the heart of Antiparos.
                </p>

                <div class="home-hero-actions">

                    <a
                        href="/home-pizza-pasta/public/reservations.php"
                        class="button-primary"
                    >
                        Book a Table
                    </a>

                    <a
                        href="/home-pizza-pasta/public/menu.php"
                        class="button-secondary"
                    >
                        View Menu
                    </a>

                </div>

            </div>


            <div class="home-hero-visual">

                <div class="home-photo-placeholder">

                    <img
                        src="/home-pizza-pasta/public/assets/images/primavera.png"
                        alt="Home Pizza & Pasta in Antiparos"
                        class="home-hero-image"
                    >

                </div>

            </div>

        </div>

    </section>


    <!-- ================================================================
         INTRO
         ================================================================ -->

    <section class="home-intro site-section">

        <div class="home-intro-grid">

            <div>

                <p class="site-eyebrow">
                    Our kitchen
                </p>

                <h2 class="home-section-title">
                    Simple ingredients.
                    <br>
                    Made properly.
                </h2>

            </div>

            <div class="home-intro-copy">

                <p>
                    At Home, pizza dough is prepared by hand and our
                    pasta is made fresh, bringing together Italian
                    inspiration with the relaxed character of Antiparos.
                </p>

                <p>
                    No unnecessary complications. Good ingredients,
                    careful preparation and food made to be enjoyed
                    around the table.
                </p>

                <a
                    href="/home-pizza-pasta/public/story.php"
                    class="text-link"
                >
                    Discover our story →
                </a>

            </div>

        </div>

    </section>


    <!-- ================================================================
         PIZZA / PASTA FEATURE
         ================================================================ -->

    <section class="home-food-section site-section">

        <div class="home-food-heading">

            <span class="menu-style-heading">
                Pizza
            </span>

            <span class="menu-style-heading">
                Pasta Fresca
            </span>

        </div>


        <div class="home-food-grid">

            <article class="home-food-feature">

                <div class="home-food-image-placeholder">

                    <img
                        src="/home-pizza-pasta/public/assets/images/capritsiosa.png"
                        alt="Handmade pizza at Home Antiparos"
                        class="home-food-image"
                    >

                </div>

                <div class="home-food-copy">

                    <h3>
                        Handmade Pizza
                    </h3>

                    <p>
                        Thin Italian-style pizza, handmade dough,
                        quality ingredients and baked in our
                        professional pizza oven.
                    </p>

                </div>

            </article>


            <article class="home-food-feature">

                <div class="home-food-image-placeholder">

                    <img
                        src="/home-pizza-pasta/public/assets/images/carbonara-portrait.png"
                        alt="Fresh pasta at Home Antiparos"
                        class="home-food-image"
                    >

                </div>

                <div class="home-food-copy">

                    <h3>
                        Fresh Pasta
                    </h3>

                    <p>
                        Fresh pasta dishes prepared with straightforward
                        sauces, seasonal ingredients and generous flavours.
                    </p>

                </div>

            </article>

        </div>

    </section>


    <!-- ================================================================
         EXPERIENCE / ANTIPAROS
         ================================================================ -->

    <section class="home-experience">

        <div class="home-experience-inner">

            <div>

                <p class="site-eyebrow">
                    Antiparos
                </p>

                <h2>
                    A place to feel at home.
                </h2>

            </div>

            <div>

                <p>
                    Casual, welcoming and made for long summer evenings.
                    Join us for dinner in Antiparos with family,
                    friends and food made with care.
                </p>

            </div>

        </div>

    </section>


    <!-- ================================================================
         FINAL CTA
         ================================================================ -->

    <section class="home-cta">

        <div class="home-cta-inner">

            <div>

                <p class="site-eyebrow">
                    Dinner in Antiparos
                </p>

                <h2>
                    Your table is waiting.
                </h2>

            </div>

            <a
                href="/home-pizza-pasta/public/reservations.php"
                class="button-primary"
            >
                Book a Table
            </a>

        </div>

    </section>

</main>

<?php require __DIR__ . '/partials/footer.php'; ?>