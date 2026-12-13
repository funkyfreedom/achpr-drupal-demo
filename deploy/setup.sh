#!/bin/sh
# Builds or updates the Drupal site from the repository. Runs in the "setup"
# container on every deploy: a first run installs everything from the
# configuration and the sample files; later runs apply what changed.
set -eu
SRC="${SRC:-/src}"
cd "$SRC/site"
export COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1
echo "== composer install"
composer install --no-progress --optimize-autoloader --no-dev 2>&1 | tail -3
cp "$SRC/deploy/settings.docker.php" web/sites/default/settings.php
mkdir -p web/sites/default/files ../private-files
DRUSH=vendor/bin/drush

if [ "${DB_DRIVER:-mysql}" = "mysql" ]; then
  echo "== waiting for the database"
  i=0
  until php -r 'try{new PDO("mysql:host=".getenv("DB_HOST").";dbname=".getenv("DB_NAME"),getenv("DB_USER"),getenv("DB_PASSWORD"));}catch(Exception $e){exit(1);}'; do
    i=$((i+1)); [ $i -gt 60 ] && { echo "database not reachable"; exit 1; }; sleep 2
  done
fi

if $DRUSH status --field=bootstrap 2>/dev/null | grep -q Successful; then
  echo "== updating an installed site"
  $DRUSH deploy -y
  $DRUSH migrate:import --group=achpr --update 2>&1 | tail -3
else
  echo "== fresh install from configuration"
  $DRUSH site:install --existing-config -y --account-name=admin --account-pass="${ADMIN_PASS:?ADMIN_PASS missing}" --site-mail="${SITE_MAIL:-noreply@africanstandards.org}" 2>&1 | tail -3
  echo "== importing the sample"
  $DRUSH migrate:import --group=achpr 2>&1 | tail -3
  echo "== interface translations"
  $DRUSH locale:check >/dev/null 2>&1 || true
  $DRUSH locale:update 2>&1 | tail -2 || echo "(interface translations not downloaded; the site still works)"
fi
$DRUSH php:script ../tools/drupal/build_menu.php
$DRUSH php:script ../tools/drupal/translate_ui.php
$DRUSH php:script ../tools/drupal/check_import.php | tail -2
$DRUSH cr
[ "$(id -u)" = 0 ] && id www-data >/dev/null 2>&1 && chown -R www-data:www-data web/sites/default/files ../private-files
echo "== setup finished"
