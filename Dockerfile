FROM wordpress:php8.3-apache

COPY docker/php/local.ini /usr/local/etc/php/conf.d/local.ini
COPY --chown=www-data:www-data Wordpress/wp-content/themes/mir-dverey-test /usr/src/wordpress/wp-content/themes/mir-dverey-test
COPY --chown=www-data:www-data Wordpress/wp-content/themes/mir-dverey /usr/src/wordpress/wp-content/themes/mir-dverey
