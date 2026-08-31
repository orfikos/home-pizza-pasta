<?php

$publicCurrentPage = $publicCurrentPage ?? '';

?>

<header class="site-header">

    <div class="site-header-inner">

        <a
            href="/home-pizza-pasta/public/index.php"
            class="site-brand"
            aria-label="Home Antiparos"
        >

            <span class="site-brand-script">
                home
            </span>

            <span class="site-brand-location">
                antiparos
            </span>

        </a>


        <nav
            class="site-nav"
            aria-label="Main navigation"
        >

            <a
                href="/home-pizza-pasta/public/index.php"
                <?= $publicCurrentPage === 'home'
                    ? 'aria-current="page"'
                    : '' ?>
            >
                Home
            </a>

            <a
                href="/home-pizza-pasta/public/story.php"
                <?= $publicCurrentPage === 'story'
                    ? 'aria-current="page"'
                    : '' ?>
            >
                Our Story
            </a>

            <a
                href="/home-pizza-pasta/public/menu.php"
                <?= $publicCurrentPage === 'menu'
                    ? 'aria-current="page"'
                    : '' ?>
            >
                Menu
            </a>

            <a
                href="/home-pizza-pasta/public/contact.php"
                <?= $publicCurrentPage === 'contact'
                    ? 'aria-current="page"'
                    : '' ?>
            >
                Contact
            </a>

        </nav>


        <div class="site-header-actions">

            <div class="language-switcher">
                <button
                    type="button"
                    class="language-option is-active"
                >
                    EN
                </button>

                <span>/</span>

                <button
                    type="button"
                    class="language-option"
                >
                    GR
                </button>
            </div>


            <a
                href="/home-pizza-pasta/public/reservations.php"
                class="site-book-button"
                <?= $publicCurrentPage === 'reservations'
                    ? 'aria-current="page"'
                    : '' ?>
            >
                Book a Table
            </a>

        </div>

    </div>

</header>