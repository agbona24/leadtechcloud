<?php

/*
 * How the store presents what it sells. Prices, limits and stock always come from
 * ResellersPanel; nothing here can change them.
 */
return [
    // Names for the hosting plans, keyed by ResellersPanel product id. Plans that are not
    // listed keep the name ResellersPanel gives them.
    'plans' => [
        44029 => ['name' => 'Starter', 'for' => 'Personal websites and portfolios'],
        1 => ['name' => 'Business', 'for' => 'Small businesses', 'recommended' => true],
        2 => ['name' => 'Professional', 'for' => 'Growing businesses'],
        44 => ['name' => 'Enterprise', 'for' => 'High-demand websites'],
    ],

    // Extensions shown and searched first. Any that ResellersPanel doesn't sell are left out,
    // so .com.ng and .ng appear by themselves if they are ever offered.
    'popular_tlds' => ['com', 'com.ng', 'ng', 'org', 'net', 'co.uk', 'store', 'online', 'io', 'co', 'info', 'biz', 'us', 'eu'],

    // What people build, and the plan each picture leads to.
    'solutions' => [
        ['title' => 'WordPress hosting', 'image' => 'wordpress', 'plan' => 1, 'text' => 'Install WordPress in one click, then write, design and publish from your browser.'],
        ['title' => 'Business website', 'image' => 'business', 'plan' => 1, 'text' => 'Give customers a place to find you, with email addresses at your own domain.'],
        ['title' => 'Personal website', 'image' => 'personal', 'plan' => 44029, 'text' => 'Show your work. Start from a free template and make it yours.'],
        ['title' => 'E-commerce', 'image' => 'shop', 'plan' => 2, 'text' => 'Install a shop such as PrestaShop or OpenCart, with free SSL to protect checkout.'],
        ['title' => 'Blog hosting', 'image' => 'blog', 'plan' => 44029, 'text' => 'Start writing today, at an address that belongs to you.'],
    ],

    /*
     * Real customer reviews only. The home page shows this section once there is at least one:
     * ['text' => 'What they wrote', 'name' => 'Who wrote it', 'from' => 'Company or city', 'url' => 'https://where-it-was-posted'],
     */
    'reviews' => [],
];
