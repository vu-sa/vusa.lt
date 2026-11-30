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
    ('displayTimezone', 'Europe/Vilnius'),
    ('defaulttheme', 'vusa'),
    ('restrictToLanguages', 'en lt'),
    ('sitename', 'VU SA apklausos'),
    ('siteadminemail', 'it@vusa.lt');

-- What "Themes -> Install" does in the admin for a theme found in upload/themes/survey.
DELETE FROM lime_template_configuration WHERE template_name = 'vusa' AND sid IS NULL AND gsid IS NULL AND uid IS NULL;
DELETE FROM lime_templates WHERE name = 'vusa';
INSERT INTO lime_templates (name, folder, title, creation_date, author, author_email, author_url, copyright, license, version, api_version, view_folder, files_folder, description, owner_id, extends)
VALUES ('vusa', 'vusa', 'VU SA', NOW(), 'VU SA', 'it@vusa.lt', 'https://www.vusa.lt', '', 'GPL', '1.0.0', '3.0', 'views', 'files', 'vusa.lt', 1, 'vanilla');
INSERT INTO lime_template_configuration (template_name, files_css, files_js, files_print_css, options, cssframework_name, cssframework_css, cssframework_js, packages_to_load)
VALUES ('vusa', '{"add":["css/vusa.css"]}', '{"add":["scripts/vusa.js"]}', '{}',
    '{"animatebody":"off","fixnumauto":"enable","brandlogo":"off","container":"on","hideprivacyinfo":"off","font":"noto","showpopups":"0","showclearall":"off","questionhelptextposition":"top"}',
    'bootstrap', '{}', '', '{"add":["pjax","moment"]}');
SQL

# LimeSurvey publishes theme assets to tmp/assets once; drop them so edits show.
docker compose exec -T limesurvey sh -c 'rm -rf tmp/assets/*' 

echo "Done. Admin: $URL/index.php/admin (log in as vusa-app / vusa-local)"
