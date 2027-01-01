<?php
/**
 * TVS Newsletter Page
 *
 * Displays the current newsletter and archive
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Newsletter - Tri-Valley Stargazers';
$pageId = 'm_newsletter';

// Include FTP-published issues as well as database-managed history.
require_once __DIR__ . '/includes/newsletter_archive.php';
$history = [];
foreach (getNewsletterYears() as $yearData) {
    $history = array_merge($history, getNewslettersByYear((int)$yearData['year']));
}
$archive = publishedNewsletterArchive($history, ROOT_PATH);
$currentNewsletter = publishedCurrentNewsletter(getCurrentNewsletter(), $archive, ROOT_PATH);
$years = array_map(function ($year) { return ['year' => $year]; }, array_keys($archive));

include __DIR__ . '/includes/templates/header.php';
?>

<div class="newsletter-page">
<header class="newsletter-intro">
    <div>
        <p class="newsletter-eyebrow">The Tri-Valley Stargazers newsletter</p>
        <h1>Prime Focus</h1>
        <p class="newsletter-intro-copy">Club news, observing notes, and stories from our astronomy community.</p>
    </div>
    <a class="newsletter-archive-jump" href="#newsletter-archive">Browse the archive <span aria-hidden="true">&darr;</span></a>
</header>

<?php if ($currentNewsletter): ?>
<section class="newsletter-current" aria-labelledby="current-issue-title">
    <div class="newsletter-issue-masthead">
        <div class="newsletter-issue-copy">
            <p class="newsletter-current-label"><span aria-hidden="true"></span>Current issue</p>
            <h2 id="current-issue-title"><?= getMonthName($currentNewsletter['month']) ?> <span><?= (int)$currentNewsletter['year'] ?></span></h2>
            <p>Fresh perspectives. Clear skies.</p>
        </div>
        <div class="newsletter-edition-art" aria-hidden="true">
            <span class="newsletter-orbit"></span>
            <span class="newsletter-edition-number"><?= sprintf('%02d', (int)$currentNewsletter['month']) ?></span>
            <span class="newsletter-edition-name">Prime Focus</span>
        </div>
    </div>
    <div class="newsletter-reader-caption">
        <span>Inside this issue</span>
        <p>Read, zoom, or save a copy using the viewer controls.</p>
    </div>
    <div class="newsletter-viewer">
        <object data="<?= e($currentNewsletter['file_path']) ?>"
                type="application/pdf"
                width="100%"
                height="800"
                title="Prime Focus &mdash; <?= getMonthName($currentNewsletter['month']) ?> <?= (int)$currentNewsletter['year'] ?>">
            <p class="newsletter-viewer-fallback">
                Your browser cannot display the newsletter here.
                <a href="<?= e($currentNewsletter['file_path']) ?>" target="_blank" rel="noopener">Open the issue in your PDF viewer</a>.
            </p>
        </object>
    </div>
</section>
<?php else: ?>
<p class="text-muted">No current newsletter available.</p>
<?php endif; ?>

<section class="newsletter-archive-section" id="newsletter-archive" aria-labelledby="archive-title">
    <div class="newsletter-archive-heading">
        <div>
            <p class="newsletter-eyebrow">From the archives</p>
            <h2 id="archive-title">Explore past issues</h2>
        </div>
        <span class="newsletter-archive-count"><?= array_sum(array_map('count', $archive)) ?> issues</span>
    </div>

    <p class="mb-6">
        Choose a year, then a month. Every issue opens in a new tab.
    </p>

    <div class="newsletter-archive">
        <?php foreach ($years as $yearData): ?>
            <?php
            $year = $yearData['year'];
            $newsletters = $archive[$year];
            ?>
            <details class="archive-year">
                <summary>
                    <?= $year ?> <span class="text-muted">(<?= count($newsletters) ?> issues)</span>
                </summary>
                <div class="archive-months">
                    <?php foreach ($newsletters as $nl): ?>
                        <a href="<?= e($nl['file_path']) ?>" target="_blank" rel="noopener" class="archive-month-link">
                            <?= getMonthName($nl['month']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
</section>

<section class="newsletter-contribute">
    <p>
        The newsletter is published monthly (except for August) and is available to members and non-members alike.
        If you would like to contribute an article, please contact the
        <span class="contact-link" data-user="editor" data-domain="trivalleystargazers.org">newsletter editor</span>.
    </p>
</section>

</div>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
