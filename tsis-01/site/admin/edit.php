<?php
/**
 * Post editor (FR-07, FR-08, AC-04, AC-05, AC-10) — see design/sequence-publish.puml.
 * A post is one HTML text, written in any language and shown as written, with no title.
 * The date and time field is filled with "now" for a new post; the owner can change it.
 *   GET  edit.php              new post
 *   GET  edit.php?id=N         edit post N
 *   GET  edit.php?id=N&delete=1  confirmation page before deleting
 *   POST action=save           Auth → CSRF → Sanitizer → PostRepository → redirect
 *   POST action=delete         Auth → CSRF → delete → back to edit.php
 *   POST action=delete_many    Auth → CSRF → delete the ticked posts → back to edit.php
 * Layout: the preview on the left, the HTML text on the right (help in a pop-up), then the date and the
 * buttons; under them the list of all posts (inc/admin-post-list.php): a click on a post opens it here.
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

// ---- Delete the posts ticked in the list under the editor -------------------------
if ($isPost && $action === 'delete_many') {
    $ids = $_POST['ids'] ?? [];
    $ids = is_array($ids) ? array_values(array_unique(array_map('intval', array_filter($ids, static fn ($v): bool => is_string($v) && ctype_digit($v))))) : [];
    if (!Csrf::verifyRequest()) {
        http_response_code(400);
        $errors['form'] = t('error.csrf');
    } else {
        foreach ($ids as $deleteId) {
            if ($deleteId > 0) {
                $repo->delete($deleteId);
            }
        }
        redirect(url('admin/edit.php', ['done' => 'deleted_many', 'n' => count($ids)]), 303);
    }
}

// ---- Delete ------------------------------------------------------------------
$confirmDelete = $existing !== null && ($_GET['delete'] ?? '') === '1';
if ($isPost && $action === 'delete' && $existing !== null) {
    if (Csrf::verifyRequest()) {
        $repo->delete($id);
        redirect(url('admin/edit.php', ['done' => 'deleted']), 303);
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
                // Stay in the admin area: the editor shows a "published" toast (no jump to the public post page).
                redirect(url('admin/edit.php', ['id' => $savedId, 'saved' => 'published']), 303);
            }
            redirect(url('admin/edit.php', ['id' => $savedId, 'saved' => '1']), 303);
        }
    }
}

// ---- View --------------------------------------------------------------------
$isPublished = $existing !== null && $existing['status'] === PostRepository::PUBLISHED;
$previewUtc = DateFormatter::fromInputValue($publishedInput) ?? utc_now();

page_header([
    'title' => $confirmDelete ? t('edit.delete_heading') : t($existing !== null ? 'edit.title_edit' : 'edit.title_new'),
    'description' => t('edit.description'),
    'admin' => true,
    'logged_in' => true,
    'active' => 'new',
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
<?php /* Title on the left, the save buttons on the right (they belong to #post-form through form=""). */ ?>
<div class="editor-head">
  <h1><?= e(t($existing !== null ? 'edit.title_edit' : 'edit.title_new')) ?></h1>
  <div class="form-actions editor-actions">
    <button type="submit" form="post-form" name="status" value="<?= PostRepository::DRAFT ?>" class="btn btn-secondary"><?= e(t('edit.save_draft')) ?></button>
    <button type="submit" form="post-form" name="status" value="<?= PostRepository::PUBLISHED ?>" class="btn"><?= e(t('edit.publish')) ?></button>
    <?php if ($existing !== null): ?>
      <a class="danger-link" href="<?= e(url('admin/edit.php', ['id' => (int) $id, 'delete' => '1'])) ?>"><?= e(t('edit.delete')) ?></a>
    <?php endif; ?>
  </div>
</div>

<?php if (($_GET['done'] ?? '') === 'deleted'): ?>
  <p class="notice notice-ok" role="status" data-toast><?= e(t('dash.deleted')) ?></p>
<?php elseif (($_GET['done'] ?? '') === 'deleted_many'): ?>
  <p class="notice notice-ok" role="status" data-toast><?= e(t('edit.deleted_many', ['n' => (int) ($_GET['n'] ?? 0)])) ?></p>
<?php endif; ?>
<?php if (($_GET['saved'] ?? '') === 'published' && $errors === []): ?>
  <p class="notice notice-ok" role="status" data-toast><?= e(t('edit.published_ok')) ?></p>
<?php endif; ?>
<?php if (($_GET['saved'] ?? '') === '1' && $errors === []): ?>
  <p class="notice notice-ok" role="status" data-toast><?= e(t('edit.saved_draft')) ?></p>
<?php endif; ?>
<?php if ($existing !== null): ?>
  <p><span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e(t('edit.status_now', ['status' => t('status.' . ($isPublished ? 'published' : 'draft'))])) ?></span></p>
<?php endif; ?>

<?= error_summary($errors, t('edit.errors_heading')) ?>

<div class="editor-layout">
  <section class="preview" aria-labelledby="preview-heading">
    <h2 id="preview-heading"><?= e(t('edit.preview')) ?></h2>
    <div class="post-card preview-card">
      <p class="post-date post-date-heading" id="preview-date"><?= e(DateFormatter::postLine($previewUtc)) ?></p>
      <div class="post-body" id="preview-body"><?= Sanitizer::clean($body) ?></div>
      <p class="hint" id="preview-empty"<?= $body !== '' ? ' hidden' : '' ?>><?= e(t('edit.preview_empty')) ?></p>
    </div>
  </section>

  <form id="post-form" class="form editor-form" method="post" action="<?= e(url('admin/edit.php')) ?>" novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="save">
    <?php if ($existing !== null): ?>
      <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php endif; ?>

    <div class="label-row">
      <label for="body"><?= e(t('edit.body')) ?></label>
    </div>

    <?php /* The same box as the preview: the date and time on top (level with the date line there), then the text. */ ?>
    <div class="editor-card">
      <div class="date-row">
        <label for="published_at"><?= e(t('edit.date_label')) ?><span class="visually-hidden"> (<?= e(t('edit.time_zone')) ?>)</span></label>
        <input type="datetime-local" id="published_at" name="published_at" step="60" required
               value="<?= e($publishedInput) ?>"<?= field_aria($errors, 'published_at') ?>>
        <a class="help-link" href="#html-help" data-dialog="html-help"><?= e(t('edit.help_link')) ?></a>
      </div>
      <?= field_error($errors, 'published_at') ?>
      <textarea id="body" name="body" rows="3" class="code" spellcheck="true"<?= field_aria($errors, 'body') ?>><?= e($body) ?></textarea>
      <?= field_error($errors, 'body') ?>
    </div>

  </form>
</div>

<?php /* HTML help: a pop-up opened by the link above the text (nav.js); without JavaScript it is a section here. */ ?>
<dialog id="html-help" class="help-dialog" aria-label="<?= e(t('edit.help_link')) ?>">
  <button type="button" class="help-close" data-close aria-label="<?= e(t('edit.help_close')) ?>">
    <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 3l10 10M13 3 3 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
  </button>
  <?php
  // How each allowed tag is written: paired tags wrap text, single tags stand alone (Sanitizer::VOID_TAGS).
  $tagSample = static fn (string $tag): string => match ($tag) {
      'a' => '<a href="https://…">…</a>',
      'img' => '<img src="…" alt="…">',
      default => in_array($tag, Sanitizer::VOID_TAGS, true) ? '<' . $tag . '>' : '<' . $tag . '>…</' . $tag . '>',
  };
  $groups = [
      'edit.help_paired' => array_values(array_diff(Sanitizer::TAGS, Sanitizer::VOID_TAGS)),
      'edit.help_single' => Sanitizer::VOID_TAGS,
  ];
  ?>
  <?php foreach ($groups as $groupKey => $tags): ?>
    <h2><?= e(t($groupKey)) ?></h2>
    <dl class="tag-list">
      <?php foreach ($tags as $tag): ?>
        <dt><code><?= e($tagSample($tag)) ?></code></dt>
        <dd><?= e(t('tag.' . $tag)) ?></dd>
      <?php endforeach; ?>
    </dl>
  <?php endforeach; ?>
</dialog>

<?php
$allPosts = $repo->listAll();
$currentId = $existing !== null ? (int) $id : 0;
?>
<section aria-labelledby="all-posts-heading" class="admin-section all-posts">
  <form id="bulk-delete" method="post" action="<?= e(url('admin/edit.php')) ?>" data-confirm="<?= e(t('edit.delete_selected_confirm')) ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="delete_many">
    <div class="section-head list-head">
      <h2 id="all-posts-heading"><?= e(t('edit.all_posts')) ?> (<?= count($allPosts) ?>)</h2>
      <?php if ($allPosts !== []): ?>
        <div class="list-tools">
          <label class="row-check select-all"><input type="checkbox" id="select-all"><span><?= e(t('edit.select_all')) ?></span></label>
          <button type="submit" class="btn btn-danger btn-small" id="delete-selected"><?= e(t('edit.delete_selected')) ?></button>
        </div>
      <?php endif; ?>
    </div>
  </form>
  <?php require BLOG_ROOT . '/inc/admin-post-list.php'; ?>
</section>

<script type="application/json" id="sanitizer-rules"><?= json_for_html(Sanitizer::rules()) ?></script>
<script type="application/json" id="date-config"><?= json_for_html(DateFormatter::config()) ?></script>
<?php
page_footer(['scripts' => ['editor.js']]);
