<?php $settings = md_site_settings(); ?>
<?php if ($settings['map_url'] !== '') : ?>
    <iframe class="md-map" height="430" loading="lazy" src="<?php echo esc_url($settings['map_url']); ?>" style="border:0" title="<?php echo esc_attr('Мир дверей на карте: ' . $settings['city']); ?>" width="100%"></iframe>
<?php endif; ?>
