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

$fieldOrder = ['name', 'email', 'message'];
$invalid = static fn (string $field): string => isset($errors[$field])
    ? ' aria-invalid="true" aria-describedby="' . $field . '-error' . ($field === 'message' ? ' message-hint' : '') . '"'
    : ($field === 'message' ? ' aria-describedby="message-hint"' : '');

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

    <?php if ($errors !== []): ?>
      <div class="error-summary" role="alert" tabindex="-1" id="error-summary">
        <h2><?= e(t('contact.errors_heading')) ?></h2>
        <ul>
          <?php if (isset($errors['form'])): ?>
            <li><?= e($errors['form']) ?></li>
          <?php endif; ?>
          <?php foreach ($fieldOrder as $field): ?>
            <?php if (isset($errors[$field])): ?>
              <li><a href="#<?= e($field) ?>"><?= e($errors[$field]) ?></a></li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form class="form" method="post" action="<?= e(url('contact.php')) ?>" novalidate>
      <?= Csrf::field() ?>

      <div class="field">
        <label for="name"><?= e(t('contact.name')) ?></label>
        <input type="text" id="name" name="name" maxlength="100" autocomplete="name" required
               value="<?= e($values['name']) ?>"<?= $invalid('name') ?>>
        <?php if (isset($errors['name'])): ?>
          <p class="field-error" id="name-error"><?= e($errors['name']) ?></p>
        <?php endif; ?>
      </div>

      <div class="field">
        <label for="email"><?= e(t('contact.email')) ?></label>
        <input type="email" id="email" name="email" maxlength="254" autocomplete="email" required
               value="<?= e($values['email']) ?>"<?= $invalid('email') ?>>
        <?php if (isset($errors['email'])): ?>
          <p class="field-error" id="email-error"><?= e($errors['email']) ?></p>
        <?php endif; ?>
      </div>

      <div class="field">
        <label for="message"><?= e(t('contact.message')) ?></label>
        <p class="hint" id="message-hint"><?= e(t('contact.message_hint')) ?></p>
        <textarea id="message" name="message" rows="8" minlength="10" maxlength="2000" required<?= $invalid('message') ?>><?= e($values['message']) ?></textarea>
        <?php if (isset($errors['message'])): ?>
          <p class="field-error" id="message-error"><?= e($errors['message']) ?></p>
        <?php endif; ?>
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
