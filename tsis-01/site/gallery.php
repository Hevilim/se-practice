<?php
/**
 * Gallery: all photos in square cells (the whole photo, centred), newest first. Each opens photo.php with ‹ › navigation.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

const PHOTOS_PER_PAGE = 24;

$pageParam = $_GET['page'] ?? '1';
$pageNo = is_string($pageParam) && ctype_digit($pageParam) ? max(1, (int) $pageParam) : 0;
if ($pageNo === 0) {
    render_404();
}

$repo = new PhotoRepository(db());
$total = $repo->count();
$pages = max(1, (int) ceil($total / PHOTOS_PER_PAGE));
if ($pageNo > $pages) {
    render_404();
}
$photos = $repo->list(PHOTOS_PER_PAGE, ($pageNo - 1) * PHOTOS_PER_PAGE);

page_header([
    'title' => $pageNo > 1 ? t('gallery.title') . ' · ' . t('home.page_of', ['n' => $pageNo, 'total' => $pages]) : t('gallery.title'),
    'description' => t('gallery.description'),
    'active' => 'gallery',
]);
?>
<h1><?= e(t('gallery.heading')) ?></h1>

<?php if ($photos === []): ?>
  <p class="empty"><?= e(t('gallery.empty')) ?></p>
<?php else: ?>
  <ul class="gallery-grid">
    <?php foreach ($photos as $photo): ?>
      <li>
        <a class="gallery-item" href="<?= e(url('photo.php', ['id' => (int) $photo['id']])) ?>">
          <?= photo_img($photo, true, photo_alt($photo)) ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php if ($pages > 1): ?>
  <nav class="pagination" aria-label="<?= e(t('gallery.pagination')) ?>">
    <?php if ($pageNo > 1): ?>
      <a href="<?= e(url('gallery.php', $pageNo - 1 > 1 ? ['page' => $pageNo - 1] : [])) ?>" rel="prev"><?= e(t('gallery.newer')) ?></a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
    <span><?= e(t('home.page_of', ['n' => $pageNo, 'total' => $pages])) ?></span>
    <?php if ($pageNo < $pages): ?>
      <a href="<?= e(url('gallery.php', ['page' => $pageNo + 1])) ?>" rel="next"><?= e(t('gallery.older')) ?></a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
  </nav>
<?php endif; ?>
<?php
page_footer();
