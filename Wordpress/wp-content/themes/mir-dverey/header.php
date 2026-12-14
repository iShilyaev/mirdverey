<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?php echo esc_url(get_template_directory_uri() . '/assets/source/images/favicon.ico'); ?>">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="md-skip-link" href="#md-main">К содержимому</a>
<div class="body-wrapper"><div class="body-innerwrapper">
<section id="sp-vmtop" class="full-width">
    <div class="container"><div class="container-inner"><div class="row">
        <div id="sp-top1" class="col-12"><div class="sp-column"><div class="sp-module"><div class="sp-module-content">
            <nav aria-label="Основные страницы">
                <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_class' => 'menu', 'depth' => 1, 'fallback_cb' => false]); ?>
            </nav>
        </div></div></div></div>
    </div></div></div>
</section>
<?php md_part('header'); ?>
<?php md_part('catalog_nav'); ?>
