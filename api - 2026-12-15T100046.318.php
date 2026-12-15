<?php
// Attendance API - PHP + MySQL (InfinityFree ready)
ob_start(); error_reporting(0);
date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json');
if (!is_file(__DIR__ . '/config.php')) { echo json_encode(['error' => 'config.php upload nahi hui (config.sample.php ko config.php banayein)']); exit; }
require __DIR__ . '/config.php';
set_exception_handler(function ($e) { while (ob_get_level()) ob_end_clean(); http_response_code(500); echo json_encode(['error' => 'Server error: ' . substr($e->getMessage(), 0, 110) . ' | setup.php ek baar chalayein']); });
try {
    $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) { http_response_code(500); out(['error' => 'Database connect nahi hua - config.php me DB details check karein']); }
function q($s, $p = []) { global $db; $st = $db->prepare($s); $st->execute($p); return $st; }
function out($d) { while (ob_get_level()) ob_end_clean(); echo json_encode($d); exit; }
function secret() { return hash('sha256', DB_PASS . DB_NAME . ADMIN_PASS . 'attx'); }
function mk($id) { $p = $id . '.' . (time() + 2592000); return $p . '.' . hash_hmac('sha256', $p, secret()); }
function chk($t) { $x = explode('.', (string)$t); if (count($x) != 3) return null; if (!hash_equals(hash_hmac('sha256', $x[0] . '.' . $x[1], secret()), $x[2]) || (int)$x[1] < time()) return null; return (int)$x[0]; }
function fail($m) { http_response_code(400); out(['error' => $m]); }
function cfg() { $r = q("SELECT v FROM cfg WHERE k='fence'")->fetchColumn(); return $r ? json_decode($r, true) : null; }
function dist($a, $b, $c, $d) {
    $R = 6371000; $x = deg2rad($c - $a); $y = deg2rad($d - $b);
    $h = sin($x / 2) ** 2 + cos(deg2rad($a)) * cos(deg2rad($c)) * sin($y / 2) ** 2;
    return 2 * $R * asin(sqrt($h));
}
function savePhoto($b64, $pre) {
    $d = base64_decode(preg_replace('#^data:image/\w+;base64,#', '', (string)$b64));
    if (!$d || strlen($d) > 3000000) fail('Photo invalid');
    @mkdir(__DIR__ . '/uploads', 0755, true);
    $f = 'uploads/' . $pre . bin2hex(random_bytes(6)) . '.jpg';
    file_put_contents(__DIR__ . '/' . $f, $d);
    return $f;
}
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$a = $_GET['a'] ?? '';
$today = date('Y-m-d');
if ($a == 'status') { out(['db' => 'ok', 'admin_count' => (int)q("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn(), 'php' => PHP_VERSION]); }
if ($a == 'login') {
    $u = q("SELECT * FROM users WHERE username=?", [trim($in['username'] ?? '')])->fetch(PDO::FETCH_ASSOC);
    if (!$u || !password_verify($in['password'] ?? '', $u['pass'])) fail('ID ya password galat hai');
    out(['ok' => 1, 'token' => mk($u['id'])]);
}
if ($a == 'logout') out(['ok' => 1]);
$uid = chk($in['_t'] ?? '');
$me = $uid ? q("SELECT id,username,name,role,photo FROM users WHERE id=?", [$uid])->fetch(PDO::FETCH_ASSOC) : null;
if ($a == 'me') {
    if ($me) {
        $l = q("SELECT type FROM att WHERE uid=? AND DATE(t)=? ORDER BY id DESC LIMIT 1", [$me['id'], $today])->fetchColumn();
        $me['last'] = $l ?: 'out';
        $me['fence'] = cfg();
    }
    out(['me' => $me]);
}
if (!$me) { http_response_code(401); out(['error' => 'Login karein']); }
$admin = $me['role'] == 'admin';
if ($a == 'punch') {
    $lat = (float)($in['lat'] ?? 0); $lng = (float)($in['lng'] ?? 0);
    $type = ($in['type'] ?? '') == 'out' ? 'out' : 'in';
    if (!$lat || !$lng) fail('Location nahi mili');
    $f = cfg(); $inside = 1;
    if ($f) $inside = dist($lat, $lng, $f['lat'], $f['lng']) <= $f['r'] ? 1 : 0;
    $photo = savePhoto($in['photo'] ?? '', 'p');
    $now = date('Y-m-d H:i:s');
    q("INSERT INTO att(uid,type,t,lat,lng,photo,inside) VALUES(?,?,?,?,?,?,?)", [$me['id'], $type, $now, $lat, $lng, $photo, $inside]);
    q("REPLACE INTO loc VALUES(?,?,?,?)", [$me['id'], $lat, $lng, $now]);
    out(['ok' => 1, 'inside' => $inside]);
}
if ($a == 'ping') {
    q("REPLACE INTO loc VALUES(?,?,?,?)", [$me['id'], (float)$in['lat'], (float)$in['lng'], date('Y-m-d H:i:s')]);
    out(['ok' => 1]);
}
if ($a == 'history') out(q("SELECT type,t,inside,status FROM att WHERE uid=? ORDER BY id DESC LIMIT 30", [$me['id']])->fetchAll(PDO::FETCH_ASSOC));
if (!$admin) fail('Sirf admin');
if ($a == 'users') out(q("SELECT id,username,name,photo FROM users WHERE role='user' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC));
if ($a == 'user_add') {
    if (!trim($in['username'] ?? '') || strlen($in['password'] ?? '') < 4) fail('ID aur password (min 4) bharein');
    $ph = !empty($in['photo']) ? savePhoto($in['photo'], 'r') : null;
    try { q("INSERT INTO users(username,pass,name,role,photo) VALUES(?,?,?,?,?)", [trim($in['username']), password_hash($in['password'], PASSWORD_DEFAULT), trim($in['name'] ?? ''), 'user', $ph]); }
    catch (Exception $e) { fail('Ye ID pehle se hai'); }
    out(['ok' => 1]);
}
if ($a == 'user_del') {
    q("DELETE FROM users WHERE id=? AND role='user'", [$in['id']]);
    q("DELETE FROM loc WHERE uid=?", [$in['id']]);
    out(['ok' => 1]);
}
if ($a == 'list') {
    $d = $in['date'] ?? $today;
    out(q("SELECT a.id,a.type,a.t,a.lat,a.lng,a.photo,a.inside,a.status,u.name,u.username,u.photo AS ref FROM att a JOIN users u ON u.id=a.uid WHERE DATE(a.t)=? ORDER BY a.id DESC", [$d])->fetchAll(PDO::FETCH_ASSOC));
}
if ($a == 'verify') {
    q("UPDATE att SET status=? WHERE id=?", [($in['status'] ?? '') == 'approved' ? 'approved' : 'rejected', $in['id']]);
    out(['ok' => 1]);
}
if ($a == 'live') {
    out(q("SELECT u.name,u.username,l.lat,l.lng,l.t,(SELECT type FROM att WHERE uid=u.id AND DATE(t)=? ORDER BY id DESC LIMIT 1) AS `last` FROM loc l JOIN users u ON u.id=l.uid", [$today])->fetchAll(PDO::FETCH_ASSOC));
}
if ($a == 'fence_get') out(['fence' => cfg()]);
if ($a == 'fence_set') {
    q("REPLACE INTO cfg VALUES('fence',?)", [json_encode(['lat' => (float)$in['lat'], 'lng' => (float)$in['lng'], 'r' => max(20, (float)$in['r'])])]);
    out(['ok' => 1]);
}
fail('Unknown action');
