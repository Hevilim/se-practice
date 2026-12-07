<?php
/**
 * Contact messages (FR-10, AC-08, AC-11): every message as plain text, newest first. The check boxes on the
 * right and "Delete" remove the ticked messages, like the post and photo lists.
 *   POST action=delete_many   Auth → CSRF → MessageRepository → redirect
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/bootstrap.php';

$auth = Auth::fromConfig();
$auth->requireLogin(); // AC-06: before anything else, also for POST

$messages = new MessageRepository(db());

$flashError = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Csrf::verifyRequest()) {
        http_response_code(400);
        $flashError = t('error.csrf');
    } elseif (post_string('action') === 'delete_many') {
        $ids = $_POST['ids'] ?? [];
        $ids = is_array($ids) ? array_values(array_unique(array_map('intval', array_filter($ids, static fn ($v): bool => is_string($v) && ctype_digit($v))))) : [];
        foreach ($ids as $deleteId) {
            if ($deleteId > 0) {
                $messages->delete($deleteId);
            }
        }
        redirect(url('admin/messages.php', ['done' => 'deleted_many', 'n' => count($ids)]), 303);
    }
}

$flash = ($_GET['done'] ?? '') === 'deleted_many' ? t('messages.deleted_many', ['n' => (int) ($_GET['n'] ?? 0)]) : null;
$allMessages = $messages->listAll();

page_header([
    'title' => t('dash.messages'),
    'description' => t('messages.description'),
    'admin' => true,
    'logged_in' => true,
    'active' => 'messages',
]);
?>
<form id="bulk-delete" method="post" action="<?= e(url('admin/messages.php')) ?>" data-confirm="<?= e(t('messages.delete_confirm')) ?>">
  <?= Csrf::field() ?>
  <input type="hidden" name="action" value="delete_many">
  <div class="section-head list-head">
    <h1><?= e(t('dash.messages')) ?> (<?= count($allMessages) ?>)</h1>
    <?php if ($allMessages !== []): ?>
      <div class="list-tools">
        <label class="row-check select-all"><input type="checkbox" id="select-all"><span><?= e(t('edit.select_all')) ?></span></label>
        <button type="submit" class="btn btn-danger btn-small" id="delete-selected"><?= e(t('edit.delete_selected')) ?></button>
      </div>
    <?php endif; ?>
  </div>
</form>

<?php if ($flash !== null): ?>
  <p class="notice notice-ok" role="status" data-toast><?= e($flash) ?></p>
<?php endif; ?>
<?php if ($flashError !== null): ?>
  <p class="notice notice-error" role="alert"><?= e($flashError) ?></p>
<?php endif; ?>

<?php if ($allMessages === []): ?>
  <p><?= e(t('dash.no_messages')) ?></p>
<?php endif; ?>

<?php foreach ($allMessages as $message): ?>
  <?php $mid = (int) $message['id']; ?>
  <article class="message-card message-row" aria-labelledby="msg-<?= $mid ?>">
    <div class="message-main">
      <p class="post-date"><?= e(DateFormatter::postLine((string) $message['created_at'])) ?></p>
      <h2 class="message-from" id="msg-<?= $mid ?>">
        <?= e(t('dash.msg_from')) ?>: <?= e($message['name']) ?>
        &lt;<a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>&gt;
      </h2>
      <?php /* AC-11: always plain text, never HTML */ ?>
      <p class="message-text"><?= e($message['body']) ?></p>
    </div>
    <label class="row-check">
      <span class="visually-hidden"><?= e(t('messages.select', ['name' => (string) $message['name']])) ?></span>
      <input type="checkbox" name="ids[]" value="<?= $mid ?>" form="bulk-delete">
    </label>
  </article>
<?php endforeach; ?>
<?php
page_footer();
