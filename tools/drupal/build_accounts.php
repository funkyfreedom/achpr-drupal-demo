<?php

/**
 * @file
 * The robot and a stand-in approver, with JSON:API writes switched on.
 * Passwords come from the environment (ROBOT_PASS, APPROVER_PASS). Idempotent.
 *
 * Run: vendor/bin/drush php:script ../tools/drupal/build_accounts.php
 */

use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;

\Drupal::service('module_installer')->install(['basic_auth']);
\Drupal::configFactory()->getEditable('jsonapi.settings')->set('read_only', FALSE)->save();

// A text format for documents: structure only, no scripts or styles.
if (!\Drupal\filter\Entity\FilterFormat::load('document_html')) {
  \Drupal\filter\Entity\FilterFormat::create([
    'format' => 'document_html',
    'name' => 'Document text',
    'weight' => -5,
    'filters' => [
      'filter_html' => ['status' => TRUE, 'weight' => -10, 'settings' => [
        'allowed_html' => '<p id> <h2 id> <h3 id> <h4 id> <section id> <span class> <a href hreflang> <ul> <ol start> <li> <strong> <em> <sup> <sub> <br> <blockquote> <table> <thead> <tbody> <tr> <th> <td colspan rowspan>',
        'filter_html_help' => FALSE, 'filter_html_nofollow' => FALSE,
      ]],
      'filter_htmlcorrector' => ['status' => TRUE, 'weight' => 10],
    ],
  ])->save();
  print "text format document_html created\n";
}

$grant = [
  'robot' => ['use text format document_html', 'create content translations', 'translate any entity', 'translate document node', 'view latest version', 'view any unpublished content'],
  'editor' => ['use text format document_html'],
  'approver' => ['use text format document_html', 'translate any entity', 'translate document node', 'view latest version'],
];
$known = array_keys(\Drupal::service('user.permissions')->getPermissions());
foreach ($grant as $rid => $perms) {
  $role = Role::load($rid);
  foreach ($perms as $p) {
    if (in_array($p, $known, TRUE)) {
      $role->grantPermission($p);
    }
  }
  $role->save();
}

foreach (['robot-demo' => ['robot', 'ROBOT_PASS'], 'approver-demo' => ['approver', 'APPROVER_PASS']] as $name => [$rid, $env]) {
  $pass = getenv($env);
  if (!$pass) {
    print "$name: $env not set, account not created\n";
    continue;
  }
  $user = user_load_by_name($name) ?: User::create(['name' => $name, 'mail' => "$name@example.invalid", 'status' => 1]);
  $user->setPassword($pass);
  $user->addRole($rid);
  $user->activate();
  $user->save();
  print "$name: ready with role $rid\n";
}
