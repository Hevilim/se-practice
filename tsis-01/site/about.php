<?php
/**
 * About me (FR-04, AC-01). Only the facts given by the owner, and the avatar the owner chose in admin/photos.php;
 * no phone, address, student ID or grades.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

page_header([
    'title' => t('about.title'),
    'description' => t('about.description'),
    'active' => 'about',
]);
?>
<article class="page-text">
  <h1><?= e(t('about.heading')) ?></h1>
  <div class="about-person"><?= avatar_img('avatar avatar-large') ?><p class="lead"><?= e(t('about.intro')) ?></p></div>

  <h2><?= e(t('about.study_heading')) ?></h2>
  <p><?= e(t('about.study_text')) ?></p>

  <h2><?= e(t('about.school_heading')) ?></h2>
  <p><?= e(t('about.school_text')) ?></p>

  <h2><?= e(t('about.interests_heading')) ?></h2>
  <ul>
    <?php foreach (t_list('about.interests') as $interest): ?>
      <li><?= e($interest) ?></li>
    <?php endforeach; ?>
  </ul>

  <p><?= e(t('about.contact_text')) ?> <a href="<?= e(url('contact.php')) ?>"><?= e(t('about.contact_link')) ?></a></p>
</article>
<?php
page_footer();
