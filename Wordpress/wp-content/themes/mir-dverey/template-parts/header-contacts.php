<?php $settings = md_site_settings(); ?>
<?php $phones = array_filter([$settings['phone_main'], $settings['phone_mobile']]); ?>
<?php if ($phones) : ?>
    <div class="number">
        <?php foreach (array_values($phones) as $index => $phone) : ?><?php echo $index ? ', ' : ''; ?><a href="<?php echo esc_url(md_phone_uri($phone)); ?>"><?php echo esc_html($phone); ?></a><?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($settings['city'] !== '' || $settings['address'] !== '') : ?>
    <div class="adress"><?php echo esc_html($settings['city']); ?><?php if ($settings['address'] !== '') : ?><?php echo $settings['city'] !== '' ? ': ' : ''; ?><a href="<?php echo esc_url(home_url('/kontact')); ?>"><?php echo esc_html($settings['address']); ?></a><?php endif; ?></div>
<?php endif; ?>
