<?php get_header(); ?>
<main id="md-main" class="container md-empty" tabindex="-1">
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article <?php post_class(); ?>>
                <h1><?php the_title(); ?></h1>
                <?php the_content(); ?>
            </article>
        <?php endwhile; ?>
        <?php the_posts_pagination(); ?>
    <?php else : ?>
        <h1>Страница не найдена</h1>
        <p><a href="<?php echo esc_url(home_url('/')); ?>">Вернуться на главную</a></p>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
