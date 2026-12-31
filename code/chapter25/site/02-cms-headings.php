<?php

/**
 * @file
 * Chapter 25's two heading fixes on the Drupal CMS site, done by hand in the
 * book. Both are settings, not theme code.
 *
 * Run with: ddev drush php:script <this file>, from the Drupal CMS site's
 * folder, with step 02 of the theme on the site.
 * 1. The footer's "Join the club" is a Mercury Heading in Canvas's page
 *    layout (Appearance > Mercury's Canvas regions, the footer): level 3
 *    after the page's h1 skips a level. It becomes level 2, with the same
 *    text size. The level isn't translatable, so the Spanish page gets it
 *    too.
 * 2. The Search view's pager has a hidden "Pagination" heading at h4, Views'
 *    default (the pager's Pagination heading level). It becomes h2.
 */

use Drupal\canvas\Entity\PageVariant;
use Drupal\views\Entity\View;

// 1. The footer heading.
$variant = PageVariant::load('theme_mercury');
$tree = $variant->get('component_tree');
foreach ($tree as &$item) {
  if ($item['component_id'] === 'sdc.mercury.heading' && ($item['inputs']['heading_text'] ?? '') === 'Join the club') {
    $item['inputs']['level'] = 2;
  }
}
unset($item);
$variant->set('component_tree', $tree)->save();

// 2. The search pager's heading.
$view = View::load('search');
$display = &$view->getDisplay('default');
$display['display_options']['pager']['options']['pagination_heading_level'] = 'h2';
$view->save();

echo "The footer heading is h2, and the search pager's heading too.\n";
