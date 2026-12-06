<?php
/**
 * Not found (FR-12): used directly by Apache (ErrorDocument), by router.php and by render_404().
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

http_response_code(404);

page_header([
    'title' => t('notfound.title'),
    'description' => t('notfound.description'),
    'noindex' => true,
]);
?>
<section class="page-text notfound">
  <h1><?= e(t('notfound.heading')) ?></h1>
  <p><?= e(t('notfound.text')) ?></p>
  <p><a class="btn" href="<?= e(url()) ?>"><?= e(t('notfound.home')) ?></a></p>
</section>
<?php
page_footer();
