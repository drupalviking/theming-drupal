<?php

/**
 * @file
 * Lists the deprecation notices the theme causes (Chapter 27).
 *
 * Drupal tells code that uses something on its way out with a deprecation
 * notice, a PHP error of the level E_USER_DEPRECATED, and then doesn't show
 * it: a live site would fill its log. This script catches them while Drupal
 * reads the theme's libraries and compiles every one of its templates and
 * components, the two places where a theme meets core's deprecations
 * outside its PHP (which Upgrade Status checks).
 *
 * Usage: ddev drush php:script book2-site/deprecations.php [theme]
 */

$theme = $extra[0] ?? \Drupal::config('system.theme')->get('default');
$path = \Drupal::service('extension.list.theme')->getPath($theme);

// Forget the libraries Drupal has read, so it reads the theme's
// libraries.yml again below. Done before listening: clearing a cache uses
// services core itself still has deprecated, which aren't the theme's to fix.
$discovery = \Drupal::service('library.discovery');
$discovery->clear();
$twig = \Drupal::service('twig');

$notices = [];
set_error_handler(function (int $level, string $message) use (&$notices): bool {
  if ($level === E_USER_DEPRECATED) {
    $notices[$message] = ($notices[$message] ?? 0) + 1;
  }
  return TRUE;
});

// The libraries, read again from the theme's libraries.yml.
$discovery->getLibrariesByExtension($theme);

// Every template and component template, compiled from scratch.
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
foreach ($files as $file) {
  if (str_ends_with($file->getFilename(), '.twig')) {
    $source = new \Twig\Source(file_get_contents($file->getPathname()), $file->getPathname());
    $twig->compileSource($source);
  }
}
restore_error_handler();

ksort($notices);
foreach ($notices as $message => $count) {
  printf("%3d  %s\n", $count, $message);
}
printf("%d different notices for %s.\n", count($notices), $theme);
