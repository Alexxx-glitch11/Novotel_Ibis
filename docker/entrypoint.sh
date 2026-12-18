#!/bin/sh
set -e

cd /var/www/html

# TiDB Cloud requires TLS. The CA file itself is public certificate material;
# configure its path through MYSQL_ATTR_SSL_CA and never put DB credentials here.
DB_SSL_REQUIRED="${DB_SSL_REQUIRED:-false}"
MYSQL_ATTR_SSL_VERIFY_SERVER_CERT="${MYSQL_ATTR_SSL_VERIFY_SERVER_CERT:-false}"

mkdir -p /var/www/html/storage/app/public \
         /var/www/html/storage/app/private \
         /var/www/html/storage/app/translations \
         /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/testing \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

if [ -d /opt/storage-seed ]; then
    cp -rn /opt/storage-seed/. /var/www/html/storage/app/ || true
fi

rm -rf /var/www/html/public/storage
ln -snf /var/www/html/storage/app/public /var/www/html/public/storage

echo "Checking MySQL readiness..."
php -r '
$host = getenv("DB_HOST") ?: "127.0.0.1";
$port = getenv("DB_PORT") ?: "3306";
$db   = getenv("DB_DATABASE") ?: "railway";
$user = getenv("DB_USERNAME") ?: "root";
$pass = getenv("DB_PASSWORD") ?: "";
$ca = getenv("MYSQL_ATTR_SSL_CA") ?: "";
$sslRequired = filter_var(getenv("DB_SSL_REQUIRED") ?: "false", FILTER_VALIDATE_BOOL);
$verifyServer = filter_var(getenv("MYSQL_ATTR_SSL_VERIFY_SERVER_CERT") ?: "false", FILTER_VALIDATE_BOOL);
$options = [PDO::ATTR_TIMEOUT => 2];
if ($sslRequired && !$verifyServer) {
    fwrite(STDERR, "DB_SSL_REQUIRED=true requires MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true.\n");
    exit(1);
}
if ($ca !== "") {
    if (!is_readable($ca)) {
        fwrite(STDERR, "MYSQL_ATTR_SSL_CA is set but the CA file is not readable.\n");
        exit(1);
    }
    $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
}
if ($verifyServer) {
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
}
for ($i = 1; $i <= 45; $i++) {
    try {
        new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, $options);
        echo "MySQL connection established.\n";
        exit(0);
    } catch (Throwable $e) {
        echo "Waiting for MySQL ({$i}/45): " . $e->getMessage() . "\n";
        sleep(1);
    }
}
fwrite(STDERR, "Failed to connect to MySQL after 45 attempts.\n");
exit(1);
'

if [ "${DEPLOY_RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
    php artisan db:seed --class=AdminRolePermissionSeeder --force
else
    echo "Skipping migrations; DEPLOY_RUN_MIGRATIONS is not true."
fi

echo "Skipping demo seeders during container startup."

php artisan optimize:clear
php artisan config:cache
php artisan view:cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R ug+rwx /var/www/html/storage /var/www/html/bootstrap/cache

LISTEN_PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${LISTEN_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/000-default.conf

(
    while true; do
        su -s /bin/sh www-data -c "php /var/www/html/artisan schedule:run --no-interaction" >/dev/null 2>&1 || true
        sleep 60
    done
) &

echo "MPM diagnostics before fix:"
grep -rn "LoadModule mpm_" /etc/apache2 --include=*.load --include=*.conf 2>/dev/null || true
ls -la /etc/apache2/mods-enabled | grep -i mpm || true

# Pastikan hanya satu MPM (prefork) yang dimuat.
rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf \
      /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod mpm_prefork

echo "MPM diagnostics after fix:"
apache2ctl -M 2>&1 | grep -i mpm || true

echo "Starting Apache on port ${LISTEN_PORT}..."
exec apache2-foreground
