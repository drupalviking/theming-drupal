<?php

/**
 * @file
 * Chapter 20, exercise 6 (Appendix B): "Member since", from the user's
 * Created field, on a member's page. By hand: Manage display, Created
 * enabled under Camera, label Above, Default format with a custom date
 * format, F Y (November 2026). Its label has no form in Drupal: it's a base
 * field's, so it changes with a base field override, a small piece of
 * config (core.base_field_override.user.user.created).
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 */

$display = \Drupal::entityTypeManager()->getStorage('entity_view_display')->load('user.user.default');
$display->setComponent('created', [
  'type' => 'timestamp',
  'label' => 'above',
  'weight' => 3,
  'settings' => ['date_format' => 'custom', 'custom_date_format' => 'F Y', 'timezone' => '', 'tooltip' => ['date_format' => '', 'custom_date_format' => ''], 'time_diff' => ['enabled' => FALSE, 'future_format' => '@interval hence', 'past_format' => '@interval ago', 'granularity' => 2, 'refresh' => 60]],
]);
$display->save();

$definition = \Drupal::service('entity_field.manager')->getBaseFieldDefinitions('user')['created'];
$definition->getConfig('user')->setLabel('Member since')->save();

echo "A member's page shows when they joined.\n";
