<?php
/**
 * Contact (FR-10, AC-08): e-mail address and a form (name, e-mail, message) with a CSRF token
 * and a hidden trap field for simple spam bots. Messages are saved for the owner; no e-mail is sent.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

start_session(); // needed for the CSRF token, before any output

$values = ['name' => '', 'email' => '', 'message' => ''];
$errors = [];
$sent = ($_GET['sent'] ?? '') === '1';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values['name'] = trim((string) preg_replace('/\p{Cc}/u', '', post_string('name')));
    $values['email'] = trim(post_string('email'));
    // Normalise line breaks and drop control characters except tab and newline.
    $message = str_replace(["\r\n", "\r"], "\n", post_string('message'));
    $values['message'] = trim((string) preg_replace('/[^\P{Cc}\t\n]/u', '', $message));

    if (!Csrf::verifyRequest()) {
        $errors['form'] = t('error.csrf');
    } elseif (post_string('website') !== '') {
        // Trap field filled in: a bot. Pretend success, save nothing.
        redirect(url('contact.php', ['sent' => '1']), 303);
    } else {
        $errors = MessageRepository::validate($values['name'], $values['email'], $values['message']);
        if ($errors === []) {
            (new MessageRepository(db()))->create($values['name'], $values['email'], $values['message']);
            redirect(url('contact.php', ['sent' => '1']), 303);
        }
    }
}

page_header([
    'title' => t('contact.title'),
    'description' => t('contact.description'),
    'active' => 'contact',
]);
?>
<div class="page-text contact-page">
  <h1><?= e(t('contact.heading')) ?></h1>
  <p><?= e(t('contact.intro')) ?> <a href="mailto:<?= e(OWNER_EMAIL) ?>"><?= e(OWNER_EMAIL) ?></a></p>

  <?php if ($sent): ?>
    <div class="notice notice-ok" role="status">
      <h2><?= e(t('contact.thanks_heading')) ?></h2>
      <p><?= e(t('contact.thanks')) ?></p>
      <p><a href="<?= e(url('contact.php')) ?>"><?= e(t('contact.send_another')) ?></a></p>
    </div>
  <?php else: ?>
    <p><?= e(t('contact.or_form')) ?></p>

    <?= error_summary($errors, t('contact.errors_heading')) ?>

    <form class="form" method="post" action="<?= e(url('contact.php')) ?>" novalidate>
      <?= Csrf::field() ?>

      <div class="field">
        <label for="name"><?= e(t('contact.name')) ?></label>
        <input type="text" id="name" name="name" maxlength="100" autocomplete="name" required
               value="<?= e($values['name']) ?>"<?= field_aria($errors, 'name') ?>>
        <?= field_error($errors, 'name') ?>
      </div>

      <div class="field">
        <label for="email"><?= e(t('contact.email')) ?></label>
        <input type="email" id="email" name="email" maxlength="254" autocomplete="email" required
               value="<?= e($values['email']) ?>"<?= field_aria($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </div>

      <div class="field">
        <label for="message"><?= e(t('contact.message')) ?></label>
        <p class="hint" id="message-hint"><?= e(t('contact.message_hint')) ?></p>
        <textarea id="message" name="message" rows="8" minlength="10" maxlength="2000" required<?= field_aria($errors, 'message', 'message-hint') ?>><?= e($values['message']) ?></textarea>
        <?= field_error($errors, 'message') ?>
      </div>

      <div class="hp" aria-hidden="true">
        <label for="website"><?= e(t('contact.trap')) ?></label>
        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" value="">
      </div>

      <button type="submit" class="btn btn-wide"><?= e(t('contact.send')) ?></button>
    </form>

    <p class="small"><?= e(t('contact.privacy_note')) ?> <a href="<?= e(url('privacy.php')) ?>"><?= e(t('contact.privacy_link')) ?></a></p>
  <?php endif; ?>
</div>
<?php
page_footer();
