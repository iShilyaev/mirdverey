<?php
/** Run with: wp eval-file /opt/import-pages.php [force] */
defined('WP_CLI') && WP_CLI || exit;

$file = '/opt/migration/pages.json';
if (!is_readable($file)) {
    WP_CLI::error('Migration data not found: ' . $file);
}
if (!function_exists('md_resolve_urls')) {
    WP_CLI::error('Activate the mir-dverey theme before importing.');
}
$pages = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
$force = in_array('force', $args ?? [], true);
$ids = [];
$created = 0;
$updated = 0;
$kept = 0;

// The generated HTML has already had scripts/event handlers removed. Preserve
// its styles and map iframe even when WP-CLI runs without a logged-in user.
kses_remove_filters();

foreach ($pages as $page) {
    $path = $page['path'];
    $type = str_starts_with($path, '/news/item/') ? 'md_news' : (str_starts_with($path, '/photo/item/') ? 'md_gallery' : 'page');
    $slug = $path === '/' ? 'home' : ($path === '/agreement/mir-dverej/tos' ? 'agreement-tos' : basename($path));
    $existing = get_posts([
        'post_type' => $type, 'post_status' => 'any', 'numberposts' => 1,
        'meta_key' => '_md_source_path', 'meta_value' => $path,
    ]);
    $post = $existing[0] ?? get_page_by_path($slug, OBJECT, $type);
    $id = $post ? $post->ID : 0;
    if ($id && get_post_meta($id, '_md_source_path', true) && !$force) {
        $kept++;
    } else {
        $fields = [
            'post_type' => $type,
            'post_status' => 'publish',
            'post_name' => $slug,
            'post_title' => $page['title'],
            'post_content' => '<!-- wp:html -->' . "\n" . md_resolve_urls($page['content']) . "\n" . '<!-- /wp:html -->',
            'comment_status' => 'closed',
            'ping_status' => 'closed',
        ];
        if ($path === '/kontact') {
            $fields['post_content'] = '<!-- wp:shortcode -->' . "\n" . '[md_contact_details]' . "\n" . '<!-- /wp:shortcode -->';
        }
        if ($id) {
            wp_save_post_revision($id);
            $fields['ID'] = $id;
            $result = wp_update_post(wp_slash($fields), true);
            $updated++;
        } else {
            $result = wp_insert_post(wp_slash($fields), true);
            $created++;
        }
        if (is_wp_error($result)) {
            WP_CLI::error($path . ': ' . $result->get_error_message());
        }
        $id = $result;
        update_post_meta($id, '_md_source_path', $path);
        update_post_meta($id, '_md_source_url', $page['source_url']);
        update_post_meta($id, '_md_source_body_classes', $page['source_body_classes']);
        update_post_meta($id, '_md_import_hash', hash('sha256', $page['content']));
        update_post_meta($id, '_yoast_wpseo_title', $page['seo_title']);
        update_post_meta($id, '_yoast_wpseo_metadesc', $page['description']);
    }
    $ids[$path] = $id;
    WP_CLI::log($path . ' → ' . $id);
}

kses_init_filters();

if (!get_option('md_primary_menu_imported')) {
    $menu = wp_get_nav_menu_object('Основные страницы');
    $menu_id = $menu ? $menu->term_id : wp_create_nav_menu('Основные страницы');
    if (is_wp_error($menu_id)) {
        WP_CLI::error($menu_id->get_error_message());
    }
    $labels = ['/' => 'Главная', '/about' => 'О компании', '/uslugi' => 'Услуги', '/dostavka' => 'Доставка и оплата', '/news' => 'Новости и акции', '/photo' => 'Наши работы', '/kontact' => 'Контакты'];
    foreach ($labels as $path => $label) {
        $result = wp_update_nav_menu_item($menu_id, 0, [
            'menu-item-object-id' => $ids[$path], 'menu-item-object' => 'page',
            'menu-item-type' => 'post_type', 'menu-item-title' => $label, 'menu-item-status' => 'publish',
        ]);
        if (is_wp_error($result)) {
            WP_CLI::error($result->get_error_message());
        }
    }
    $locations = get_theme_mod('nav_menu_locations', []);
    $locations['primary'] = $menu_id;
    set_theme_mod('nav_menu_locations', $locations);
    update_option('md_primary_menu_imported', true);
}

update_option('show_on_front', 'page');
update_option('page_on_front', $ids['/']);
update_option('wp_page_for_privacy_policy', $ids['/politika']);
if (!get_option('md_pages_imported')) {
    update_option('blogname', 'Мир дверей');
    update_option('blogdescription', '');
    update_option('md_pages_imported', '1.0.0');
}
WP_CLI::success("Created: $created; updated: $updated; kept: $kept. Imported content is preserved on subsequent runs; use the force argument to replace it.");
