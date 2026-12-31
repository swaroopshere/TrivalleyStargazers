<?php
/**
 * TVS All Events Page
 *
 * Embedded Google Calendar showing club events
 * Converted from allEvents.shtml
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';
$upcoming = getAllUpcomingEvents(100);

$pageTitle = 'Tri-Valley Stargazers Events';
$pageId = 'm_resources';

include __DIR__ . '/includes/templates/header.php';
?>

<h1 class="title">Club Events Calendar</h1>

<p>Upcoming star parties and outreach events are listed below. School outreach listings coordinate TVS volunteers; follow the calendar's participation instructions.</p>
<p>For the complete club calendar and meeting access details, visit the <a href="https://groups.io/g/trivalleystargazers/calendar" target="_blank" rel="noopener">TVS calendar</a>. All times below are Pacific time.</p>
<?php if ($upcoming): ?>
<ul class="events-list">
<?php foreach ($upcoming as $event): ?>
<li class="event-item">
 <div class="event-details">
  <strong><?= e($event['title']) ?></strong>
  <p><?= formatDate($event['event_date'], 'l, F j, Y') ?><?php if ($event['event_time']): ?> at <?= formatTime($event['event_time']) ?><?php endif; ?></p>
  <p><?= e($event['location']) ?></p>
  <?php if (!empty($event['description'])): ?><p><?= nl2br(e($event['description'])) ?></p><?php endif; ?>
 </div>
</li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<p>No upcoming public star parties or outreach events are currently listed.</p>
<?php endif; ?>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
