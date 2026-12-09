#!/usr/bin/env bash
# ============================================================================
# SwiftSub — Ubuntu VPS bootstrap (run ONCE as root on a fresh server)
#   usage:  bash server-bootstrap.sh yourdomain.com
#
# Installs: Nginx · PHP 8.3-FPM (+ext) · MySQL 8 · Composer · Certbot(SSL)
# Creates:  MySQL db+user (random password, printed at the end),
#           /var/www/swiftsub skeleton, Nginx site, queue-worker systemd unit,
#           ufw firewall (22/80/443).
# Does NOT: deploy app code or run artisan commands (see DEPLOYMENT.md Phase 2).
# ============================================================================
set -euo pipefail

DOMAIN="${1:?Usage: bash server-bootstrap.sh yourdomain.com}"
APP_DIR="/var/www/swiftsub"
DB_NAME="swiftsub"
DB_USER="swiftsub"
DB_PASS="$(openssl rand -base64 18 | tr -d '/+=')"

echo "── 1/7 · System packages ─────────────────────────────────"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y curl git unzip nginx mysql-server ufw

echo "── 2/7 · PHP 8.3 + extensions ────────────────────────────"
if ! apt-get install -y php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml \
     php8.3-curl php8.3-zip php8.3-bcmath php8.3-sqlite3; then
  echo "php8.3 not in default repos — adding ppa:ondrej/php"
  apt-get install -y software-properties-common
  add-apt-repository -y ppa:ondrej/php
  apt-get update -y
  apt-get install -y php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml \
     php8.3-curl php8.3-zip php8.3-bcmath php8.3-sqlite3
fi
systemctl enable --now php8.3-fpm

echo "── 3/7 · MySQL database + user ───────────────────────────"
mysql --defaults-extra-file=<(printf '[client]\nuser=root\n') <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

echo "── 4/7 · Composer ────────────────────────────────────────"
command -v composer >/dev/null || {
  curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer --quiet
}
composer -V

echo "── 5/7 · App skeleton + Nginx vhost ──────────────────────"
mkdir -p "${APP_DIR}/public"
chown -R www-data:www-data "${APP_DIR}"

cat > "/etc/nginx/sites-available/${DOMAIN}" <<NGINX
server {
    listen 80;
    server_name ${DOMAIN} www.${DOMAIN};
    root ${APP_DIR}/public;
    index index.php;

    client_max_body_size 20M;

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }

    location ~ \.php\$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT \$realpath_root;
    }

    location ~ /\.(?!well-known) { deny all; }
}
NGINX
ln -sf "/etc/nginx/sites-available/${DOMAIN}" /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

echo "── 6/7 · Queue worker (systemd) + scheduler cron ─────────"
cat > /etc/systemd/system/swiftsub-queue.service <<UNIT
[Unit]
Description=SwiftSub queue worker
After=network.target mysql.service

[Service]
User=www-data
Restart=always
WorkingDirectory=${APP_DIR}
ExecStart=/usr/bin/php8.3 artisan queue:work --sleep=3 --tries=3 --stop-when-empty

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload

(crontab -l 2>/dev/null; echo "* * * * * cd ${APP_DIR} && php8.3 artisan schedule:run >> /dev/null 2>&1") | crontab -

echo "── 7/7 · Firewall + SSL ──────────────────────────────────"
ufw allow OpenSSH && ufw allow 80 && ufw allow 443
yes | ufw enable

echo
echo "════════════════════════════════════════════════════════"
echo " NEXT STEPS (see DEPLOYMENT.md Phase 2):"
echo "   1. Point DNS:  A @ → this server's IP  (then re-run certbot below)"
echo "   2. Upload code: scp swiftsub-project.zip root@SERVER:/var/www/"
echo "      → unzip → composer install --no-dev → .env → migrate"
echo "   3. SSL once DNS resolves:"
echo "      apt-get install -y certbot python3-certbot-nginx"
echo "      certbot --nginx -d ${DOMAIN} -d www.${DOMAIN}"
echo "════════════════════════════════════════════════════════"
echo " SAVE THESE MySQL credentials:"
echo "   DB_DATABASE=${DB_NAME}"
echo "   DB_USERNAME=${DB_USER}"
echo "   DB_PASSWORD=${DB_PASS}"
echo "════════════════════════════════════════════════════════"
