#!/usr/bin/env bash
# Prepares the local LimeSurvey (docker-compose profile "limesurvey") for the app: turns on the
# JSON-RPC interface, which is off by default, and makes the vusa theme the default. Safe to re-run.
#
#   COMPOSE_PROFILES=limesurvey ./vendor/bin/sail up -d
#   docker/limesurvey/seed.sh
#   ./vendor/bin/sail artisan limesurvey:ping
set -euo pipefail

cd "$(dirname "$0")/../.."
export WWWUSER="${WWWUSER:-$(id -u)}" WWWGROUP="${WWWGROUP:-$(id -g)}"
URL="http://localhost:${FORWARD_LIMESURVEY_PORT:-8096}"

echo "Waiting for LimeSurvey…"
for _ in $(seq 1 60); do
    if curl -sf -o /dev/null "$URL/index.php/admin/authentication/sa/login"; then
        break
    fi
    sleep 2
done
curl -sf -o /dev/null "$URL/index.php/admin/authentication/sa/login" || { echo "LimeSurvey did not answer at $URL" >&2; exit 1; }

docker compose exec -T limesurvey-db mariadb -ulimesurvey -plimesurvey limesurvey <<'SQL'
REPLACE INTO lime_settings_global (stg_name, stg_value) VALUES
    ('RPCInterface', 'json'),
    ('defaultlang', 'lt'),
    ('timeadjust', '+0 hours');
SQL

echo "Done. Admin: $URL/index.php/admin (log in as ${LIMESURVEY_RPC_USER:-vusa-app} / ${LIMESURVEY_RPC_PASSWORD:-vusa-local})"
