<?php

if (!defined('ABSPATH')) exit;

// Theme-level helpers only; env(), config() and view() come from the framework.

if (!function_exists('helix_option')) {
    /** Read the theme options array, or one key from it. */
    function helix_option(?string $key = null, $default = null)
    {
        $options = get_option(HELIX_OPTIONS_KEY, []);

        if (!is_array($options)) {
            $options = [];
        }

        return $key === null ? $options : ($options[$key] ?? $default);
    }
}

if (!function_exists('helix_placeholder_image')) {
    /** Fallback image for posts without a thumbnail. */
    function helix_placeholder_image(): string
    {
        return apply_filters(
            'helix/placeholder_image',
            get_theme_file_uri('public/images/no-image.png')
        );
    }
}
