<?php

namespace App\WordPress;

class ThemeSupport
{
    public const DOMAIN = 'helix';

    // Providers already run on after_setup_theme, the hook both calls need.
    public function register(): void
    {
        load_theme_textdomain(self::DOMAIN, get_template_directory() . '/languages');
        add_theme_support('title-tag');
    }
}
