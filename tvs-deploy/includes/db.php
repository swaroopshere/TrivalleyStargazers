<?php
/**
 * TVS Database Connection
 *
 * MySQL database wrapper with connection management
 */

require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            throw new Exception('Database connection failed');
        }
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO {
        return $this->pdo;
    }

    /**
     * Execute a query and return all results
     */
    public function query(string $sql, array $params = []): array {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Execute a query and return a single row
     */
    public function queryOne(string $sql, array $params = []): ?array {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Execute an INSERT/UPDATE/DELETE and return affected rows
     */
    public function execute(string $sql, array $params = []): int {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Insert a row and return the last insert ID
     */
    public function insert(string $sql, array $params = []): int {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Begin a transaction
     */
    public function beginTransaction(): bool {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit a transaction
     */
    public function commit(): bool {
        return $this->pdo->commit();
    }

    /**
     * Rollback a transaction
     */
    public function rollback(): bool {
        return $this->pdo->rollBack();
    }
}

// Helper functions for quick database access

function db(): Database {
    return Database::getInstance();
}

function dbQuery(string $sql, array $params = []): array {
    return db()->query($sql, $params);
}

function dbQueryOne(string $sql, array $params = []): ?array {
    return db()->queryOne($sql, $params);
}

function dbExecute(string $sql, array $params = []): int {
    return db()->execute($sql, $params);
}

function dbInsert(string $sql, array $params = []): int {
    return db()->insert($sql, $params);
}

/**
 * Get the current public meeting
 */
function getCurrentPublicMeeting(): ?array {
    $meeting = dbQueryOne(
        "SELECT * FROM meetings WHERE meeting_type = 'public' AND is_active = 1
         AND meeting_date >= CURDATE() ORDER BY meeting_date ASC LIMIT 1"
    );
    if ($meeting) return $meeting;
    $calendar = dbQueryOne("SELECT * FROM calendar_cache WHERE event_date >= CURDATE()
        AND title LIKE '%Club Meeting%' ORDER BY event_date ASC,event_time ASC LIMIT 1");
    if (!$calendar) return null;
    return ['id'=>null,'meeting_type'=>'public','meeting_date'=>$calendar['event_date'],
        'meeting_time'=>$calendar['event_time'],'location'=>$calendar['location'],'location_address'=>'',
        'description'=>$calendar['description'],'meeting_format'=>stripos($calendar['location'] ?? '', 'zoom') !== false ? 'zoom' : 'hybrid',
        'presentation_topic'=>'','presenter_name'=>'','presenter_title'=>'','presentation_abstract'=>'','presenter_bio'=>''];
}

/**
 * Get the current board meeting
 */
function getCurrentBoardMeeting(): ?array {
    return dbQueryOne(
        "SELECT * FROM meetings WHERE meeting_type = 'board' AND is_active = 1
         AND meeting_date >= CURDATE() ORDER BY meeting_date ASC LIMIT 1"
    );
}

/**
 * Get visible events by type
 */
function getVisibleEvents(string $type): array {
    return dbQuery(
        "SELECT * FROM events WHERE event_type = ? AND is_visible = 1
         AND event_date >= CURDATE() ORDER BY event_date ASC",
        [$type]
    );
}

/**
 * Get upcoming calendar events
 */
function getUpcomingEvents(int $limit = 10): array {
    return dbQuery(
        "SELECT * FROM calendar_cache WHERE event_date >= CURDATE()
         ORDER BY event_date ASC LIMIT ?",
        [$limit]
    );
}

/**
 * Get the current newsletter
 */
function getCurrentNewsletter(): ?array {
    return dbQueryOne(
        "SELECT * FROM newsletters WHERE is_current = 1 LIMIT 1"
    );
}

/**
 * Get newsletters by year
 */
function getNewslettersByYear(int $year): array {
    return dbQuery(
        "SELECT * FROM newsletters WHERE year = ? ORDER BY month DESC",
        [$year]
    );
}

/**
 * Get all newsletter years
 */
function getNewsletterYears(): array {
    return dbQuery(
        "SELECT DISTINCT year FROM newsletters ORDER BY year DESC"
    );
}

/**
 * Get all upcoming events chronologically (meetings, star parties, etc.)
 */
function getAllUpcomingEvents(int $limit = 15, ?DateTimeImmutable $now = null): array {
    $events = [];
    $zone = new DateTimeZone('America/Los_Angeles');
    $now = ($now ?? new DateTimeImmutable('now', $zone))->setTimezone($zone);
    $today = $now->format('Y-m-d');
    // Club and board meetings have separate announcement cards.

    // Get H2O events (star parties)
    $h2oEvents = dbQuery(
        "SELECT 'h2o' as event_type, 'H2O Star Party' as title, event_date,
                '17:00:00' as event_time, 'Hidden Hill Observatory' as location, title as description
         FROM events
         WHERE event_type = 'h2o' AND is_visible = 1 AND event_date >= ?
         ORDER BY event_date ASC LIMIT 5",
        [$today]
    );
    $events = array_merge($events, $h2oEvents);

    // Get Tesla Vineyard events
    $teslaEvents = dbQuery(
        "SELECT 'tesla' as event_type, 'Tesla Vineyard Party' as title, event_date,
                '20:00:00' as event_time, 'Tesla Vintners' as location, title as description
         FROM events
         WHERE event_type = 'tesla' AND is_visible = 1 AND event_date >= ?
         ORDER BY event_date ASC LIMIT 5",
        [$today]
    );
    $events = array_merge($events, $teslaEvents);

    // Include all public calendar events, preserving their actual start times.
    $starParties = dbQuery(
        "SELECT 'calendar' as event_type, title, event_date,
                event_time, location, description
         FROM calendar_cache
         WHERE event_date >= ?
         ORDER BY event_date ASC, event_time ASC",
        [$today]
    );
    foreach ($starParties as $event) {
        // Avoid duplicates when an organizer has also entered the event manually.
        $duplicate = false;
        foreach ($events as $published) {
            if ($published['event_date'] === $event['event_date']
                && $published['title'] === $event['title']) {
                $duplicate = true; break;
            }
        }
        if (!$duplicate) $events[] = $event;
    }

    $events = array_values(array_filter($events, function ($event) use ($now, $zone, $today) {
        if (preg_match('/\b(?:club|board) meeting\b/i', $event['title'])) return false;
        if (empty($event['event_time'])) return $event['event_date'] >= $today;
        try { $start = new DateTimeImmutable($event['event_date'].' '.$event['event_time'], $zone); }
        catch (Exception $e) { return false; }
        return $start >= $now;
    }));

    // Sort all events by date
    usort($events, function($a, $b) {
        return strcmp($a['event_date'].' '.($a['event_time'] ?? ''), $b['event_date'].' '.($b['event_time'] ?? ''));
    });

    // Return limited results
    return array_slice($events, 0, $limit);
}

/**
 * Get active contacts by category, ordered by sort_order
 */
function getContacts(string $category): array {
    return dbQuery(
        "SELECT * FROM contacts WHERE category = ? AND is_active = 1 ORDER BY sort_order ASC",
        [$category]
    );
}

/**
 * Get a single contact by ID (used by admin)
 */
function getContactById(int $id): ?array {
    return dbQueryOne("SELECT * FROM contacts WHERE id = ?", [$id]);
}

/**
 * Log an audit event
 */
function logAudit(int $userId, string $action, string $tableName = '', int $recordId = 0, string $oldValue = '', string $newValue = ''): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    dbInsert(
        "INSERT INTO audit_log (user_id, action, table_name, record_id, old_value, new_value, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$userId, $action, $tableName, $recordId, $oldValue, $newValue, $ip]
    );
}
