<?php
/**
 * /admin/ opens the post page (admin/edit.php): the editor with the list of all posts under it.
 * Contact messages are on admin/messages.php, photos on admin/photos.php.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/bootstrap.php';

$auth = Auth::fromConfig();
$auth->requireLogin(); // AC-06: not logged in → login page
$auth->purgeOld();

redirect(url('admin/edit.php'));
