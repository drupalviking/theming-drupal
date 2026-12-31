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
  // Drupal CMS has no custom blocks.
  if (!\Drupal::entityTypeManager()->hasDefinition($type)) {
    continue;
  }
  $storage = \Drupal::entityTypeManager()->getStorage($type);
  $ids = $storage->getQuery()->accessCheck(FALSE)->condition('langcode', 'ar')->execute();
  foreach ($storage->loadMultiple($ids) as $entity) {
    if ($entity->hasTranslation('ar') && !$entity->getTranslation('ar')->isDefaultTranslation()) {
      $entity->removeTranslation('ar');
      // As a sync, not an edit: on Drupal CMS, Content Moderation would make
      // a new revision of the page, and the translation would stay in it.
      $entity->setSyncing(TRUE);
      $entity->save();
    }
  }
}

ConfigurableLanguage::load('ar')?->delete();
drupal_flush_all_caches();
echo "Done.\n";
