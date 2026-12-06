<?php
/**
 * Owner login (FR-06, NFR-05, AC-07): password_verify against the hash in config.php,
 * CSRF token, 5 wrong passwords per IP → blocked for 15 minutes, new session id at login.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/bootstrap.php';

start_session();
send_no_store();

$auth = Auth::fromConfig();
if ($auth->check()) {
    redirect(url('admin/'));
}

$error = null;
$notice = null;
if (($_GET['expired'] ?? '') === '1' || session_expired()) {
    $notice = t('login.expired');
} elseif (($_GET['logged_out'] ?? '') === '1') {
    $notice = t('login.logged_out');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $notice = null;
    if (!Csrf::verifyRequest()) {
        $error = t('error.csrf');
    } else {
        $result = $auth->attempt(post_string('password'), client_ip());
        switch ($result['status']) {
            case Auth::OK:
                redirect(url('admin/'), 303);
                break;
            case Auth::BLOCKED:
                $error = t('login.blocked', ['minutes' => $result['minutes']]);
                break;
            case Auth::NOT_CONFIGURED:
                $error = t('login.not_configured');
                break;
            default:
                $error = t('login.wrong');
        }
    }
}

page_header([
    'title' => t('login.title'),
    'description' => t('login.description'),
    'admin' => true,
    'logged_in' => false,
]);
?>
<div class="narrow">
  <h1><?= e(t('login.heading')) ?></h1>

  <?php if ($notice !== null): ?>
    <p class="notice" role="status"><?= e($notice) ?></p>
  <?php endif; ?>
  <?php if ($error !== null): ?>
    <p class="notice notice-error" role="alert" id="login-error"><?= e($error) ?></p>
  <?php endif; ?>

  <form class="form" method="post" action="<?= e(url('admin/login.php')) ?>">
    <?= Csrf::field() ?>
    <div class="field">
      <label for="password"><?= e(t('login.password')) ?></label>
      <input type="password" id="password" name="password" autocomplete="current-password" required autofocus
             <?= $error !== null ? 'aria-invalid="true" aria-describedby="login-error"' : '' ?>>
    </div>
    <button type="submit" class="btn btn-wide"><?= e(t('login.submit')) ?></button>
  </form>
</div>
<?php
page_footer();
