<?php
/** Theme setup and assets. */
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    load_theme_textdomain('mir-dverey-test', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['primary' => __('Главное меню', 'mir-dverey-test')]);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'mir-dverey-test',
        get_stylesheet_uri(),
        [],
        (string) filemtime(get_stylesheet_directory() . '/style.css')
    );
});
