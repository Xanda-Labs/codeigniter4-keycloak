#!/usr/bin/env bash
# Builds ./ci4-app: a stock CodeIgniter 4 appstarter, plus the files in ./overlay (a "legacy"
# users table with seeded users, a dashboard and an API route), with deron/codeigniter4-keycloak
# installed. Run it again to refresh the package and the overlay; data is kept.
#
#   KC_PORT=8080 ./setup.sh
#   cd ci4-app && php spark serve --host 127.0.0.1 --port 8004   # then open http://ci4.localhost:8004/dashboard
#   cd ci4-app && vendor/bin/phpunit tests/KeycloakFlowTest.php
set -euo pipefail
cd "$(dirname "$0")"

[[ -d ci4-app ]] || composer create-project codeigniter4/appstarter ci4-app --no-interaction --quiet
cd ci4-app

composer config repositories.keycloak-php path ../../../keycloak-php
composer config repositories.codeigniter4-keycloak path ../..
composer require --no-interaction --quiet 'deron/codeigniter4-keycloak:^1.0'

cp -R ../overlay/. .
sed -i.bak "s#^keycloak.baseUrl = .*#keycloak.baseUrl = http://localhost:${KC_PORT:-8080}#" .env && rm .env.bak

php spark migrate --all
php spark db:seed UserSeeder
echo "Ready. Copy the users into Keycloak with: cd ci4-app && php spark keycloak:import-users --dry-run"
