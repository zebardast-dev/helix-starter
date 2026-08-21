<?php

if (!defined('ABSPATH')) exit;

// Last fallback in the template hierarchy. The framework normally resolves
// views through template_include, so this only runs when that did not.

$view = get_query_var('blade_view') ?: 'index';

if (function_exists('view') && view()->exists($view)) {
    echo app(\Helix\View\Renderer::class)->render($view);
}
