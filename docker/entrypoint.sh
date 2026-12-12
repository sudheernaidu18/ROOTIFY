#!/bin/sh
set -e

PORT="${PORT:-8080}"

sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure upload dirs and script-blocking .htaccess exist even when a persistent volume is mounted
mkdir -p /var/www/html/ROOTIFY/BACKEND/uploads/clinical_images /var/www/html/ROOTIFY/BACKEND/uploads/profiles
if [ ! -f /var/www/html/ROOTIFY/BACKEND/uploads/.htaccess ]; then
  cat <<'EOF' > /var/www/html/ROOTIFY/BACKEND/uploads/.htaccess
<FilesMatch "\.(php|phtml|php3|php4|php5|php7|php8|phar|pl|py|jsp|asp|sh|cgi)$">
    Require all denied
</FilesMatch>
Options -Indexes
EOF
fi
chown -R www-data:www-data /var/www/html/ROOTIFY/BACKEND/uploads
chmod -R 775 /var/www/html/ROOTIFY/BACKEND/uploads

php /usr/local/bin/bootstrap_db.php

rm -f /var/run/apache2/apache2.pid
exec apache2-foreground
