<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/publishing.php';
$siteGuide = publicDocumentPath('delvalle-site-guide', 'pdfs/delvalle.pdf');
$pageTitle = 'Del Valle Observing Site - Tri-Valley Stargazers';
$pageId = 'm_sites';
include __DIR__ . '/includes/templates/header.php';
?>
<h1 class="title">Del Valle Observing Site</h1>
<p>Use the approved site guide to obtain a permit, plan your visit, or request the latest notification procedure as a current permit holder.</p>
<ul>
<li><a href="<?= e($siteGuide) ?>#page=1">How to obtain a permit</a></li>
<li><a href="<?= e($siteGuide) ?>#page=2">Helpful site information</a></li>
<li><a href="<?= e($siteGuide) ?>#page=4">How current permit holders can request the notification procedure</a></li>
</ul>
<p><a href="<?= e($siteGuide) ?>">Open or download the complete Del Valle site guide (PDF)</a>.</p>
<object data="<?= e($siteGuide) ?>" type="application/pdf" width="100%" height="1050" title="Del Valle site guide">
<p><a href="<?= e($siteGuide) ?>">Open the site guide in your PDF reader</a>.</p>
</object>
<?php include __DIR__ . '/includes/templates/footer.php'; ?>
