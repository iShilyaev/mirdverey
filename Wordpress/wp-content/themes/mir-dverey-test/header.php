<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e('К содержимому', 'mir-dverey-test'); ?></a>
<header class="site-header wrap">
    <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">Мир <span>дверей.</span></a>
    <nav class="site-nav" aria-label="<?php esc_attr_e('Главное меню', 'mir-dverey-test'); ?>">
        <?php if (has_nav_menu('primary')) : ?>
            <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'depth' => 1]); ?>
        <?php else : ?>
            <ul><li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Главная', 'mir-dverey-test'); ?></a></li></ul>
        <?php endif; ?>
    </nav>
</header>
