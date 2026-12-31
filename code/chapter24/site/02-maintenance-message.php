<?php

/**
 * @file
 * Chapter 24: the maintenance page's message, done by hand in the book on
 * Configuration > Development > Maintenance mode.
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder.
 * Drupal filters the message as administrator HTML, so it may have
 * paragraphs and a link. @site is the site's name. The Spanish message is a
 * configuration translation.
 */

$messages = [
  'en' => "<p>We're updating the club's site, and it'll be back in a few minutes. Thank you for your patience.</p><p><a href=\"mailto:hello@lens-and-trail.ddev.site\">hello@lens-and-trail.ddev.site</a></p>",
  'es' => '<p>Estamos actualizando la web del club, y volverá en unos minutos. Gracias por tu paciencia.</p><p><a href="mailto:hello@lens-and-trail.ddev.site">hello@lens-and-trail.ddev.site</a></p>',
];
\Drupal::configFactory()->getEditable('system.maintenance')->set('message', $messages['en'])->save();
\Drupal::languageManager()->getLanguageConfigOverride('es', 'system.maintenance')->set('message', $messages['es'])->save();
echo "Maintenance message set.\n";
