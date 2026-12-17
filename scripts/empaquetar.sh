#!/usr/bin/env bash
#
# Genera el .zip de despliegue para Hostinger: corre los tests, compila los assets y arma un
# paquete listo para subir por SSH, sin vendor/, node_modules/, secretos ni datos de demo.
#
# Uso: scripts/empaquetar.sh   (desde cualquier directorio; el script se ubica solo)

set -euo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_ROOT"

DEPLOY_DIR="$PROJECT_ROOT/../deploy"
ZIP_NAME="acopio-web-$(date +%Y%m%d-%H%M).zip"
ZIP_PATH="$DEPLOY_DIR/$ZIP_NAME"
STAGING_DIR="$(mktemp -d)"

cleanup() {
    rm -rf "$STAGING_DIR"
}
trap cleanup EXIT

if [ ! -d "$PROJECT_ROOT/vendor" ]; then
    echo "ERROR: falta vendor/. Corre 'composer install' antes de empaquetar." >&2
    exit 1
fi

if [ ! -d "$PROJECT_ROOT/node_modules" ]; then
    echo "ERROR: falta node_modules/. Corre 'npm install' antes de empaquetar." >&2
    exit 1
fi

echo "==> 1/4 Corriendo la suite de tests (se detiene aquí si algo falla)..."
php artisan test

echo "==> 2/4 Compilando assets de producción (npm run build)..."
npm run build

echo "==> 3/4 Empaquetando..."
mkdir -p "$DEPLOY_DIR"

# Copia todo menos lo pesado/sensible/generado. El resto de exclusiones puntuales (.env*,
# logs, cachés) se resuelve después sobre la copia, porque son reglas "conserva la carpeta,
# borra el contenido" que un solo --exclude de rsync no expresa con claridad.
rsync -a \
    --exclude='.git' \
    --exclude='.idea' \
    --exclude='.vscode' \
    --exclude='.claude' \
    --exclude='.DS_Store' \
    --exclude='vendor' \
    --exclude='node_modules' \
    --exclude='public/storage' \
    --exclude='public/hot' \
    --exclude='.phpunit.cache' \
    --exclude='.phpunit.result.cache' \
    --exclude='*.sqlite' \
    --exclude='*.sqlite.backup' \
    --exclude='*backup*' \
    --exclude='*dump*' \
    --exclude='*.sql' \
    --exclude='*.sql.gz' \
    "$PROJECT_ROOT/" "$STAGING_DIR/"

# .env* fuera, salvo la plantilla de producción (sin secretos reales).
find "$STAGING_DIR" -maxdepth 1 -name '.env*' ! -name '.env.production.example' -delete

# Logs y cachés generadas: se borra el contenido, no la carpeta (Laravel necesita que existan
# en el servidor para poder escribir ahí).
find "$STAGING_DIR/storage/logs" -maxdepth 1 -type f -name '*.log' -delete
find "$STAGING_DIR/storage/framework/cache" -type f ! -name '.gitignore' -delete
find "$STAGING_DIR/storage/framework/sessions" -type f ! -name '.gitignore' -delete
find "$STAGING_DIR/storage/framework/views" -type f ! -name '.gitignore' -delete
# Cachés de arranque de ESTA máquina: listan paquetes de desarrollo (p. ej. laravel/boost) que
# en el servidor no se instalan (`--no-dev`), y Laravel falla con "Class ... not found" al leerlas.
# El servidor las regenera con `php artisan package:discover`.
find "$STAGING_DIR/bootstrap/cache" -maxdepth 1 -type f -name '*.php' -delete

(cd "$STAGING_DIR" && zip -r -q "$ZIP_PATH" .)

echo "==> 4/4 Verificando el contenido del zip..."
echo
unzip -l "$ZIP_PATH"
echo

if unzip -l "$ZIP_PATH" | grep -Eq '(^|/)\.env$'; then
    echo "ERROR: el zip contiene un .env real. Abortando, revisa el script." >&2
    exit 1
fi

if unzip -l "$ZIP_PATH" | grep -Eq 'bootstrap/cache/[^/]+\.php$'; then
    echo "ERROR: el zip contiene cachés de bootstrap/cache. Abortando, revisa el script." >&2
    exit 1
fi

if unzip -l "$ZIP_PATH" | grep -Eq '(^|/)vendor/'; then
    echo "ERROR: el zip contiene vendor/. Abortando, revisa el script." >&2
    exit 1
fi

echo "OK: el paquete no contiene .env ni vendor/."
echo "Listo: $ZIP_PATH"
