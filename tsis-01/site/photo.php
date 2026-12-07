<?php
/**
 * One photo from the gallery with its date and place, and ‹ › links to the newer and older photo.
 * assets/gallery.js adds the ← → keys and swiping on phones; without JavaScript the links still work.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

$idParam = $_GET['id'] ?? '';
$id = is_string($idParam) && ctype_digit($idParam) ? (int) $idParam : 0;
$repo = new PhotoRepository(db());
$photo = $id > 0 ? $repo->find($id) : null;
if ($photo === null) {
    render_404();
}

$newer = $repo->newer($photo);
$older = $repo->older($photo);
$position = $repo->position($photo);
$total = $repo->count();
$alt = photo_alt($photo);

page_header([
    'title' => t('photo.title', ['n' => $position, 'total' => $total]),
    'description' => $alt,
    'active' => 'gallery',
]);
?>
<p class="back-link"><a href="<?= e(url('gallery.php')) ?>"><?= e(t('photo.back')) ?></a></p>

<figure class="photo-view">
  <div class="photo-stage">
    <?php if ($newer !== null): ?>
      <a class="photo-arrow photo-prev" href="<?= e(url('photo.php', ['id' => (int) $newer['id']])) ?>" rel="prev" data-key="ArrowLeft" aria-label="<?= e(t('photo.prev')) ?>"><svg class="photo-chevron" aria-hidden="true" focusable="false" width="14" height="24" viewBox="0 0 14 24"><path d="M12 2 2 12l10 10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
    <?php else: ?>
      <span class="photo-arrow is-disabled" aria-hidden="true"><svg class="photo-chevron" aria-hidden="true" focusable="false" width="14" height="24" viewBox="0 0 14 24"><path d="M12 2 2 12l10 10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
    <?php endif; ?>

    <a class="photo-full" href="<?= e(ImageStore::url((string) $photo['file'])) ?>">
      <?= photo_img($photo, false, $alt, '', false) ?>
    </a>

    <?php if ($older !== null): ?>
      <a class="photo-arrow photo-next" href="<?= e(url('photo.php', ['id' => (int) $older['id']])) ?>" rel="next" data-key="ArrowRight" aria-label="<?= e(t('photo.next')) ?>"><svg class="photo-chevron" aria-hidden="true" focusable="false" width="14" height="24" viewBox="0 0 14 24"><path d="m2 2 10 10L2 22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
    <?php else: ?>
      <span class="photo-arrow is-disabled" aria-hidden="true"><svg class="photo-chevron" aria-hidden="true" focusable="false" width="14" height="24" viewBox="0 0 14 24"><path d="m2 2 10 10L2 22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
    <?php endif; ?>
  </div>

  <figcaption class="photo-caption">
    <h1 class="post-date post-date-heading">
      <time datetime="<?= e(DateFormatter::iso((string) $photo['published_at'])) ?>"><?= e(DateFormatter::postLine((string) $photo['published_at'])) ?></time>
    </h1>
    <p class="photo-place"><?= e(photo_place($photo)) ?></p>
  </figcaption>
</figure>
<?php
page_footer(['scripts' => ['gallery.js']]);
