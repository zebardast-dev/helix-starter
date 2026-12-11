<?php

// Copy this file into each Starter project and choose only the steps it needs.
return [
    'enabled' => false,
    'apply_on_fresh_activation' => false,
    'pages' => [
        'home' => ['title' => 'Home', 'template' => 'home'],
        'about' => ['title' => 'About'],
        'contact' => ['title' => 'Contact'],
        'blog' => ['title' => 'Blog', 'template' => 'blog'],
    ],
    'reading' => [
        'front_page' => 'home',
        'posts_page' => 'blog',
    ],
    'menu' => [
        'name' => 'Main Menu',
        'location' => 'primary',
        'pages' => ['home', 'about', 'blog', 'contact'],
    ],
    // Framework theme avatars, not a persistent WordPress setting.
    'disable_gravatar' => false,
];
