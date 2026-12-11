<?php
/** Only run through WP-CLI on the disposable CI site. */

if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}

$mode = $args[0] ?? '';
if ($mode === 'seed') {
    $pages = [
        'home' => ['Home fixture before activation', 'HELIX_EXISTING_HOME_BODY'],
        'existing-blog' => ['Blog fixture before activation', 'HELIX_EXISTING_BLOG_BODY'],
    ];
    $pageIds = [];
    foreach ($pages as $slug => [$title, $content]) {
        $pageIds[$slug] = wp_insert_post([
            'post_title' => $title,
            'post_name' => $slug,
            'post_content' => $content,
            'post_type' => 'page',
            'post_status' => 'publish',
        ], true);
        if (is_wp_error($pageIds[$slug]) || !$pageIds[$slug]) {
            WP_CLI::error('Could not seed fixture page ' . $slug);
        }
    }
    $postIds = [];
    foreach (['hello-ci' => '', 'protected-ci' => 'fixture-page-password'] as $slug => $password) {
        $postIds[$slug] = wp_insert_post([
            'post_title' => $slug === 'hello-ci' ? 'Single fixture title' : 'Protected fixture title',
            'post_name' => $slug,
            'post_content' => $slug === 'hello-ci' ? 'HELIX_EXISTING_SINGLE_BODY' : 'HELIX_PROTECTED_FIXTURE_BODY',
            'post_password' => $password,
            'post_type' => 'post',
            'post_status' => 'publish',
        ], true);
        if (is_wp_error($postIds[$slug]) || !$postIds[$slug]) {
            WP_CLI::error('Could not seed fixture post ' . $slug);
        }
    }
    update_option('show_on_front', 'page');
    update_option('page_on_front', $pageIds['home']);
    update_option('page_for_posts', $pageIds['existing-blog']);
    $menuId = wp_create_nav_menu('Existing fixture menu');
    if (is_wp_error($menuId)) {
        WP_CLI::error('Could not seed fixture menu');
    }
    $menuItem = wp_update_nav_menu_item($menuId, 0, [
        'menu-item-title' => 'Existing fixture menu item',
        'menu-item-url' => 'https://example.test/',
        'menu-item-type' => 'custom',
        'menu-item-status' => 'publish',
    ]);
    if (is_wp_error($menuItem) || !$menuItem) {
        WP_CLI::error('Could not seed fixture menu item');
    }
    WP_CLI::line(wp_json_encode($postIds));
    return;
}

if ($mode !== 'snapshot') {
    WP_CLI::error('Unknown fixture mode');
}

$posts = [];
foreach (get_posts([
    'post_type' => ['post', 'page'],
    'post_status' => 'any',
    'numberposts' => -1,
]) as $post) {
    $posts[$post->ID] = [
        $post->post_title,
        $post->post_name,
        $post->post_content,
        $post->post_status,
        get_post_meta($post->ID, '_wp_page_template', true),
    ];
}
ksort($posts);

$menus = [];
foreach (wp_get_nav_menus() as $menu) {
    $menus[$menu->term_id] = [
        $menu->name,
        wp_list_pluck(wp_get_nav_menu_items($menu->term_id) ?: [], 'title'),
    ];
}
ksort($menus);

$settings = [];
foreach (['show_on_front', 'page_on_front', 'page_for_posts', 'wp_page_for_privacy_policy', 'default_comment_status', 'show_avatars'] as $option) {
    // Option values read immediately after writing may have a different PHP type.
    $settings[$option] = (string) get_option($option);
}

WP_CLI::line(wp_json_encode([
    'posts' => $posts,
    'menus' => $menus,
    'settings' => $settings,
    'demoSetupClaimed' => (bool) get_option('helix_demo_setup_v1_' . md5('helix-starter')),
]));
