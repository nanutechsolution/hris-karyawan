<?php
function dashboard_render() {
    $today = date('Y-m-d'); $bulan = date('Y-m');
    layout_header('Dashboard', 'dashboard');
    page_head('Dashboard HRIS', 'Ringkasan kehadiran dan payroll.', '<a class="btn btn-utama" href="?r=custom&c=absen">Check-in Absensi</a> <a class="btn btn-hantu" href="?r=laporan">Laporan</a>');
    echo '<div class="stat-grid">';
    echo stat_card('Karyawan aktif', num(q_count('karyawan', "status = 'Aktif'")), 'dari ' . num(q_count('karyawan')) . ' tercatat');
    echo stat_card('Hadir hari ini', num(q_count('absensi', 'tanggal = ?', [$today])), tgl($today));
    echo stat_card('Cuti menunggu', num(q_count('cuti', "status = 'Menunggu'")), 'perlu persetujuan');
    $pay = q_one("SELECT COALESCE(SUM(total),0) t FROM penggajian WHERE periode = ?", [$bulan])['t'] ?? 0;
    echo stat_card('Payroll bulan ini', rp($pay), 'periode ' . $bulan);
    echo '</div>';
    echo '<div class="grid-2"><div class="kartu"><h3>Pengajuan cuti terbaru</h3>';
    $rows = q_all("SELECT c.*, k.nama knama FROM cuti c JOIN karyawan k ON k.id = c.karyawan_id ORDER BY c.id DESC LIMIT 6");
    if (!$rows) echo '<p class="muted">Belum ada pengajuan cuti.</p>'; else {
        echo '<table class="tabel"><thead><tr><th>Karyawan</th><th>Jenis</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . e($r['knama']) . '</td><td>' . e($r['jenis']) . '</td><td>' . tgl($r['tanggal_mulai']) . ' s.d. ' . tgl($r['tanggal_selesai']) . '</td><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td></tr>';
        echo '</tbody></table>';
    }
    echo '</div><div class="kartu"><h3>Absensi hari ini</h3>';
    $rows = q_all('SELECT a.*, k.nama knama FROM absensi a JOIN karyawan k ON k.id = a.karyawan_id WHERE a.tanggal = ? ORDER BY a.jam_masuk', [$today]);
    if (!$rows) echo '<p class="muted">Belum ada check-in hari ini.</p>'; else {
        echo '<table class="tabel"><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . e($r['knama']) . '</td><td>' . e($r['jam_masuk']) . '</td><td>' . e($r['keterangan']) . '</td></tr>';
        echo '</tbody></table>';
    }
    echo '</div></div>';
    layout_footer();
}
