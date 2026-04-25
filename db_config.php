<?php
/**
 * URBLY — Database Configuration & Helpers
 * Place in: C:/xampp/htdocs/urbly/db_config.php
 * Import:   urbly_db.sql into phpMyAdmin first
 */

define('DB_HOST',   'localhost');
define('DB_USER',   'root');
define('DB_PASS',   '');
define('DB_NAME',   'urbly_db');
define('SITE_NAME', 'URBLY');
define('SITE_URL',  'http://localhost/urbly_updated');
define('CURRENCY',  '₹');
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('UPLOAD_URL',  SITE_URL . '/uploads/');

// ── Connection ─────────────────────────────────────────
$connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($connection->connect_error) {
    die('<div style="font-family:sans-serif;padding:2rem;color:red;">
        <h2>⚠️ Database Connection Failed</h2>
        <p>' . $connection->connect_error . '</p>
        <p>Check your <code>db_config.php</code> and make sure <b>urbly_db</b> is imported.</p>
    </div>');
}
$connection->set_charset('utf8mb4');
date_default_timezone_set('Asia/Kolkata');

// ── Session Timeout & Security ─────────────────────────
$SESSION_TIMEOUT = 300; // 300 seconds (5 minutes)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function check_session_timeout() {
    global $SESSION_TIMEOUT;
    if (isset($_SESSION['user_id'])) {
        $last = $_SESSION['last_activity'] ?? time();
        if ((time() - $last) > $SESSION_TIMEOUT) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . (strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../' : '') . 'login.php?msg=timeout');
            exit();
        }
        $_SESSION['last_activity'] = time();
    }
}

// ── Query Helpers ──────────────────────────────────────
function fetch_row($query, $types = '', $params = []) {
    global $connection;
    $stmt = $connection->prepare($query);
    if (!$stmt) return null;
    if ($types && $params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

function fetch_all($query, $types = '', $params = []) {
    global $connection;
    $stmt = $connection->prepare($query);
    if (!$stmt) return [];
    if ($types && $params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    $stmt->close();
    return $rows;
}

function run_query($query, $types = '', $params = []) {
    global $connection;
    $stmt = $connection->prepare($query);
    if (!$stmt) return false;
    if ($types && $params) $stmt->bind_param($types, ...$params);
    $ok = $stmt->execute();
    $id = $connection->insert_id;
    $stmt->close();
    return ['ok' => $ok, 'insert_id' => $id];
}

// ── Utilities ──────────────────────────────────────────
function clean($val)   { return htmlspecialchars(trim($val ?? ''), ENT_QUOTES, 'UTF-8'); }
function price($n)     { return CURRENCY . number_format((float)$n, 2); }
function hash_pw($pw)  { return password_hash($pw, PASSWORD_BCRYPT); }
function check_pw($pw, $hash) { return password_verify($pw, $hash); }
function redirect($url){ header("Location: $url"); exit(); }
function make_slug($s) { return strtolower(trim(preg_replace('/[^A-Za-z0-9]+/','-',$s),'-')); }
function order_num()   { return 'URB-'.date('Ymd').'-'.strtoupper(substr(uniqid(),-5)); }

function is_logged_in(){ return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0; }
function is_admin()    { return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; }

function cart_count($uid) {
    $r = fetch_row("SELECT SUM(quantity) as c FROM cart WHERE user_id=?", "i", [$uid]);
    return (int)($r['c'] ?? 0);
}
function wish_count($uid) {
    $r = fetch_row("SELECT COUNT(*) as c FROM wishlist WHERE user_id=?", "i", [$uid]);
    return (int)($r['c'] ?? 0);
}
function get_setting($key) {
    $r = fetch_row("SELECT val FROM settings WHERE `key`=?", "s", [$key]);
    return $r['val'] ?? '';
}

function flash_set($type, $msg) { $_SESSION['flash'] = ['type'=>$type,'msg'=>$msg]; }
function flash_get() { $f=$_SESSION['flash']??null; unset($_SESSION['flash']); return $f; }

// ── Profile Picture Helper ─────────────────────────────
function get_avatar_url($user, $base = '') {
    if (!empty($user['profile_pic']) && file_exists(__DIR__ . '/uploads/avatars/' . $user['profile_pic'])) {
        return $base . 'uploads/avatars/' . $user['profile_pic'];
    }
    return null;
}

function render_avatar($user, $size = 40, $base = '') {
    $url = get_avatar_url($user, $base);
    $initials = strtoupper(substr($user['full_name'] ?? 'U', 0, 1));
    if ($url) {
        return "<img src=\"{$url}\" alt=\"avatar\" style=\"width:{$size}px;height:{$size}px;border-radius:50%;object-fit:cover;\">";
    }
    return "<div style=\"width:{$size}px;height:{$size}px;border-radius:50%;background:var(--accent);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:" . round($size*0.4) . "px;font-weight:800;\">{$initials}</div>";
}

// ── Visitor Tracking ───────────────────────────────────
function track_visitor() {
    global $connection;
    $ip   = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ip   = trim(explode(',', $ip)[0]);
    $page = $_SERVER['REQUEST_URI'] ?? '';
    $ref  = $_SERVER['HTTP_REFERER'] ?? null;
    $ua   = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
    $uid  = $_SESSION['user_id'] ?? null;
    $today = date('Y-m-d');

    // Insert log
    $stmt = $connection->prepare("INSERT INTO visitor_logs (user_id, ip_address, page, referer, user_agent) VALUES (?,?,?,?,?)");
    if ($stmt) {
        $stmt->bind_param('issss', $uid, $ip, $page, $ref, $ua);
        $stmt->execute(); $stmt->close();
    }

    // Update daily stats
    $stmt2 = $connection->prepare("INSERT INTO visitor_stats (stat_date, total_hits, unique_ips, logged_in)
        VALUES (?, 1, (SELECT COUNT(DISTINCT ip_address) FROM visitor_logs WHERE DATE(visited_at)=?),?)
        ON DUPLICATE KEY UPDATE
          total_hits = total_hits + 1,
          unique_ips = (SELECT COUNT(DISTINCT ip_address) FROM visitor_logs WHERE DATE(visited_at)=?),
          logged_in  = (SELECT COUNT(*) FROM visitor_logs WHERE DATE(visited_at)=? AND user_id IS NOT NULL)");
    if ($stmt2) {
        $li = $uid ? 1 : 0;
        $stmt2->bind_param('ssiis', $today, $today, $li, $today, $today);
        $stmt2->execute(); $stmt2->close();
    }
}

// ── File Upload Helper ─────────────────────────────────
function upload_image($file_input, $subfolder = 'products', $old_file = null) {
    $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!isset($_FILES[$file_input]) || $_FILES[$file_input]['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'No file uploaded or upload error'];
    }
    $f = $_FILES[$file_input];
    if (!in_array($f['type'], $allowed)) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, GIF, WEBP allowed'];
    }
    if ($f['size'] > $max_size) {
        return ['ok' => false, 'error' => 'File too large (max 5MB)'];
    }

    $ext  = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $name = $subfolder . '_' . uniqid() . '.' . $ext;
    $dir  = __DIR__ . '/uploads/' . $subfolder . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $dest = $dir . $name;

    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Failed to save file'];
    }

    // Delete old file if provided
    if ($old_file && file_exists($dir . $old_file)) {
        @unlink($dir . $old_file);
    }

    return ['ok' => true, 'filename' => $name, 'url' => SITE_URL . '/uploads/' . $subfolder . '/' . $name];
}

// ── Pagination Helper ──────────────────────────────────
function paginate($total, $per_page, $current_page, $url_pattern = '?page=%d') {
    $total_pages = max(1, ceil($total / $per_page));
    $current_page = max(1, min($current_page, $total_pages));
    return [
        'total'       => $total,
        'per_page'    => $per_page,
        'current'     => $current_page,
        'total_pages' => $total_pages,
        'offset'      => ($current_page - 1) * $per_page,
        'url'         => $url_pattern
    ];
}

function render_pagination($p) {
    if ($p['total_pages'] <= 1) return '';
    $html = '<div class="pagination">';
    if ($p['current'] > 1) {
        $html .= '<a href="' . sprintf($p['url'], $p['current']-1) . '" class="page-btn">‹ Prev</a>';
    }
    $start = max(1, $p['current'] - 2);
    $end   = min($p['total_pages'], $p['current'] + 2);
    if ($start > 1) { $html .= '<a href="'.sprintf($p['url'],1).'" class="page-btn">1</a>'; if ($start > 2) $html .= '<span class="page-dots">…</span>'; }
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $p['current'] ? ' active' : '';
        $html .= '<a href="'.sprintf($p['url'],$i).'" class="page-btn'.$active.'">'.$i.'</a>';
    }
    if ($end < $p['total_pages']) { if ($end < $p['total_pages']-1) $html .= '<span class="page-dots">…</span>'; $html .= '<a href="'.sprintf($p['url'],$p['total_pages']).'" class="page-btn">'.$p['total_pages'].'</a>'; }
    if ($p['current'] < $p['total_pages']) {
        $html .= '<a href="' . sprintf($p['url'], $p['current']+1) . '" class="page-btn">Next ›</a>';
    }
    $html .= '</div>';
    return $html;
}
