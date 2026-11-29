<?php

/**
 * @file
 * Chapter 20, the club's forms: a contact form, done by hand in the book.
 *
 * Contact left Drupal core in Drupal 12 (deprecated in 11.4), so it comes
 * from drupal.org first: ddev composer require 'drupal/contact:^1.0'.
 * Then, by hand:
 * - Extend: Contact.
 * - Structure > Contact forms > Add contact form: Write to the club
 *   (feedback), recipient the club's address, a reply message, Make this the
 *   default form; translated into Spanish.
 * - People > Permissions: Use the site-wide contact form for Anonymous and
 *   Authenticated user; Use users' personal contact forms for Member.
 * - CAPTCHA settings: the image CAPTCHA on both contact forms.
 * - Structure > Menus > Footer: a "Write to us" link to /contact.
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 * Runs on both test sites.
 */

use Drupal\captcha\Entity\CaptchaPoint;
use Drupal\contact\Entity\ContactForm;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\user\Entity\Role;

\Drupal::service('module_installer')->install(['contact']);

// The club's address, from the Club info block (Book 1).
$club_email = 'hello@lens-and-trail.ddev.site';

$form = ContactForm::load('feedback') ?? ContactForm::create(['id' => 'feedback']);
$form->set('label', 'Write to the club');
$form->setRecipients([$club_email]);
$form->setMessage('Thank you for writing. One of us will answer within a few days.');
$form->setReply('');
$form->setWeight(0);
$form->save();
\Drupal::configFactory()->getEditable('contact.settings')->set('default_form', 'feedback')->save();

\Drupal::languageManager()->getLanguageConfigOverride('es', 'contact.form.feedback')
  ->set('label', 'Escribe al club')
  ->set('message', 'Gracias por escribirnos. Una persona del club te contestará en unos días.')
  ->save();

foreach (['anonymous', 'authenticated'] as $role) {
  Role::load($role)->grantPermission('access site-wide contact form')->save();
}
Role::load('member')->grantPermission('access user contact forms')->save();

// The image CAPTCHA, as on registration (Book 1's Chapter 15).
foreach (['contact_message_feedback_form', 'contact_message_personal_form'] as $form_id) {
  $point = CaptchaPoint::load($form_id) ?? CaptchaPoint::create(['formId' => $form_id, 'label' => $form_id]);
  $point->set('captchaType', 'default');
  $point->enable()->save();
}

// A link in the footer menu, after Privacy.
$links = \Drupal::entityTypeManager()->getStorage('menu_link_content')
  ->loadByProperties(['menu_name' => 'footer', 'link.uri' => 'internal:/contact']);
$link = reset($links) ?: MenuLinkContent::create([
  'menu_name' => 'footer',
  'link' => ['uri' => 'internal:/contact'],
  'langcode' => 'en',
]);
$link->set('title', 'Write to us');
$link->set('weight', 1);
$link->save();
if ($link->isTranslatable() && !$link->hasTranslation('es')) {
  $link->addTranslation('es', ['title' => 'Escríbenos', 'link' => $link->get('link')->getValue()])->save();
}

echo "Contact form, permissions, CAPTCHA and footer link done.\n";
