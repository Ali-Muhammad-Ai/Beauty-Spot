<?php
// ── Admin Bootstrap ───────────────────────────────────────
// Path layout:
//   <root>/admin/includes/init.php   ← this file (__DIR__)
//   <root>/includes/config.php       ← what we need
//
// dirname(__DIR__) = <root>/admin
// dirname(dirname(__DIR__)) = <root>
//
// Uses dirname() only — works on Windows, with folder spaces,
// with any folder name. Never uses realpath() or hardcoded paths.

$_rootDir    = dirname(dirname(__DIR__));          // two levels up from here → site root
$_configFile = $_rootDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'config.php';
// Normalize slashes for Windows
$_rootDir    = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $_rootDir);
$_configFile = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $_configFile);

if (!file_exists($_configFile)) {
    die('
    <div style="font-family:sans-serif;padding:30px;background:#fff0f3;
                border:2px solid #e8a0b8;border-radius:10px;max-width:640px;margin:40px auto">
        <h2 style="color:#c4607e">&#9888; config.php not found</h2>
        <p><strong>Looking for:</strong><br>
           <code style="word-break:break-all">' . htmlspecialchars($_configFile) . '</code></p>
        <hr style="border:none;border-top:1px solid #e8a0b8;margin:14px 0">
        <p><strong>Your folder must look like this:</strong></p>
        <pre style="background:#fdf0f5;padding:12px;border-radius:6px;font-size:13px;line-height:1.7">htdocs\
  beauty site\          (or any folder name)
    includes\
      config.php        &#8592; must be here
    admin\
      includes\
        init.php        &#8592; this file
    index.php</pre>
        <p style="color:#c0392b;font-size:13px">
            <strong>Common mistake:</strong> If you put the <code>admin</code> folder
            in the wrong place, this error appears. The <code>admin</code> folder must be
            <em>inside</em> your main site folder, not next to it.
        </p>
    </div>');
}

require_once $_configFile;

// ── Admin URL (built from the already-detected SITE_URL) ──
define('ADMIN_URL', SITE_URL . '/admin');

// ── Admin auth ─────────────────────────────────────────────
function isAdminLoggedIn(): bool {
    return !empty($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        redirect(ADMIN_URL . '/login.php');
    }
}

function adminName(): string {
    return $_SESSION['admin_name'] ?? 'Admin';
}

function adminInitials(): string {
    $name  = adminName();
    $parts = explode(' ', trim($name));
    return strtoupper(
        substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : '')
    );
}

// ── Admin flash ────────────────────────────────────────────
function aFlash(string $type, string $msg): void {
    $_SESSION['a_flash'] = ['type' => $type, 'msg' => $msg];
}

function aShowFlash(): void {
    if (empty($_SESSION['a_flash'])) return;
    ['type' => $t, 'msg' => $m] = $_SESSION['a_flash'];
    unset($_SESSION['a_flash']);
    $icons = ['success' => '✓', 'error' => '✗', 'warning' => '⚠', 'info' => 'ℹ'];
    echo "<div class='alert alert-$t'><span>" . ($icons[$t] ?? 'ℹ') . "</span>" . h($m) . "</div>";
}

// ── Pagination ─────────────────────────────────────────────
function paginate(int $total, int $perPage, int $page, string $baseUrl = ''): array {
    $pages  = max(1, (int) ceil($total / $perPage));
    $page   = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;
    return compact('pages', 'page', 'offset');
}

// ── Admin redirect ─────────────────────────────────────────
function aRedirect(string $path): void {
    redirect(ADMIN_URL . '/' . ltrim($path, '/'));
}

// ── CSV export ─────────────────────────────────────────────
function exportCSV(array $rows, string $filename, array $headers): void {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens correctly
    fputcsv($out, $headers);
    foreach ($rows as $row) fputcsv($out, array_values($row));
    fclose($out);
    exit;
}

// ── CSRF ───────────────────────────────────────────────────
function aCsrf(): string {
    if (empty($_SESSION['a_csrf'])) $_SESSION['a_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['a_csrf'];
}

function aVerifyCsrf(?string $t): bool {
    return !empty($_SESSION['a_csrf']) && $t !== null && hash_equals($_SESSION['a_csrf'], $t);
}

// ── Active nav helper ──────────────────────────────────────
function isActive(string $section): string {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return str_contains($uri, '/admin/' . $section) ? 'active' : '';
}
