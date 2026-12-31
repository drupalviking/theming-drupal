<?php

/**
 * @file
 * Chapter 26: the end of the pseudo-localization test. Removes the
 * pseudo-language, its content translations and its interface texts.
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 */

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\language\Entity\ConfigurableLanguage;

foreach (['node', 'menu_link_content', 'taxonomy_term', 'block_content'] as $type) {
  $storage = \Drupal::entityTypeManager()->getStorage($type);
  foreach ($storage->loadMultiple() as $entity) {
    if ($entity instanceof ContentEntityInterface && $entity->hasTranslation('qps-ploc')) {
      $entity->removeTranslation('qps-ploc');
      $entity->save();
    }
  }
}

// Deleting the language deletes its configuration translations and its
// interface texts too.
ConfigurableLanguage::load('qps-ploc')?->delete();
drupal_flush_all_caches();
echo "Done.\n";
