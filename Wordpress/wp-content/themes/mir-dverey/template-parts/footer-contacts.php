<?php $settings = md_site_settings(); ?>
<?php if (md_full_address() !== '') : ?>
    <p><span style="font-size:16px;color:#bfbfbf;">Адрес: <?php echo esc_html(md_full_address()); ?></span></p>
<?php endif; ?>
<?php $phones = array_filter([$settings['phone_main'], $settings['phone_mobile']]); ?>
<?php if ($phones) : ?>
    <p><span style="font-size:16px;color:#bfbfbf;">Телефоны: <?php foreach (array_values($phones) as $index => $phone) : ?><?php echo $index ? ', ' : ''; ?><a href="<?php echo esc_url(md_phone_uri($phone)); ?>"><?php echo esc_html($phone); ?></a><?php endforeach; ?></span></p>
<?php endif; ?>
<?php if ($settings['hours'] !== '') : ?>
    <p><span style="font-size:16px;color:#bfbfbf;">Время работы: <?php echo nl2br(esc_html($settings['hours'])); ?></span></p>
<?php endif; ?>
