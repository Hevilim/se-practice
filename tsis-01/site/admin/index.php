<?php
/**
 * Admin dashboard: all posts (drafts too) and contact messages (FR-07, FR-10, AC-11).
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/bootstrap.php';

$auth = Auth::fromConfig();
$auth->requireLogin(); // AC-06: before anything else, also for POST

$posts = new PostRepository(db());
$messages = new MessageRepository(db());

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Csrf::verifyRequest()) {
        http_response_code(400);
        $flashError = t('error.csrf');
    } elseif (post_string('action') === 'delete_message' && ctype_digit(post_string('id'))) {
        $messages->delete((int) post_string('id'));
        redirect(url('admin/', ['done' => 'msg_deleted']), 303);
    }
}

$auth->purgeOld();
$flashes = ['saved' => 'dash.saved', 'deleted' => 'dash.deleted', 'msg_deleted' => 'dash.msg_deleted'];
$done = is_string($_GET['done'] ?? null) ? $_GET['done'] : '';
$flash = isset($flashes[$done]) ? t($flashes[$done]) : null;
$allPosts = $posts->listAll();
$allMessages = $messages->listAll();

page_header([
    'title' => t('dash.title'),
    'description' => t('dash.description'),
    'admin' => true,
    'logged_in' => true,
    'active' => 'dashboard',
]);
?>
<h1><?= e(t('dash.title')) ?></h1>

<?php if ($flash !== null): ?>
  <p class="notice notice-ok" role="status"><?= e($flash) ?></p>
<?php endif; ?>
<?php if (isset($flashError)): ?>
  <p class="notice notice-error" role="alert"><?= e($flashError) ?></p>
<?php endif; ?>

<section aria-labelledby="posts-heading" class="admin-section">
  <div class="section-head">
    <h2 id="posts-heading"><?= e(t('dash.posts')) ?> (<?= count($allPosts) ?>)</h2>
    <a class="btn" href="<?= e(url('admin/edit.php')) ?>"><?= e(t('admin.new_post')) ?></a>
  </div>

  <?php if ($allPosts === []): ?>
    <p><?= e(t('dash.no_posts')) ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th scope="col"><?= e(t('dash.col_title')) ?></th>
            <th scope="col"><?= e(t('dash.col_status')) ?></th>
            <th scope="col"><?= e(t('dash.col_date')) ?></th>
            <th scope="col"><?= e(t('dash.col_languages')) ?></th>
            <th scope="col"><?= e(t('dash.col_actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($allPosts as $post): ?>
            <?php
            $id = (int) $post['id'];
            $version = PostRepository::version($post, lang());
            $isPublished = $post['status'] === PostRepository::PUBLISHED;
            ?>
            <tr>
              <td lang="<?= e($version['lang']) ?>"><?= e($version['title'] !== '' ? $version['title'] : t('dash.untitled')) ?></td>
              <td><span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e(t($isPublished ? 'status.published' : 'status.draft')) ?></span></td>
              <td><?= e(DateFormatter::postLine((string) $post['published_at'])) ?></td>
              <td><?= e(strtoupper(implode(' ', $version['available']))) ?></td>
              <td class="actions">
                <a href="<?= e(url('admin/edit.php', ['id' => $id])) ?>"><?= e(t('dash.edit')) ?></a>
                <?php if ($isPublished): ?>
                  <a href="<?= e(url('post.php', ['id' => $id])) ?>"><?= e(t('dash.view')) ?></a>
                <?php endif; ?>
                <a href="<?= e(url('admin/edit.php', ['id' => $id, 'delete' => '1'])) ?>"><?= e(t('dash.delete')) ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section aria-labelledby="messages-heading" class="admin-section">
  <h2 id="messages-heading"><?= e(t('dash.messages')) ?> (<?= count($allMessages) ?>)</h2>

  <?php if ($allMessages === []): ?>
    <p><?= e(t('dash.no_messages')) ?></p>
  <?php endif; ?>

  <?php foreach ($allMessages as $message): ?>
    <article class="message-card" aria-labelledby="msg-<?= (int) $message['id'] ?>">
      <p class="post-date"><?= e(DateFormatter::postLine((string) $message['created_at'])) ?></p>
      <h3 id="msg-<?= (int) $message['id'] ?>">
        <?= e(t('dash.msg_from')) ?>: <?= e($message['name']) ?>
        &lt;<a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>&gt;
      </h3>
      <?php /* AC-11: always plain text, never HTML */ ?>
      <p class="message-text"><?= e($message['body']) ?></p>
      <form method="post" action="<?= e(url('admin/')) ?>" data-confirm="<?= e(t('dash.msg_delete_confirm')) ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="delete_message">
        <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
        <button type="submit" class="btn btn-danger btn-small"><?= e(t('dash.delete')) ?></button>
      </form>
    </article>
  <?php endforeach; ?>
</section>
<?php
page_footer();
