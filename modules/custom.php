<?php
// Check-in absensi, persetujuan cuti, generate penggajian.
function hris_absen() {
    $today = date('Y-m-d');
    $karyawan = q_all("SELECT * FROM karyawan WHERE status = 'Aktif' ORDER BY nama");
    $sudah = [];
    foreach (q_all('SELECT * FROM absensi WHERE tanggal = ?', [$today]) as $r) $sudah[$r['karyawan_id']] = $r;
    layout_header('Absensi Hari Ini', 'custom:absen');
    page_head('Absensi ' . tgl($today), 'Klik Check-in pada nama karyawan. Satu karyawan hanya dapat check-in sekali per hari.', '');
    echo '<div class="tabel-wrap"><table class="tabel"><thead><tr><th>Karyawan</th><th>Departemen</th><th>Status hari ini</th><th>Aksi</th></tr></thead><tbody>';
    $dep = []; foreach (q_all('SELECT * FROM departemen') as $d) $dep[$d['id']] = $d['nama'];
    foreach ($karyawan as $k) {
        echo '<tr><td><b>' . e($k['nama']) . '</b></td><td>' . e($dep[$k['departemen_id']] ?? '-') . '</td>';
        if (isset($sudah[$k['id']])) echo '<td><span class="badge badge-ok">Masuk ' . e($sudah[$k['id']]['jam_masuk']) . '</span></td><td>—</td>';
        else {
            echo '<td><span class="badge badge-warn">Belum check-in</span></td><td><form method="post" class="inline" action="?r=custom&c=absen_simpan">' . csrf_field() . '<input type="hidden" name="karyawan_id" value="' . (int)$k['id'] . '"><button class="btn btn-kecil btn-utama">Check-in</button></form></td>';
        }
        echo '</tr>';
    }
    if (!$karyawan) echo '<tr><td colspan="4" class="muted">Belum ada karyawan aktif.</td></tr>';
    echo '</tbody></table></div>';
    layout_footer();
}
function hris_absen_simpan() {
    verify_csrf();
    $kid = (int)($_POST['karyawan_id'] ?? 0);
    $today = date('Y-m-d');
    $ada = q_one('SELECT id FROM absensi WHERE karyawan_id = ? AND tanggal = ?', [$kid, $today]);
    if ($ada) { flash_set('error', 'Karyawan sudah check-in hari ini.'); redirect('?r=custom&c=absen'); }
    db()->prepare('INSERT INTO absensi (karyawan_id, tanggal, jam_masuk, keterangan) VALUES (?,?,?,?)')
        ->execute([$kid, $today, date('H:i'), 'Hadir']);
    flash_set('ok', 'Check-in berhasil tercatat pukul ' . date('H:i') . '.');
    redirect('?r=custom&c=absen');
}
function hris_cuti_setujui() {
    verify_csrf();
    $id = (int)($_GET['id'] ?? 0);
    $keputusan = ($_POST['keputusan'] ?? '') === 'Ditolak' ? 'Ditolak' : 'Disetujui';
    db()->prepare('UPDATE cuti SET status = ? WHERE id = ?')->execute([$keputusan, $id]);
    flash_set('ok', 'Pengajuan cuti kini berstatus ' . $keputusan . '.');
    redirect('?r=custom&c=cuti');
}
function hris_cuti_kelola() {
    $rows = q_all('SELECT c.*, k.nama knama FROM cuti c JOIN karyawan k ON k.id = c.karyawan_id ORDER BY c.id DESC LIMIT 50');
    layout_header('Kelola Cuti', 'custom:cuti');
    page_head('Persetujuan Cuti', 'Setujui atau tolak pengajuan yang masih berstatus Menunggu.', '<a class="btn btn-hantu" href="?r=cuti">Semua Data Cuti</a>');
    if (!$rows) echo '<div class="kosong"><h3>Belum ada pengajuan</h3><p>Pengajuan cuti dari karyawan akan tampil di sini.</p></div>';
    else {
        echo '<div class="tabel-wrap"><table class="tabel"><thead><tr><th>Karyawan</th><th>Jenis</th><th>Periode</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td>' . e($r['knama']) . '</td><td>' . e($r['jenis']) . '</td><td>' . tgl($r['tanggal_mulai']) . ' s.d. ' . tgl($r['tanggal_selesai']) . '</td><td>' . e($r['alasan']) . '</td><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td><td>';
            if ($r['status'] === 'Menunggu') {
                echo '<form method="post" class="inline" action="?r=custom&c=cuti_keputusan&id=' . (int)$r['id'] . '">' . csrf_field() . '<input type="hidden" name="keputusan" value="Disetujui"><button class="btn btn-kecil btn-utama">Setujui</button></form> ';
                echo '<form method="post" class="inline" data-confirm="Tolak pengajuan cuti ini?" action="?r=custom&c=cuti_keputusan&id=' . (int)$r['id'] . '">' . csrf_field() . '<input type="hidden" name="keputusan" value="Ditolak"><button class="btn btn-kecil btn-bahaya">Tolak</button></form>';
            } else echo '—';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    layout_footer();
}
function hris_gaji_generate() {
    verify_csrf();
    $periode = trim($_POST['periode'] ?? date('Y-m'));
    if (!preg_match('/^\d{4}-\d{2}$/', $periode)) { flash_set('error', 'Format periode harus YYYY-MM, mis. 2026-12.'); redirect('?r=custom&c=gaji'); }
    $rows = q_all('SELECT k.id kid, j.gaji_pokok gp, j.tunjangan tj FROM karyawan k JOIN jabatan j ON j.id = k.jabatan_id WHERE k.status = ?', ['Aktif']);
    $n = 0;
    db()->beginTransaction();
    try {
        foreach ($rows as $r) {
            $ada = q_one('SELECT id FROM penggajian WHERE karyawan_id = ? AND periode = ?', [$r['kid'], $periode]);
            if ($ada) continue;
            db()->prepare('INSERT INTO penggajian (karyawan_id, periode, gaji_pokok, tunjangan, potongan, total) VALUES (?,?,?,?,0,?)')
                ->execute([$r['kid'], $periode, $r['gp'], $r['tj'], (int)$r['gp'] + (int)$r['tj']]);
            $n++;
        }
        db()->commit();
        flash_set('ok', 'Penggajian periode ' . $periode . ' dibuat untuk ' . $n . ' karyawan. Periode yang sudah ada tidak digandakan.');
    } catch (Exception $ex) { db()->rollBack(); flash_set('error', 'Gagal membuat penggajian.'); }
    redirect('?r=custom&c=gaji');
}
function hris_gaji() {
    $rows = q_all('SELECT g.*, k.nama knama FROM penggajian g JOIN karyawan k ON k.id = g.karyawan_id ORDER BY g.periode DESC, k.nama LIMIT 100');
    layout_header('Penggajian', 'custom:gaji');
    page_head('Penggajian', 'Buat slip gaji satu periode dari gaji pokok + tunjangan jabatan, lalu kelola potongan pada menu Penggajian.', '');
    echo '<form class="toolbar" method="post" action="?r=custom&c=gaji_generate">' . csrf_field() . '<input type="month" name="periode" value="' . e(date('Y-m')) . '" required style="border:1px solid #c6d2e2;border-radius:10px;padding:9px 12px"><button class="btn btn-utama">Buat Penggajian Periode Ini</button></form>';
    if (!$rows) echo '<div class="kosong"><h3>Belum ada data penggajian</h3><p>Klik tombol di atas untuk membuat slip gaji periode berjalan.</p></div>';
    else {
        echo '<div class="tabel-wrap"><table class="tabel"><thead><tr><th>Periode</th><th>Karyawan</th><th>Gaji Pokok</th><th>Tunjangan</th><th>Potongan</th><th>Total</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . e($r['periode']) . '</td><td>' . e($r['knama']) . '</td><td>' . rp($r['gaji_pokok']) . '</td><td>' . rp($r['tunjangan']) . '</td><td>' . rp($r['potongan']) . '</td><td><b>' . rp($r['total']) . '</b></td></tr>';
        echo '</tbody></table></div>';
    }
    layout_footer();
}
function custom_laporan() {
    $bulan = date('Y-m');
    layout_header('Laporan HR', 'laporan');
    page_head('Laporan Kehadiran & Payroll', 'Ringkasan bulan berjalan. Cetak dengan Ctrl+P.', '<button class="btn btn-hantu" onclick="window.print()">Cetak</button>');
    echo '<div class="kartu"><h3>Kehadiran bulan berjalan</h3><table class="tabel"><tbody>';
    $rows = q_all('SELECT keterangan, COUNT(*) n FROM absensi WHERE substr(tanggal,1,7) = ? GROUP BY keterangan', [$bulan]);
    if (!$rows) echo '<tr><td class="muted">Belum ada absensi bulan ini.</td></tr>';
    foreach ($rows as $r) echo '<tr><td>' . e($r['keterangan']) . '</td><td>' . num($r['n']) . ' catatan</td></tr>';
    echo '</tbody></table></div>';
    echo '<div class="kartu"><h3>Payroll per departemen (' . $bulan . ')</h3><table class="tabel"><thead><tr><th>Departemen</th><th>Karyawan</th><th>Total gaji</th></tr></thead><tbody>';
    $rows = q_all("SELECT d.nama, COUNT(DISTINCT g.karyawan_id) peg, COALESCE(SUM(g.total),0) ttl FROM departemen d LEFT JOIN karyawan k ON k.departemen_id = d.id LEFT JOIN penggajian g ON g.karyawan_id = k.id AND g.periode = ? GROUP BY d.id ORDER BY d.nama", [$bulan]);
    foreach ($rows as $r) echo '<tr><td>' . e($r['nama']) . '</td><td>' . num($r['peg']) . '</td><td>' . rp($r['ttl']) . '</td></tr>';
    echo '</tbody></table></div>';
    layout_footer();
}
function custom_dispatch($c) {
    if ($c === 'absen') hris_absen();
    elseif ($c === 'absen_simpan') hris_absen_simpan();
    elseif ($c === 'cuti') hris_cuti_kelola();
    elseif ($c === 'cuti_keputusan') hris_cuti_setujui();
    elseif ($c === 'gaji') hris_gaji();
    elseif ($c === 'gaji_generate') hris_gaji_generate();
    else { flash_set('error', 'Modul tidak ditemukan.'); redirect('?r=dashboard'); }
}
