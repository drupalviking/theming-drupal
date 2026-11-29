<?php

/**
 * @file
 * Chapter 20, the account pages: the tabs (Log in, Create new account, Reset
 * your password; View, Edit, Hikes, Contact) move from the Highlighted region
 * to the Content region, under the page's title, done by hand in the book
 * (Block layout: Primary tabs and Secondary tabs to Content, under Page
 * title).
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 * Core site only: the Drupal CMS site's tabs are in Mercury's page template.
 */

use Drupal\block\Entity\Block;

// The page title is at -10 in Content and the main content at 0.
foreach (['lens_trail_primary_local_tasks' => -9, 'lens_trail_secondary_local_tasks' => -8] as $id => $weight) {
  Block::load($id)->setRegion('content')->setWeight($weight)->save();
}
echo "The tabs are under the page title.\n";
