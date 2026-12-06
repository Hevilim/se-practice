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
<link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
<script src="<?= e(asset('nav.js')) ?>"></script>
</head>
<body class="<?= $isAdmin ? 'is-admin' : 'is-public' ?>">
<a class="skip-link" href="#main"><?= e(t('skip_link')) ?></a>
<header class="site-header">
  <div class="wrap header-inner">
    <a class="brand" href="<?= e(url($isAdmin && $loggedIn ? 'admin/' : '')) ?>"><?= e(t('site.name')) ?><?php if ($brandSuffix !== ''): ?><span class="brand-suffix"> <?= e($brandSuffix) ?></span><?php endif; ?></a>

    <nav class="lang-switch" aria-label="<?= e(t('lang.switch_label')) ?>">
      <ul>
        <?php foreach (I18n::LABELS as $code => $label): ?>
          <li><a href="<?= e(lang_switch_url($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"<?= $code === lang() ? ' aria-current="true"' : '' ?>><?= e($label['short']) ?><span class="visually-hidden"> (<?= e($label['name']) ?>)</span></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="site-nav">
      <span class="menu-icon" aria-hidden="true"></span>
      <span class="visually-hidden"><?= e(t('nav.menu')) ?></span>
    </button>

    <nav id="site-nav" class="site-nav" aria-label="<?= e(t($isAdmin ? 'admin.nav_label' : 'nav.label')) ?>">
      <ul>
        <?php if (!$isAdmin): ?>
          <li><a href="<?= e(url()) ?>"<?= $current('blog') ?>><?= e(t('nav.blog')) ?></a></li>
          <li><a href="<?= e(url('about.php')) ?>"<?= $current('about') ?>><?= e(t('nav.about')) ?></a></li>
          <li><a href="<?= e(url('contact.php')) ?>"<?= $current('contact') ?>><?= e(t('nav.contact')) ?></a></li>
        <?php else: ?>
          <?php if ($loggedIn): ?>
            <li><a href="<?= e(url('admin/')) ?>"<?= $current('dashboard') ?>><?= e(t('admin.dashboard')) ?></a></li>
            <li><a href="<?= e(url('admin/edit.php')) ?>"<?= $current('new') ?>><?= e(t('admin.new_post')) ?></a></li>
          <?php endif; ?>
          <li><a href="<?= e(url()) ?>"><?= e(t('admin.view_site')) ?></a></li>
          <?php if ($loggedIn): ?>
            <li>
              <form class="inline-form" method="post" action="<?= e(url('admin/logout.php')) ?>">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-small"><?= e(t('admin.logout')) ?></button>
              </form>
            </li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>
<main id="main" class="wrap main" tabindex="-1">
