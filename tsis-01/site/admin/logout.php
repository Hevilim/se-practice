<?php
/**
 * Log out (FR-06, AC-12). Only a POST with a valid CSRF token logs out;
 * a plain GET shows a small confirmation form.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/bootstrap.php';

$auth = Auth::fromConfig();
$auth->requireLogin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && Csrf::verifyRequest()) {
    $auth->logout();
    redirect(url('admin/login.php', ['logged_out' => '1']), 303);
}

page_header([
    'title' => t('logout.title'),
    'description' => t('dash.description'),
    'admin' => true,
    'logged_in' => true,
]);
?>
<div class="narrow">
  <h1><?= e(t('logout.heading')) ?></h1>
  <form method="post" action="<?= e(url('admin/logout.php')) ?>">
    <?= Csrf::field() ?>
    <button type="submit" class="btn"><?= e(t('logout.submit')) ?></button>
    <a class="btn btn-secondary" href="<?= e(url('admin/')) ?>"><?= e(t('edit.cancel')) ?></a>
  </form>
</div>
<?php
page_footer();
