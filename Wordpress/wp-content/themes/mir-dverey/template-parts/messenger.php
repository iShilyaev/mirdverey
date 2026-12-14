<?php $settings = md_site_settings(); ?>
<?php if ($settings['max_url'] !== '') : ?>
    <a href="<?php echo esc_url($settings['max_url']); ?>" id="whatsapp_widget" target="_blank" rel="noopener noreferrer"><span>Напишите в MAX</span></a>
<?php endif; ?>
