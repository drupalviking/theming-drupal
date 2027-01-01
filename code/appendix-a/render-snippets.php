<?php

/**
 * @file
 * Appendix A: renders each snippet in book2-site/appendix-a/ with Drupal's
 * own Twig, in the site's default theme, and writes what came out next to
 * it as <name>.out.txt. Blank lines are left out.
 *
 * Run with: ddev drush php:script book2-site/render-snippets.php
 */

$theme = \Drupal::config('system.theme')->get('default');
\Drupal::theme()->setActiveTheme(\Drupal::service('theme.initialization')->initTheme($theme));

$twig = \Drupal::service('twig');
foreach (glob(__DIR__ . '/appendix-a/*.html.twig') as $file) {
  // Variables a template would get from Drupal, for the snippets that use
  // them.
  $variables = ['leader' => 'Jordi <admin>'];
  // A template is always rendered inside a render context on a page, so
  // that cache metadata has somewhere to go.
  $output = \Drupal::service('renderer')->executeInRenderContext(
    new \Drupal\Core\Render\RenderContext(),
    fn() => (string) $twig->createTemplate(file_get_contents($file))->render($variables),
  );
  $lines = array_filter(array_map('rtrim', explode("\n", $output)), fn($line) => trim($line) !== '');
  $out = preg_replace('/\.html\.twig$/', '.out.txt', $file);
  file_put_contents($out, implode("\n", array_map(fn($line) => preg_replace('/^  /', '', $line), $lines)) . "\n");
  echo "Rendered: " . basename($file) . "\n";
}
