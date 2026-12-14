<?php
defined('ABSPATH') || exit;

function md_site_settings_defaults(): array
{
    return [
        'logo_id' => 0,
        'location_name' => '"Мир дверей" у Моста',
        'city' => 'Бийск',
        'address' => 'ул. Краснооктябрьская, д. 59/1',
        'phone_main' => '+7 (3854) 35-72-72',
        'phone_mobile' => '+7 961-992-55-88',
        'email' => 'evrolaki65@mail.ru',
        'hours' => 'Пн-Пт 09:00-17:00, Сб 10:00-14:00, Вс выходной',
        'map_url' => 'https://yandex.ru/map-widget/v1/?um=constructor:b18ccf0d2954910aaad3224ae1f501702a01bf00293f1d097822d9f4b7ee0f64&source=constructor&scroll=false',
        'max_url' => 'https://max.ru/u/f9LHodD0cOLwfsnJYTFsGItelFUkGcI1Nyso0b1mx_ucUNnJ5QuDtg6shIU',
    ];
}

function md_site_settings(): array
{
    return wp_parse_args((array) get_option('md_site_settings', []), md_site_settings_defaults());
}

function md_phone_uri(string $phone): string
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
}

function md_full_address(): string
{
    $settings = md_site_settings();
    return implode(', ', array_filter([$settings['city'] !== '' ? 'г. ' . $settings['city'] : '', $settings['address']]));
}

/** Seed once. Repeated setup must preserve settings and the selected logo. */
function md_initialize_site_settings(): void
{
    if (get_option('md_site_settings', false) !== false) {
        return;
    }
    $settings = md_site_settings_defaults();
    $logo = get_template_directory() . '/assets/source/images/logomd.png';
    if (is_readable($logo)) {
        $upload = wp_upload_bits('mir-dverey-logo.png', null, file_get_contents($logo));
        if ($upload['error']) {
            throw new RuntimeException($upload['error']);
        }
        $attachment = wp_insert_attachment([
            'post_title' => 'Логотип «Мир дверей»',
            'post_mime_type' => 'image/png',
            'post_status' => 'inherit',
        ], $upload['file'], 0, true);
        if (is_wp_error($attachment)) {
            throw new RuntimeException($attachment->get_error_message());
        }
        require_once ABSPATH . 'wp-admin/includes/image.php';
        wp_update_attachment_metadata($attachment, wp_generate_attachment_metadata($attachment, $upload['file']));
        update_post_meta($attachment, '_wp_attachment_image_alt', 'Мир дверей');
        $settings['logo_id'] = $attachment;
    }
    add_option('md_site_settings', $settings);
}

add_action('after_switch_theme', 'md_initialize_site_settings');

function md_sanitize_site_settings($input): array
{
    $input = is_array($input) ? $input : [];
    $current = md_site_settings();
    $result = [];
    foreach (['location_name', 'city', 'address', 'phone_main', 'phone_mobile'] as $key) {
        $result[$key] = sanitize_text_field($input[$key] ?? '');
    }
    $result['hours'] = sanitize_textarea_field($input['hours'] ?? '');
    $email = trim((string) ($input['email'] ?? ''));
    if ($email !== '' && !is_email($email)) {
        add_settings_error('md_site_settings', 'invalid_email', 'Укажите корректный адрес электронной почты. Прежний E-mail сохранён.');
        $result['email'] = $current['email'];
    } else {
        $result['email'] = sanitize_email($email);
    }
    foreach (['map_url', 'max_url'] as $key) {
        $value = trim((string) ($input[$key] ?? ''));
        $url = esc_url_raw($value, ['http', 'https']);
        if ($value !== '' && (!$url || !wp_http_validate_url($url))) {
            add_settings_error('md_site_settings', 'invalid_' . $key, 'Укажите полный адрес http:// или https:// для карты и MAX. Прежняя ссылка сохранена.');
            $url = $current[$key];
        }
        $result[$key] = $url;
    }
    $logo_id = absint($input['logo_id'] ?? 0);
    if ($logo_id && !wp_attachment_is_image($logo_id)) {
        add_settings_error('md_site_settings', 'invalid_logo', 'Выберите изображение из медиабиблиотеки. Прежний логотип сохранён.');
        $logo_id = $current['logo_id'];
    }
    $result['logo_id'] = $logo_id;
    return $result;
}

add_action('admin_menu', function () {
    add_menu_page('Настройки сайта', 'Настройки сайта', 'manage_options', 'md-site-settings', 'md_site_settings_page', 'dashicons-store', 61);
});

function md_register_site_settings(): void
{
    register_setting('md_site_settings', 'md_site_settings', [
        'type' => 'array',
        'sanitize_callback' => 'md_sanitize_site_settings',
    ]);
    add_settings_section('md_identity', 'Логотип и название', '__return_false', 'md-site-settings');
    add_settings_section('md_contacts', 'Контактные данные', '__return_false', 'md-site-settings');
    add_settings_section('md_links', 'Карта и мессенджер', '__return_false', 'md-site-settings');
    $fields = [
        'logo_id' => ['Логотип', 'logo', 'md_identity'],
        'location_name' => ['Название магазина', 'text', 'md_identity'],
        'city' => ['Город', 'text', 'md_contacts'],
        'address' => ['Улица, дом', 'text', 'md_contacts'],
        'phone_main' => ['Основной телефон', 'tel', 'md_contacts'],
        'phone_mobile' => ['Мобильный телефон', 'tel', 'md_contacts'],
        'email' => ['E-mail', 'email', 'md_contacts'],
        'hours' => ['Время работы', 'textarea', 'md_contacts'],
        'map_url' => ['Адрес карты для вставки', 'url', 'md_links'],
        'max_url' => ['Ссылка MAX', 'url', 'md_links'],
    ];
    foreach ($fields as $key => [$label, $type, $section]) {
        add_settings_field($key, $label, 'md_site_settings_field', 'md-site-settings', $section, [
            'key' => $key, 'type' => $type, 'label_for' => 'md-' . $key,
        ]);
    }
}
add_action('admin_init', 'md_register_site_settings');

function md_site_settings_field(array $args): void
{
    $key = $args['key'];
    $type = $args['type'];
    $value = md_site_settings()[$key];
    $name = 'md_site_settings[' . $key . ']';
    if ($type === 'logo') {
        $url = $value ? wp_get_attachment_image_url($value, 'medium') : '';
        ?>
        <div class="md-logo-picker">
            <input id="md-logo_id" type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
            <p><img class="md-logo-preview" src="<?php echo esc_url($url ?: ''); ?>" alt="Текущий логотип" style="max-width:260px;max-height:130px;height:auto;<?php echo $url ? '' : 'display:none;'; ?>"></p>
            <button type="button" class="button md-logo-select">Выбрать логотип</button>
            <button type="button" class="button md-logo-remove" <?php echo $url ? '' : 'hidden style="display:none"'; ?>>Убрать логотип</button>
            <p class="description">Выберите изображение из медиабиблиотеки или загрузите новое. Изменение применяется после сохранения настроек.</p>
        </div>
        <?php
    } elseif ($type === 'textarea') {
        printf('<textarea id="md-%1$s" name="%2$s" rows="3" class="large-text">%3$s</textarea>', esc_attr($key), esc_attr($name), esc_textarea($value));
    } else {
        printf('<input id="md-%1$s" name="%2$s" type="%3$s" value="%4$s" class="regular-text">', esc_attr($key), esc_attr($name), esc_attr($type), esc_attr($value));
        if ($key === 'map_url') {
            echo '<p class="description">Адрес для iframe из конструктора Яндекс.Карт, без HTML-кода. Пустое поле скрывает карту.</p>';
        } elseif ($key === 'max_url') {
            echo '<p class="description">Пустое поле скрывает кнопку MAX.</p>';
        }
    }
}

function md_site_settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap">
        <h1>Настройки сайта</h1>
        <p>Общие данные для шапки, футера и страницы «Контакты».</p>
        <?php settings_errors('md_site_settings'); ?>
        <form action="options.php" method="post">
            <?php settings_fields('md_site_settings'); ?>
            <?php do_settings_sections('md-site-settings'); ?>
            <?php submit_button('Сохранить настройки'); ?>
        </form>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', function (string $hook) {
    if ($hook !== 'toplevel_page_md-site-settings') {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script('md-site-settings', get_template_directory_uri() . '/assets/admin-site-settings.js', ['media-views'], (string) filemtime(get_template_directory() . '/assets/admin-site-settings.js'), true);
});

add_shortcode('md_contact_details', function (): string {
    return md_render_template('contact-details');
});

add_shortcode('md_site_map', function (): string {
    return md_render_template('map');
});
