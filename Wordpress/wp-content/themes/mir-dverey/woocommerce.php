<?php get_header(); ?>
<section id="sp-main-body" class="full-width">
    <div class="container"><div class="container-inner"><div class="row">
        <?php md_part('sidebar'); ?>
        <main id="sp-component" class="col-md-8 col-lg-9 col-xl-9 md-page-content woocommerce">
            <div id="md-main" class="sp-column" tabindex="-1"><?php woocommerce_content(); ?></div>
        </main>
    </div></div></div>
</section>
<?php get_footer(); ?>
