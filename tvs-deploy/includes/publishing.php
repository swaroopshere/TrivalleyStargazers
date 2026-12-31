<?php
/** Public publishing helpers; uploaded files always receive a server-chosen PDF suffix. */
function requirePublisher(): void {
    requireAuth();
    if (!auth()->hasRole(ROLE_PUBLISHER)) {
        http_response_code(403); echo 'Publishing permission required.'; exit;
    }
}

function storePublishedPdf(array $file, string $destination, ?callable $move = null): bool {
    if (strtolower(pathinfo($destination, PATHINFO_EXTENSION)) !== 'pdf') return false;
    $directory = dirname($destination);
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) return false;
    $temporary = tempnam($directory, '.tvs-upload-');
    if ($temporary === false) return false;
    try {
        $move = $move ?? 'move_uploaded_file';
        if (!$move($file['tmp_name'], $temporary)) return false;
        chmod($temporary, 0644);
        return rename($temporary, $destination);
    } finally {
        if (is_file($temporary)) unlink($temporary);
    }
}

function publicDocumentPath(string $type, string $fallback): string {
    static $cache = [];
    if (isset($cache[$type])) return $cache[$type];
    try { $row = dbQueryOne('SELECT file_path FROM official_documents WHERE doc_type=? AND is_active=1', [$type]); }
    catch (Throwable $e) { error_log('Public document lookup unavailable'); return $fallback; }
    $path = $row['file_path'] ?? '';
    if (preg_match('~^(?:pdfs|documents)/[A-Za-z0-9_ .-]+\.pdf$~', $path)
        && strpos($path, '..') === false && stripos($path, 'delvallenotify') === false) return $cache[$type] = $path;
    return $fallback;
}

function setPublishedCurrentNewsletter(PDO $pdo, int $id, string $root): void {
    $pdo->beginTransaction();
    try {
        $sql = 'SELECT * FROM newsletters WHERE id=?';
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') $sql .= ' FOR UPDATE';
        $stmt = $pdo->prepare($sql); $stmt->execute([$id]); $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !publishedNewsletterFile($root, $row['file_path'])) throw new RuntimeException('Select an existing published newsletter.');
        $pdo->exec('UPDATE newsletters SET is_current=0 WHERE is_current=1');
        $stmt = $pdo->prepare('UPDATE newsletters SET is_current=1 WHERE id=?'); $stmt->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
