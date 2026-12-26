<?php

/**
 * @file
 * Chapter 22: the safe way to rename a prop of a component that is on pages.
 *
 * Step 04 renamed the Photo story's link_url prop to url. Canvas keeps each
 * component's inputs under the prop's name, so the pages still have link_url:
 * the link is gone from them, and an editor who opens a page loses it for
 * good (Canvas updates the component and drops inputs it doesn't know).
 *
 * This script updates each Photo story to the component's newest version,
 * as Canvas does when an editor opens the page, and gives the old value its
 * new name, on every page that uses the Photo story. Canvas's audit (the same as
 * `dr canvas:component:audit sdc.mercury.photo-story`) finds the pages.
 *
 * Run with: ddev drush php:script <this file>, from the Drupal CMS site's
 * folder, with step 04 or later of the theme on the site. Running it again
 * changes nothing.
 *
 * Only the current revision of each page changes: older revisions keep
 * link_url, so an old revision shows no link. Content templates, page
 * variants and unpublished drafts (auto-saves) that use the component are
 * listed, not changed: none does on this site, and on yours, rename those by
 * hand in Canvas. Canvas 1.14.2 doesn't find drafts of nodes yet ("Not yet
 * implemented: auto-save usages for node entities"), so ask editors to
 * publish or discard their drafts before you run this: a draft keeps the old
 * version, and publishing it later would bring link_url back.
 */

use Drupal\canvas\Audit\ComponentAudit;
use Drupal\canvas\Audit\RevisionAuditEnum;
use Drupal\canvas\Plugin\Canvas\ComponentSource\JsonSchemaPropsComponentInstanceUpdater;
use Drupal\canvas\Plugin\Field\FieldType\ComponentTreeItemList;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\user\Entity\User;

$component_id = 'sdc.mercury.photo-story';
$old_name = 'link_text';
$new_name = 'label';

$component = \Drupal::entityTypeManager()->getStorage('component')->load($component_id);
$audit = \Drupal::service(ComponentAudit::class);

// What this script leaves alone: say so, so nothing is lost unnoticed.
foreach ($audit->getComponentTreeConfigEntityTypeIds() as $config_entity_type_id) {
  foreach ($audit->getConfigEntityDependenciesUsingAuditTarget($component, $config_entity_type_id) as $config_entity) {
    echo "Not changed, rename by hand: {$config_entity_type_id} {$config_entity->id()}\n";
  }
}
foreach ($audit->getAutoSavesUsingAuditTarget($component) as $auto_save) {
  echo 'Not changed, an unpublished draft: ', json_encode($auto_save), "\n";
}

// The pages: saved as the site's first user, as an editor would (Drush is
// anonymous, and may not change a page's moderation state).
\Drupal::service('account_switcher')->switchTo(User::load(1));
// Two saves for each page, because of two rules about translations:
// - Core: a save that moves components to a new version (the structure all
//   translations share) may change only the default translation. Canvas
//   copies the new versions to the other translations while saving.
// - Canvas: what isn't translated, such as a link, must be the same in
//   every translation before a save.
// So: 1. move the components to the newest version in the default
// translation, which drops link_url (the value is kept here, by component),
// then 2. put the value back as url, in every translation.
$storage = fn(ContentEntityInterface $entity) => \Drupal::entityTypeManager()->getStorage($entity->getEntityTypeId());
$save = function (ContentEntityInterface $entity, string $message): bool {
  $entity->setNewRevision(TRUE);
  $entity->setRevisionLogMessage($message);
  $violations = $entity->validate();
  foreach ($violations as $violation) {
    echo "{$entity->label()}: {$violation->getPropertyPath()}: ", strip_tags((string) $violation->getMessage()), "\n";
  }
  if (count($violations) > 0) {
    return FALSE;
  }
  $entity->save();
  return TRUE;
};
$instance_updater = \Drupal::classResolver(JsonSchemaPropsComponentInstanceUpdater::class);
// The props of the component as it is now, in its component.yml.
$props = \Drupal::service('plugin.manager.sdc')->find($component->getComponentSource()->getSourceSpecificComponentId())->metadata->schema['properties'];
foreach ($audit->getContentRevisionsUsingAuditTarget($component, [], RevisionAuditEnum::Default) as $entity) {
  assert($entity instanceof ContentEntityInterface);
  $entity = $entity->getUntranslated();
  // The old values, by field, language and component instance: a link is
  // the same in every translation, but a prop that is translated, such as
  // the link text, isn't.
  $values = [];
  foreach ($entity->getTranslationLanguages() as $langcode => $language) {
    foreach ($entity->getTranslation($langcode)->getFields() as $field_name => $field) {
      if (!$field instanceof ComponentTreeItemList) {
        continue;
      }
      foreach ($field as $item) {
        $inputs = $item->getInputs() ?? [];
        if ($item->getComponentId() == $component_id && array_key_exists($old_name, $inputs)) {
          $values[$field_name][$langcode][$item->getUuid()] = $inputs[$old_name];
        }
      }
    }
  }
  if (!$values) {
    continue;
  }

  // 1. The newest version, as when an editor opens the page: Canvas drops
  // link_url and heading_level, which that version doesn't have.
  foreach (array_keys($values) as $field_name) {
    foreach ($entity->get($field_name) as $item) {
      if ($item->getComponentId() == $component_id && $instance_updater->isUpdateNeeded($item) && $instance_updater->canUpdate($item)) {
        $instance_updater->update($item);
      }
    }
  }
  if (!$save($entity, "Chapter 22: the {$component->label()} updated to its newest version.")) {
    continue;
  }

  // 2. The value under its new name, in every translation. Canvas copied
  // only the new versions to the other translations: their inputs still
  // have the props the newest version doesn't (link_url, heading_level), so
  // those go too.
  $entity = $storage($entity)->load($entity->id());
  foreach ($entity->getTranslationLanguages() as $langcode => $language) {
    foreach ($values as $field_name => $by_language) {
      $by_uuid = $by_language[$langcode] ?? [];
      foreach ($entity->getTranslation($langcode)->get($field_name) as $item) {
        if ($item->getComponentId() != $component_id) {
          continue;
        }
        // Every Photo story, with a link or not.
        $inputs = array_intersect_key($item->getInputs() ?? [], $props);
        if (isset($by_uuid[$item->getUuid()])) {
          $inputs = [$new_name => $by_uuid[$item->getUuid()]] + $inputs;
        }
        $item->setInput($inputs);
      }
    }
  }
  if ($save($entity, "Chapter 22: the {$component->label()}'s {$old_name} is now {$new_name}.")) {
    echo "Renamed in {$entity->getEntityTypeId()} {$entity->id()}: {$entity->label()}\n";
  }
}
\Drupal::service('account_switcher')->switchBack();
echo "Done.\n";
