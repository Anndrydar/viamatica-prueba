#!/usr/bin/env bash
#
# Levanta N instancias del backend (puertos 8001..800N) sobre la misma base de
# datos, para probar concurrencia en Windows, donde `php artisan serve` atiende
# una sola solicitud a la vez.
#
# Uso (Git Bash, desde la raiz del proyecto):
#   bash scripts/levantar_servidores.sh 3
#   bash scripts/probar_concurrencia.sh http://127.0.0.1:8001/api,http://127.0.0.1:8002/api,http://127.0.0.1:8003/api 3
#
# Para detenerlos (PowerShell):
#   Get-NetTCPConnection -LocalPort 8001,8002,8003 -State Listen | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force }

N="${1:-3}"
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
URLS=()

cd "$RAIZ/public" || exit 1

for i in $(seq 1 "$N"); do
  PUERTO=$((8000 + i))
  php -S "127.0.0.1:$PUERTO" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php \
    > /dev/null 2>&1 &
  URLS+=("http://127.0.0.1:$PUERTO/api")
done

sleep 2
echo "Servidores levantados:"
for i in $(seq 1 "$N"); do
  PUERTO=$((8000 + i))
  echo "  http://127.0.0.1:$PUERTO -> $(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PUERTO/up")"
done

echo
echo "Ahora ejecuta:"
echo "  bash scripts/probar_concurrencia.sh $(IFS=,; echo "${URLS[*]}") $N"
