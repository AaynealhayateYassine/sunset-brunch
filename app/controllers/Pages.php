<?php

class Pages extends Controller
{
    public function index()
    {
        $title = 'Sunset Brunch — Sunday brunch in Tanger | Book a table';
        $description = 'Sunday brunch by the sea in Tanger. Three seatings at 12:00, 13:30 and 15:00. '
            . 'Book your table online in less than a minute.';
        $menu = $this->model('MenuItem')->findActive(); // managed in the back-office (/dishes)
        $url = URLROOT . '/';

        $this->view('pages/index', [
            'title' => $title,
            'description' => $description,
            'canonical' => $url,
            'og' => [
                'type' => 'restaurant.restaurant',
                'title' => $title,
                'description' => $description,
                'url' => $url,
                'image' => URLROOT . '/public/img/og-image.jpg',
            ],
            'jsonLd' => $this->restaurantSchema($menu, $description),
            'menu' => $menu,
            'timeSlots' => TIME_SLOTS,
            'maxGuests' => MAX_GUESTS_PER_BOOKING,
            'firstSunday' => $this->nextSunday(),
        ]);
    }

    // Today if it is a Sunday, otherwise the coming Sunday (Y-m-d)
    private function nextSunday(): string
    {
        $today = new DateTimeImmutable('today');
        $sunday = $today->format('w') === '0' ? $today : $today->modify('next sunday');
        return $sunday->format('Y-m-d');
    }

    /**
     * schema.org Restaurant (JSON-LD) so Google can show opening hours, price range,
     * menu and the booking link in search results. Built from the same data as the page.
     */
    private function restaurantSchema(array $menu, string $description): array
    {
        $prices = array_map(fn($dish) => (float) $dish->price, $menu);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Restaurant',
            'name' => SITENAME,
            'description' => $description,
            'url' => URLROOT . '/',
            'image' => URLROOT . '/public/img/og-image.jpg',
            'telephone' => RESTAURANT_PHONE,
            'email' => RESTAURANT_EMAIL,
            'servesCuisine' => ['Brunch', 'Moroccan', 'Mediterranean'],
            'currenciesAccepted' => 'MAD',
            'acceptsReservations' => URLROOT . '/#booking',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Avenue Mohammed VI, Corniche',
                'addressLocality' => 'Tanger',
                'addressRegion' => 'Tanger-Tétouan-Al Hoceïma',
                'addressCountry' => 'MA',
            ],
            'openingHoursSpecification' => [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/Sunday',
                'opens' => '12:00',
                'closes' => '17:00',
            ]],
        ];

        // Menu data only when there are dishes (the admin can hide them all)
        if ($menu) {
            $schema['priceRange'] = format_mad(min($prices)) . ' – ' . format_mad(max($prices));
            $schema['hasMenu'] = [
                '@type' => 'Menu',
                'name' => 'Sunday Brunch Menu',
                'hasMenuSection' => [[
                    '@type' => 'MenuSection',
                    'name' => 'Brunch',
                    'hasMenuItem' => array_map(fn($dish) => [
                        '@type' => 'MenuItem',
                        'name' => $dish->name,
                        'description' => $dish->description,
                        'image' => URLROOT . '/public/img/menu/' . $dish->image,
                        'offers' => [
                            '@type' => 'Offer',
                            'price' => $dish->price,
                            'priceCurrency' => 'MAD',
                        ],
                    ], $menu),
                ]],
            ];
        }

        return $schema;
    }
}
