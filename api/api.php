<?php
/* Memancing API — satu fail, PDO (MySQL di cPanel, SQLite untuk ujian tempatan).
 * Panggil: api/api.php?a=<tindakan>. Badan POST dalam JSON.
 * Kod kumpulan dihantar dalam header X-Kod. Kata laluan admin dalam header X-Admin.
 * config.php (tidak dalam GitHub) mesti return ['dsn'=>..,'user'=>..,'pass'=>..,'admin_hash'=>..].
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function keluar(array $d, int $kod = 200): void {
    http_response_code($kod);
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
function ralat(string $mesej, int $kod = 400): void { keluar(['ok' => false, 'ralat' => $mesej], $kod); }

$cfgFail = __DIR__ . '/config.php';
if (!is_file($cfgFail)) ralat('Konfigurasi pelayan belum disediakan', 500);
$CFG = require $cfgFail;

try {
    $db = new PDO($CFG['dsn'], $CFG['user'] ?? null, $CFG['pass'] ?? null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $e) {
    ralat('Tidak dapat sambung ke database', 500);
}
$SQLITE = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';

/* ---------- Jadual (dicipta automatik kali pertama) ---------- */
function sediaJadual(PDO $db, bool $sqlite): void {
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $eng = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $sql = [
        "CREATE TABLE IF NOT EXISTS mc_meta (k VARCHAR(50) NOT NULL PRIMARY KEY, v TEXT)$eng",
        "CREATE TABLE IF NOT EXISTS mc_kumpulan (id $id, kod_hash CHAR(64) NOT NULL UNIQUE, nama VARCHAR(80) NOT NULL, dicipta INT NOT NULL)$eng",
        "CREATE TABLE IF NOT EXISTS mc_rekod (id $id, kumpulan_id INT NOT NULL, tarikh VARCHAR(10) NOT NULL, orang INT NOT NULL,
            jenis VARCHAR(10) NOT NULL, negeri VARCHAR(30) NOT NULL, tempat VARCHAR(150) NOT NULL DEFAULT '', kos DECIMAL(10,2) NOT NULL DEFAULT 0,
            ikan VARCHAR(300) NOT NULL DEFAULT '', catatan TEXT, oleh VARCHAR(50) NOT NULL DEFAULT '', dicipta INT NOT NULL, dikemaskini INT NOT NULL)$eng",
        "CREATE TABLE IF NOT EXISTS mc_tempat (id $id, nama VARCHAR(150) NOT NULL, jenis VARCHAR(10) NOT NULL, negeri VARCHAR(30) NOT NULL,
            kawasan VARCHAR(200) NOT NULL DEFAULT '', telefon TEXT, harga VARCHAR(300) NOT NULL DEFAULT '', nota VARCHAR(300) NOT NULL DEFAULT '',
            sumber TEXT, tahun INT NOT NULL DEFAULT 0, aktif INT NOT NULL DEFAULT 1, dikemaskini INT NOT NULL)$eng",
        "CREATE TABLE IF NOT EXISTS mc_laporan (id $id, tempat_id INT NOT NULL, sebab VARCHAR(40) NOT NULL, nota VARCHAR(300) NOT NULL DEFAULT '',
            ip_hash CHAR(64) NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'baru', dicipta INT NOT NULL)$eng",
        "CREATE TABLE IF NOT EXISTS mc_cubaan (id $id, ip_hash CHAR(64) NOT NULL, jenis VARCHAR(20) NOT NULL, dicipta INT NOT NULL)$eng",
    ];
    foreach ($sql as $s) $db->exec($s);
}
$ver = $db->query("SELECT 1")->fetchColumn();
try { $db->query("SELECT 1 FROM mc_meta LIMIT 1"); } catch (Throwable $e) { sediaJadual($db, $SQLITE); }

/* ---------- Util ---------- */
function badan(): array {
    $raw = file_get_contents('php://input') ?: '';
    if (strlen($raw) > 20000) ralat('Data terlalu besar', 413);
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}
function teks($v, int $maks): string {
    $s = trim((string)($v ?? ''));
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $maks);
}
function ipHash(): string { return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|memancing'); }
function kodHash(string $kod): string { return hash('sha256', mb_strtolower(trim($kod))); }
const JENIS = ['kelong', 'rakit', 'bot', 'pulau'];
const NEGERI = ['Kedah', 'Pulau Pinang', 'Perlis', 'Perak'];
const SEBAB = ['Nombor tak aktif', 'Nombor salah', 'Tempat dah tutup', 'Maklumat lain salah'];

function hadCubaan(PDO $db, string $jenis, int $maks, int $saat): void {
    $st = $db->prepare("SELECT COUNT(*) FROM mc_cubaan WHERE ip_hash=? AND jenis=? AND dicipta>?");
    $st->execute([ipHash(), $jenis, time() - $saat]);
    if ((int)$st->fetchColumn() >= $maks) ralat('Terlalu banyak cubaan. Cuba lagi kemudian.', 429);
}
function catatCubaan(PDO $db, string $jenis): void {
    $db->prepare("INSERT INTO mc_cubaan (ip_hash, jenis, dicipta) VALUES (?,?,?)")->execute([ipHash(), $jenis, time()]);
    if (mt_rand(1, 50) === 1) $db->prepare("DELETE FROM mc_cubaan WHERE dicipta<?")->execute([time() - 86400]);
}
function kumpulan(PDO $db): array {
    $kod = $_SERVER['HTTP_X_KOD'] ?? '';
    if (mb_strlen(trim($kod)) < 6) ralat('Kod kumpulan diperlukan', 401);
    hadCubaan($db, 'kod', 20, 3600);
    $st = $db->prepare("SELECT id, nama FROM mc_kumpulan WHERE kod_hash=?");
    $st->execute([kodHash($kod)]);
    $k = $st->fetch();
    if (!$k) { catatCubaan($db, 'kod'); ralat('Kod kumpulan tidak wujud', 404); }
    return $k;
}
function admin(PDO $db, array $CFG): void {
    hadCubaan($db, 'admin', 10, 3600);
    $pw = $_SERVER['HTTP_X_ADMIN'] ?? '';
    if ($pw === '' || empty($CFG['admin_hash']) || !password_verify($pw, $CFG['admin_hash'])) {
        catatCubaan($db, 'admin');
        ralat('Kata laluan admin salah', 401);
    }
}
function barisTempat(array $r): array {
    return [
        'id' => (int)$r['id'], 'nama' => $r['nama'], 'jenis' => $r['jenis'], 'negeri' => $r['negeri'],
        'kawasan' => $r['kawasan'], 'telefon' => json_decode($r['telefon'] ?: '[]', true) ?: [],
        'harga' => $r['harga'], 'nota' => $r['nota'], 'sumber' => json_decode($r['sumber'] ?: '[]', true) ?: [],
        'tahun' => (int)$r['tahun'], 'aktif' => (int)$r['aktif'],
    ];
}
function semakTempat(array $b): array {
    $t = [
        'nama' => teks($b['nama'] ?? '', 150), 'jenis' => teks($b['jenis'] ?? '', 10), 'negeri' => teks($b['negeri'] ?? '', 30),
        'kawasan' => teks($b['kawasan'] ?? '', 200), 'harga' => teks($b['harga'] ?? '', 300), 'nota' => teks($b['nota'] ?? '', 300),
        'tahun' => max(0, min(2100, (int)($b['tahun'] ?? 0))), 'aktif' => empty($b['aktif']) && isset($b['aktif']) ? 0 : 1,
    ];
    if ($t['nama'] === '') ralat('Nama tempat diperlukan');
    if (!in_array($t['jenis'], JENIS, true)) ralat('Jenis tidak sah');
    if (!in_array($t['negeri'], NEGERI, true)) ralat('Negeri tidak sah');
    $tel = array_values(array_filter(array_map(fn($x) => teks($x, 20), (array)($b['telefon'] ?? []))));
    foreach ($tel as $n) if (!preg_match('/^[0-9+\-\s]{7,20}$/', $n)) ralat('Nombor telefon tidak sah: ' . $n);
    $src = [];
    foreach ((array)($b['sumber'] ?? []) as $s) {
        $url = teks($s['url'] ?? '', 500);
        if ($url === '') continue;
        if (!preg_match('#^https?://#i', $url)) ralat('Pautan sumber mesti bermula http:// atau https://');
        $src[] = ['label' => teks($s['label'] ?? 'Sumber', 60) ?: 'Sumber', 'url' => $url];
    }
    $t['telefon'] = json_encode(array_slice($tel, 0, 5), JSON_UNESCAPED_UNICODE);
    $t['sumber'] = json_encode(array_slice($src, 0, 5), JSON_UNESCAPED_UNICODE);
    return $t;
}
function seedTempat(PDO $db): void {
    if ((int)$db->query("SELECT COUNT(*) FROM mc_tempat")->fetchColumn() > 0) return;
    $j = json_decode((string)@file_get_contents(__DIR__ . '/../data/tempat.json'), true);
    if (!$j || empty($j['tempat'])) return;
    $st = $db->prepare("INSERT INTO mc_tempat (nama,jenis,negeri,kawasan,telefon,harga,nota,sumber,tahun,aktif,dikemaskini) VALUES (?,?,?,?,?,?,?,?,?,1,?)");
    $db->beginTransaction();
    foreach ($j['tempat'] as $t) {
        $st->execute([$t['nama'], $t['jenis'], $t['negeri'], $t['kawasan'] ?? '', json_encode($t['telefon'] ?? [], JSON_UNESCAPED_UNICODE),
            $t['harga'] ?? '', $t['nota'] ?? '', json_encode($t['sumber'] ?? [], JSON_UNESCAPED_UNICODE), (int)($t['tahun'] ?? 0), time()]);
    }
    $db->prepare("DELETE FROM mc_meta WHERE k='disemak'")->execute();
    $db->prepare("INSERT INTO mc_meta (k, v) VALUES ('disemak', ?)")->execute([$j['disemak'] ?? date('Y-m-d')]);
    $db->commit();
}
function rekodBersih(array $b): array {
    $r = [
        'tarikh' => teks($b['tarikh'] ?? '', 10), 'orang' => max(1, min(100, (int)($b['orang'] ?? 1))),
        'jenis' => teks($b['jenis'] ?? '', 10), 'negeri' => teks($b['negeri'] ?? '', 30), 'tempat' => teks($b['tempat'] ?? '', 150),
        'kos' => round(max(0, min(1000000, (float)($b['kos'] ?? 0))), 2), 'ikan' => teks($b['ikan'] ?? '', 300),
        'catatan' => teks($b['catatan'] ?? '', 1000), 'oleh' => teks($b['oleh'] ?? '', 50),
    ];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $r['tarikh'])) ralat('Tarikh tidak sah');
    if (!in_array($r['jenis'], JENIS, true)) ralat('Jenis tidak sah');
    if (!in_array($r['negeri'], NEGERI, true)) ralat('Negeri tidak sah');
    return $r;
}
function rekodKeluar(array $r): array {
    return ['id' => (string)$r['id'], 'tarikh' => $r['tarikh'], 'orang' => (int)$r['orang'], 'jenis' => $r['jenis'],
        'negeri' => $r['negeri'], 'tempat' => $r['tempat'], 'kos' => (float)$r['kos'], 'ikan' => $r['ikan'],
        'catatan' => (string)$r['catatan'], 'oleh' => $r['oleh']];
}

/* ---------- Tindakan ---------- */
$a = $_GET['a'] ?? '';
$POST = $_SERVER['REQUEST_METHOD'] === 'POST';
if (in_array($a, ['kumpulan_cipta', 'kumpulan_masuk', 'rekod_simpan', 'rekod_padam', 'lapor', 'admin_masuk',
    'admin_tempat_simpan', 'admin_tempat_padam', 'admin_laporan_status'], true) && !$POST) ralat('Guna POST', 405);

try {
switch ($a) {
case 'ping':
    keluar(['ok' => true, 'php' => PHP_VERSION, 'db' => $SQLITE ? 'sqlite' : 'mysql']);

case 'tempat':
    seedTempat($db);
    $rows = $db->query("SELECT * FROM mc_tempat WHERE aktif=1 ORDER BY negeri, jenis, tahun DESC, nama")->fetchAll();
    $dis = $db->query("SELECT v FROM mc_meta WHERE k='disemak'")->fetchColumn();
    keluar(['ok' => true, 'disemak' => $dis ?: '', 'tempat' => array_map('barisTempat', $rows)]);

case 'kumpulan_cipta':
    $b = badan();
    $kod = trim((string)($b['kod'] ?? ''));
    $nama = teks($b['nama'] ?? '', 80);
    if (mb_strlen($kod) < 6 || mb_strlen($kod) > 40) ralat('Kod mesti 6–40 aksara');
    if ($nama === '') ralat('Nama kumpulan diperlukan');
    hadCubaan($db, 'cipta', 5, 3600);
    catatCubaan($db, 'cipta');
    $st = $db->prepare("SELECT id FROM mc_kumpulan WHERE kod_hash=?");
    $st->execute([kodHash($kod)]);
    if ($st->fetch()) ralat('Kod ini sudah digunakan. Pilih kod lain.', 409);
    $db->prepare("INSERT INTO mc_kumpulan (kod_hash, nama, dicipta) VALUES (?,?,?)")->execute([kodHash($kod), $nama, time()]);
    keluar(['ok' => true, 'nama' => $nama]);

case 'kumpulan_masuk':
    $k = kumpulan($db);
    keluar(['ok' => true, 'nama' => $k['nama']]);

case 'rekod_senarai':
    $k = kumpulan($db);
    $st = $db->prepare("SELECT * FROM mc_rekod WHERE kumpulan_id=? ORDER BY tarikh DESC, id DESC LIMIT 500");
    $st->execute([$k['id']]);
    keluar(['ok' => true, 'kumpulan' => $k['nama'], 'rekod' => array_map('rekodKeluar', $st->fetchAll())]);

case 'rekod_simpan':
    $k = kumpulan($db);
    $b = badan();
    $r = rekodBersih($b);
    $id = (int)($b['id'] ?? 0);
    if ($id > 0) {
        $st = $db->prepare("UPDATE mc_rekod SET tarikh=?,orang=?,jenis=?,negeri=?,tempat=?,kos=?,ikan=?,catatan=?,dikemaskini=? WHERE id=? AND kumpulan_id=?");
        $st->execute([$r['tarikh'], $r['orang'], $r['jenis'], $r['negeri'], $r['tempat'], $r['kos'], $r['ikan'], $r['catatan'], time(), $id, $k['id']]);
        if ($st->rowCount() === 0) {
            $c = $db->prepare("SELECT id FROM mc_rekod WHERE id=? AND kumpulan_id=?");
            $c->execute([$id, $k['id']]);
            if (!$c->fetch()) ralat('Rekod tidak dijumpai', 404);
        }
    } else {
        $n = $db->prepare("SELECT COUNT(*) FROM mc_rekod WHERE kumpulan_id=?");
        $n->execute([$k['id']]);
        if ((int)$n->fetchColumn() >= 2000) ralat('Had 2000 rekod untuk satu kumpulan');
        $st = $db->prepare("INSERT INTO mc_rekod (kumpulan_id,tarikh,orang,jenis,negeri,tempat,kos,ikan,catatan,oleh,dicipta,dikemaskini) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $st->execute([$k['id'], $r['tarikh'], $r['orang'], $r['jenis'], $r['negeri'], $r['tempat'], $r['kos'], $r['ikan'], $r['catatan'], $r['oleh'], time(), time()]);
        $id = (int)$db->lastInsertId();
    }
    keluar(['ok' => true, 'id' => (string)$id]);

case 'rekod_padam':
    $k = kumpulan($db);
    $b = badan();
    $st = $db->prepare("DELETE FROM mc_rekod WHERE id=? AND kumpulan_id=?");
    $st->execute([(int)($b['id'] ?? 0), $k['id']]);
    keluar(['ok' => true, 'dipadam' => $st->rowCount()]);

case 'lapor':
    $b = badan();
    $tid = (int)($b['tempat_id'] ?? 0);
    $sebab = teks($b['sebab'] ?? '', 40);
    if (!in_array($sebab, SEBAB, true)) ralat('Sebab tidak sah');
    $c = $db->prepare("SELECT id FROM mc_tempat WHERE id=?");
    $c->execute([$tid]);
    if (!$c->fetch()) ralat('Tempat tidak dijumpai', 404);
    hadCubaan($db, 'lapor', 10, 3600);
    catatCubaan($db, 'lapor');
    $db->prepare("INSERT INTO mc_laporan (tempat_id, sebab, nota, ip_hash, status, dicipta) VALUES (?,?,?,?, 'baru', ?)")
       ->execute([$tid, $sebab, teks($b['nota'] ?? '', 300), ipHash(), time()]);
    keluar(['ok' => true]);

/* ----- Admin ----- */
case 'admin_masuk':
    admin($db, $CFG);
    keluar(['ok' => true]);

case 'admin_tempat':
    admin($db, $CFG);
    seedTempat($db);
    $rows = $db->query("SELECT * FROM mc_tempat ORDER BY negeri, jenis, nama")->fetchAll();
    keluar(['ok' => true, 'tempat' => array_map('barisTempat', $rows)]);

case 'admin_tempat_simpan':
    admin($db, $CFG);
    $b = badan();
    $t = semakTempat($b);
    $id = (int)($b['id'] ?? 0);
    if ($id > 0) {
        $db->prepare("UPDATE mc_tempat SET nama=?,jenis=?,negeri=?,kawasan=?,telefon=?,harga=?,nota=?,sumber=?,tahun=?,aktif=?,dikemaskini=? WHERE id=?")
           ->execute([$t['nama'], $t['jenis'], $t['negeri'], $t['kawasan'], $t['telefon'], $t['harga'], $t['nota'], $t['sumber'], $t['tahun'], $t['aktif'], time(), $id]);
    } else {
        $db->prepare("INSERT INTO mc_tempat (nama,jenis,negeri,kawasan,telefon,harga,nota,sumber,tahun,aktif,dikemaskini) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
           ->execute([$t['nama'], $t['jenis'], $t['negeri'], $t['kawasan'], $t['telefon'], $t['harga'], $t['nota'], $t['sumber'], $t['tahun'], $t['aktif'], time()]);
        $id = (int)$db->lastInsertId();
    }
    $db->prepare("DELETE FROM mc_meta WHERE k='disemak'")->execute();
    $db->prepare("INSERT INTO mc_meta (k, v) VALUES ('disemak', ?)")->execute([date('Y-m-d')]);
    keluar(['ok' => true, 'id' => $id]);

case 'admin_tempat_padam':
    admin($db, $CFG);
    $b = badan();
    $id = (int)($b['id'] ?? 0);
    $db->prepare("DELETE FROM mc_tempat WHERE id=?")->execute([$id]);
    $db->prepare("DELETE FROM mc_laporan WHERE tempat_id=?")->execute([$id]);
    keluar(['ok' => true]);

case 'admin_laporan':
    admin($db, $CFG);
    $rows = $db->query("SELECT l.id, l.tempat_id, l.sebab, l.nota, l.status, l.dicipta, t.nama, t.negeri, t.jenis, t.telefon
        FROM mc_laporan l LEFT JOIN mc_tempat t ON t.id=l.tempat_id ORDER BY l.status='baru' DESC, l.id DESC LIMIT 300")->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['tempat_id'] = (int)$r['tempat_id']; $r['dicipta'] = (int)$r['dicipta'];
        $r['telefon'] = json_decode($r['telefon'] ?: '[]', true) ?: []; }
    $kump = (int)$db->query("SELECT COUNT(*) FROM mc_kumpulan")->fetchColumn();
    $rek = (int)$db->query("SELECT COUNT(*) FROM mc_rekod")->fetchColumn();
    keluar(['ok' => true, 'laporan' => $rows, 'statistik' => ['kumpulan' => $kump, 'rekod' => $rek]]);

case 'admin_laporan_status':
    admin($db, $CFG);
    $b = badan();
    $st = teks($b['status'] ?? '', 10);
    if (!in_array($st, ['baru', 'selesai'], true)) ralat('Status tidak sah');
    $db->prepare("UPDATE mc_laporan SET status=? WHERE id=?")->execute([$st, (int)($b['id'] ?? 0)]);
    keluar(['ok' => true]);

default:
    ralat('Tindakan tidak dikenali', 404);
}
} catch (Throwable $e) {
    error_log('memancing api: ' . $e->getMessage());
    ralat('Ralat pelayan', 500);
}
