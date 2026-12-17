#!/usr/bin/env bash
# Despliega a produccion por SSH: copia de la base, git pull, migraciones y cachés.
#
# La clave NO se guarda en el repositorio. Se pasa por variable de entorno:
#   RAS_SSH_PASS='...' bash scripts/desplegar-produccion.sh
# (o configura una llave SSH y deja RAS_SSH_PASS vacia; entonces se usa ssh normal).
set -euo pipefail

HOST="u188616411@46.202.94.84"
PUERTO="65002"
RUTA="~/domains/rascholl.leongrup.com/ras"
HUELLA="SHA256:MPFNSElB1z810i3b+vc4bWsOWdLxswE9bcnkyyvh6Fg"

remoto() {
    if [ -n "${RAS_SSH_PASS:-}" ]; then
        plink -batch -ssh -P "$PUERTO" -hostkey "$HUELLA" -pw "$RAS_SSH_PASS" "$HOST" "$1"
    else
        ssh -p "$PUERTO" "$HOST" "$1"
    fi
}

remoto "cd $RUTA && mkdir -p ~/backups \
 && eval \"\$(grep -E '^DB_(HOST|DATABASE|USERNAME|PASSWORD)=' .env | sed -E 's/^([A-Z_]+)=(.*)\$/export \1=\2/')\" \
 && mysqldump -h \$DB_HOST -u \$DB_USERNAME -p\"\$DB_PASSWORD\" \$DB_DATABASE > ~/backups/pre-deploy-\$(date +%F-%H%M).sql \
 && git pull -q \
 && php artisan migrate --force \
 && php artisan view:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache \
 && git log --oneline | head -1"

echo "Despliegue terminado."
