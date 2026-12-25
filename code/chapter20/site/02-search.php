<?php

/**
 * @file
 * Chapter 20, the search page: each result's title becomes a heading, done
 * by hand in the book (Views: Search, the Title field, Style settings,
 * Customize field HTML: H2), so screen reader users can jump from result to
 * result by heading.
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 * Also not in the book's steps: the view's caching is set to None (Search API's own) on the
 * test site. On Drupal 12.0.0-beta2, caching a result set gives PHP warnings
 * ("serialize(): "entity" returned as member variable from __sleep() but does
 * not exist") and a broken cache entry: EntityReferenceItem's entity and
 * target_id became property hooks in Drupal 12 (#3566626). See
 * "Bugs found in other projects" in PROJECT-LOG.md.
 *
 * Core site only: the Drupal CMS site's Search view is Drupal CMS's own.
 */

use Drupal\views\Entity\View;

$view = View::load('search');
$display = &$view->getDisplay('default');
$display['display_options']['fields']['title']['element_type'] = 'h2';
$display['display_options']['fields']['title']['element_class'] = 'search-result__title';
$display['display_options']['cache'] = ['type' => 'search_api_none', 'options' => []];
$view->save();
echo "The Search view's titles are h2 headings.\n";
