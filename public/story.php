<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = 'Our Story — Home Antiparos';

$pageDescription =
    'Discover the story behind Home Antiparos, handmade pizza and fresh pasta in the heart of Antiparos.';

$publicCurrentPage = 'story';

require __DIR__ . '/partials/header.php';

?>

<main class="story-page">

    <section class="story-hero">

        <div class="story-hero-inner">

            <div class="story-hero-copy">

                <p class="site-eyebrow">
                    Our Story
                </p>

                <h1>
                    Made with care.
                    <br>
                    Served like home.
                </h1>

                <p class="story-lead">
                    Home Pizza & Pasta is a family-owned restaurant
                    in Antiparos, built around simple food,
                    handmade preparation and a relaxed atmosphere.
                </p>

            </div>


            <div class="story-hero-visual">

                <div class="story-photo-placeholder">

                    <img
                        src="/home-pizza-pasta/public/assets/images/calzzone.png"
                        alt="Home Pizza & Pasta in Antiparos"
                        class="story-hero-image"
                    >

                </div>

            </div>

        </div>

    </section>


    <section class="story-section">

        <div class="story-grid">

            <div>

                <span class="menu-style-heading">
                    Handmade
                </span>

            </div>

            <div class="story-copy">

                <h2>
                    Pizza dough made by hand.
                    Pasta made fresh.
                </h2>

                <p>
                    Our kitchen is focused on straightforward food
                    prepared with attention to the details that matter.
                    Pizza dough is handmade, our pasta is prepared fresh,
                    and dishes are built around quality ingredients
                    and balanced flavours.
                </p>

                <p>
                    The result is food inspired by Italian tradition,
                    but served in the relaxed rhythm of Antiparos.
                </p>

            </div>

        </div>

    </section>


    <section class="story-highlight">

        <div class="story-highlight-inner">

            <div>

                <p class="site-eyebrow">
                    The idea
                </p>

                <h2>
                    A place where dinner feels easy.
                </h2>

            </div>

            <div>

                <p>
                    Home was created as a casual place for families,
                    friends and visitors to sit down, share food
                    and enjoy the evening without unnecessary formality.
                </p>

                <p>
                    Good pizza, fresh pasta, a welcoming table
                    and the atmosphere of Antiparos are the heart
                    of what we do.
                </p>

            </div>

        </div>

    </section>


    <section class="story-section">

        <div class="story-grid">

            <div>

                <span class="menu-style-heading">
                    Antiparos
                </span>

            </div>

            <div class="story-copy">

                <h2>
                    Part of the island.
                </h2>

                <p>
                    Home is shaped by the character of Antiparos:
                    simple, warm and unhurried.
                </p>

                <p>
                    Whether you are joining us after a day at the beach,
                    meeting friends for dinner or sharing a table
                    with family, the goal is always the same —
                    to make you feel at home.
                </p>

            </div>

        </div>

    </section>


    <section class="story-cta">

        <div class="story-cta-inner">

            <div>

                <p class="site-eyebrow">
                    Visit us
                </p>

                <h2>
                    Come have dinner with us.
                </h2>

            </div>

            <div class="story-cta-actions">

                <a
                    href="/home-pizza-pasta/public/menu.php"
                    class="button-secondary"
                >
                    View Menu
                </a>

                <a
                    href="/home-pizza-pasta/public/reservations.php"
                    class="button-primary"
                >
                    Book a Table
                </a>

            </div>

        </div>

    </section>

</main>

<?php require __DIR__ . '/partials/footer.php'; ?>