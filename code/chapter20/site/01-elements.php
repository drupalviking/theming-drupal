<?php

/**
 * @file
 * Chapter 20, the form elements: turns on core's Inline Form Errors module,
 * done by hand in the book (Extend, Inline Form Errors, Install).
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 * Runs on both test sites.
 */

\Drupal::service('module_installer')->install(['inline_form_errors']);
echo "Inline Form Errors is on.\n";
