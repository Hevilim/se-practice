<?php
/**
 * Shared header (NFR-07). Called through page_header($page) — see inc/helpers.php for the $page keys.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

/** @var array<string, mixed> $page */
$isAdmin = !empty($page['admin']);
$loggedIn = !empty($page['logged_in']);
$siteName = t($isAdmin ? 'site.admin_name' : 'site.name');
$brandSuffix = $isAdmin ? trim(substr($siteName, strlen(t('site.name')))) : ''; // " · Admin" part
$pageTitle = (string) ($page['title'] ?? '');
$fullTitle = $pageTitle !== '' ? $pageTitle . ' · ' . $siteName : $siteName;
$active = (string) ($page['active'] ?? '');
$current = static fn (string $key): string => $key === $active ? ' aria-current="page"' : '';
?><!DOCTYPE html>
<html lang="<?= e(lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e((string) ($page['description'] ?? '')) ?>">
<?php if ($isAdmin || !empty($page['noindex'])): ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(url('assets/fonts/Onest.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('assets/fonts/Unbounded.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
<script src="<?= e(asset('nav.js')) ?>"></script>
</head>
<body class="<?= $isAdmin ? 'is-admin' : 'is-public' ?>">
<a class="skip-link" href="#main"><?= e(t('skip_link')) ?></a>
<header class="site-header">
  <div class="wrap header-inner">
    <?php /* The logo always opens the public home page (also in the admin area; Dashboard is in the admin menu). */ ?>
    <?php /* "Karim's blog" opens the public site; in the admin area "· Admin" next to it is only a label. */ ?>
    <div class="brand">
      <a class="brand-site" href="<?= e(url()) ?>"><?= e(t('site.name')) ?></a><?php if ($brandSuffix !== ''): ?><span class="brand-sep" aria-hidden="true"> · </span><span class="brand-admin"><?= e(ltrim($brandSuffix, '· ')) ?></span><?php endif; ?>
    </div>

    <?php $currentLabel = I18n::LABELS[lang()]; ?>
    <nav class="lang-switch" aria-label="<?= e(t('lang.switch_label')) ?>">
      <?php /* A dropdown that works without JavaScript; the list shows only the other languages. */ ?>
      <details class="lang-menu">
        <summary><span lang="<?= e(lang()) ?>"><?= e($currentLabel['short']) ?></span><span class="visually-hidden"> (<?= e($currentLabel['name']) ?>)</span><svg class="lang-chevron" aria-hidden="true" focusable="false" width="10" height="6" viewBox="0 0 10 6"><path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></summary>
        <ul class="lang-list">
          <?php foreach (I18n::LABELS as $code => $label): ?>
            <?php if ($code === lang()) { continue; } ?>
            <li><a href="<?= e(lang_switch_url($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"><?= e($label['short']) ?><span class="visually-hidden"> (<?= e($label['name']) ?>)</span></a></li>
          <?php endforeach; ?>
        </ul>
      </details>
    </nav>

    <?php if ($isAdmin && $loggedIn): ?>
      <?php /* Log out sits right of the language switch, outside the menu, so it is always one tap away. */ ?>
      <form class="logout-form" method="post" action="<?= e(url('admin/logout.php')) ?>">
        <?= Csrf::field() ?>
        <button type="submit" class="btn btn-small btn-logout"><?= e(t('admin.logout')) ?></button>
      </form>
    <?php endif; ?>

    <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="site-nav">
      <span class="menu-icon" aria-hidden="true"></span>
      <span class="visually-hidden"><?= e(t('nav.menu')) ?></span>
    </button>

    <nav id="site-nav" class="site-nav" aria-label="<?= e(t($isAdmin ? 'admin.nav_label' : 'nav.label')) ?>">
      <ul>
        <?php if (!$isAdmin): ?>
          <li><a href="<?= e(url()) ?>"<?= $current('blog') ?>><?= e(t('nav.blog')) ?></a></li>
          <li><a href="<?= e(url('gallery.php')) ?>"<?= $current('gallery') ?>><?= e(t('nav.gallery')) ?></a></li>
          <li><a href="<?= e(url('about.php')) ?>"<?= $current('about') ?>><?= e(t('nav.about')) ?></a></li>
          <li><a href="<?= e(url('contact.php')) ?>"<?= $current('contact') ?>><?= e(t('nav.contact')) ?></a></li>
        <?php else: ?>
          <?php if ($loggedIn): ?>
            <li><a href="<?= e(url('admin/edit.php')) ?>"<?= $current('new') ?>><?= e(t('admin.new_post')) ?></a></li>
            <li><a href="<?= e(url('admin/photos.php')) ?>"<?= $current('photos') ?>><?= e(t('admin.photos')) ?></a></li>
            <li><a href="<?= e(url('admin/messages.php')) ?>"<?= $current('messages') ?>><?= e(t('dash.messages')) ?></a></li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>
<main id="main" class="wrap main" tabindex="-1">
