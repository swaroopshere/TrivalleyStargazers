<?php
/**
 * TVS Calendar Sync API
 *
 * Fetches events from groups.io calendar and stores in database cache.
 * Can be called via cron job or manually from admin panel.
 *
 * This replaces the Node.js build-calendar.js script.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/calendar_data.php';

/**
 * Main sync function
 */
function syncGroupsIoCalendar(): array {
    try {
        $authoritative = true;
        try { $events = fetchGroupsIoEvents(); }
        catch (RuntimeException $e) { $authoritative = false; $events = readLocalCalendarData(); }

        // Store events in database
        $count = storeEvents($events, $authoritative);

        return ['success' => true, 'count' => $count, 'warning' => $authoritative ? '' : 'The live calendar is unavailable. Loaded the last published calendar snapshot.'];
    } catch (Exception $e) {
        error_log('Calendar sync failed: ' . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage(), 'count' => 0];
    }
}

/**
 * Fetch events from groups.io API
 */
function fetchGroupsIoEvents(): array {
    $today = new DateTimeImmutable('now', new DateTimeZone('America/Los_Angeles'));
    $query = http_build_query(['start'=>$today->format('Y-m-d').'T00:00:00.000Z',
        'end'=>((int)$today->format('Y')+2).'-01-01T23:59:59.999Z','rsvponly'=>'false','timeZone'=>'local']);
    $url = 'https://groups.io/g/trivalleystargazers/fetchevents?'.$query;
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,
            CURLOPT_USERAGENT=>'TVS-CalendarSync/1.0 (+https://www.trivalleystargazers.org/)',
            CURLOPT_HTTPHEADER=>['X-Requested-With: XMLHttpRequest','Accept: application/json']]);
        $response=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
        if($response===false || $status!==200)throw new RuntimeException('Public calendar unavailable (HTTP '.$status.')');
    } else {
        $context = stream_context_create(['http'=>['timeout'=>30,'header'=>"X-Requested-With: XMLHttpRequest\r\nAccept: application/json\r\nUser-Agent: TVS-CalendarSync/1.0\r\n"]]);
        $response = @file_get_contents($url,false,$context);
        if ($response === false) throw new RuntimeException('Public calendar unavailable');
    }
    $entries = json_decode($response,true);
    if (!is_array($entries) || !array_is_list($entries)) throw new RuntimeException('Invalid public calendar response');
    return parseGroupsPublicCalendarData($entries);
}

/**
 * Read from local calendar-data.json file (fallback)
 */
function readLocalCalendarData(): array {
    $filePath = ROOT_PATH . '/calendar-data.json';

    if (!file_exists($filePath)) {
        return [];
    }

    $content = file_get_contents($filePath);
    $data = json_decode($content, true);

    if (!is_array($data)) {
        return [];
    }

    return parsePublishedCalendarData($data);
}

/**
 * Store events in database
 */
function storeEvents(array $events, bool $authoritative = false): int {
    $pdo = db()->getConnection();
    $pdo->beginTransaction();
    try {
    $count = 0;

    foreach ($events as $event) {
        if (empty($event['event_date'])) {
            continue;
        }

        // Check if event exists
        $existing = dbQueryOne(
            "SELECT id FROM calendar_cache WHERE event_id = ?",
            [$event['event_id']]
        );

        if ($existing) {
            // Update existing
            dbExecute(
                "UPDATE calendar_cache SET
                 title = ?, event_date = ?, event_time = ?,
                 description = ?, location = ?, fetched_at = NOW()
                 WHERE id = ?",
                [
                    $event['title'],
                    $event['event_date'],
                    $event['event_time'],
                    $event['description'],
                    $event['location'],
                    $existing['id']
                ]
            );
        } else {
            // Insert new
            dbInsert(
                "INSERT INTO calendar_cache (event_id, title, event_date, event_time, description, location)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $event['event_id'],
                    $event['title'],
                    $event['event_date'],
                    $event['event_time'],
                    $event['description'],
                    $event['location']
                ]
            );
        }

        $count++;
    }

    // Clean up old events (more than 1 year old)
    dbExecute("DELETE FROM calendar_cache WHERE event_date < DATE_SUB(CURDATE(), INTERVAL 1 YEAR)");

    if ($authoritative) {
        $ids=array_column($events,'event_id');
        $sql="DELETE FROM calendar_cache WHERE event_id LIKE 'groupsio-public-%' AND event_date>=? AND event_date<?";
        $params=[date('Y-m-d'),((int)date('Y')+2).'-01-01'];
        if($ids){$sql.=' AND event_id NOT IN ('.implode(',',array_fill(0,count($ids),'?')).')';$params=array_merge($params,$ids);}
        dbExecute($sql,$params);
    }
    $pdo->commit();
    return $count;
    } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
}

// If called directly from command line or as API
if (php_sapi_name() === 'cli' || !defined('INCLUDED_FROM_ADMIN')) {
    define('INCLUDED_FROM_ADMIN', false);

    // CLI access always allowed
    if (php_sapi_name() === 'cli') {
        $result = syncGroupsIoCalendar();
        if ($result['success']) {
            echo "Sync complete. {$result['count']} events updated.\n";
        } else {
            echo "Sync failed: {$result['error']}\n";
            exit(1);
        }
    } else {
        // Web access requires authentication
        require_once __DIR__ . '/../includes/auth.php';

        header('Content-Type: application/json');

        // Check if user is authenticated
        if (!auth()->isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }

        // Rate limiting: only allow sync once per 5 minutes
        if (isset($_SESSION['last_calendar_sync']) &&
            (time() - $_SESSION['last_calendar_sync']) < 300) {
            http_response_code(429);
            echo json_encode(['success' => false, 'error' => 'Too many requests. Please wait 5 minutes.']);
            exit;
        }

        require_once __DIR__ . '/../includes/publishing.php';
        requirePublisher();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405); header('Allow: POST'); echo json_encode(['success'=>false,'error'=>'POST required']); exit;
        }
        requireCSRF();
        $_SESSION['last_calendar_sync'] = time();
        $result = syncGroupsIoCalendar();
        echo json_encode($result);
    }
}
