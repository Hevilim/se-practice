<?php
/**
 * The list of all posts (drafts too) under the editor in admin/edit.php.
 * A click on a post opens it in the editor; the checkbox on the right ticks it for "Delete selected"
 * (the checkboxes belong to the form #bulk-delete). $currentId marks the post open in the editor.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

/** @var array<int, array<string, mixed>> $allPosts */
$currentId = isset($currentId) ? (int) $currentId : 0;
?>
<?php if ($allPosts === []): ?>
  <p><?= e(t('dash.no_posts')) ?></p>
<?php else: ?>
  <ul class="post-list">
    <?php foreach ($allPosts as $post): ?>
      <?php
      $postId = (int) $post['id'];
      $isPublished = $post['status'] === PostRepository::PUBLISHED;
      $date = DateFormatter::postLine((string) $post['published_at']);
      ?>
      <li class="post-row<?= $postId === $currentId ? ' is-current' : '' ?>">
        <a class="post-row-main" href="<?= e(url('admin/edit.php', ['id' => $postId])) ?>"<?= $postId === $currentId ? ' aria-current="page"' : '' ?>>
          <span class="post-row-head">
            <span class="post-row-date"><?= e($date) ?></span>
            <span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e(t($isPublished ? 'status.published' : 'status.draft')) ?></span>
          </span>
          <span class="post-row-text"><?= e(excerpt(Sanitizer::clean((string) $post['body']), 140)) ?></span>
        </a>
        <label class="row-check">
          <span class="visually-hidden"><?= e(t('edit.select_post', ['date' => $date])) ?></span>
          <input type="checkbox" name="ids[]" value="<?= $postId ?>" form="bulk-delete">
        </label>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
