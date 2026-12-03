#!/usr/bin/env bash
set -e

GLPI_ROOT="${1:-/var/www/glpi}"
PLUGIN_TARGET="$GLPI_ROOT/plugins/assistia"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

echo "=== Instalador GLPI AssistIA (v2.2.0 - GLPI 11/12 + Ollama) ==="

if [ ! -f "$GLPI_ROOT/bin/console" ]; then
    echo "ERROR: No se encontró GLPI en '$GLPI_ROOT'."
    exit 1
fi

echo "1/4 Copiando archivos del plugin a $PLUGIN_TARGET..."
rm -rf "$PLUGIN_TARGET"
mkdir -p "$PLUGIN_TARGET"
cp -r "$SCRIPT_DIR/assistia/." "$PLUGIN_TARGET/"

echo "2/4 Generando autoloader PSR-4 con Composer..."
composer dump-autoload --no-dev --optimize --working-dir="$PLUGIN_TARGET"

echo "3/4 Ajustando permisos para www-data..."
chown -R www-data:www-data "$PLUGIN_TARGET"

echo "4/4 Instalando y activando el plugin en GLPI..."
su -s /bin/bash www-data -c "php '$GLPI_ROOT/bin/console' plugin:install assistia --no-interaction"
su -s /bin/bash www-data -c "php '$GLPI_ROOT/bin/console' plugin:activate assistia --no-interaction"

echo "=== Instalación completada con éxito ==="
