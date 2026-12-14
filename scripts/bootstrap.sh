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
wp theme activate mir-dverey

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
wp eval-file /opt/import-pages.php
wp eval-file /opt/import-site-settings.php
wp eval-file /opt/import-catalog-taxonomies.php
wp rewrite structure '/%postname%' --hard
echo "Сайт: $WP_URL"
echo "Админка: $WP_URL/wp-admin/"
