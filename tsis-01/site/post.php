<?php
/**
 * One post (FR-03). Drafts and unknown ids show the 404 page (FR-07, FR-12).
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

$idParam = $_GET['id'] ?? '';
$id = is_string($idParam) && ctype_digit($idParam) ? (int) $idParam : 0;
$post = $id > 0 ? (new PostRepository(db()))->findPublished($id) : null;
if ($post === null) {
    render_404();
}

$version = PostRepository::version($post, lang());
$description = excerpt(Sanitizer::clean($version['body']));

page_header([
    'title' => $version['title'] !== '' ? $version['title'] : DateFormatter::postLine((string) $post['published_at']),
    'description' => $description !== '' ? $description : t('post.description'),
    'active' => 'blog',
]);
?>
<p class="back-link"><a href="<?= e(url()) ?>"><?= e(t('post.back')) ?></a></p>
<div class="single">
  <?php render_post($post, true); ?>
</div>
<p class="back-link"><a href="<?= e(url()) ?>"><?= e(t('post.back')) ?></a></p>
<?php
page_footer();
