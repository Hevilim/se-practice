<?php
/**
 * Privacy statement (FR-11, NFR-04): what the site stores and what it does not.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

page_header([
    'title' => t('privacy.title'),
    'description' => t('privacy.description'),
    'active' => 'privacy',
]);
?>
<article class="page-text">
  <h1><?= e(t('privacy.heading')) ?></h1>
  <p class="lead"><?= e(t('privacy.intro')) ?></p>

  <h2><?= e(t('privacy.stores_heading')) ?></h2>
  <ul>
    <?php foreach (t_list('privacy.stores') as $item): ?>
      <li><?= e($item) ?></li>
    <?php endforeach; ?>
  </ul>

  <h2><?= e(t('privacy.not_heading')) ?></h2>
  <ul>
    <?php foreach (t_list('privacy.not') as $item): ?>
      <li><?= e($item) ?></li>
    <?php endforeach; ?>
  </ul>

  <h2><?= e(t('privacy.third_heading')) ?></h2>
  <?php foreach (t_list('privacy.third') as $item): ?>
    <p><?= e($item) ?></p>
  <?php endforeach; ?>

  <h2><?= e(t('privacy.contact_heading')) ?></h2>
  <p><?= e(t('privacy.contact_text')) ?> <a href="mailto:<?= e(OWNER_EMAIL) ?>"><?= e(OWNER_EMAIL) ?></a></p>
</article>
<?php
page_footer(['active' => 'privacy']);
