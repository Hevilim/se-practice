<?php
/**
 * Post editor (FR-07, FR-08, AC-04, AC-05, AC-10) — see design/sequence-publish.puml.
 * A post is one HTML text, written in any language and shown as written, with no title.
 * The date and time field is filled with "now" for a new post; the owner can change it.
 *   GET  edit.php              new post
 *   GET  edit.php?id=N         edit post N
 *   GET  edit.php?id=N&delete=1  confirmation page before deleting
 *   POST action=save           Auth → CSRF → Sanitizer → PostRepository → redirect
 *   POST action=delete         Auth → CSRF → delete → dashboard
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/bootstrap.php';

$auth = Auth::fromConfig();
$auth->requireLogin(); // AC-06: not logged in → login page, nothing is saved

const BODY_MAX_BYTES = 200000;

$repo = new PostRepository(db());
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$idRaw = $isPost ? post_string('id') : (string) (is_string($_GET['id'] ?? null) ? $_GET['id'] : '');
$id = ctype_digit($idRaw) && (int) $idRaw > 0 ? (int) $idRaw : null;
$existing = $id !== null ? $repo->find($id) : null;
if ($id !== null && $existing === null) {
    render_404();
}

$action = $isPost ? post_string('action') : '';
$errors = [];

// ---- Delete ------------------------------------------------------------------
$confirmDelete = $existing !== null && ($_GET['delete'] ?? '') === '1';
if ($isPost && $action === 'delete' && $existing !== null) {
    if (Csrf::verifyRequest()) {
        $repo->delete($id);
        redirect(url('admin/', ['done' => 'deleted']), 303);
    }
    $errors['form'] = t('error.csrf');
    $confirmDelete = true;
}

// ---- Save --------------------------------------------------------------------
$body = (string) ($existing['body'] ?? '');
$publishedInput = $existing !== null
    ? DateFormatter::toInputValue((string) $existing['published_at'])
    : DateFormatter::nowInputValue();
if ($isPost && $action === 'save') {
    $body = trim(str_replace(["\r\n", "\r"], "\n", post_string('body')));
    $publishedInput = trim(post_string('published_at'));
    $publishedUtc = DateFormatter::fromInputValue($publishedInput);
    $status = post_string('status') === PostRepository::PUBLISHED ? PostRepository::PUBLISHED : PostRepository::DRAFT;

    if (!Csrf::verifyRequest()) {
        $errors['form'] = t('error.csrf');
    } elseif ($publishedUtc === null) {
        $errors['published_at'] = t('validation.date_invalid');
    } elseif (strlen($body) > BODY_MAX_BYTES) {
        $errors['body'] = t('validation.body_too_long');
    } else {
        $cleanBody = Sanitizer::clean($body); // FR-08: clean before saving
        if (trim(strip_tags($cleanBody, ['img'])) === '') {
            $errors['body'] = t('validation.body_missing');
        } elseif (str_contains($cleanBody, ' alt=""')) {
            // Review finding 5: every image needs a real alt text (NFR-03).
            $errors['body'] = t('validation.img_alt_missing');
        }
        if ($errors === []) {
            $savedId = $repo->save($status, $cleanBody, $publishedUtc, $existing);
            if ($status === PostRepository::PUBLISHED) {
                redirect(url('post.php', ['id' => $savedId]), 303);
            }
            redirect(url('admin/edit.php', ['id' => $savedId, 'saved' => '1']), 303);
        }
    }
}

// ---- View --------------------------------------------------------------------
$allowedTags = implode(', ', array_map(static fn (string $tag): string => '<' . $tag . '>', Sanitizer::TAGS));
$isPublished = $existing !== null && $existing['status'] === PostRepository::PUBLISHED;
$previewUtc = DateFormatter::fromInputValue($publishedInput) ?? utc_now();

page_header([
    'title' => $confirmDelete ? t('edit.delete_heading') : t($existing !== null ? 'edit.title_edit' : 'edit.title_new'),
    'description' => t('edit.description'),
    'admin' => true,
    'logged_in' => true,
    'active' => $existing === null ? 'new' : '',
]);

if ($confirmDelete):
    ?>
    <div class="narrow">
      <h1><?= e(t('edit.delete_heading')) ?></h1>
      <?php if (isset($errors['form'])): ?>
        <p class="notice notice-error" role="alert"><?= e($errors['form']) ?></p>
      <?php endif; ?>
      <p><?= e(t('edit.delete_text', ['title' => DateFormatter::postLine((string) $existing['published_at'])])) ?></p>
      <form method="post" action="<?= e(url('admin/edit.php')) ?>" class="form-actions">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <button type="submit" class="btn btn-danger"><?= e(t('edit.delete_confirm')) ?></button>
        <a class="btn btn-secondary" href="<?= e(url('admin/edit.php', ['id' => (int) $id])) ?>"><?= e(t('edit.cancel')) ?></a>
      </form>
    </div>
    <?php
    page_footer(['scripts' => []]);
    exit;
endif;
?>
<h1><?= e(t($existing !== null ? 'edit.title_edit' : 'edit.title_new')) ?></h1>

<?php if (($_GET['saved'] ?? '') === '1' && $errors === []): ?>
  <p class="notice notice-ok" role="status"><?= e(t('edit.saved_draft')) ?></p>
<?php endif; ?>
<?php if ($existing !== null): ?>
  <p><span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e(t('edit.status_now', ['status' => t('status.' . ($isPublished ? 'published' : 'draft'))])) ?></span></p>
<?php endif; ?>

<?= error_summary($errors, t('edit.errors_heading')) ?>

<div class="editor-layout">
  <form id="post-form" class="form editor-form" method="post" action="<?= e(url('admin/edit.php')) ?>" novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="save">
    <?php if ($existing !== null): ?>
      <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php endif; ?>

    <div class="field">
      <label for="published_at"><?= e(t('edit.published_at')) ?></label>
      <input type="datetime-local" id="published_at" name="published_at" step="60" required
             value="<?= e($publishedInput) ?>"<?= field_aria($errors, 'published_at') ?>>
      <?= field_error($errors, 'published_at') ?>
    </div>

    <div class="field">
      <label for="body"><?= e(t('edit.body')) ?></label>
      <p class="hint" id="body-help"><?= e(t('edit.allowed_help', ['tags' => $allowedTags])) ?></p>
      <textarea id="body" name="body" rows="18" class="code" spellcheck="true"<?= field_aria($errors, 'body', 'body-help') ?>><?= e($body) ?></textarea>
      <?= field_error($errors, 'body') ?>
    </div>

    <div class="form-actions">
      <button type="submit" name="status" value="<?= PostRepository::DRAFT ?>" class="btn btn-secondary"><?= e(t('edit.save_draft')) ?></button>
      <button type="submit" name="status" value="<?= PostRepository::PUBLISHED ?>" class="btn"><?= e(t('edit.publish')) ?></button>
      <?php if ($existing !== null): ?>
        <a class="danger-link" href="<?= e(url('admin/edit.php', ['id' => (int) $id, 'delete' => '1'])) ?>"><?= e(t('edit.delete')) ?></a>
      <?php endif; ?>
    </div>
  </form>

  <section class="preview" aria-labelledby="preview-heading">
    <h2 id="preview-heading"><?= e(t('edit.preview')) ?></h2>
    <p class="hint"><?= e(t('edit.preview_note')) ?></p>
    <div class="post-card preview-card">
      <p class="post-date post-date-heading" id="preview-date"><?= e(DateFormatter::postLine($previewUtc)) ?></p>
      <div class="post-body" id="preview-body"><?= Sanitizer::clean($body) ?></div>
      <p class="hint" id="preview-empty"<?= $body !== '' ? ' hidden' : '' ?>><?= e(t('edit.preview_empty')) ?></p>
    </div>
  </section>
</div>

<script type="application/json" id="sanitizer-rules"><?= json_for_html(Sanitizer::rules()) ?></script>
<script type="application/json" id="date-config"><?= json_for_html(DateFormatter::config()) ?></script>
<?php
page_footer(['scripts' => ['editor.js']]);
