<?php

if (!defined('ABSPATH')) exit;

/*
|--------------------------------------------------------------------------
| Theme Paths
|--------------------------------------------------------------------------
| get_theme_file_*() checks the child theme before the parent; the
| get_template_*() equivalents always resolve to the parent.
*/

define('HELIX_THEME_DIR', get_theme_file_path());
define('HELIX_THEME_URI', get_theme_file_uri());

define('HELIX_ASSETS_DIR', get_theme_file_path('public'));
define('HELIX_ASSETS_URI', get_theme_file_uri('public'));
define('HELIX_IMAGES_URI', get_theme_file_uri('public/images'));

define('HELIX_THEME_VERSION', wp_get_theme()->get('Version'));

define('HELIX_OPTIONS_KEY', 'theme_options');
