<?php
defined('ABSPATH') || exit;

add_filter('register_taxonomy_product_brand', function (array $args): array {
    $args['label'] = 'Бренды';
    $args['labels'] = array_merge($args['labels'], [
        'name' => 'Бренды', 'singular_name' => 'Бренд', 'menu_name' => 'Бренды',
        'search_items' => 'Поиск брендов', 'all_items' => 'Все бренды',
        'parent_item' => 'Родительский бренд', 'parent_item_colon' => 'Родительский бренд:',
        'edit_item' => 'Редактировать бренд', 'update_item' => 'Обновить бренд',
        'add_new_item' => 'Добавить бренд', 'new_item_name' => 'Название нового бренда',
        'not_found' => 'Бренды не найдены', 'no_terms' => 'Нет брендов',
        'back_to_items' => '← К брендам',
    ]);
    return $args;
});

function md_catalog_terms(string $taxonomy): array
{
    $args = ['taxonomy' => $taxonomy, 'hide_empty' => false];
    if ($taxonomy === 'product_cat') {
        $args['parent'] = 0;
        $args['exclude'] = [(int) get_option('default_product_cat')];
    }
    $terms = get_terms($args);
    if (is_wp_error($terms)) {
        return [];
    }
    usort($terms, function ($a, $b) {
        $first = get_term_meta($a->term_id, '_md_catalog_order', true);
        $second = get_term_meta($b->term_id, '_md_catalog_order', true);
        return ($first === '' ? PHP_INT_MAX : (int) $first) <=> ($second === '' ? PHP_INT_MAX : (int) $second)
            ?: strnatcasecmp($a->name, $b->name);
    });
    return $terms;
}

function md_local_catalog_links(string $html): string
{
    static $map;
    if (!taxonomy_exists('product_brand') || !taxonomy_exists('product_cat')) {
        return $html;
    }
    if ($map === null) {
        $map = [];
        foreach (md_catalog_terms('product_cat') as $term) {
            foreach ((array) get_term_meta($term->term_id, '_md_source_paths', true) as $path) {
                $map[$path] = get_term_link($term);
            }
        }
        foreach (md_catalog_terms('product_brand') as $term) {
            foreach ((array) get_term_meta($term->term_id, '_md_source_paths', true) as $path) {
                $map[$path] = get_term_link($term);
            }
            foreach ((array) get_term_meta($term->term_id, '_md_category_paths', true) as $path) {
                $root = '/' . explode('/', trim($path, '/'))[0];
                if (isset($map[$root])) {
                    $map[$path] = add_query_arg('filter_product_brand', $term->term_id, $map[$root]);
                }
            }
        }
    }
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('A')) {
        $href = $tags->get_attribute('href');
        if (!is_string($href)) {
            continue;
        }
        $host = wp_parse_url($href, PHP_URL_HOST);
        if ($host && !in_array($host, ['mirdverey-biysk.ru', 'www.mirdverey-biysk.ru', wp_parse_url(home_url(), PHP_URL_HOST)], true)) {
            continue;
        }
        $path = untrailingslashit(wp_parse_url($href, PHP_URL_PATH) ?: '');
        if (isset($map[$path]) && is_string($map[$path])) {
            $tags->set_attribute('href', $map[$path]);
            $tags->remove_attribute('data-source-link');
        }
    }
    return $tags->get_updated_html();
}

add_shortcode('md_product_categories', function (): string {
    return md_render_template('product-categories');
});
add_shortcode('md_brands', function (): string {
    return md_render_template('brands');
});

add_action('init', function () {
    remove_action('woocommerce_no_products_found', 'wc_no_products_found');
    add_action('woocommerce_no_products_found', function () {
        echo '<p class="woocommerce-info">Товары пока не добавлены.</p>';
    });
}, 20);
