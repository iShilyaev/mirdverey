<?php
/** Import taxonomy terms and their images; never create or update products. */
defined('WP_CLI') && WP_CLI || exit;

foreach (['product_cat', 'product_brand'] as $taxonomy) {
    if (!taxonomy_exists($taxonomy)) {
        WP_CLI::error('Required WooCommerce taxonomy is unavailable: ' . $taxonomy);
    }
}
$data = json_decode(file_get_contents('/opt/migration/catalog-taxonomies.json'), true, 512, JSON_THROW_ON_ERROR);
// Allow reviewing the empty catalog in this localhost-only development setup.
if (wp_get_environment_type() === 'local') {
    update_option('woocommerce_coming_soon', 'no');
}
require_once ABSPATH . 'wp-admin/includes/image.php';
$created = 0;
$kept = 0;

function md_import_catalog_image(string $relative, string $name): int
{
    if ($relative === '') {
        return 0;
    }
    $existing = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_md_catalog_asset', 'meta_value' => $relative]);
    if ($existing) {
        return $existing[0];
    }
    $directory = realpath(get_template_directory() . '/assets');
    $file = realpath($directory . '/' . $relative);
    if (!$file || !str_starts_with($file, $directory . '/') || !is_readable($file)) {
        WP_CLI::error('Local taxonomy image is missing: ' . $relative);
    }
    $upload = wp_upload_bits(basename($file), null, file_get_contents($file));
    if ($upload['error']) {
        WP_CLI::error($upload['error']);
    }
    $attachment = wp_insert_attachment(['post_title' => $name, 'post_mime_type' => wp_check_filetype($file)['type'], 'post_status' => 'inherit'], $upload['file'], 0, true);
    if (is_wp_error($attachment)) {
        WP_CLI::error($attachment->get_error_message());
    }
    wp_update_attachment_metadata($attachment, wp_generate_attachment_metadata($attachment, $upload['file']));
    update_post_meta($attachment, '_wp_attachment_image_alt', $name);
    update_post_meta($attachment, '_md_catalog_asset', $relative);
    return $attachment;
}

foreach (['categories' => 'product_cat', 'brands' => 'product_brand'] as $group => $taxonomy) {
    foreach ($data[$group] as $item) {
        $term = get_term_by('slug', $item['slug'], $taxonomy);
        if (!$term) {
            $result = wp_insert_term($item['name'], $taxonomy, ['slug' => $item['slug']]);
            if (is_wp_error($result)) {
                WP_CLI::error($result->get_error_message());
            }
            $term = get_term($result['term_id'], $taxonomy);
            $created++;
        } else {
            $kept++;
        }
        if (!get_term_meta($term->term_id, '_md_catalog_imported', true)) {
            if (!get_term_meta($term->term_id, 'thumbnail_id', true) && $item['image']) {
                update_term_meta($term->term_id, 'thumbnail_id', md_import_catalog_image($item['image'], $item['name']));
            }
            update_term_meta($term->term_id, '_md_source_paths', $item['source_paths']);
            update_term_meta($term->term_id, '_md_category_paths', $item['category_paths'] ?? []);
            update_term_meta($term->term_id, '_md_catalog_order', $item['order']);
            update_term_meta($term->term_id, '_md_catalog_imported', true);
        }
    }
}

// Replace only the two original home blocks, preserving all surrounding edits.
$home = get_post((int) get_option('page_on_front'));
if ($home) {
    $content = $home->post_content;
    foreach ($data['home_replacements'] as $replacement) {
        $content = str_replace(md_resolve_urls($replacement['old']), $replacement['new'], $content);
    }
    if ($content !== $home->post_content) {
        wp_save_post_revision($home->ID);
        kses_remove_filters();
        $result = wp_update_post(wp_slash(['ID' => $home->ID, 'post_content' => $content]), true);
        kses_init_filters();
        if (is_wp_error($result)) {
            WP_CLI::error($result->get_error_message());
        }
    }
}
WP_CLI::success("Categories and brands: created $created, kept $kept. No products imported.");
