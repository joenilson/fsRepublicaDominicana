#!/usr/bin/env bash
# PHPUnit de fsRepublicaDominicana en contenedores de Podman desechables.
#
# Uso: bash Test/entorno-pruebas/phpunit.sh [escenario] [argumentos de phpunit...]
#   escenario   carpeta de Test/ con install-plugins.txt (por defecto, main). «master» y
#               «master-diagnostico» usan el código de la rama master; «ferd» añade FeRepublicaDominicana
#   ejemplo     bash Test/entorno-pruebas/phpunit.sh main --filter NCFCompraPropiaTest
#
# Variables opcionales:
#   PHP_VERSION   versión de PHP de la imagen (por defecto 8.2, el mínimo del plugin)
#   FS_VERSION    etiqueta del núcleo (por defecto v2026.95)
#
# El plugin se monta en solo lectura y solo se instala fsRepublicaDominicana. Al terminar se borran los
# contenedores y la red de esta ejecución; la imagen se conserva para las siguientes.
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$DIR/../.." && pwd)"
PHP_VERSION="${PHP_VERSION:-8.2}"
FS_VERSION="${FS_VERSION:-v2026.95}"

ESCENARIO=main
case "${1:-}" in
    -h | --help | ayuda) sed -n '2,13p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'; exit 0 ;;
    "" | -*) ;;
    *) ESCENARIO="$1"; shift ;;
esac
[ -f "$ROOT/Test/$ESCENARIO/install-plugins.txt" ] || {
    echo "ERROR: no existe Test/$ESCENARIO/install-plugins.txt" >&2
    exit 2
}

command -v podman >/dev/null 2>&1 || { echo "ERROR: no encuentro podman." >&2; exit 2; }

# Arranca la máquina de Podman si está parada; no crea, borra ni reconfigura ninguna.
if ! podman info >/dev/null 2>&1; then
    podman machine start || { echo "ERROR: Podman no responde y no se pudo arrancar su máquina." >&2; exit 2; }
fi

IMAGEN="localhost/fsrd-phpunit:php${PHP_VERSION}-${FS_VERSION}"
RED="fsrd-phpunit-$$"
BD="fsrd-phpunit-bd-$$"
PRUEBAS="fsrd-phpunit-run-$$"

limpiar() {
    podman rm -f -v "$PRUEBAS" "$BD" >/dev/null 2>&1 || true
    podman network rm "$RED" >/dev/null 2>&1 || true
}

echo "==> Imagen $IMAGEN (la primera vez tarda varios minutos)"
podman build -t "$IMAGEN" \
    --build-arg "PHP_VERSION=$PHP_VERSION" --build-arg "FS_VERSION=$FS_VERSION" \
    -f "$DIR/Containerfile" "$DIR"

trap limpiar EXIT
trap 'exit 130' INT TERM

podman network create "$RED" >/dev/null
# Sin puertos publicados y con los datos en memoria: no queda nada al terminar.
podman run -d --name "$BD" --network "$RED" --network-alias bd \
    --tmpfs /var/lib/postgresql/data \
    -e POSTGRES_DB=facturascripts_test -e POSTGRES_USER=fstest -e POSTGRES_PASSWORD=fstest \
    docker.io/library/postgres:14 >/dev/null

echo "==> Esperando a PostgreSQL"
lista=0
for _ in $(seq 1 60); do
    # Por TCP: el servidor temporal de la inicialización solo escucha en el socket.
    if podman exec "$BD" pg_isready -q -h 127.0.0.1 -U fstest -d facturascripts_test 2>/dev/null; then
        lista=1
        break
    fi
    sleep 1
done
if [ "$lista" = 0 ]; then
    podman logs "$BD" >&2 || true
    echo "ERROR: PostgreSQL no arrancó." >&2
    exit 2
fi

OPCIONES=(--rm --init --name "$PRUEBAS" --security-opt label=disable --network "$RED" -e BD_HOST=bd
    -v "$ROOT:/origen/plugin:ro")

# Si el escenario pide FeRepublicaDominicana, se monta también en solo lectura (carpeta hermana o FERD_DIR).
if grep -q FeRepublicaDominicana "$ROOT/Test/$ESCENARIO/install-plugins.txt"; then
    FERD_DIR="${FERD_DIR:-$ROOT/../feRepublicaDominicana}"
    [ -d "$FERD_DIR" ] || { echo "ERROR: no existe FeRepublicaDominicana en $FERD_DIR" >&2; exit 2; }
    # Las pruebas no envían nada a la DGII: estas direcciones no responden.
    OPCIONES+=(-v "$FERD_DIR:/origen/ferd:ro" -e FERD_DGII_ECF_BASE=http://127.0.0.1:9
        -e FERD_DGII_FC_BASE=http://127.0.0.1:9)
fi

podman run "${OPCIONES[@]}" \
    "$IMAGEN" bash /origen/plugin/Test/entorno-pruebas/ejecutar.sh "$ESCENARIO" "$@"
