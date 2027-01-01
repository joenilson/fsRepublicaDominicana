#!/usr/bin/env bash
# Se ejecuta DENTRO del contenedor que lanza phpunit.sh (no en tu equipo).
#
# Uso: ejecutar.sh <escenario> [argumentos de phpunit...]
set -euo pipefail

NUCLEO=/opt/facturascripts
PLUGIN=fsRepublicaDominicana

# Primera pasada (root): copiar el plugin al núcleo y repetir el script como usuario sin privilegios.
if [ "$(id -u)" = 0 ]; then
    DESTINO="$NUCLEO/Plugins/$PLUGIN"
    mkdir -p "$DESTINO"
    case "$1" in
        master | master-*)
            # El código sale de la rama master sin tocar la carpeta montada; las pruebas, de la copia de trabajo.
            git -c safe.directory=/origen/plugin -C /origen/plugin archive master | tar -x -C "$DESTINO"
            git -c safe.directory=/origen/plugin -C /origen/plugin log -1 --format='==> Código del plugin: master %h' master
            rsync -a --delete --exclude='.env*' /origen/plugin/Test/ "$DESTINO/Test/"
            if [ -d /origen/plugin/vendor ]; then
                rsync -a /origen/plugin/vendor/ "$DESTINO/vendor/"
            fi
            ;;
        *)
            rsync -a --exclude=.git --exclude='.env*' --exclude=/build --exclude='*.zip' /origen/plugin/ "$DESTINO/"
            ;;
    esac
    if [ -d /origen/ferd ]; then
        rsync -a --exclude=.git --exclude='.env*' --exclude=/vendor --exclude=/build --exclude='*.zip' \
            /origen/ferd/ "$NUCLEO/Plugins/FeRepublicaDominicana/"
    fi
    chown -R pruebas:pruebas "$NUCLEO/Plugins"
    exec setpriv --reuid=pruebas --regid=pruebas --init-groups \
        env HOME=/home/pruebas bash /origen/plugin/Test/entorno-pruebas/ejecutar.sh "$@"
fi

ESCENARIO="$1"
shift
cd "$NUCLEO"

cat > config.php <<PHP
<?php
define('FS_COOKIES_EXPIRE', 31536000);
define('FS_ROUTE', '');
define('FS_DB_TYPE', 'postgresql');
define('FS_DB_HOST', '$BD_HOST');
define('FS_DB_PORT', 5432);
define('FS_DB_NAME', 'facturascripts_test');
define('FS_DB_USER', 'fstest');
define('FS_DB_PASS', 'fstest');
define('FS_DB_FOREIGN_KEYS', true);
define('FS_DB_TYPE_CHECK', true);
define('FS_LANG', 'es_DO');
define('FS_TIMEZONE', 'America/Santo_Domingo');
define('FS_INITIAL_CODPAIS', 'DOM');
define('FS_HIDDEN_PLUGINS', '');
define('FS_DEBUG', true);
define('FS_DISABLE_ADD_PLUGINS', false);
define('FS_DISABLE_RM_PLUGINS', false);
define('FS_APP_KEY', '$(openssl rand -hex 32)');
PHP

case "$ESCENARIO" in
    master | ferd) CARPETA=main ;;
    master-*) CARPETA="${ESCENARIO#master-}" ;;
    *) CARPETA="$ESCENARIO" ;;
esac

rm -rf Test/Plugins
mkdir -p Test/Plugins
cp -R "Plugins/$PLUGIN/Test/$CARPETA/." Test/Plugins/
cp "Plugins/$PLUGIN/Test/$ESCENARIO/install-plugins.txt" Test/Plugins/

# El instalador activa un plugin por ejecución; la dependencia va primero.
for _ in 1 2 3; do
    php Test/install-plugins.php
done
php -r 'define("FS_FOLDER", getcwd()); require "vendor/autoload.php"; require "config.php";
foreach (explode(",", trim(file_get_contents("Test/Plugins/install-plugins.txt"))) as $plugin) {
    if (!FacturaScripts\Core\Plugins::isEnabled($plugin)) { fwrite(STDERR, "ERROR: no se activó " . $plugin . PHP_EOL); exit(1); }
    echo "==> Plugin activo: ", $plugin, PHP_EOL;
}'

# El XML del núcleo se detiene en el primer fallo; aquí se quieren ver todos.
sed -e 's/stopOnError="true"/stopOnError="false"/' -e 's/stopOnFailure="true"/stopOnFailure="false"/' \
    phpunit-plugins.xml > phpunit-equipo.xml

rc=0
php vendor/bin/phpunit -c phpunit-equipo.xml "$@" || rc=$?

echo
php -r 'require "vendor/autoload.php";
echo "==> PHP ", PHP_VERSION, ", FacturaScripts ", FacturaScripts\Core\Kernel::version(), PHP_EOL;'
echo "==> Escenario $ESCENARIO, PHPUnit terminó con código $rc"
exit "$rc"
