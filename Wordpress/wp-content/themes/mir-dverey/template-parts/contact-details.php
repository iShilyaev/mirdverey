<?php $settings = md_site_settings(); ?>
<div class="row"><div class="col-sm-12 md-contact-details">
    <?php if ($settings['location_name'] !== '') : ?>
        <p><span style="font-size:18pt;"><strong><?php echo esc_html($settings['location_name']); ?></strong></span></p>
    <?php endif; ?>
    <?php if (md_full_address() !== '') : ?><p><?php echo esc_html(md_full_address()); ?></p><?php endif; ?>
    <?php if ($settings['phone_main'] !== '') : ?>
        <p><strong>Телефон: <a href="<?php echo esc_url(md_phone_uri($settings['phone_main'])); ?>"><?php echo esc_html($settings['phone_main']); ?></a></strong></p>
    <?php endif; ?>
    <?php if ($settings['phone_mobile'] !== '') : ?>
        <p><strong>Сот. телефон: <a href="<?php echo esc_url(md_phone_uri($settings['phone_mobile'])); ?>"><?php echo esc_html($settings['phone_mobile']); ?></a></strong></p>
    <?php endif; ?>
    <?php if ($settings['hours'] !== '') : ?><p><strong>Время работы: </strong><?php echo nl2br(esc_html($settings['hours'])); ?></p><?php endif; ?>
    <?php if ($settings['email'] !== '') : ?><p><strong>E-mail: </strong><a href="<?php echo esc_url('mailto:' . $settings['email']); ?>"><?php echo esc_html($settings['email']); ?></a></p><?php endif; ?>
</div></div>
<?php echo md_render_template('map'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
