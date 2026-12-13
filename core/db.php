<?php
// Koneksi PDO SQLite + pembuatan skema & seed awal (otomatis bila DB kosong).
function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = dirname(__DIR__) . '/database/app.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $schema = ['CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, name TEXT NOT NULL, role TEXT NOT NULL, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS login_attempts (username TEXT PRIMARY KEY, attempts INTEGER NOT NULL DEFAULT 0, locked_until TEXT)', 'CREATE TABLE IF NOT EXISTS departemen (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, kepala TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS jabatan (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, gaji_pokok INTEGER, tunjangan INTEGER, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS karyawan (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, departemen_id INTEGER REFERENCES departemen(id), jabatan_id INTEGER REFERENCES jabatan(id), tanggal_masuk TEXT, telepon TEXT, status TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS absensi (id INTEGER PRIMARY KEY AUTOINCREMENT, karyawan_id INTEGER REFERENCES karyawan(id), tanggal TEXT, jam_masuk TEXT, keterangan TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS cuti (id INTEGER PRIMARY KEY AUTOINCREMENT, karyawan_id INTEGER REFERENCES karyawan(id), jenis TEXT, tanggal_mulai TEXT, tanggal_selesai TEXT, alasan TEXT, status TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS penggajian (id INTEGER PRIMARY KEY AUTOINCREMENT, karyawan_id INTEGER REFERENCES karyawan(id), periode TEXT, gaji_pokok INTEGER, tunjangan INTEGER, potongan INTEGER, total INTEGER, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))'];
    foreach ($schema as $sql) $pdo->exec($sql);
    $ada = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($ada === 0) {
        $users = [['username' => 'admin', 'password' => 'admin123', 'name' => 'Rina HRD', 'role' => 'admin'], ['username' => 'staff', 'password' => 'staff123', 'name' => 'Dedi Karyawan', 'role' => 'karyawan']];
        $st = $pdo->prepare('INSERT INTO users (username, password_hash, name, role) VALUES (?, ?, ?, ?)');
        foreach ($users as $u) $st->execute([$u['username'], password_hash($u['password'], PASSWORD_DEFAULT), $u['name'], $u['role']]);
        $seed = ['departemen' => [['nama' => 'Operasional', 'kepala' => 'Bapak Hendra'], ['nama' => 'Administrasi', 'kepala' => 'Ibu Rina'], ['nama' => 'Pemasaran', 'kepala' => 'Bapak Yoga']], 'jabatan' => [['nama' => 'Staf Operasional', 'gaji_pokok' => 3500000, 'tunjangan' => 500000], ['nama' => 'Staf Administrasi', 'gaji_pokok' => 3800000, 'tunjangan' => 600000], ['nama' => 'Supervisor', 'gaji_pokok' => 6000000, 'tunjangan' => 1200000], ['nama' => 'Manajer', 'gaji_pokok' => 9000000, 'tunjangan' => 2000000]], 'karyawan' => [['nama' => 'Andika Prasetya', 'departemen_id' => 1, 'jabatan_id' => 1, 'tanggal_masuk' => '2023-01-09', 'telepon' => '081210001001', 'status' => 'Aktif'], ['nama' => 'Bella Safitri', 'departemen_id' => 2, 'jabatan_id' => 2, 'tanggal_masuk' => '2022-06-01', 'telepon' => '081210001002', 'status' => 'Aktif'], ['nama' => 'Candra Wijaya', 'departemen_id' => 1, 'jabatan_id' => 3, 'tanggal_masuk' => '2020-11-02', 'telepon' => '081210001003', 'status' => 'Aktif'], ['nama' => 'Dewi Lestari', 'departemen_id' => 3, 'jabatan_id' => 2, 'tanggal_masuk' => '2024-02-05', 'telepon' => '081210001004', 'status' => 'Aktif'], ['nama' => 'Eko Purnomo', 'departemen_id' => 3, 'jabatan_id' => 4, 'tanggal_masuk' => '2019-08-19', 'telepon' => '081210001005', 'status' => 'Aktif']], 'cuti' => [['karyawan_id' => 2, 'jenis' => 'Tahunan', 'tanggal_mulai' => '2026-12-20', 'tanggal_selesai' => '2026-12-24', 'alasan' => 'Libur akhir tahun bersama keluarga', 'status' => 'Menunggu'], ['karyawan_id' => 4, 'jenis' => 'Sakit', 'tanggal_mulai' => '2026-12-08', 'tanggal_selesai' => '2026-12-09', 'alasan' => 'Demam dan istirahat di rumah', 'status' => 'Disetujui']], 'penggajian' => [['karyawan_id' => 1, 'periode' => '2026-11', 'gaji_pokok' => 3500000, 'tunjangan' => 500000, 'potongan' => 100000, 'total' => 3900000], ['karyawan_id' => 3, 'periode' => '2026-11', 'gaji_pokok' => 6000000, 'tunjangan' => 1200000, 'potongan' => 0, 'total' => 7200000]]];
        foreach ($seed as $tbl => $rows) {
            foreach ($rows as $row) {
                $cols = array_keys($row);
                $sql = 'INSERT INTO ' . $tbl . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($row));
            }
        }
    }
    return $pdo;
}
function q_count($table, $where = '', $params = []) {
    $sql = 'SELECT COUNT(*) FROM ' . $table . ($where ? ' WHERE ' . $where : '');
    $st = db()->prepare($sql); $st->execute($params); return (int)$st->fetchColumn();
}
function q_all($sql, $params = []) { $st = db()->prepare($sql); $st->execute($params); return $st->fetchAll(); }
function q_one($sql, $params = []) { $r = q_all($sql, $params); return $r[0] ?? null; }
