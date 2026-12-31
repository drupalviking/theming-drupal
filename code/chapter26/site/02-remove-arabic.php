<?php

/**
 * @file
 * Chapter 26: the end of the right-to-left test. Removes Arabic, and with it
 * the hike's Arabic translation and anything else in Arabic.
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 */

use Drupal\language\Entity\ConfigurableLanguage;

// Translations first: deleting a language leaves its content translations
// behind, attached to a language the site no longer has.
foreach (['node', 'menu_link_content', 'block_content', 'taxonomy_term'] as $type) {
  $storage = \Drupal::entityTypeManager()->getStorage($type);
  $ids = $storage->getQuery()->accessCheck(FALSE)->condition('langcode', 'ar')->execute();
  foreach ($storage->loadMultiple($ids) as $entity) {
    if ($entity->hasTranslation('ar') && !$entity->getTranslation('ar')->isDefaultTranslation()) {
      $entity->removeTranslation('ar');
      $entity->save();
    }
  }
}

ConfigurableLanguage::load('ar')?->delete();
drupal_flush_all_caches();
echo "Done.\n";
