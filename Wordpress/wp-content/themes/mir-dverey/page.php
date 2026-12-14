<?php get_header(); ?>
<section id="sp-main-body" class="full-width">
    <div class="container"><div class="container-inner"><div class="row">
        <?php md_part('sidebar'); ?>
        <main id="sp-component" class="col-md-8 col-lg-9 col-xl-9 md-page-content">
            <div id="md-main" class="sp-column" tabindex="-1">
                <?php while (have_posts()) : the_post(); ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class('article-details'); ?>>
                        <header class="article-header"><h1><?php the_title(); ?></h1></header>
                        <?php the_content(); ?>
                        <?php wp_link_pages(); ?>
                    </article>
                <?php endwhile; ?>
            </div>
        </main>
    </div></div></div>
</section>
<?php get_footer(); ?>
