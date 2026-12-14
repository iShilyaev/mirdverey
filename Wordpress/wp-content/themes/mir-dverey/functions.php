<?php
defined('ABSPATH') || exit;

require_once get_template_directory() . '/inc/site-settings.php';
require_once get_template_directory() . '/inc/catalog.php';

function md_site_data(): array
{
    static $data;
    if ($data === null) {
        $data = json_decode(file_get_contents(get_template_directory() . '/data/site.json'), true) ?: [];
    }
    return $data;
}

function md_resolve_urls(string $html): string
{
    return str_replace(
        ['__MD_ASSET__', '__MD_HOME__'],
        [esc_url(get_template_directory_uri() . '/assets'), esc_url(untrailingslashit(home_url('/')))],
        $html
    );
}

function md_part(string $name): void
{
    if ($name === 'messenger') {
        echo md_render_template('messenger');
        return;
    }
    // These fragments are generated from the reviewed source HTML, not user input.
    $html = md_site_data()['parts'][$name] ?? '';
    foreach (['__MD_SITE_LOGO__' => 'logo', '__MD_HEADER_CONTACTS__' => 'header-contacts', '__MD_FOOTER_CONTACTS__' => 'footer-contacts'] as $placeholder => $template) {
        if (str_contains($html, $placeholder)) {
            $html = str_replace($placeholder, md_render_template($template), $html);
        }
    }
    echo md_local_catalog_links(md_resolve_urls($html)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function md_render_template(string $name): string
{
    ob_start();
    get_template_part('template-parts/' . $name);
    return ob_get_clean();
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('woocommerce');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['primary' => 'Основные страницы']);
    // Keep punctuation in migrated HTML identical to the source.
    remove_filter('the_content', 'wptexturize');
});

add_action('init', function () {
    foreach (['md_news' => ['Новости', 'news/item'], 'md_gallery' => ['Наши работы', 'photo/item']] as $type => [$label, $slug]) {
        register_post_type($type, [
            'label' => $label,
            'public' => true,
            'show_in_rest' => true,
            'supports' => ['title', 'editor', 'revisions', 'thumbnail'],
            'rewrite' => ['slug' => $slug, 'with_front' => false],
            'has_archive' => false,
        ]);
    }
    add_rewrite_rule('^agreement/mir-dverej/tos/?$', 'index.php?pagename=agreement-tos', 'top');
});

add_filter('page_link', function (string $url, int $post_id): string {
    return get_post_meta($post_id, '_md_source_path', true) === '/agreement/mir-dverej/tos'
        ? home_url('/agreement/mir-dverej/tos')
        : $url;
}, 10, 2);

add_action('wp_enqueue_scripts', function () {
    $previous = [];
    foreach (md_site_data()['styles'] ?? [] as $index => $path) {
        $handle = 'md-source-' . $index;
        wp_enqueue_style($handle, get_template_directory_uri() . '/assets/' . $path, $previous, '1.0.0');
        $previous = [$handle];
    }
    wp_enqueue_style('mir-dverey', get_stylesheet_uri(), $previous, (string) filemtime(get_stylesheet_directory() . '/style.css'));
    wp_enqueue_script('mir-dverey', get_template_directory_uri() . '/assets/site.js', [], (string) filemtime(get_template_directory() . '/assets/site.js'), true);
});

add_filter('body_class', function (array $classes): array {
    $source = is_singular() ? get_post_meta(get_queried_object_id(), '_md_source_body_classes', true) : [];
    $classes = array_merge($classes, is_array($source) && $source ? $source : ['site', 'helix-ultimate', 'layout-fluid', 'ltr', 'offcanvs-position-right']);
    return array_unique(array_diff($classes, ['offcanvas-init']));
});

add_filter('nav_menu_link_attributes', function (array $attributes, $item, $args): array {
    if ($args->theme_location === 'primary' && untrailingslashit($item->url) === untrailingslashit(home_url('/news'))) {
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' menuat');
    }
    return $attributes;
}, 10, 3);

// Imported pages carry their own spacing and HTML blocks from the source layout.
add_filter('the_content', function (string $content): string {
    return md_local_catalog_links(md_resolve_urls($content));
}, 8);
