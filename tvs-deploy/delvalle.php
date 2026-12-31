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
<p>The East Bay Regional Park District permits TVS members with a valid, TVS-issued permit to use the designated Del Valle observing area for astronomy after public hours. Club membership alone does not grant this access.</p>
<h2 class="subtitle">Permit requirements</h2>
<ul>
<li>You must be an adult TVS member in good standing, with annual dues paid. Minors may attend as guests under the permit rules.</li>
<li>Arrange the mandatory site orientation with the <a href="mailto:delvalle@trivalleystargazers.org">TVS Del Valle Coordinator</a>. Bring government-issued photo identification showing your date of birth.</li>
<li>At orientation, review, sign and date the User Agreement and provide your contact number. The coordinator co-signs it and emails your permit and supporting documents.</li>
<li>Carry an electronic or paper copy of your permit whenever you use the site. Your permit expires if your annual TVS membership lapses.</li>
<li>Follow the permit's rules and notification procedure on every visit. Do not use the site when a Red Flag Warning applies to Del Valle Regional Park.</li>
</ul>
<p>Current permit holders who need the latest notification procedure should <a href="mailto:delvalle@trivalleystargazers.org">email the TVS Del Valle Coordinator</a>. The coordinator checks current membership and the permit on file before emailing the information.</p>
<h2 class="subtitle">Approved site guide</h2>
<p>The complete approved guide contains the permit instructions, site rules, maps, and clickable section and contact links.</p>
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
