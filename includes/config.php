<?php
// ── Database ──────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // ← your MySQL username
define('DB_PASS', '');            // ← your MySQL password
define('DB_NAME', 'beauty_spot'); // ← your database name

// ── Site URL (fully auto-detected) ────────────────────────
// Works with ANY folder name including spaces, hyphens, etc.
// No need to hardcode anything here.
$_docRoot    = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$_thisDir    = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
$_folderPath = ltrim(str_replace($_docRoot, '', $_thisDir), '/');
$_scheme     = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host       = $_SERVER['HTTP_HOST'] ?? 'localhost';

define('SITE_URL',    rtrim($_scheme . '://' . $_host . '/' . $_folderPath, '/'));
define('SITE_NAME',   'Glowelle Beauty');
define('UPLOADS_URL', SITE_URL . '/uploads/');
define('UPLOADS_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);

date_default_timezone_set('Asia/Karachi');

// ── Session ───────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// ── Database connection ───────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if (!$pdo) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die('
            <div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:30px;
                        background:#fff0f3;border:2px solid #e8a0b8;border-radius:14px">
                <h2 style="color:#c4607e">&#9888; Database Connection Error</h2>
                <p>Could not connect to MySQL. Please check:</p>
                <ol style="line-height:2.2;margin:10px 0 0 20px">
                    <li>XAMPP → MySQL is <strong>Started</strong> (green)</li>
                    <li>You imported <code>database.sql</code> into phpMyAdmin</li>
                    <li>Database name in phpMyAdmin matches: <strong>beauty_spot</strong></li>
                    <li>Username is <strong>root</strong> and password is empty (default XAMPP)</li>
                </ol>
                <p style="margin-top:14px;padding:10px;background:#fdf0f5;border-radius:6px;
                           font-size:12px;color:#999;word-break:break-all">
                    Error: ' . htmlspecialchars($e->getMessage()) . '
                </p>
            </div>');
        }
    }
    return $pdo;
}

// ── Helpers ───────────────────────────────────────────────
function h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): void { header("Location: $url"); exit(); }
function isLoggedIn(): bool { return !empty($_SESSION['cust_id']); }
function requireLogin(): void {
    if (!isLoggedIn()) redirect(SITE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}
function formatPrice(float $p): string { return 'PKR ' . number_format($p, 0); }

function getCartCount(): int {
    $db  = getDB();
    $cid = $_SESSION['cust_id'] ?? null;
    $sid = session_id();
    if ($cid) {
        $s = $db->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE customer_id=?");
        $s->execute([$cid]);
    } else {
        $s = $db->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE session_id=?");
        $s->execute([$sid]);
    }
    return (int)$s->fetchColumn();
}

function getSetting(string $key, string $default = ''): string {
    static $c = [];
    if (!isset($c[$key])) {
        $s = getDB()->prepare("SELECT setting_value FROM settings WHERE setting_key=?");
        $s->execute([$key]);
        $c[$key] = (string)$s->fetchColumn();
    }
    return $c[$key] ?: $default;
}

function flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function showFlash(): void {
    if (empty($_SESSION['flash'])) return;
    ['type' => $t, 'msg' => $m] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $icons = ['success' => '✓', 'error' => '✗', 'info' => 'ℹ', 'warning' => '⚠'];
    echo "<div class='flash flash-$t'><span>" . ($icons[$t] ?? 'ℹ') . "</span>" . h($m) . "</div>";
}

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verifyCsrf(string $t): bool {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}
function generateOrderNumber(): string {
    return 'GLW-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}
function generateSlug(string $t): string {
    $t = strtolower(trim($t));
    $t = preg_replace('/[^a-z0-9\s-]/', '', $t);
    return trim(preg_replace('/[\s-]+/', '-', $t), '-');
}

function uploadImage(array $file, string $dir = 'products'): array {
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed))    return ['ok' => false, 'msg' => 'Invalid file type. Allowed: JPG, PNG, WEBP'];
    if ($file['size'] > 5 * 1024 * 1024) return ['ok' => false, 'msg' => 'File too large. Max 5MB allowed'];
    $fname = uniqid('img_') . '.' . $ext;
    $dest  = UPLOADS_PATH . $dir . DIRECTORY_SEPARATOR . $fname;
    if (!is_dir(UPLOADS_PATH . $dir)) mkdir(UPLOADS_PATH . $dir, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dest)) return ['ok' => true, 'filename' => $dir . '/' . $fname];
    return ['ok' => false, 'msg' => 'Upload failed — check folder permissions'];
}
