<?php

/**
 * @file
 * Before config import: give each active config object the uuid of its file
 * in config/sync, so a rebuilt view or block imports as an update instead of
 * delete + create (which breaks its translations).
 */

$dir = DRUPAL_ROOT . '/../config/sync';
$factory = \Drupal::configFactory();
$fixed = 0;
foreach (glob("$dir/*.yml") as $file) {
  $name = basename($file, '.yml');
  $data = \Drupal\Core\Serialization\Yaml::decode(file_get_contents($file));
  if (empty($data['uuid'])) {
    continue;
  }
  $active = $factory->getEditable($name);
  if (!$active->isNew() && $active->get('uuid') && $active->get('uuid') !== $data['uuid']) {
    $active->set('uuid', $data['uuid'])->save(TRUE);
    $fixed++;
    echo "uuid aligned: $name\n";
  }
}
echo "uuids aligned: $fixed\n";
