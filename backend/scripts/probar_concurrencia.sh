#!/usr/bin/env bash
#
# Prueba de concurrencia real contra el API en ejecucion.
#
#   1. N registros simultaneos con el MISMO nombre -> N correos distintos
#      (jperezg, jperezg1, jperezg2, ...).
#   2. N logins simultaneos del MISMO usuario -> exactamente un 200 y el resto 409.
#
# Requisitos: bash, curl. El servidor debe atender solicitudes en paralelo:
#   PHP_CLI_SERVER_WORKERS=8 php artisan serve      (Linux/macOS)
#   o Nginx + PHP-FPM.
# (php artisan serve sin workers atiende una solicitud a la vez y no prueba nada.)
#
# Uso:
#   bash scripts/probar_concurrencia.sh [URL_API] [N]
#   bash scripts/probar_concurrencia.sh http://localhost:8000/api 5
#
# Windows (el servidor de PHP no admite workers): levantar varias instancias
# sobre la misma BD y pasar sus URLs separadas por coma; las solicitudes se
# reparten entre ellas y llegan realmente en paralelo.
#   bash scripts/probar_concurrencia.sh http://127.0.0.1:8001/api,http://127.0.0.1:8002/api,http://127.0.0.1:8003/api 3

set -u

IFS=',' read -r -a APIS <<< "${1:-http://localhost:8000/api}"
API="${APIS[0]}"
N="${2:-5}"

# URL del servidor que atiende la solicitud numero $1 (reparto circular).
api_para() {
  echo "${APIS[$(( ($1 - 1) % ${#APIS[@]} ))]}"
}

# Resume codigos HTTP ("1 200  2 409"). Quita el \r que agrega curl en Windows.
resumir_codigos() {
  cat "$@" | tr -d '\r' | sort | uniq -c | tr -s ' ' | tr '\n' ' '
}

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

HEADERS=(-H "Accept: application/json" -H "Content-Type: application/json")
SUFIJO="$(date +%s | tail -c 6)"

# Identificacion valida: 10 digitos sin cuatro iguales consecutivos.
identificacion() {
  local valor
  while :; do
    valor="09$(printf '%08d' $(( (RANDOM * 32768 + RANDOM) % 100000000 )))"
    if ! echo "$valor" | grep -qE '([0-9])\1{3}'; then
      echo "$valor"
      return
    fi
  done
}

echo "API: ${APIS[*]}   Solicitudes simultaneas: $N"
echo

# ---------------------------------------------------------------------------
echo "1) $N registros simultaneos de 'Jose Perez Gomez'"

for i in $(seq 1 "$N"); do
  cuerpo=$(printf '{"nombres":"Jose","apellidos":"Perez Gomez","identificacion":"%s","username":"Conc%s%sA","password":"Prueba#2026"}' \
    "$(identificacion)" "$SUFIJO" "$i")
  curl -s -o "$TMP/registro_$i.json" -w "%{http_code}\n" -X POST "$(api_para "$i")/registro" "${HEADERS[@]}" -d "$cuerpo" \
    > "$TMP/registro_$i.code" &
done
wait

correos=$(grep -ho '"email":"[^"]*"' "$TMP"/registro_*.json | cut -d'"' -f4 | sort)
creados=$(echo "$correos" | grep -c @)
distintos=$(echo "$correos" | sort -u | grep -c @)

echo "   Codigos HTTP: $(resumir_codigos "$TMP"/registro_*.code)"
echo "   Correos: $(echo $correos)"
if [ "$creados" -eq "$distintos" ] && [ "$creados" -gt 0 ]; then
  echo "   OK: $creados correos creados, todos distintos."
else
  echo "   FALLA: $creados creados, $distintos distintos."
fi
echo

# ---------------------------------------------------------------------------
USUARIO="Conc${SUFIJO}1A"
echo "2) $N logins simultaneos del usuario $USUARIO"

for i in $(seq 1 "$N"); do
  curl -s -o "$TMP/login_$i.json" -w "%{http_code}\n" -X POST "$(api_para "$i")/login" "${HEADERS[@]}" \
    -d "{\"login\":\"$USUARIO\",\"password\":\"Prueba#2026\"}" > "$TMP/login_$i.code" &
done
wait

exitosos=$(cat "$TMP"/login_*.code | tr -d '\r' | grep -c '^200$')
echo "   Codigos HTTP: $(resumir_codigos "$TMP"/login_*.code)"
if [ "$exitosos" -eq 1 ]; then
  echo "   OK: solo un inicio de sesion fue aceptado; el resto recibio 409."
else
  echo "   FALLA: $exitosos inicios de sesion aceptados."
fi

# Cerrar la sesion creada para dejar el usuario disponible.
token=$(grep -ho '"token":"[^"]*"' "$TMP"/login_*.json | cut -d'"' -f4 | head -1)
if [ -n "$token" ]; then
  curl -s -o /dev/null -X POST "$API/logout" -H "Accept: application/json" -H "Authorization: Bearer $token"
fi

echo
echo "Nota: el registro publico tiene limite de 10 solicitudes por minuto por IP."
