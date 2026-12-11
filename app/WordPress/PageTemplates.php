<?php

namespace App\WordPress;

class PageTemplates
{
    /** @var string[] Template directories, child theme first. */
    protected array $paths;

    public function __construct()
    {
        // Both are scanned, so a child adds templates instead of hiding them.
        $this->paths = array_unique([
            get_stylesheet_directory() . '/resources/views/templates',
            get_template_directory()   . '/resources/views/templates',
        ]);
    }

    public function register(): void
    {
        add_filter('theme_page_templates', [$this, 'registerTemplates']);
        add_filter('page_template',        [$this, 'resolveTemplate']);
    }

    public function registerTemplates(array $templates): array
    {
        foreach ($this->getBladeTemplates() as $file) {
            $filename              = basename($file);
            $templates['blade-template-' . $filename] = $this->getTemplateName($file);
        }

        return $templates;
    }

    public function resolveTemplate(string $template): string
    {
        $selected = get_page_template_slug();

        if (!$selected || !str_starts_with($selected, 'blade-template-')) {
            return $template;
        }

        $view = basename(str_replace('blade-template-', '', $selected), '.blade.php');

        if (!view()->exists("templates.{$view}")) {
            return $template;
        }

        set_query_var('blade_view', "templates.{$view}");
        return get_theme_file_path('bootstrap/view.php');
    }

    /** @return string[] Keyed by filename; child theme wins. */
    protected function getBladeTemplates(): array
    {
        $files = [];

        foreach ($this->paths as $path) {
            if (!is_dir($path)) {
                continue;
            }

            foreach (glob($path . '/*.blade.php') ?: [] as $file) {
                $files[basename($file)] ??= $file;
            }
        }

        return $files;
    }

    protected function getTemplateName(string $path): string
    {
        $content = @file_get_contents($path) ?: '';

        if (preg_match('/Template Name:\s*(.+)/', $content, $m)) {
            return trim(preg_replace('/(?:--}}|\*\/)\s*$/', '', $m[1]));
        }

        return ucwords(str_replace(['-', '_', '.blade.php'], [' ', ' ', ''], basename($path)));
    }
}
