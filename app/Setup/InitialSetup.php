<?php

namespace App\Setup;

final class InitialSetup
{
    public function register(): void
    {
        $config = self::configuration();
        if (empty($config['enabled'])) {
            return;
        }

        add_action('admin_menu', [$this, 'registerScreen']);
        add_action('admin_post_helix_apply_demo_setup', [$this, 'applyFromAdmin']);

        if (!empty($config['disable_gravatar'])) {
            // Stops core avatar rendering for this active theme only.
            add_filter('pre_option_show_avatars', '__return_zero');
        }
    }

    public static function run(): void
    {
        $config = self::configuration();
        if (!empty($config['enabled']) && !empty($config['apply_on_fresh_activation'])
            && current_user_can('switch_themes') && self::canApply()
            && self::looksFresh()) {
            self::apply($config);
        }
    }

    public function registerScreen(): void
    {
        add_management_page(__('Helix Demo Setup', 'helix'), __('Helix Demo Setup', 'helix'),
            'manage_options', 'helix-demo-setup', [$this, 'screen']);
    }

    public function screen(): void
    {
        if (!self::canApply()) {
            wp_die(esc_html__('You are not allowed to manage demo setup.', 'helix'), '', ['response' => 403]);
        }

        $config = self::configuration();
        $result = get_option(self::optionKey() . '_result', false);
        echo '<div class="wrap"><h1>' . esc_html__('Helix Demo Setup', 'helix') . '</h1>';
        if (is_array($result) || get_option(self::optionKey())) {
            if (($result['status'] ?? '') === 'finished') {
                echo '<p>' . esc_html__('Setup already ran. It will not overwrite later edits.', 'helix') . '</p>';
                foreach (($result['warnings'] ?? []) as $warning) {
                    echo '<p>' . esc_html($warning) . '</p>';
                }
            } else {
                echo '<p>' . esc_html__('Setup was started but did not finish recording a result. Review the site before any manual repair.', 'helix') . '</p>';
            }
            echo '</div>';
            return;
        }

        echo '<p>' . esc_html__('Preview only. Existing pages, menus and reading settings are never overwritten. Nothing will be deleted.', 'helix') . '</p>';
        echo '<ul>';
        foreach (self::pages($config) as $slug => $page) {
            $action = get_page_by_path($slug) ? __('Skip existing page', 'helix') : __('Create page', 'helix');
            echo '<li>' . esc_html($action . ': ' . $page['title'] . ' (' . $slug . ')') . '</li>';
        }
        if (!empty($config['reading'])) {
            echo '<li>' . esc_html__('Reading settings: fill only unset choices using newly created pages.', 'helix') . '</li>';
        }
        if (!empty($config['menu'])) {
            echo '<li>' . esc_html__('Menu: create only when its name and registered location are both free.', 'helix') . '</li>';
        }
        echo '</ul><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="helix_apply_demo_setup">';
        wp_nonce_field('helix_apply_demo_setup');
        submit_button(__('Apply demo setup once', 'helix'));
        echo '</form></div>';
    }

    public function applyFromAdmin(): void
    {
        $config = self::configuration();
        if (empty($config['enabled']) || !self::canApply()
            || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_die(esc_html__('You are not allowed to run demo setup.', 'helix'), '', ['response' => 403]);
        }

        check_admin_referer('helix_apply_demo_setup');
        self::apply($config);
        wp_safe_redirect(admin_url('tools.php?page=helix-demo-setup'));
        exit;
    }

    private static function canApply(): bool
    {
        return current_user_can('manage_options') && current_user_can('edit_theme_options')
            && current_user_can('publish_pages');
    }

    private static function configuration(): array
    {
        return (array) config('demo_setup', []);
    }

    private static function optionKey(): string
    {
        return 'helix_demo_setup_v1_' . md5(get_stylesheet());
    }

    private static function looksFresh(): bool
    {
        if (get_option('helix_setup_done') || !self::readingIsDefault()
            || get_option('page_for_posts', 0) || wp_get_nav_menus()) {
            return false;
        }

        // Conservative opt-in: only recognizable core starter content, and no
        // extra comments. Unrecognized/localized setups can use the admin tool.
        $posts = get_posts([
            'post_type' => array_values(get_post_types()), 'post_status' => array_values(array_diff(get_post_stati(), ['auto-draft'])),
            'numberposts' => 4, 'suppress_filters' => true,
        ]);
        $known = [
            'post:hello-world' => ['Hello world!', 'publish'],
            'page:sample-page' => ['Sample Page', 'publish'],
            'page:privacy-policy' => ['Privacy Policy', 'draft'],
        ];
        foreach ($posts as $post) {
            $key = $post->post_type . ':' . $post->post_name;
            if (($known[$key] ?? null) !== [$post->post_title, $post->post_status]) {
                return false;
            }
        }
        $comments = get_comments(['number' => 2, 'status' => 'all']);
        $hello = get_page_by_path('hello-world', OBJECT, 'post');
        return count($comments) === 0 || (count($comments) === 1 && $hello
            && (int) $comments[0]->comment_post_ID === $hello->ID
            && $comments[0]->comment_author_url === 'https://wordpress.org/');
    }

    private static function pages(array $config): array
    {
        $pages = [];
        foreach ((array) ($config['pages'] ?? []) as $slug => $page) {
            if (!is_string($slug) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)
                || !is_array($page) || !is_string($page['title'] ?? null) || trim($page['title']) === '') {
                continue;
            }
            $pages[$slug] = $page;
        }
        return $pages;
    }

    private static function apply(array $config): void
    {
        $option = self::optionKey();
        // An immutable claim has no update-on-conflict path. Keep it on
        // partial failure; a stale retry must never reapply persistent writes.
        global $wpdb;
        $claimed = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, %s)",
            $option, '1', 'no'
        ));
        if ($claimed !== 1) {
            return;
        }
        wp_cache_delete('notoptions', 'options');

        $ids = $warnings = [];
        foreach (self::pages($config) as $slug => $page) {
            if (get_page_by_path($slug)) {
                $warnings[] = sprintf(__('Existing page skipped: %s', 'helix'), $slug);
                continue;
            }

            $post = ['post_title' => $page['title'], 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish'];
            $template = $page['template'] ?? '';
            if (is_string($template) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $template)
                && is_file(get_theme_file_path("resources/views/templates/{$template}.blade.php"))) {
                $post['meta_input'] = ['_wp_page_template' => "blade-template-{$template}.blade.php"];
            }

            $id = wp_insert_post(wp_slash($post), true);
            if (is_wp_error($id) || !$id || get_post_field('post_name', $id) !== $slug) {
                $warnings[] = sprintf(__('Could not create page with the requested slug: %s', 'helix'), $slug);
                continue;
            }
            $ids[$slug] = (int) $id;
        }

        self::applyReading((array) ($config['reading'] ?? []), $ids);
        self::applyMenu((array) ($config['menu'] ?? []), $ids, $warnings);
        update_option($option . '_result', ['status' => 'finished', 'warnings' => $warnings], false);
    }

    private static function readingIsDefault(): bool
    {
        return get_option('show_on_front') === 'posts' && !(int) get_option('page_on_front');
    }

    private static function applyReading(array $reading, array $ids): void
    {
        $front = $reading['front_page'] ?? '';
        $blog = $reading['posts_page'] ?? '';
        if (!is_string($front) || !is_string($blog) || !self::readingIsDefault()
            || (int) get_option('page_for_posts') || !isset($ids[$front]) || $front === $blog) {
            return;
        }

        update_option('page_on_front', $ids[$front]);
        if (isset($ids[$blog])) {
            update_option('page_for_posts', $ids[$blog]);
        }
        update_option('show_on_front', 'page');
    }

    private static function applyMenu(array $menu, array $ids, array &$warnings): void
    {
        $name = $menu['name'] ?? '';
        $location = $menu['location'] ?? '';
        if (!is_string($name) || trim($name) === '' || !is_string($location)
            || !array_key_exists($location, get_registered_nav_menus())) {
            return;
        }

        $locations = get_nav_menu_locations();
        if (!empty($locations[$location]) || wp_get_nav_menu_object($name)) {
            $warnings[] = __('Existing menu or location preserved.', 'helix');
            return;
        }

        $menuIds = [];
        foreach ((array) ($menu['pages'] ?? []) as $slug) {
            if (is_string($slug) && isset($ids[$slug])) {
                $menuIds[$ids[$slug]] = $ids[$slug];
            }
        }
        if (!$menuIds) {
            return;
        }

        $menuId = wp_create_nav_menu(wp_slash($name));
        if (is_wp_error($menuId)) {
            $warnings[] = __('Could not create the requested menu.', 'helix');
            return;
        }
        $validItems = 0;
        foreach ($menuIds as $pageId) {
            $itemId = wp_update_nav_menu_item($menuId, 0, [
                'menu-item-object' => 'page', 'menu-item-object-id' => $pageId,
                'menu-item-type' => 'post_type', 'menu-item-status' => 'publish',
            ]);
            if (!is_wp_error($itemId) && $itemId) {
                ++$validItems;
            } else {
                $warnings[] = __('Could not add a page to the demo menu.', 'helix');
            }
        }

        $locations = get_nav_menu_locations();
        if ($validItems && empty($locations[$location])) {
            $locations[$location] = $menuId;
            set_theme_mod('nav_menu_locations', $locations);
        }
    }
}
