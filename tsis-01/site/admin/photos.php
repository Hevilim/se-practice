<?php
/**
 * Photos (admin): upload a photo (drop zone) with its publication date and place; the list of all photos,
 * where a click on a photo opens its edit form, the copy button copies its img tag for a post and the
 * check boxes on the right delete the ticked photos (like the post list).
 *   GET  photos.php             upload form and all photos
 *   GET  photos.php?id=N        edit form for photo N (date, place, avatar)
 *   GET  photos.php?pick=avatar the list in "choose the avatar" mode: a click on a photo makes it the avatar
 *   POST action=upload          Auth → CSRF → fields → ImageStore → PhotoRepository → redirect
 *   POST action=update|avatar|avatar_clear   Auth → CSRF → PhotoRepository → redirect
 *   POST action=delete_many     Auth → CSRF → delete the ticked photos and their files → redirect
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/bootstrap.php';

$auth = Auth::fromConfig();
$auth->requireLogin(); // before anything else, also for POST

$repo = new PhotoRepository(db());
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$idRaw = $isPost ? post_string('id') : (string) (is_string($_GET['id'] ?? null) ? $_GET['id'] : '');
$id = ctype_digit($idRaw) && (int) $idRaw > 0 ? (int) $idRaw : null;
$editing = $id !== null ? $repo->find($id) : null;
if ($id !== null && $editing === null) {
    render_404();
}

$errors = [];
$action = $isPost ? post_string('action') : '';
$publishedInput = $editing !== null ? DateFormatter::toInputValue((string) $editing['published_at']) : DateFormatter::nowInputValue();
$place = $editing !== null ? (string) $editing['place'] : '';

if ($isPost) {
    if ($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        // The request was bigger than post_max_size, so PHP dropped all fields (and the CSRF token).
        $errors['photo'] = t('photo.error_too_big');
    } elseif (!Csrf::verifyRequest()) {
        $errors['form'] = t('error.csrf');
    } elseif ($action === 'upload' || ($action === 'update' && $editing !== null)) {
        $publishedInput = trim(post_string('published_at'));
        $place = clean_place(post_string('place'));
        $publishedUtc = DateFormatter::fromInputValue($publishedInput);
        if ($publishedUtc === null) {
            $errors['published_at'] = t('validation.date_invalid');
        }
        if (str_length($place) > PhotoRepository::PLACE_MAX) {
            $errors['place'] = t('validation.place_too_long');
        }
        if ($errors === [] && $action === 'update') {
            $repo->update((int) $id, $place, $publishedUtc);
            redirect(url('admin/photos.php', ['done' => 'updated']) . '#photo-' . (int) $id, 303);
        }
        if ($errors === []) {
            $saved = ImageStore::save($_FILES['photo'] ?? null);
            if (is_string($saved)) {
                $errors['photo'] = t($saved);
            } else {
                $newId = $repo->create($saved, $place, $publishedUtc);
                redirect(url('admin/photos.php', ['done' => 'uploaded']) . '#photo-' . $newId, 303);
            }
        }
    } elseif ($action === 'delete_many') {
        $ids = $_POST['ids'] ?? [];
        $ids = is_array($ids) ? array_values(array_unique(array_map('intval', array_filter($ids, static fn ($v): bool => is_string($v) && ctype_digit($v))))) : [];
        $deleted = 0;
        foreach ($ids as $deleteId) {
            $photo = $deleteId > 0 ? $repo->find($deleteId) : null;
            if ($photo !== null) {
                $repo->delete($deleteId); // also clears the avatar if it was this photo
                ImageStore::delete((string) $photo['file'], (string) $photo['thumb']);
                $deleted++;
            }
        }
        redirect(url('admin/photos.php', ['done' => 'deleted_many', 'n' => $deleted]), 303);
    } elseif ($action === 'avatar' && $editing !== null) {
        $repo->setAvatar((int) $id);
        $fromList = post_string('from') === 'list';
        redirect(url('admin/photos.php', $fromList ? ['done' => 'avatar_set'] : ['id' => (int) $id, 'done' => 'avatar_set'])
            . ($fromList ? '#photo-' . (int) $id : ''), 303);
    } elseif ($action === 'avatar_clear') {
        $repo->setAvatar(null);
        redirect(url('admin/photos.php', $editing !== null ? ['id' => (int) $id, 'done' => 'avatar_removed'] : ['done' => 'avatar_removed']), 303);
    }
}

$flashes = ['uploaded' => 'photos.uploaded', 'updated' => 'photos.updated', 'deleted_many' => 'photos.deleted_many',
    'avatar_set' => 'photos.avatar_set', 'avatar_removed' => 'photos.avatar_removed'];
$done = is_string($_GET['done'] ?? null) ? $_GET['done'] : '';
$flash = isset($flashes[$done]) && $errors === [] ? t($flashes[$done], ['n' => (int) ($_GET['n'] ?? 0)]) : null;
$allPhotos = $repo->listAll();
$avatarId = $repo->avatarId();
$showEdit = $editing !== null && !($isPost && $action !== 'update');

page_header([
    'title' => $showEdit ? t('photos.edit_heading') : t('photos.upload_heading'),
    'description' => t('photos.description'),
    'admin' => true,
    'logged_in' => true,
    'active' => 'photos',
]);
?>
<h1 id="page-heading"<?= $showEdit ? '' : ' class="upload-heading"' ?>><?= e($showEdit ? t('photos.edit_heading') : t('photos.upload_heading')) ?></h1>

<?php if ($flash !== null): ?>
  <p class="notice notice-ok" role="status" data-toast><?= e($flash) ?></p>
<?php endif; ?>

<?= error_summary($errors, t('edit.errors_heading')) ?>

<section class="admin-section narrow-form<?= $showEdit ? '' : ' upload-form' ?>" aria-labelledby="<?= $showEdit ? 'form-heading' : 'page-heading' ?>">
  <?php if ($showEdit): ?>
    <h2 id="form-heading" class="visually-hidden"><?= e(t('photos.edit_heading')) ?></h2>
    <p><?= photo_img($editing, true, photo_alt($editing), 'photo-edit-thumb', false) ?></p>
  <?php endif; ?>

  <form class="form" method="post" action="<?= e(url('admin/photos.php')) ?>"<?= $showEdit ? '' : ' enctype="multipart/form-data"' ?> novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="<?= $showEdit ? 'update' : 'upload' ?>">
    <?php if ($showEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php else: ?>
      <input type="hidden" name="MAX_FILE_SIZE" value="<?= ImageStore::MAX_BYTES ?>">
      <div class="field">
        <?php /* Drop zone: a photo can be dropped anywhere on it (gallery.js); only "Choose a file" opens the file picker. */ ?>
        <div class="dropzone" data-chosen="<?= e(t('photos.chosen')) ?>">
          <p class="dropzone-text"><?= e(t('photos.drop')) ?></p>
          <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" required
                 class="dropzone-input" aria-labelledby="page-heading"<?= field_aria($errors, 'photo') ?>>
          <label for="photo" class="btn btn-secondary btn-small dropzone-button"><?= e(t('photos.choose')) ?></label>
          <p class="dropzone-file" aria-live="polite"></p>
        </div>
        <?= field_error($errors, 'photo') ?>
      </div>
    <?php endif; ?>

    <?php /* Date, place and the button in one row (on the upload page; they wrap on narrow screens). */ ?>
    <div class="fields-row">
    <div class="field field-date">
      <label for="published_at"><?= e(t('photos.published_at')) ?></label>
      <input type="datetime-local" id="published_at" name="published_at" step="60" required
             value="<?= e($publishedInput) ?>"<?= field_aria($errors, 'published_at') ?>>
      <?= field_error($errors, 'published_at') ?>
    </div>

    <div class="field field-place">
      <label for="place"><?= e(t('photos.place')) ?></label>
      <?php /* On upload the place is filled from the photo's GPS (assets/gallery.js); it can be changed. */ ?>
      <input type="text" id="place" name="place" maxlength="<?= PhotoRepository::PLACE_MAX ?>"
             value="<?= e($place) ?>"<?= field_aria($errors, 'place', $showEdit ? '' : 'place-status') ?>>
      <?php if (!$showEdit): ?>
        <p class="hint" id="place-status" aria-live="polite"
           data-finding="<?= e(t('photos.place_finding')) ?>" data-found="<?= e(t('photos.place_found')) ?>"
           data-none="<?= e(t('photos.place_none')) ?>" data-failed="<?= e(t('photos.place_failed')) ?>"></p>
      <?php endif; ?>
      <?= field_error($errors, 'place') ?>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn"><?= e(t($showEdit ? 'photos.save' : 'photos.upload')) ?></button>
      <?php if ($showEdit): ?>
        <a class="btn btn-secondary" href="<?= e(url('admin/photos.php')) ?>"><?= e(t('edit.cancel')) ?></a>
      <?php endif; ?>
    </div>
    </div>
  </form>

  <?php if ($showEdit): ?>
    <?php /* The avatar (About card) is chosen here, on the photo's own page. */ ?>
    <form method="post" action="<?= e(url('admin/photos.php')) ?>" class="avatar-form">
      <?= Csrf::field() ?>
      <input type="hidden" name="id" value="<?= (int) $id ?>">
      <?php if ((int) $id === $avatarId): ?>
        <span class="badge badge-published"><?= e(t('photos.is_avatar')) ?></span>
        <input type="hidden" name="action" value="avatar_clear">
        <button type="submit" class="btn btn-secondary btn-small"><?= e(t('photos.remove_avatar')) ?></button>
      <?php else: ?>
        <input type="hidden" name="action" value="avatar">
        <button type="submit" class="btn btn-secondary btn-small"><?= e(t('photos.make_avatar')) ?></button>
      <?php endif; ?>
    </form>
  <?php endif; ?>
</section>

<?php if (!$showEdit): ?>
<?php $picking = ($_GET['pick'] ?? '') === 'avatar' && $allPhotos !== []; ?>
<section class="admin-section<?= $picking ? ' is-picking' : '' ?>" id="all-photos" aria-labelledby="list-heading">
  <form id="bulk-delete" method="post" action="<?= e(url('admin/photos.php')) ?>" data-confirm="<?= e(t('photos.delete_confirm')) ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="delete_many">
    <div class="section-head list-head">
      <h2 id="list-heading"><?= e(t('photos.list_heading')) ?> (<?= count($allPhotos) ?>)</h2>
      <?php if ($picking): ?>
        <div class="list-tools">
          <a class="btn btn-secondary btn-small" href="<?= e(url('admin/photos.php')) ?>#all-photos"><?= e(t('edit.cancel')) ?></a>
        </div>
      <?php elseif ($allPhotos !== []): ?>
        <div class="list-tools">
          <a class="btn btn-secondary btn-small" href="<?= e(url('admin/photos.php', ['pick' => 'avatar'])) ?>#all-photos"><?= e(t('photos.pick_avatar')) ?></a>
          <label class="row-check select-all"><input type="checkbox" id="select-all"><span><?= e(t('edit.select_all')) ?></span></label>
          <button type="submit" class="btn btn-danger btn-small" id="delete-selected"><?= e(t('edit.delete_selected')) ?></button>
        </div>
      <?php endif; ?>
    </div>
  </form>
  <?php if ($picking): ?>
    <p class="notice pick-hint" role="status"><?= e(t('photos.pick_hint')) ?></p>
  <?php endif; ?>

  <?php if ($allPhotos === []): ?>
    <p><?= e(t('gallery.empty')) ?></p>
  <?php else: ?>
    <ul class="photo-admin-list">
      <?php foreach ($allPhotos as $photo): ?>
        <?php
        $pid = (int) $photo['id'];
        $alt = photo_alt($photo);
        $date = DateFormatter::postLine((string) $photo['published_at']);
        $code = '<img src="' . ImageStore::url((string) $photo['file']) . '" alt="' . e($alt) . '">';
        ?>
        <li class="photo-admin-row" id="photo-<?= $pid ?>">
          <?php /* A click on the photo or its date opens the edit form, like a post in the post list;
                   in "choose the avatar" mode it makes this photo the avatar. */ ?>
          <?php if ($picking): ?>
          <form method="post" action="<?= e(url('admin/photos.php')) ?>" class="photo-pick-form">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="avatar">
            <input type="hidden" name="from" value="list">
            <input type="hidden" name="id" value="<?= $pid ?>">
            <button type="submit" class="photo-row-main photo-pick" aria-label="<?= e(t('photos.make_avatar')) ?>: <?= e($date) ?>">
          <?php else: ?>
          <a class="photo-row-main" href="<?= e(url('admin/photos.php', ['id' => $pid])) ?>">
          <?php endif; ?>
            <span class="photo-admin-thumb"><?= photo_img($photo, true, '') ?></span>
            <span class="photo-admin-info">
              <span class="post-row-head">
                <span class="post-row-date"><?= e($date) ?></span>
                <?php if ($pid === $avatarId): ?>
                  <span class="badge badge-published"><?= e(t('photos.is_avatar')) ?></span>
                <?php endif; ?>
              </span>
              <span class="post-row-text"><?= e(photo_place($photo)) ?></span>
            </span>
          <?php if ($picking): ?>
            </button>
          </form>
          <?php else: ?>
          </a>
          <?php endif; ?>
          <?php if (!$picking): ?>
          <div class="photo-code">
            <label for="code-<?= $pid ?>" class="visually-hidden"><?= e(t('photos.code_label')) ?></label>
            <div class="code-box">
              <input type="text" id="code-<?= $pid ?>" class="code" value="<?= e($code) ?>" readonly>
              <button type="button" class="copy-button" data-copy="code-<?= $pid ?>"
                      aria-label="<?= e(t('photos.copy')) ?>" title="<?= e(t('photos.copy')) ?>" data-copied="<?= e(t('photos.copied')) ?>">
                <svg class="icon-copy" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="8.5" y="8.5" width="12" height="12" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M15.5 5.5v-.5a2.5 2.5 0 0 0-2.5-2.5H5A2.5 2.5 0 0 0 2.5 5v8A2.5 2.5 0 0 0 5 15.5h.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
                <svg class="icon-done" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4.5 12.5l5 5 10-11" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </button>
            </div>
          </div>
          <label class="row-check">
            <span class="visually-hidden"><?= e(t('photos.select_photo', ['date' => $date])) ?></span>
            <input type="checkbox" name="ids[]" value="<?= $pid ?>" form="bulk-delete">
          </label>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php
page_footer(['scripts' => ['gallery.js']]);
