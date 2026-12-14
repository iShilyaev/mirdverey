<?php get_header(); ?>
<main id="main" class="wrap">
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('entry'); ?>>
                <?php if (is_singular()) : ?>
                    <h1><?php the_title(); ?></h1>
                    <div class="entry-content"><?php the_content(); ?><?php wp_link_pages(); ?></div>
                <?php else : ?>
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <div class="entry-content"><?php the_excerpt(); ?></div>
                <?php endif; ?>
            </article>
        <?php endwhile; ?>
        <div class="pagination"><?php the_posts_pagination(); ?></div>
    <?php else : ?>
        <section class="entry">
            <h1><?php esc_html_e('Страница не найдена', 'mir-dverey-test'); ?></h1>
            <p><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Вернуться на главную', 'mir-dverey-test'); ?></a></p>
        </section>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
