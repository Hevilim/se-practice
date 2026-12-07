<?php
/**
 * Home (FR-01): blog feed, newest first, and a short "about me" block.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

const POSTS_PER_PAGE = 10;

$pageParam = $_GET['page'] ?? '1';
$pageNo = is_string($pageParam) && ctype_digit($pageParam) ? max(1, (int) $pageParam) : 0;
if ($pageNo === 0) {
    render_404();
}

$repo = new PostRepository(db());
$total = $repo->countPublished();
$pages = max(1, (int) ceil($total / POSTS_PER_PAGE));
if ($pageNo > $pages) {
    render_404();
}
$posts = $repo->listPublished(POSTS_PER_PAGE, ($pageNo - 1) * POSTS_PER_PAGE);

page_header([
    'title' => $pageNo > 1 ? t('home.page_of', ['n' => $pageNo, 'total' => $pages]) : '',
    'description' => t('home.description'),
    'active' => 'blog',
]);
?>
<h1 class="visually-hidden"><?= e(t('site.name')) ?></h1>
<div class="layout-home">
  <?php /* About first: on phones it is shown before the posts (owner's wish); on desktop CSS puts it on the right. */ ?>
  <aside class="about-card" aria-labelledby="about-heading">
    <h2 id="about-heading"><?= e(t('aside.heading')) ?></h2>
    <?php /* The avatar: a 3:4 picture across almost the whole card, square corners, no frame; the name under it. */ ?>
    <?php $avatar = avatar_img('avatar-photo'); ?>
    <?php if ($avatar !== ''): ?>
      <?= $avatar ?>
      <p class="about-name"><?= e(t('person.name')) ?></p>
    <?php else: ?>
      <p class="about-name"><?= e(t('person.name')) ?></p>
    <?php endif; ?>
    <p><?= e(t('person.study')) ?><br><?= e(t('person.school')) ?></p>
    <h3 class="about-sub"><?= e(t('aside.interests')) ?></h3>
    <ul class="chips">
      <li class="chip"><?= e(t('interest.chess')) ?></li>
      <li class="chip"><?= e(t('interest.films')) ?></li>
      <li class="chip"><?= e(t('interest.music')) ?></li>
      <li class="chip"><?= e(t('interest.reading')) ?></li>
    </ul>
    <p><a href="<?= e(url('about.php')) ?>"><?= e(t('aside.more')) ?></a></p>
  </aside>
  <section class="feed" aria-labelledby="feed-heading">
    <h2 id="feed-heading" class="visually-hidden"><?= e(t('home.heading')) ?></h2>

    <?php if ($posts === []): ?>
      <p class="empty"><?= e(t('home.empty')) ?></p>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
      <?php render_post($post, false); ?>
    <?php endforeach; ?>

    <?php if ($pages > 1): ?>
      <nav class="pagination" aria-label="<?= e(t('home.pagination')) ?>">
        <?php if ($pageNo > 1): ?>
          <a href="<?= e(url('', $pageNo - 1 > 1 ? ['page' => $pageNo - 1] : [])) ?>" rel="prev"><?= e(t('home.newer')) ?></a>
        <?php else: ?>
          <span></span>
        <?php endif; ?>
        <span><?= e(t('home.page_of', ['n' => $pageNo, 'total' => $pages])) ?></span>
        <?php if ($pageNo < $pages): ?>
          <a href="<?= e(url('', ['page' => $pageNo + 1])) ?>" rel="next"><?= e(t('home.older')) ?></a>
        <?php else: ?>
          <span></span>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  </section>

</div>
<?php
page_footer();
