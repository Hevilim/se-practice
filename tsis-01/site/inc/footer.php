<?php
/**
 * Shared footer (NFR-07). Called through page_footer($page).
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

/** @var array<string, mixed> $page */
$year = (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->format('Y');
?>
</main>
<footer class="site-footer">
  <div class="wrap footer-inner">
    <a href="<?= e(url('privacy.php')) ?>"<?= ($page['active'] ?? '') === 'privacy' ? ' aria-current="page"' : '' ?>><?= e(t('footer.privacy')) ?></a>
    <p><?= e(t('footer.copyright', ['year' => $year])) ?></p>
  </div>
</footer>
<?php foreach ((array) ($page['scripts'] ?? []) as $script): ?>
<script src="<?= e(asset((string) $script)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
