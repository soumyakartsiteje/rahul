<?php
// Ek baar kholein: https://aapkadomain/setup.php  -> tables + admin bana/reset karta hai. Kaam ke baad ISE DELETE kar dein.
header('Content-Type: text/plain; charset=utf-8');
require __DIR__ . '/config.php';
try {
    $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "1) Database connect: OK\n";
} catch (Exception $e) { exit("1) Database connect FAIL: " . $e->getMessage() . "\n=> config.php me DB_HOST / DB_NAME / DB_USER / DB_PASS sahi bharein (InfinityFree MySQL Databases page se copy karein)\n"); }
$db->exec("CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(60) UNIQUE,pass VARCHAR(255),name VARCHAR(100),role VARCHAR(10),photo VARCHAR(120)) ENGINE=InnoDB");
$db->exec("CREATE TABLE IF NOT EXISTS att(id INT AUTO_INCREMENT PRIMARY KEY,uid INT,type VARCHAR(5),t DATETIME,lat DOUBLE,lng DOUBLE,photo VARCHAR(120),inside TINYINT,status VARCHAR(10) DEFAULT 'pending',KEY(uid),KEY(t)) ENGINE=InnoDB");
$db->exec("CREATE TABLE IF NOT EXISTS loc(uid INT PRIMARY KEY,lat DOUBLE,lng DOUBLE,t DATETIME) ENGINE=InnoDB");
$db->exec("CREATE TABLE IF NOT EXISTS cfg(k VARCHAR(30) PRIMARY KEY,v TEXT) ENGINE=InnoDB");
echo "2) Tables: OK\n";
$h = password_hash(ADMIN_PASS, PASSWORD_DEFAULT);
$st = $db->prepare("SELECT id FROM users WHERE username=?"); $st->execute([ADMIN_USER]);
if ($id = $st->fetchColumn()) { $db->prepare("UPDATE users SET pass=?,role='admin' WHERE id=?")->execute([$h, $id]); echo "3) Admin password reset: OK\n"; }
else { $db->prepare("INSERT INTO users(username,pass,name,role) VALUES(?,?,?,'admin')")->execute([ADMIN_USER, $h, ADMIN_NAME]); echo "3) Admin bana diya: OK\n"; }
$chk=$db->prepare("SELECT pass FROM users WHERE username=?");$chk->execute([ADMIN_USER]);echo "4) Password check: ".(password_verify(ADMIN_PASS,$chk->fetchColumn())?"OK":"FAIL")."\n";
echo "\nAb login karein -> ID: " . ADMIN_USER . "  Password: config.php wala ADMIN_PASS\nPhir setup.php ko File Manager se DELETE kar dein.\n";
