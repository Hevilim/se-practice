<?php
/**
 * Post editor (FR-07, FR-08, FR-09, AC-04, AC-05, AC-10) — see design/sequence-publish.puml.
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

const TITLE_MAX = 200;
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

// ---- Form values -------------------------------------------------------------
$values = [
    'published_at' => $existing !== null
        ? DateFormatter::toInputValue((string) $existing['published_at'])
        : DateFormatter::nowInputValue(),
];
foreach (I18n::LANGS as $code) {
    $values['title_' . $code] = (string) ($existing['title_' . $code] ?? '');
    $values['body_' . $code] = (string) ($existing['body_' . $code] ?? '');
}

// ---- Save --------------------------------------------------------------------
if ($isPost && $action === 'save') {
    $values['published_at'] = trim(post_string('published_at'));
    foreach (I18n::LANGS as $code) {
        $values['title_' . $code] = trim((string) preg_replace('/\p{Cc}/u', '', post_string('title_' . $code)));
        $values['body_' . $code] = trim(str_replace(["\r\n", "\r"], "\n", post_string('body_' . $code)));
    }
    $status = post_string('status') === PostRepository::PUBLISHED ? PostRepository::PUBLISHED : PostRepository::DRAFT;

    if (!Csrf::verifyRequest()) {
        $errors['form'] = t('error.csrf');
    } else {
        $publishedUtc = DateFormatter::fromInputValue($values['published_at']);
        if ($publishedUtc === null) {
            $errors['published_at'] = t('validation.date_invalid');
        }

        $data = ['status' => $status, 'published_at' => $publishedUtc];
        $anyLanguage = false;
        foreach (I18n::LANGS as $code) {
            $name = t('lang.name.' . $code);
            $title = $values['title_' . $code];
            $body = $values['body_' . $code];
            $data['title_' . $code] = '';
            $data['body_' . $code] = '';

            if (strlen($body) > BODY_MAX_BYTES) {
                $errors['body_' . $code] = t('validation.body_too_long', ['lang' => $name]);
                $anyLanguage = true;
                continue;
            }
            $cleanBody = Sanitizer::clean($body); // FR-08: clean before saving
            $hasTitle = $title !== '';
            $hasBody = trim(strip_tags($cleanBody, ['img'])) !== '';
            if (!$hasTitle && !$hasBody) {
                continue; // this language version is simply not written
            }
            $anyLanguage = true;
            // The title is optional: a post can be only the date line and the text, like a diary.
            if ($hasTitle && str_length($title) > TITLE_MAX) {
                $errors['title_' . $code] = t('validation.title_too_long', ['lang' => $name]);
            }
            if (str_contains($cleanBody, ' alt=""')) {
                // Review finding 5: every image needs a real alt text (NFR-03).
                $errors['body_' . $code] = t('validation.img_alt_missing', ['lang' => $name]);
            }
            if (!$hasBody) {
                $errors['body_' . $code] = t('validation.body_missing', ['lang' => $name]);
            }
            $data['title_' . $code] = $title;
            $data['body_' . $code] = $cleanBody;
        }
        if (!$anyLanguage) {
            $errors['post'] = t('validation.post_empty');
        }

        if ($errors === []) {
            $savedId = $repo->save($data, $id);
            if ($status === PostRepository::PUBLISHED) {
                redirect(url('post.php', ['id' => $savedId]), 303);
            }
            redirect(url('admin/edit.php', ['id' => $savedId, 'saved' => '1']), 303);
        }
    }
}

// ---- View --------------------------------------------------------------------
$activeLang = lang();
foreach (I18n::LANGS as $code) {
    if (isset($errors['title_' . $code]) || isset($errors['body_' . $code])) {
        $activeLang = $code;
        break;
    }
}
$fieldError = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>' : '';
};
$describedBy = static function (string $field, string $extra = '') use ($errors): string {
    $ids = trim($extra . (isset($errors[$field]) ? ' ' . $field . '-error' : ''));
    $attr = $ids !== '' ? ' aria-describedby="' . e($ids) . '"' : '';
    return $attr . (isset($errors[$field]) ? ' aria-invalid="true"' : '');
};
$allowedTags = implode(', ', array_map(static fn (string $tag): string => '<' . $tag . '>', Sanitizer::TAGS));
$previewUtc = DateFormatter::fromInputValue($values['published_at']);

page_header([
    'title' => $confirmDelete ? t('edit.delete_heading') : t($existing !== null ? 'edit.title_edit' : 'edit.title_new'),
    'description' => t('edit.description'),
    'admin' => true,
    'logged_in' => true,
    'active' => $existing === null ? 'new' : '',
]);

if ($confirmDelete):
    $version = PostRepository::version($existing, lang());
    ?>
    <div class="narrow">
      <h1><?= e(t('edit.delete_heading')) ?></h1>
      <?php if (isset($errors['form'])): ?>
        <p class="notice notice-error" role="alert"><?= e($errors['form']) ?></p>
      <?php endif; ?>
      <p><?= e(t('edit.delete_text', ['title' => $version['title'] !== '' ? $version['title'] : t('dash.untitled')])) ?></p>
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
  <p><span class="badge <?= $existing['status'] === PostRepository::PUBLISHED ? 'badge-published' : 'badge-draft' ?>"><?= e(t('edit.status_now', ['status' => t('status.' . ($existing['status'] === PostRepository::PUBLISHED ? 'published' : 'draft'))])) ?></span></p>
<?php endif; ?>

<?php if ($errors !== []): ?>
  <div class="error-summary" role="alert" tabindex="-1" id="error-summary">
    <h2><?= e(t('edit.errors_heading')) ?></h2>
    <ul>
      <?php foreach ($errors as $field => $message): ?>
        <?php if ($field === 'form'): ?>
          <li><?= e($message) ?></li>
        <?php else: ?>
          <li><a href="#<?= e($field === 'post' ? 'title_' . $activeLang : $field) ?>"><?= e($message) ?></a></li>
        <?php endif; ?>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="editor-layout">
  <form id="post-form" class="form editor-form" method="post" action="<?= e(url('admin/edit.php')) ?>"
        data-active-lang="<?= e($activeLang) ?>" novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="save">
    <?php if ($existing !== null): ?>
      <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php endif; ?>

    <div class="field">
      <label for="published_at"><?= e(t('edit.published_at')) ?></label>
      <input type="datetime-local" id="published_at" name="published_at" step="60" required
             value="<?= e($values['published_at']) ?>"<?= $describedBy('published_at') ?>>
      <?= $fieldError('published_at') ?>
    </div>

    <div class="lang-tabs" role="tablist" aria-label="<?= e(t('edit.lang_tabs')) ?>" hidden>
      <?php foreach (I18n::LANGS as $code): ?>
        <button type="button" class="tab" role="tab" id="tab-<?= e($code) ?>" data-lang="<?= e($code) ?>"
                aria-controls="panel-<?= e($code) ?>" aria-selected="false" tabindex="-1"><?= e(I18n::LABELS[$code]['short']) ?><span class="visually-hidden"> (<?= e(I18n::LABELS[$code]['name']) ?>)</span></button>
      <?php endforeach; ?>
    </div>

    <?php foreach (I18n::LANGS as $code): ?>
      <?php $langName = I18n::LABELS[$code]['name']; ?>
      <div class="lang-panel" id="panel-<?= e($code) ?>" data-lang="<?= e($code) ?>">
        <fieldset>
          <legend><?= e($langName) ?></legend>
          <div class="field">
            <label for="title_<?= e($code) ?>"><?= e(t('edit.post_title', ['lang' => $langName])) ?></label>
            <input type="text" id="title_<?= e($code) ?>" name="title_<?= e($code) ?>" maxlength="<?= TITLE_MAX ?>"
                   lang="<?= e($code) ?>" value="<?= e($values['title_' . $code]) ?>"<?= $describedBy('title_' . $code) ?>>
            <?= $fieldError('title_' . $code) ?>
          </div>
          <div class="field">
            <label for="body_<?= e($code) ?>"><?= e(t('edit.body', ['lang' => $langName])) ?></label>
            <p class="hint" id="body-help-<?= e($code) ?>"><?= e(t('edit.allowed_help', ['tags' => $allowedTags])) ?></p>
            <textarea id="body_<?= e($code) ?>" name="body_<?= e($code) ?>" rows="16" class="code" lang="<?= e($code) ?>"
                      spellcheck="true"<?= $describedBy('body_' . $code, 'body-help-' . $code) ?>><?= e($values['body_' . $code]) ?></textarea>
            <?= $fieldError('body_' . $code) ?>
          </div>
        </fieldset>
      </div>
    <?php endforeach; ?>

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
      <p class="post-date" id="preview-date"><?= $previewUtc !== null ? e(DateFormatter::postLine($previewUtc)) : '' ?></p>
      <h3 class="post-title" id="preview-title" lang="<?= e($activeLang) ?>"><?= e($values['title_' . $activeLang]) ?></h3>
      <div class="post-body" id="preview-body" lang="<?= e($activeLang) ?>"><?= Sanitizer::clean($values['body_' . $activeLang]) ?></div>
      <p class="hint" id="preview-empty"<?= ($values['title_' . $activeLang] !== '' || $values['body_' . $activeLang] !== '') ? ' hidden' : '' ?>><?= e(t('edit.preview_empty')) ?></p>
    </div>
  </section>
</div>

<script type="application/json" id="sanitizer-rules"><?= json_for_html(Sanitizer::rules()) ?></script>
<script type="application/json" id="date-config"><?= json_for_html(DateFormatter::config()) ?></script>
<?php
page_footer(['scripts' => ['editor.js']]);
