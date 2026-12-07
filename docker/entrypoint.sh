#!/bin/sh
# Arranque del contenedor en Railway o para la evaluación local.
set -e
cd /var/www/html

# Railway indica el puerto por la variable PORT.
PORT="${PORT:-8080}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Directorios de trabajo. El Volume (si existe) llega con dueño root: se entrega a www-data.
PRIVADO="${FILESYSTEM_PRIVATE_ROOT:-/var/www/html/storage/app/private}"
mkdir -p "$PRIVADO" storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache "$PRIVADO"

if [ "${PPP2_DEMO:-0}" = "1" ] && [ -z "${APP_KEY:-}" ]; then
    DEMO_KEY_FILE=storage/app/.demo-app-key
    if [ ! -s "$DEMO_KEY_FILE" ]; then
        (umask 077; php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;' > "$DEMO_KEY_FILE.tmp")
        mv "$DEMO_KEY_FILE.tmp" "$DEMO_KEY_FILE"
    fi
    APP_KEY="$(cat "$DEMO_KEY_FILE")"
    export APP_KEY
fi

# Cachés de configuración y vistas con las variables reales del entorno.
php artisan config:cache
php artisan view:cache

# Migraciones al arrancar (idempotente). Así la base queda al día aunque el pre-deploy no se haya ejecutado.
# Se ejecuta como www-data para que los logs/cachés que genere no queden como root.
if [ "${PPP2_DEMO:-0}" = "1" ]; then
    su -s /bin/sh www-data -c 'php artisan migrate --force'
    DEMO_SEED_MARKER=storage/app/.demo-seeded
    if [ ! -f "$DEMO_SEED_MARKER" ]; then
        su -s /bin/sh www-data -c 'php artisan db:seed --class=DemoDataSeeder --force'
        touch "$DEMO_SEED_MARKER"
    fi
else
    su -s /bin/sh www-data -c 'php artisan migrate --force' || echo "ADVERTENCIA: las migraciones fallaron; revisa la conexión a la base de datos."
fi

# Carga opcional del volumen de datos de prueba (BulkDemoDataSeeder).
# En Railway: define SEED_BULK_DATA=1 en el primer despliegue y elimínala después.
# El marcador vive dentro del Volume para no repetir la carga en cada arranque.
if [ "${SEED_BULK_DATA:-0}" = "1" ]; then
    BULK_SEED_MARKER="${PRIVADO}/.bulk-seeded"
    if [ ! -f "$BULK_SEED_MARKER" ]; then
        echo "Cargando datos masivos de demostración (BulkDemoDataSeeder)..."
        if su -s /bin/sh www-data -c 'php artisan db:seed --class=BulkDemoDataSeeder --force --no-interaction'; then
            touch "$BULK_SEED_MARKER"
            echo "Datos masivos cargados correctamente."
        else
            echo "ADVERTENCIA: falló la carga de datos masivos; el contenedor continuará sin ellos."
        fi
    fi
fi

# En Railway reaparecen los enlaces mpm_event/mpm_worker de la imagen base aunque se hayan borrado al compilar,
# y Apache aborta con "More than one MPM loaded". Se eliminan aquí, en tiempo de ejecución, y queda solo prefork.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
ln -sf ../mods-available/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.load
ln -sf ../mods-available/mpm_prefork.conf /etc/apache2/mods-enabled/mpm_prefork.conf

exec /usr/bin/supervisord -n -c /etc/supervisor/conf.d/laravel.conf
