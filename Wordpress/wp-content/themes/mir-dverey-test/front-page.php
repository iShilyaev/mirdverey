<?php get_header(); ?>
<main id="main" class="wrap">
    <section class="hero" aria-labelledby="hero-title">
        <div>
            <span class="eyebrow"><?php esc_html_e('Мир дверей / тестовая версия', 'mir-dverey-test'); ?></span>
            <h1 id="hero-title"><?php esc_html_e('Открываем новую главу.', 'mir-dverey-test'); ?></h1>
            <p><?php esc_html_e('Здесь будет новый сайт «Мир дверей». Пока готовим пространство: скоро здесь появятся страницы, коллекции и всё, что поможет выбрать свою дверь.', 'mir-dverey-test'); ?></p>
            <a class="button" href="#content"><?php esc_html_e('О проекте', 'mir-dverey-test'); ?></a>
        </div>
        <div class="door-scene" aria-hidden="true"><div class="door-frame"><div class="door-leaf"><span class="door-handle"></span></div></div></div>
    </section>
    <section id="content" class="demo-content" aria-labelledby="content-title">
        <h2 id="content-title"><?php esc_html_e('Начало положено', 'mir-dverey-test'); ?></h2>
        <div class="entry-content">
            <?php while (have_posts()) : the_post(); ?>
                <?php the_content(); ?>
                <?php wp_link_pages(); ?>
            <?php endwhile; ?>
        </div>
    </section>
</main>
<?php get_footer(); ?>
