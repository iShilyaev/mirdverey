<?php $settings = md_site_settings(); ?>
<a href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
    <?php if ($settings['logo_id'] && wp_attachment_is_image($settings['logo_id'])) : ?>
        <?php echo wp_get_attachment_image($settings['logo_id'], 'full', false, ['class' => 'logo-image', 'alt' => get_bloginfo('name'), 'loading' => false, 'style' => 'width:auto;']); ?>
    <?php else : ?>
        <span class="md-site-name"><?php bloginfo('name'); ?></span>
    <?php endif; ?>
</a>
