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

MARKER=web/sites/default/files/.achpr-installed
if [ -f "$MARKER" ] && $DRUSH status --field=bootstrap 2>/dev/null | grep -q Successful; then
  echo "== updating an installed site"
  $DRUSH php:script ../tools/drupal/align_uuids.php
  $DRUSH deploy -y
  $DRUSH migrate:import --group=achpr --update
else
  echo "== fresh install, then load the saved configuration"
  run() { "$@" >/tmp/step.log 2>&1 || { cat /tmp/step.log; echo "FAILED: $2"; exit 1; }; tail -2 /tmp/step.log; }
  if [ "${DB_DRIVER:-mysql}" = "mysql" ]; then
    # Clear tables left by an unfinished install (the image has no mysql client).
    php -r '$p=new PDO("mysql:host=".getenv("DB_HOST").";dbname=".getenv("DB_NAME"),getenv("DB_USER"),getenv("DB_PASSWORD")); $p->exec("SET FOREIGN_KEY_CHECKS=0"); foreach($p->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) as $t){$p->exec("DROP TABLE `$t`");} echo "tables cleared\n";'
  fi
  run $DRUSH site:install standard -y --account-name=admin --account-pass="${ADMIN_PASS:?ADMIN_PASS missing}" --site-mail="${SITE_MAIL:-noreply@africanstandards.org}"
  # Make the new site the same site as the saved configuration, then import it.
  UUID=$(grep '^uuid:' config/sync/system.site.yml | awk '{print $2}')
  [ -n "$UUID" ] || { echo "FAILED: no site id in config/sync/system.site.yml"; exit 1; }
  run $DRUSH config:set system.site uuid "$UUID" -y
  run $DRUSH php:eval 'foreach (["shortcut","shortcut_set"] as $t) { if (\Drupal::entityTypeManager()->hasDefinition($t)) { $s=\Drupal::entityTypeManager()->getStorage($t); $s->delete($s->loadMultiple()); } } \Drupal::languageManager()->getDefaultLanguage();'
  run $DRUSH config:import -y
  run $DRUSH config:import -y
  echo "== importing the sample"
  run $DRUSH migrate:import --group=achpr
  echo "== interface translations"
  $DRUSH locale:check >/dev/null 2>&1 || true
  $DRUSH locale:update >/tmp/step.log 2>&1 && tail -1 /tmp/step.log || echo "(interface translations not downloaded; the site still works)"
fi
$DRUSH php:script ../tools/drupal/build_menu.php
$DRUSH php:script ../tools/drupal/build_accounts.php
$DRUSH php:script ../tools/drupal/build_site_basics.php
$DRUSH php:script ../tools/drupal/build_theme.php
$DRUSH php:script ../tools/drupal/translate_ui.php
$DRUSH php:script ../tools/drupal/check_import.php
echo "== search index"
$DRUSH php:script ../tools/drupal/check_search.php || echo "(search checks did not pass; the site still works)"
$DRUSH cr
[ "$(id -u)" = 0 ] && id www-data >/dev/null 2>&1 && chown -R www-data:www-data web/sites/default/files ../private-files
date -u > "$MARKER"
echo "== setup finished"
