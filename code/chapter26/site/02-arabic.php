<?php

/**
 * @file
 * Chapter 26: Arabic, for a while, to see the theme from right to left.
 *
 * Run on both sites, after adding the language without its interface
 * translations (the club won't keep it, and the theme is what we're looking
 * at):
 *
 *   ddev drush language:add ar --skip-translations
 *   ddev drush php:script <this file>
 *
 * It gives the language its own name in the switcher, as the first book did
 * for Español, and one hike in Arabic, so there's real right-to-left text to
 * look at and not only English in a right-to-left page. Remove it all at the
 * end of the chapter with 02-remove-arabic.php.
 */

use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\node\Entity\Node;

$arabic = ConfigurableLanguage::load('ar');
$arabic->setName('العربية')->save();

// The Glencorse Reservoir hike, the one the chapter's figures show.
$hike = \Drupal::entityQuery('node')
  ->accessCheck(FALSE)
  ->condition('type', 'hike')
  ->condition('title', 'Glencorse Reservoir winter loop')
  ->execute();
$hike = Node::load(reset($hike));
if (!$hike->hasTranslation('ar')) {
  $values = [
    'title' => 'جولة شتوية حول خزان غلينكورس',
    'field_meeting_place' => 'موقف سيارات فلوترستون',
  ];
  // The text field is field_body on the core site, field_content on Drupal
  // CMS.
  $body = $hike->hasField('field_body') ? 'field_body' : 'field_content';
  $values[$body] = [
    'value' => '<p>نزهة هادئة على طول الخزان والعودة عبر المنحدرات السفلى، وهي مناسبة لضوء الشتاء على الماء. نزهة أولى جيدة مع النادي.</p>',
    'format' => $hike->get($body)->format,
  ];
  $hike->addTranslation('ar', $values + $hike->toArray())->save();
}

drupal_flush_all_caches();
echo "Done.\n";
