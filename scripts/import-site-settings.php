<?php
/** Initialize shared site settings and replace the old imported contact blocks. */
defined('WP_CLI') && WP_CLI || exit;

md_initialize_site_settings();
if (get_option('md_contact_settings_migrated')) {
    WP_CLI::success('Site settings already initialized; saved values preserved.');
    return;
}

$contacts = get_page_by_path('kontact');
if (!$contacts) {
    WP_CLI::error('Import the contacts page before migrating site settings.');
}
if (!has_shortcode($contacts->post_content, 'md_contact_details')) {
    // Only replace the unmodified source block; never overwrite editor changes.
    $content = preg_replace('/\A<!-- wp:html -->\n|\n<!-- \/wp:html -->\z/', '', $contacts->post_content);
    $content = str_replace(
        [get_template_directory_uri() . '/assets', untrailingslashit(home_url('/'))],
        ['__MD_ASSET__', '__MD_HOME__'],
        $content
    );
    if (hash('sha256', $content) !== get_post_meta($contacts->ID, '_md_import_hash', true)) {
        WP_CLI::error('Contacts were edited after import. Content was preserved; migrate the contact block manually.');
    }
    wp_save_post_revision($contacts->ID);
    $result = wp_update_post([
        'ID' => $contacts->ID,
        'post_content' => '<!-- wp:shortcode -->' . "\n" . '[md_contact_details]' . "\n" . '<!-- /wp:shortcode -->',
    ], true);
    if (is_wp_error($result)) {
        WP_CLI::error($result->get_error_message());
    }
}

$home = get_post((int) get_option('page_on_front'));
if ($home && !has_shortcode($home->post_content, 'md_site_map')) {
    $updated = preg_replace('/<iframe\b(?=[^>]*\bclass="[^"]*\bmd-map\b)[^>]*>\s*<\/iframe>/i', '[md_site_map]', $home->post_content);
    if ($updated !== $home->post_content) {
        wp_save_post_revision($home->ID);
        kses_remove_filters();
        $result = wp_update_post(wp_slash(['ID' => $home->ID, 'post_content' => $updated]), true);
        kses_init_filters();
        if (is_wp_error($result)) {
            WP_CLI::error($result->get_error_message());
        }
    }
}
update_option('md_contact_settings_migrated', true);
WP_CLI::success('Shared site settings initialized; contacts and home map now use them.');
