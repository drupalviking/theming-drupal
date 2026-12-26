<?php

/**
 * @file
 * Chapter 20, the search page: each result's title becomes a heading, done
 * by hand in the book (Views: Search, the Title field, Style settings,
 * Customize field HTML: H2), so screen reader users can jump from result to
 * result by heading.
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 * The view keeps Book 1's caching, Search API's tag-based cache. On Drupal
 * 12.0.0-beta2 this script set it to None, because of serialize() warnings
 * (#3566626); on Drupal 12.0.1 it works.
 *
 * Core site only: the Drupal CMS site's Search view is Drupal CMS's own.
 */

use Drupal\views\Entity\View;

$view = View::load('search');
$display = &$view->getDisplay('default');
$display['display_options']['fields']['title']['element_type'] = 'h2';
$display['display_options']['fields']['title']['element_class'] = 'search-result__title';
$view->save();
echo "The Search view's titles are h2 headings.\n";
