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
<div class="login-page">
  <div class="login-card">
    <div class="login-icon" aria-hidden="true">
      <svg width="26" height="26" viewBox="0 0 24 24" focusable="false"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
    </div>
    <h1><?= e(t('login.heading')) ?></h1>

    <?php if ($notice !== null): ?>
      <p class="notice" role="status"><?= e($notice) ?></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
      <p class="notice notice-error" role="alert" id="login-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form class="form login-form" method="post" action="<?= e(url('admin/login.php')) ?>">
      <?= Csrf::field() ?>
      <div class="field">
        <label for="password"><?= e(t('login.password')) ?></label>
        <div class="password-wrap">
          <input type="password" id="password" name="password" autocomplete="current-password" required autofocus
                 <?= $error !== null ? 'aria-invalid="true" aria-describedby="login-error"' : '' ?>>
          <?php /* Shown by nav.js; without JavaScript the field works as a plain password field. */ ?>
          <button type="button" class="password-toggle" hidden aria-controls="password" aria-pressed="false"
                  data-show="<?= e(t('login.show')) ?>" data-hide="<?= e(t('login.hide')) ?>" aria-label="<?= e(t('login.show')) ?>">
            <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
            <svg class="eye-closed" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 3l18 18M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.9 0 3.5-.6 4.9-1.4M9.9 9.9a3 3 0 0 0 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="btn login-submit"><?= e(t('login.submit')) ?></button>
    </form>
  </div>
</div>
<?php
page_footer();
