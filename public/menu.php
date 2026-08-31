<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = 'Menu — Home Antiparos';

$pageDescription =
    'Explore the menu of Home Antiparos: appetizers, salads, pizza, fresh pasta, wines and drinks.';

$publicCurrentPage = 'menu';

require __DIR__ . '/partials/header.php';


$sections = [

    [
        'id' => 'appetizers',
        'title_gr' => 'Ορεκτικά',
        'title_en' => 'Appetizers',

        'items' => [

            [
                'gr_name' => 'Μπρουσκέτα με Πέστο Βασιλικού',
                'gr_description' => 'Ντοματίνια, Παρμεζάνα',

                'en_name' => 'Bruschetta with Basil Pesto',
                'en_description' => 'Cherry Tomatoes, Parmesan Cheese',

                'price' => '10,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Μπρουσκέτα με Ξινομυζήθρα',
                'gr_description' => 'Ντοματίνια, Κάσιους, Μέλι',

                'en_name' => 'Bruschetta with Local Soft Cheese (xynomizithra)',
                'en_description' => 'Cherry Tomatoes, Cashew Nuts, Honey',

                'price' => '10,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Ραβιόλι με Γέμιση Μοτσαρέλα',
                'gr_description' => 'Βασιλικός, Σάλτσα Παρμεζάνας',

                'en_name' => 'Ravioli Stuffed with Mozzarella Cheese',
                'en_description' => 'Basil, Parmesan Sauce',

                'price' => '12,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Μανιτάρια Ψητά',
                'gr_description' =>
                    'Ρόκα, Νιφάδες Παρμεζάνας, Προσούτο Ωμό, Βινεγκρέτ με Πετιμέζι',

                'en_name' => 'Baked Mushrooms',
                'en_description' =>
                    'Rocket Leaves, Parmesan Flakes, Prosciutto Crudo, Grape Molasses Vinaigrette Dressing',

                'price' => '12,00€',
            ],

            [
                'gr_name' => 'Σκορδόψωμο',
                'gr_description' =>
                    'Σκόρδο, Βούτυρο, Παρμεζάνα, Μαϊντανός',

                'en_name' => 'Garlic Bread',
                'en_description' =>
                    'Garlic, Butter, Parmesan Cheese, Parsley',

                'price' => '7,00€',
            ],

        ],
    ],


    [
        'id' => 'salads',
        'title_gr' => 'Σαλάτες',
        'title_en' => 'Salads',

        'items' => [

            [
                'gr_name' => 'Καπρέζε',
                'gr_description' =>
                    'Ντοματίνια, Μοτσαρέλα, Πέστο Βασιλικού, Μαύρες Ελιές, Ρίγανη, ε.π. Ελαιόλαδο',

                'en_name' => 'Caprese',
                'en_description' =>
                    'Cherry Tomatoes, Mozzarella Cheese, Basil Pesto, Black Olives, Oregano, E.V.O Oil',

                'price' => '15,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Milano',
                'gr_description' =>
                    'Ανάμεικτη Πράσινη Σαλάτα με Ντοματίνια, Αχλάδι, Μοτσαρέλα, Καρύδια, Σαλάμι Μιλάνο, Βινεγκρέτ με Μέλι',

                'en_name' => 'Milano',
                'en_description' =>
                    'Mixed Green Salad with Cherry Tomatoes, Pear, Mozzarella Cheese, Walnuts, Salami Milano, Honey Vinaigrette Dressing',

                'price' => '15,00€',
            ],

            [
                'gr_name' => 'Ανάμεικτη',
                'gr_description' =>
                    'Πράσινη Σαλάτα με Ψητό Τυρί Ταλέτζιο, Τραγανό Προσούτο, Αποξηραμένα Σύκα, Ντοματίνια, Ντρέσινγκ Μουστάρδας και Μέλι',

                'en_name' => 'Mix',
                'en_description' =>
                    'Green Salad with Grilled Talagani Cheese, Crispy Prosciutto, Dried Figs, Cherry Tomatoes, Mustard and Honey Dressing',

                'price' => '15,00€',
            ],

            [
                'gr_name' => 'Citrus',
                'gr_description' =>
                    'Ρόκα, Σπανάκι, Φέτες Πορτοκαλιού, Νιφάδες Παρμεζάνας, Ντοματίνια, Μπρεζάολα, Φυστίκι Αιγίνης, Σάλτσα με Λευκό Ξύδι & ε.π. Ελαιόλαδο',

                'en_name' => 'Citrus',
                'en_description' =>
                    'Rocket Leaves, Spinach, Orange Slices, Parmesan Flakes, Cherry Tomatoes, Bresaola, Pistachio, Vinaigrette with E.V.O Oil and White Vinegar',

                'price' => '15,00€',
            ],

        ],

        'extras' => [
            [
                'gr' => 'Ψωμί',
                'en' => 'Bread',
                'description_gr' => 'Ψήνεται τη στιγμή της παραγγελίας',
                'description_en' => 'Bread baked to order',
                'price' => '1,00€',
            ],
        ],
    ],


    [
        'id' => 'pizza',
        'title_gr' => 'Πίτσες',
        'title_en' => 'Pizza',

        'items' => [

            [
                'gr_name' => 'Μαργαρίτα',
                'gr_description' => 'Σάλτσα Ντομάτας, Μοτσαρέλα, Βασιλικός',

                'en_name' => 'Margherita',
                'en_description' => 'Tomato Sauce, Mozzarella Cheese, Basil',

                'price' => '15,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Χωριό',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Ξινομυζήθρα, Πράσινη Πιπεριά, Κρεμμύδι, Ελιές, Κάπαρη, Ντοματίνια, Ρίγανη, ε.π. Ελαιόλαδο',

                'en_name' => 'Chorio',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Local Soft Cheese (xynomizithra), Green Pepper, Onion, Olives, Capers, Cherry Tomatoes, Oregano, E.V.O Oil',

                'price' => '18,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Πιπεράτη και Λευκή',
                'gr_description' =>
                    'Κρέμα Γάλακτος, Μοτσαρέλα, Κολοκύθι, Μανιτάρια, Μαύρο Πιπέρι',

                'en_name' => 'White & Peppery',
                'en_description' =>
                    'Heavy Cream, Mozzarella Cheese, Zucchini, Mushrooms, Black Pepper',

                'price' => '17,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Μελιτζάνα',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Μελιτζάνα, Νιφάδες Παρμεζάνας, Ντοματίνια, Σκόρδο',

                'en_name' => 'Eggplant',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Eggplant, Parmesan Flakes, Cherry Tomatoes, Garlic',

                'price' => '20,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Ταρτούφο',
                'gr_description' =>
                    'Κρέμα Τρούφας και Μανιταριών, Μοτσαρέλα, Καπνιστό Τυρί, Μανιτάρια, Βασιλικός',

                'en_name' => 'Truffle',
                'en_description' =>
                    'Truffle Mushroom Cream, Mozzarella Cheese, Smoked Cheese, Mushrooms, Basil',

                'price' => '21,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Μπρεζάολα',
                'gr_description' =>
                    'Μοτσαρέλα, Κατσικίσιο Τυρί, Ξερά Σύκα, Bresaola Μόσχου, Ρόκα, Κρέμα Βαλσάμικου, Φυστίκι Αιγίνης',

                'en_name' => 'Bresaola',
                'en_description' =>
                    'Mozzarella, Goat Cheese, Dried Figs, Beef Bresaola, Pistachio, Rocket Leaves and Balsamic Glaze',

                'price' => '22,00€',
            ],

            [
                'gr_name' => 'Μπέικον',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Μπέικον, Κρεμμύδι, Ρίγανη',

                'en_name' => 'Bacon',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Bacon, Onion, Oregano',

                'price' => '18,00€',
            ],

            [
                'gr_name' => 'Προσούτο Βραστό (Ζαμπόν)',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Προσούτο Βραστό (Ζαμπόν)',

                'en_name' => 'Prosciutto Cotto (ham)',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Prosciutto Cotto (ham)',

                'price' => '18,00€',
            ],

            [
                'gr_name' => 'Προσούτο Βραστό (Ζαμπόν) - Μανιτάρια',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Προσούτο Βραστό (Ζαμπόν), Μανιτάρια',

                'en_name' => 'Prosciutto Cotto (ham) - Mushrooms',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Prosciutto Cotto (ham), Mushrooms',

                'price' => '19,00€',
            ],

            [
                'gr_name' => 'Κουκουρμπίτα',
                'gr_description' =>
                    'Κρέμα Κολοκύθας, Μοτσαρέλα, Γκοργκοντζόλα, Nduja (πικάντικη πάστα αλλαντικού), Καρύδι και Μέλι',

                'en_name' => 'Cucurbita',
                'en_description' =>
                    'Crema di Zucca, Mozzarella Cheese, Gorgonzola, Nduja (spicy meat paste), Walnuts and Honey',

                'price' => '22,00€',
            ],

            [
                'gr_name' => 'Μάγκνους',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Τόνος, Ελιές, Κρεμμύδι',

                'en_name' => 'Magnus',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Tuna, Black Olives and Red Onion',

                'price' => '18,00€',
            ],

            [
                'gr_name' => 'Ρόκα Παρμεζάνα',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Νιφάδες Παρμεζάνας, Προσούτο Ωμό, Ρόκα, Ντοματίνια',

                'en_name' => 'Parmesan and Rocket Leaves',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Parmesan Flakes, Prosciutto Crudo, Rocket Leaves, Cherry Tomatoes',

                'price' => '21,00€',
            ],

            [
                'gr_name' => 'Καρύδι',
                'gr_description' =>
                    'Μοτσαρέλα, Γκοργκοντζόλα, Προσούτο Ωμό, Καρύδια, Αχλάδι',

                'en_name' => 'Walnuts',
                'en_description' =>
                    'Mozzarella Cheese, Gorgonzola, Prosciutto Crudo, Walnuts, Pear',

                'price' => '21,00€',
            ],

            [
                'gr_name' => 'Καπριτσιόζα',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Προσούτο Βραστό (Ζαμπόν), Μανιτάρια, Αγκινάρες, Μαύρες Ελιές',

                'en_name' => 'Capricciosa',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Prosciutto Cotto (ham), Mushrooms, Artichokes, Black Olives',

                'price' => '21,00€',
            ],

            [
                'gr_name' => 'Καλτσόνε',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Μανιτάρια, Προσούτο Βραστό (Ζαμπόν)',

                'en_name' => 'Calzone',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Mushrooms, Prosciutto Cotto (ham)',

                'price' => '18,00€',
            ],

            [
                'gr_name' => 'Νάπολι',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Σαλάμι Napoli, Κρεμμύδι, Ρίγανη',

                'en_name' => 'Napoli',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Salami Napoli, Onion, Oregano',

                'price' => '18,00€',
            ],

            [
                'gr_name' => 'Πεπερόνι',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Σαλάμι Πεπερόνι',

                'en_name' => 'Pepperoni',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Salami Pepperoni',

                'price' => '18,00€',
            ],

            [
                'gr_name' => 'Ντιάβολα',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Σαλάμι Καυτερό, Πεπερόνι, Κρεμμύδι, Καυτερό Λάδι',

                'en_name' => 'Diavola',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Spicy Salami, Pepperoni, Onion, Spicy Oil',

                'price' => '21,00€',
            ],

            [
                'gr_name' => 'Αλλαντικών',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Προσούτο Βραστό (Ζαμπόν), Σαλάμι Καυτερό, Λουκάνικο, Μπέικον, Πράσινη Πιπεριά',

                'en_name' => 'Meat',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Prosciutto Cotto (ham), Spicy Salami, Sausage, Bacon, Green Pepper',

                'price' => '21,00€',
            ],

            [
                'gr_name' => 'Ρομάνα',
                'gr_description' =>
                    'Σάλτσα Ντομάτας, Μοτσαρέλα, Γαύρος Μαρινάτος, Μαύρες Ελιές, Κάπαρη, Ρίγανη',

                'en_name' => 'Romana',
                'en_description' =>
                    'Tomato Sauce, Mozzarella Cheese, Marinated Anchovies, Black Olives, Capers, Oregano',

                'price' => '18,00€',
            ],

        ],

        'extras' => [

            [
                'gr' => 'Τυρί | Αλλαντικά',
                'en' => 'Cheese | Cold Cuts',
                'price' => '1,50€',
            ],

            [
                'gr' => 'Ντοματίνια | Μανιτάρια | Λαχανικά',
                'en' => 'Cherry Tomatoes | Mushrooms | Veggie',
                'price' => '1,00€',
            ],

        ],
    ],


    [
        'id' => 'pasta',
        'title_gr' => 'Φρέσκα Ζυμαρικά',
        'title_en' => 'Pasta Fresca',

        'items' => [

            [
                'gr_name' => 'Λιγκουίνι Πριμαβέρα Πικάντικη',
                'gr_description' =>
                    'Κρεμμύδι, Καρότο, Μανιτάρια, Πιπεριές, Σκόρδο, Ντοματίνια, Καυτερό Λάδι με Τριμμένο Καρύδι και Λάιμ',

                'en_name' => 'Linguine Primavera Spicy',
                'en_description' =>
                    'Onion, Carrot, Mushrooms, Bell Peppers, Garlic, Cherry Tomatoes, Spicy Oil with Grated Walnut and Lime Zest',

                'price' => '17,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Λιγκουίνι με Πέστο Βασιλικού',
                'gr_description' =>
                    'Βασιλικός, Παρμεζάνα, Κάσιους, Σκόρδο, ε.π. Ελαιόλαδο',

                'en_name' => 'Linguine with Basil Pesto',
                'en_description' =>
                    'Basil, Parmesan Cheese, Cashew Nuts, Garlic, E.V.O Oil',

                'price' => '17,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Σπαγγέτι Ναπολιτέν της Γιαγιάς',
                'gr_description' =>
                    'Σάλτσα Φρέσκιας Ντομάτας, Κρεμμύδι, Σκόρδο, Καρότο, Κανέλα',

                'en_name' => 'Spaghetti Napoletana alla Nonna',
                'en_description' =>
                    'Red Sauce made with fresh Tomatoes, Onion, Garlic, Carrot, Cinnamon',

                'price' => '17,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Σπαγγέτι α λα Κιτάρα με Σάλτσα Μανιταριών',
                'gr_description' =>
                    'Μανιτάρια Σαμπινιόν και Πορτσίνι, Κρεμμύδι, Κρέμα Γάλακτος',

                'en_name' => 'Spaghetti alla Chitarra with Mushroom Sauce',
                'en_description' =>
                    'Champignon Mushrooms and Porcini, Onion, Heavy Cream',

                'price' => '19,00€',
                'vegetarian' => true,
            ],

            [
                'gr_name' => 'Σπαγγέτι α λα Κιτάρα Καρμπονάρα Κλασική',
                'gr_description' =>
                    'Αυγά, Μπέικον, Πεκορίνο, Παρμεζάνα, Μαύρο Πιπέρι, Μαϊντανός',

                'en_name' => 'Spaghetti alla Chitarra Classic Carbonara',
                'en_description' =>
                    'Eggs, Bacon, Pecorino, Parmesan Cheese, Black Pepper, Parsley',

                'price' => '20,00€',
            ],

            [
                'gr_name' => 'Παπαρδέλες Μπολονέζ',
                'gr_description' =>
                    'Μοσχαρίσιος Κιμάς, Σάλτσα Ντομάτας, Σκόρδο, Σέλερι, Κρεμμύδι, Καρότο',

                'en_name' => 'Pappardelle Bolognese',
                'en_description' =>
                    'Minced Veal Meat, Tomato Sauce, Garlic, Celery, Onion, Carrot',

                'price' => '19,00€',
            ],

            [
                'gr_name' => 'Πένες Κοτόπουλο α λα Κρεμ',
                'gr_description' =>
                    'Μπουκιές από Στήθος Κοτόπουλου, Μανιτάρια, Κρεμμύδι, Μπέικον, Κρέμα Γάλακτος',

                'en_name' => 'Penne Chicken alla Cream',
                'en_description' =>
                    'Chicken Breast Bites, Mushrooms, Onion, Bacon, Heavy Cream',

                'price' => '19,00€',
            ],

            [
                'gr_name' => 'Στροτσαπρέτι Ρόζα',
                'gr_description' =>
                    'Μπουκιές από Στήθος Κοτόπουλου, Σάλτσα Ντομάτας, Κρέμα Γάλακτος, Κρεμμύδι, Ρίγανη',

                'en_name' => 'Strozzapreti Rosa',
                'en_description' =>
                    'Chicken Breast Bites, Tomato Sauce, Heavy Cream, Onion, Oregano',

                'price' => '19,00€',
            ],

        ],

        'extras' => [
            [
                'gr' => 'Έξτρα Τυρί',
                'en' => 'Extra Cheese',
                'price' => '1,00€',
            ],
        ],
    ],

];


$drinkSections = [

    [
        'title_gr' => 'Μπύρες',
        'title_en' => 'Beers',
        'subtitle' => '500ml',

        'items' => [

            ['gr' => 'ΑΛΦΑ Lager', 'en' => 'ALFA Lager', 'price' => '5,00€'],
            ['gr' => 'ΜΑΜΟΣ Pilsner', 'en' => 'MAMOS Pilsner', 'price' => '5,00€'],
            ['gr' => 'KAISER Pilsner', 'en' => 'KAISER Pilsner', 'price' => '6,00€'],
            ['gr' => 'Χωρίς αλκοόλ', 'en' => 'Alcohol Free', 'price' => '5,00€'],

        ],
    ],

    [
        'title_gr' => 'Αναψυκτικά',
        'title_en' => 'Soft Drinks',
        'subtitle' => '250ml',

        'items' => [

            ['gr' => 'Κόκα Κόλα', 'en' => 'Coca Cola', 'price' => '3,50€'],
            ['gr' => 'Σπράιτ', 'en' => 'Sprite', 'price' => '3,50€'],
            ['gr' => 'Πορτοκαλάδα', 'en' => 'Orange', 'price' => '3,50€'],
            ['gr' => 'Λεμονάδα', 'en' => 'Lemonade', 'price' => '3,50€'],
            ['gr' => 'Ice Tea Λεμόνι, Ροδάκινο', 'en' => 'Ice Tea Lemon, Peach', 'price' => '4,00€'],

        ],
    ],

    [
        'title_gr' => 'Εμφιαλωμένα Νερά',
        'title_en' => 'Bottled Waters',

        'items' => [

            [
                'gr' => 'Φυσικό μεταλλικό νερό 1lt',
                'en' => 'Natural mineral water 1lt',
                'price' => '3,00€',
            ],

        ],
    ],

    [
        'title_gr' => 'Ανθρακούχα Νερά',
        'title_en' => 'Sparkling Waters',

        'items' => [

            ['gr' => 'S. Pellegrino 750ml', 'en' => 'S. Pellegrino 750ml', 'price' => '6,00€'],
            ['gr' => 'Ανθρακούχο νερό 330ml', 'en' => 'Sparkling water 330ml', 'price' => '3,00€'],
            ['gr' => 'Σόδα 250ml', 'en' => 'Soda 250ml', 'price' => '3,00€'],

        ],
    ],

];


$wineSections = [

    [
        'title_gr' => 'Λευκοί Οίνοι',
        'title_en' => 'White Wines',

        'items' => [

            [
                'gr_name' => 'Μαντοβάνι - Bianco',
                'gr_description' => 'Μαλαγουζιά',

                'en_name' => 'Mantovani - Bianco',
                'en_description' => 'Malagouzia',

                'price' => '30,00€',
            ],

            [
                'gr_name' => 'Jasmin - Ερωτικός',
                'gr_description' => 'Σοβινιόν Μπλαν - Ροδίτης - Σαββατιανό',

                'en_name' => 'Jasmin - Erotikos',
                'en_description' => 'Sauvignon Blanc - Roditis - Savatiano',

                'price' => '30,00€',
            ],

            [
                'gr_name' => 'Κτήμα Μάγγελ',
                'gr_description' => 'Βιονιέ - Μαλαγουζιά',

                'en_name' => 'Ktima Maggel',
                'en_description' => 'Viognier - Malagouzia',

                'price' => '30,00€',
            ],

        ],
    ],

    [
        'title_gr' => 'Ροζέ Οίνοι',
        'title_en' => 'Rose Wines',

        'items' => [

            [
                'gr_name' => 'Μαντοβάνι - Ροζέ',
                'gr_description' => 'Ξινόμαυρο - Σιρά - Καμπερνέ Σοβινιόν',

                'en_name' => 'Mantovani - Rosa',
                'en_description' => 'Xinomavro - Syrah - Cabernet Sauvignon',

                'price' => '30,00€',
            ],

            [
                'gr_name' => 'Μαραγκάκη - Symphoni-A',
                'gr_description' => 'Λιάτικο',

                'en_name' => 'Maragakis - Symphoni-A',
                'en_description' => 'Liatiko',

                'price' => '30,00€',
            ],

        ],
    ],

    [
        'title_gr' => 'Ερυθροί Οίνοι',
        'title_en' => 'Red Wines',

        'items' => [

            [
                'gr_name' => 'Κτήμα Μανωλεσάκη - Exis',
                'gr_description' => 'Λημνιό - Μοσχόμαυρο',

                'en_name' => 'Estate Manolesakis - Exis',
                'en_description' => 'Limnio - Moschomavro',

                'price' => '30,00€',
            ],

            [
                'gr_name' => 'Μαντοβάνι - Rosso',
                'gr_description' => 'Μερλό',

                'en_name' => 'Mantovani - Rosso',
                'en_description' => 'Merlot',

                'price' => '30,00€',
            ],

            [
                'gr_name' => 'Jasmin - Ερωτικός',
                'gr_description' => 'Σιρά - Καμπερνέ Σοβινιόν - Γκρενάς Ρουζ',

                'en_name' => 'Jasmin - Erotikos',
                'en_description' => 'Syrah - Cabernet Sauvignon - Grenache Rouge',

                'price' => '30,00€',
            ],

        ],
    ],

];


?>

<main class="catalog-menu">

    <header class="catalog-menu-intro">

        <p class="site-eyebrow">
            Home · Antiparos
        </p>

        <h1>Menu</h1>

    </header>


    <nav class="catalog-jump-nav">

        <a href="#appetizers">Ορεκτικά</a>
        <a href="#salads">Σαλάτες</a>
        <a href="#pizza">Πίτσες</a>
        <a href="#pasta">Ζυμαρικά</a>
        <a href="#wines">Κρασιά</a>
        <a href="#drinks">Ποτά</a>

    </nav>


    <?php foreach ($sections as $section): ?>

        <section
            class="catalog-page"
            id="<?= htmlspecialchars(
                $section['id'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

            <header class="catalog-heading">

                <div class="catalog-heading-side catalog-heading-gr">

                    <?= htmlspecialchars(
                        $section['title_gr'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

                <div class="catalog-heading-gap"></div>

                <div class="catalog-heading-side catalog-heading-en">

                    <?= htmlspecialchars(
                        $section['title_en'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

            </header>


            <div class="catalog-columns">

                <div class="catalog-column catalog-column-gr">

                    <?php foreach ($section['items'] as $item): ?>

                        <article class="catalog-item">

                            <div class="catalog-item-title">

                                <strong>
                                    <?= htmlspecialchars(
                                        $item['gr_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                                <span class="catalog-price">
                                    <?= htmlspecialchars(
                                        $item['price'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>

                            </div>

                            <p>
                                <?= htmlspecialchars(
                                    $item['gr_description'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                            <?php if (!empty($item['vegetarian'])): ?>

                                <span
                                    class="catalog-vegetarian"
                                    title="Vegetarian"
                                >
                                    ♧
                                </span>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                </div>


                <div class="catalog-column catalog-column-en">

                    <?php foreach ($section['items'] as $item): ?>

                        <article class="catalog-item">

                            <div class="catalog-item-title">

                                <strong>
                                    <?= htmlspecialchars(
                                        $item['en_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                            </div>

                            <p>
                                <?= htmlspecialchars(
                                    $item['en_description'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                        </article>

                    <?php endforeach; ?>

                </div>

            </div>


            <?php if (!empty($section['extras'])): ?>

                <div class="catalog-extras">

                    <div class="catalog-extra-title">
                        <span>Έξτρα</span>
                        <span>Extra</span>
                    </div>

                    <?php foreach ($section['extras'] as $extra): ?>

                        <div class="catalog-extra-row">

                            <span>
                                <?= htmlspecialchars(
                                    $extra['gr'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>

                            <strong>
                                <?= htmlspecialchars(
                                    $extra['price'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>

                            <span>
                                <?= htmlspecialchars(
                                    $extra['en'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endforeach; ?>


    <!-- WINES -->

    <section
        class="catalog-page"
        id="wines"
    >

        <header class="catalog-heading">

            <div class="catalog-heading-side catalog-heading-gr">
                Κρασιά
            </div>

            <div class="catalog-heading-gap"></div>

            <div class="catalog-heading-side catalog-heading-en">
                Wines
            </div>

        </header>


        <?php foreach ($wineSections as $section): ?>

            <div class="catalog-columns catalog-subsection">

                <div class="catalog-column catalog-column-gr">

                    <h3 class="catalog-subheading">
                        <?= htmlspecialchars(
                            $section['title_gr'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h3>

                    <?php foreach ($section['items'] as $item): ?>

                        <article class="catalog-item">

                            <div class="catalog-item-title">

                                <strong>
                                    <?= htmlspecialchars(
                                        $item['gr_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                                <span class="catalog-price">
                                    <?= htmlspecialchars(
                                        $item['price'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>

                            </div>

                            <p>
                                <?= htmlspecialchars(
                                    $item['gr_description'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                        </article>

                    <?php endforeach; ?>

                </div>


                <div class="catalog-column catalog-column-en">

                    <h3 class="catalog-subheading">
                        <?= htmlspecialchars(
                            $section['title_en'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h3>

                    <?php foreach ($section['items'] as $item): ?>

                        <article class="catalog-item">

                            <strong>
                                <?= htmlspecialchars(
                                    $item['en_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>

                            <p>
                                <?= htmlspecialchars(
                                    $item['en_description'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                        </article>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </section>


    <!-- DRINKS -->

    <section
        class="catalog-page"
        id="drinks"
    >

        <?php foreach ($drinkSections as $section): ?>

            <div class="catalog-drink-section">

                <header class="catalog-heading catalog-heading-small">

                    <div class="catalog-heading-side catalog-heading-gr">

                        <?= htmlspecialchars(
                            $section['title_gr'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                        <?php if (!empty($section['subtitle'])): ?>
                            <small>
                                <?= htmlspecialchars(
                                    $section['subtitle'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </small>
                        <?php endif; ?>

                    </div>

                    <div class="catalog-heading-gap"></div>

                    <div class="catalog-heading-side catalog-heading-en">

                        <?= htmlspecialchars(
                            $section['title_en'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                        <?php if (!empty($section['subtitle'])): ?>
                            <small>
                                <?= htmlspecialchars(
                                    $section['subtitle'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </small>
                        <?php endif; ?>

                    </div>

                </header>


                <div class="catalog-columns">

                    <div class="catalog-column catalog-column-gr">

                        <?php foreach ($section['items'] as $item): ?>

                            <article class="catalog-simple-row">

                                <span>
                                    <?= htmlspecialchars(
                                        $item['gr'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>

                                <strong>
                                    <?= htmlspecialchars(
                                        $item['price'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                            </article>

                        <?php endforeach; ?>

                    </div>


                    <div class="catalog-column catalog-column-en">

                        <?php foreach ($section['items'] as $item): ?>

                            <article class="catalog-simple-row">

                                <span>
                                    <?= htmlspecialchars(
                                        $item['en'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>

                            </article>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </section>


    <aside class="catalog-allergy-note">

        <div>
            ΓΙΑ ΟΠΟΙΑΔΗΠΟΤΕ ΠΛΗΡΟΦΟΡΙΑ ΣΧΕΤΙΚΑ ΜΕ ΤΑ
            ΠΡΟΪΟΝΤΑ ΜΑΣ, ΜΗΝ ΔΙΣΤΑΣΕΤΕ ΝΑ ΜΑΣ ΡΩΤΗΣΕΤΕ.
            <br><br>
            ΣΕ ΠΕΡΙΠΤΩΣΗ ΑΛΛΕΡΓΙΩΝ Ή ΔΥΣΑΝΕΞΙΩΝ ΣΕ ΤΡΟΦΙΜΑ
            Ή ΣΥΣΤΑΤΙΚΑ, ΠΑΡΑΚΑΛΟΥΜΕ ΕΝΗΜΕΡΩΣΤΕ ΜΑΣ ΠΡΙΝ
            ΠΑΡΑΓΓΕΙΛΕΤΕ.
        </div>

        <div>
            FOR ANY INQUIRIES ABOUT OUR PRODUCTS,
            DON'T HESITATE TO ASK OUR STAFF.
            <br><br>
            BEFORE PLACING ORDER PLEASE INFORM YOUR SERVER
            IF YOU HAVE ANY FOOD ALLERGIES OR SPECIAL DIETARY NEEDS.
        </div>

    </aside>

</main>

<?php require __DIR__ . '/partials/footer.php'; ?>