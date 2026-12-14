#!/bin/sh
set -eu

wp() {
  command wp --url="$WP_URL" "$@"
}

# Check with PHP's MySQL driver, which is also used by WordPress. The CLI
# image's MariaDB client may not support MySQL 8's caching_sha2_password.
php -r '
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
[$host, $port] = explode(":", getenv("WORDPRESS_DB_HOST"), 2);
$db = new mysqli($host, getenv("WORDPRESS_DB_USER"), getenv("WORDPRESS_DB_PASSWORD"), getenv("WORDPRESS_DB_NAME"), (int) $port);
$db->query("SELECT 1");
'
if ! wp core is-installed; then
  wp core install \
    --url="$WP_URL" \
    --title="$WP_TITLE" \
    --admin_user="$WP_ADMIN_USER" \
    --admin_password="$WP_ADMIN_PASSWORD" \
    --admin_email="$WP_ADMIN_EMAIL" \
    --skip-email
fi

wp language core install ru_RU --activate
wp theme activate mir-dverey-test

for plugin in woocommerce advanced-custom-fields wordpress-seo; do
  source="$plugin"
  if [ "$plugin" = advanced-custom-fields ]; then
    source='https://advancedcustomfields.com/latest/'
  fi
  if ! wp plugin is-installed "$plugin" --skip-plugins --skip-themes; then
    wp plugin install "$source" --skip-plugins --skip-themes
  fi
  if ! wp plugin is-active "$plugin" --skip-plugins --skip-themes; then
    wp plugin activate "$plugin"
  fi
done

wp option update blog_public 0
wp option update timezone_string Asia/Tbilisi
wp option update blogdescription 'Тестовое окружение для переноса сайта «Мир дверей»'

# Create the demo content once; subsequent runs preserve edits in the admin panel.
home_id="$(wp post list --post_type=page --name=home --field=ID)"
if [ -z "$home_id" ]; then
  home_id="$(wp post create --post_type=page --post_name=home --post_title='Главная' --post_status=publish --post_content='<!-- wp:paragraph --><p>WordPress установлен. Здесь появится сайт «Мир дверей».</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Это тестовая страница. Текст можно изменить в административной панели, в разделе «Страницы».</p><!-- /wp:paragraph -->' --porcelain)"
fi
wp option update show_on_front page
wp option update page_on_front "$home_id"
wp rewrite structure '/%postname%/' --hard
echo "Сайт: $WP_URL"
echo "Админка: $WP_URL/wp-admin/"
