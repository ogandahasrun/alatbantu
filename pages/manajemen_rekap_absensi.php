<?php
defined('host') or die('Akses langsung tidak diizinkan.');

// Intercept AJAX search pegawai
if (isset($_GET['ajax_search_pegawai'])) {
    header('Content-Type: application/json');
    $val = trim($_GET['ajax_search_pegawai']);
    $res = [];
    if (strlen($val) >= 2) {
        $q = "%$val%";
        $stmt = $koneksi->prepare("SELECT nik, nama FROM pegawai WHERE stts_aktif = 'AKTIF' AND (nama LIKE ? OR nik LIKE ?) LIMIT 10");
        $stmt->bind_param("ss", $q, $q);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $res[] = ['nik' => $row['nik'], 'nama' => $row['nama']];
        }
        $stmt->close();
    }
    echo json_encode($res);
    exit;
}

// Validasi akses manajemen
if (!isset($user_permissions['manajemen']) || $user_permissions['manajemen'] !== '1') {
    die('<div class="content-card"><h3 style="color:red;">Akses Ditolak</h3><p>Anda tidak memiliki izin untuk mengakses halaman Manajemen.</p></div>');
}

$tgl_awal = $_GET['tgl_awal'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';

// Fallback jika tgl_awal/tgl_akhir kosong (misal pemanggilan awal atau link lama)
if (empty($tgl_awal) || empty($tgl_akhir)) {
    $bulan_tmp = $_GET['bulan'] ?? date('m');
    $tahun_tmp = $_GET['tahun'] ?? date('Y');
    $tgl_awal = date("$tahun_tmp-$bulan_tmp-01");
    $tgl_akhir = date("Y-m-t", strtotime($tgl_awal));
} else {
    $tgl_awal = date('Y-m-d', strtotime($tgl_awal));
    $tgl_akhir = date('Y-m-d', strtotime($tgl_akhir));
}

$nik_peg = $_GET['nik_pegawai'] ?? '';

// Generate array tanggal & daftar (tahun, bulan) unik dalam periode
$period_dates = [];
$period_months = [];

try {
    $start_dt = new DateTime($tgl_awal);
    $end_dt = new DateTime($tgl_akhir);
    if ($start_dt > $end_dt) {
        $tmp = $start_dt;
        $start_dt = $end_dt;
        $end_dt = $tmp;
        $tgl_awal = $start_dt->format('Y-m-d');
        $tgl_akhir = $end_dt->format('Y-m-d');
    }
    
    $end_dt_inc = (clone $end_dt)->modify('+1 day');
    $interval = new DateInterval('P1D');
    $daterange = new DatePeriod($start_dt, $interval, $end_dt_inc);
    
    foreach ($daterange as $dt) {
        $d_str = $dt->format('Y-m-d');
        $y_str = $dt->format('Y');
        $m_str = $dt->format('m');
        $day_num = (int)$dt->format('d');
        
        $period_dates[] = [
            'date' => $d_str,
            'tahun' => $y_str,
            'bulan' => $m_str,
            'day' => $day_num,
            'col' => 'h' . $day_num,
            'display_tgl' => $dt->format('d/m/Y')
        ];
        
        $month_key = $y_str . '-' . $m_str;
        $period_months[$month_key] = ['tahun' => $y_str, 'bulan' => $m_str];
    }
} catch (Exception $e) {
    $tgl_awal = date('Y-m-01');
    $tgl_akhir = date('Y-m-t');
}

// Ambil info pegawai yang dipilih jika ada
$peg_id = 0;
$peg_nama = '';
$peg_dept = '';
if (!empty($nik_peg)) {
    $q_peg = $koneksi->prepare("SELECT id, nama, departemen FROM pegawai WHERE nik = ? LIMIT 1");
    if ($q_peg) {
        $q_peg->bind_param("s", $nik_peg);
        $q_peg->execute();
        $res = $q_peg->get_result();
        if ($d = $res->fetch_assoc()) {
            $peg_id = (int)$d['id'];
            $peg_nama = $d['nama'];
            $peg_dept = $d['departemen'];
        }
        $q_peg->close();
    }
}

// Ambil toleransi keterlambatan
$toleransi = 0;
$q_tol = $koneksi->query("SELECT toleransi FROM set_keterlambatan LIMIT 1");
if ($q_tol && $dt = $q_tol->fetch_assoc()) {
    $toleransi = (int)$dt['toleransi'];
}

// Data Jam Jaga
$map_jam_masuk = [];
if ($peg_id > 0) {
    if (!empty($peg_dept)) {
        $q_jam = $koneksi->prepare("SELECT shift, jam_masuk FROM jam_jaga WHERE dep_id = ?");
        if ($q_jam) {
            $q_jam->bind_param("s", $peg_dept);
            $q_jam->execute();
            $r_jam = $q_jam->get_result();
            while($rj = $r_jam->fetch_assoc()){
                $map_jam_masuk[$rj['shift']] = $rj['jam_masuk'];
            }
            $q_jam->close();
        }
    }
    
    // Fallback jika departemen pegawai '-' atau belum di set di jam_jaga
    if (empty($map_jam_masuk)) {
        $r_jam_fallback = $koneksi->query("SELECT shift, MIN(jam_masuk) as jam_masuk FROM jam_jaga GROUP BY shift");
        if ($r_jam_fallback) {
            while($rj = $r_jam_fallback->fetch_assoc()){
                $map_jam_masuk[$rj['shift']] = $rj['jam_masuk'];
            }
        }
    }
}

// Data Absensi Single Employee
$absensi = [];
if (!empty($nik_peg)) {
    $q_absen = "SELECT 
                    DATE(detail_absensi.tanggal) as tgl,
                    MIN(TIME(detail_absensi.tanggal)) as jam_masuk,
                    MAX(TIME(detail_absensi.tanggal)) as jam_keluar
                FROM pegawai
                INNER JOIN mapping_absensi ON mapping_absensi.nik = pegawai.nik
                INNER JOIN detail_absensi ON detail_absensi.id = mapping_absensi.id
                WHERE pegawai.nik = '" . $koneksi->real_escape_string($nik_peg) . "'
                  AND DATE(detail_absensi.tanggal) BETWEEN '" . $koneksi->real_escape_string($tgl_awal) . "' AND '" . $koneksi->real_escape_string($tgl_akhir) . "'
                GROUP BY DATE(detail_absensi.tanggal)";
    $res_absen = $koneksi->query($q_absen);
    if ($res_absen) {
        while ($row = $res_absen->fetch_assoc()) {
            $absensi[$row['tgl']] = $row;
        }
    }
}

// Data Jadwal Shift Single Employee (Per bulan dalam periode)
$jadwal = [];
if ($peg_id > 0 && !empty($period_months)) {
    $where_months = [];
    foreach ($period_months as $pm) {
        $where_months[] = "(tahun = '" . $koneksi->real_escape_string($pm['tahun']) . "' AND bulan = '" . $koneksi->real_escape_string($pm['bulan']) . "')";
    }
    $str_months = implode(' OR ', $where_months);
    $q_jadwal = "SELECT * FROM jadwal_pegawai WHERE id = " . (int)$peg_id . " AND ($str_months)";
    $res_jadwal = $koneksi->query($q_jadwal);
    if ($res_jadwal) {
        while ($row_j = $res_jadwal->fetch_assoc()) {
            $jadwal[$row_j['tahun']][$row_j['bulan']] = $row_j;
        }
    }
}
?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="page-title">Rekap Absensi Pegawai</h1>
        <p class="text-secondary" style="font-size: 14px;">Melihat perbandingan jadwal pegawai dan data riil scan wajah/sidik jari.</p>
    </div>
    <div>
        <a href="index.php?page=manajemen&sub=upload_absensi" class="btn btn-primary" style="display: flex; align-items: center; gap: 8px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
            Upload Data
        </a>
    </div>
</div>

<div class="content-card">
    <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 20px;">
        <input type="hidden" name="page" value="manajemen">
        <input type="hidden" name="sub" value="rekap_absensi">
        
        <div>
            <label class="form-label">Tgl. Awal Periode</label>
            <input type="date" name="tgl_awal" class="form-control" value="<?= htmlspecialchars($tgl_awal) ?>" required style="width: 160px;">
        </div>

        <div>
            <label class="form-label">Tgl. Akhir Periode</label>
            <input type="date" name="tgl_akhir" class="form-control" value="<?= htmlspecialchars($tgl_akhir) ?>" required style="width: 160px;">
        </div>

        <div class="autocomplete-container" style="flex: 1; min-width: 230px;">
            <label class="form-label">Pegawai (Opsional)</label>
            <input type="text" id="search_pegawai" class="form-control" placeholder="Ketik nama / NIK atau kosongkan..." autocomplete="off" oninput="suggestPegawai(this.value)" value="<?= htmlspecialchars($nik_peg . ($peg_nama ? ' - '.$peg_nama : '')) ?>">
            <input type="hidden" id="selected_nik" name="nik_pegawai" value="<?= htmlspecialchars($nik_peg) ?>">
            <div id="pegawai-suggestions" class="autocomplete-suggestions" style="display: none;"></div>
        </div>

        <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">Tampilkan</button>
    </form>

    <?php if (empty($nik_peg)): ?>
        <?php
        $search_list = $_GET['search_list'] ?? '';
        $allowed_limits = [10 => '10 data', 15 => '15 data', 25 => '25 data', 50 => '50 data', 100 => '100 data', 250 => '250 data', 'semua' => 'Semua'];
        $limit_param = $_GET['limit'] ?? '15';
        if ($limit_param === 'semua') {
            $limit = 9999999;
        } else {
            $limit = (int)$limit_param;
            if (!array_key_exists($limit, $allowed_limits)) {
                $limit = 15;
                $limit_param = 15;
            }
        }
        $page_num = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
        $offset = ($page_num - 1) * ($limit === 9999999 ? 1000 : $limit);
        
        $where = "WHERE stts_aktif = 'AKTIF'";
        $params = [];
        $types = "";
        if (!empty($search_list)) {
            $where .= " AND (nama LIKE ? OR nik LIKE ?)";
            $q = "%$search_list%";
            $params = [$q, $q];
            $types = "ss";
        }
        
        // Count total
        $q_count = "SELECT COUNT(id) as total FROM pegawai $where";
        $stmt_c = $koneksi->prepare($q_count);
        if (!empty($params)) $stmt_c->bind_param($types, ...$params);
        $stmt_c->execute();
        $total_peg = $stmt_c->get_result()->fetch_assoc()['total'];
        $stmt_c->close();
        
        $total_pages = ceil($total_peg / $limit);
        if ($total_pages < 1) $total_pages = 1;
        if ($page_num > $total_pages) {
            $page_num = $total_pages;
            $offset = ($page_num - 1) * $limit;
        }
        
        $q_list = "SELECT id, nik, nama, departemen FROM pegawai $where ORDER BY nama ASC LIMIT $limit OFFSET $offset";
        $stmt_l = $koneksi->prepare($q_list);
        if (!empty($params)) $stmt_l->bind_param($types, ...$params);
        $stmt_l->execute();
        $res_list = $stmt_l->get_result();
        
        $pegawai_list = [];
        $peg_ids = [];
        $peg_niks = [];
        while($p = $res_list->fetch_assoc()) {
            $pegawai_list[] = $p;
            $peg_ids[] = (int)$p['id'];
            $peg_niks[] = "'" . $koneksi->real_escape_string($p['nik']) . "'";
        }
        $stmt_l->close();

        // Fetch jam_jaga
        $map_jam_jaga = []; 
        $r_jam = $koneksi->query("SELECT dep_id, shift, jam_masuk, jam_pulang FROM jam_jaga");
        if ($r_jam) {
            while($rj = $r_jam->fetch_assoc()){
                $map_jam_jaga[$rj['dep_id']][$rj['shift']] = ['masuk' => $rj['jam_masuk'], 'pulang' => $rj['jam_pulang']];
            }
        }
        $r_jam_fallback = $koneksi->query("SELECT shift, MIN(jam_masuk) as jam_masuk, MIN(jam_pulang) as jam_pulang FROM jam_jaga GROUP BY shift");
        $map_jam_fallback = [];
        if ($r_jam_fallback) {
            while($rj = $r_jam_fallback->fetch_assoc()){
                $map_jam_fallback[$rj['shift']] = ['masuk' => $rj['jam_masuk'], 'pulang' => $rj['jam_pulang']];
            }
        }

        $rekap_data = [];
        if (!empty($peg_ids)) {
            // 1. Fetch jadwal for these employees across period months
            $id_list = implode(',', $peg_ids);
            $jadwal_all = [];
            if (!empty($period_months)) {
                $where_months = [];
                foreach ($period_months as $pm) {
                    $where_months[] = "(tahun = '" . $koneksi->real_escape_string($pm['tahun']) . "' AND bulan = '" . $koneksi->real_escape_string($pm['bulan']) . "')";
                }
                $str_months = implode(' OR ', $where_months);
                $q_jadwal = "SELECT * FROM jadwal_pegawai WHERE id IN ($id_list) AND ($str_months)";
                $res_j = $koneksi->query($q_jadwal);
                if ($res_j) {
                    while ($row = $res_j->fetch_assoc()) {
                        $jadwal_all[$row['id']][$row['tahun']][$row['bulan']] = $row;
                    }
                }
            }
            
            // 2. Fetch absensi for these employees within date range
            $nik_list = implode(',', $peg_niks);
            $q_absen = "SELECT 
                            pegawai.id,
                            DATE(detail_absensi.tanggal) as tgl,
                            MIN(TIME(detail_absensi.tanggal)) as jam_masuk,
                            MAX(TIME(detail_absensi.tanggal)) as jam_keluar
                        FROM pegawai
                        INNER JOIN mapping_absensi ON mapping_absensi.nik = pegawai.nik
                        INNER JOIN detail_absensi ON detail_absensi.id = mapping_absensi.id
                        WHERE pegawai.nik IN ($nik_list)
                          AND DATE(detail_absensi.tanggal) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                        GROUP BY pegawai.id, DATE(detail_absensi.tanggal)";
            $res_absen = $koneksi->query($q_absen);
            $absen_all = [];
            if ($res_absen) {
                while ($row = $res_absen->fetch_assoc()) {
                    $absen_all[$row['id']][$row['tgl']] = $row;
                }
            }
            
            // 3. Process the logic for each employee across $period_dates
            foreach ($pegawai_list as $p) {
                $pid = $p['id'];
                $pdept = $p['departemen'];
                
                $count_hadir = 0;
                $count_telat = 0;
                $count_cepat = 0;
                $count_alfa = 0;
                
                $p_absen = $absen_all[$pid] ?? [];
                $jam_map = isset($map_jam_jaga[$pdept]) && !empty($map_jam_jaga[$pdept]) ? $map_jam_jaga[$pdept] : $map_jam_fallback;
                
                foreach ($period_dates as $pdate) {
                    $date_str = $pdate['date'];
                    $y = $pdate['tahun'];
                    $m = $pdate['bulan'];
                    $col_h = $pdate['col'];
                    
                    $shift = $jadwal_all[$pid][$y][$m][$col_h] ?? '-';
                    if ($shift === '') $shift = '-';
                    
                    $absen_hari_ini = $p_absen[$date_str] ?? null;
                    
                    if ($absen_hari_ini) {
                        $count_hadir++;
                        
                        if ($shift !== '-' && isset($jam_map[$shift])) {
                            $j_masuk = $jam_map[$shift]['masuk'];
                            $j_pulang = $jam_map[$shift]['pulang'];
                            
                            $a_masuk = date('H:i:s', strtotime($absen_hari_ini['jam_masuk']));
                            $j_masuk_tol = date('H:i:s', strtotime("+$toleransi minutes", strtotime($j_masuk)));
                            
                            if ($a_masuk > $j_masuk_tol) {
                                $count_telat++;
                            }
                            
                            if ($absen_hari_ini['jam_masuk'] !== $absen_hari_ini['jam_keluar']) {
                                $a_keluar = date('H:i:s', strtotime($absen_hari_ini['jam_keluar']));
                                if ($j_pulang && $a_keluar < $j_pulang) {
                                    $count_cepat++;
                                }
                            }
                        }
                    } else {
                        if ($shift !== '-') {
                            $count_alfa++;
                        }
                    }
                }
                
                $rekap_data[$pid] = [
                    'hadir' => $count_hadir,
                    'telat' => $count_telat,
                    'cepat' => $count_cepat,
                    'alfa' => $count_alfa
                ];
            }
        }
        ?>

        <div style="margin-bottom: 20px; display: flex; gap: 10px; justify-content: space-between; align-items: center; flex-wrap: wrap;">
            <div style="display: flex; gap: 10px; align-items: center;">
                <h3 style="margin: 0; font-size: 16px; color: var(--text-primary);">Daftar Pegawai</h3>
                <button type="button" onclick="copyTableToClipboard('tabelRekapAbsensi')" class="btn btn-secondary" style="padding: 6px 12px; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                    Copy to Clipboard
                </button>
            </div>
            <form method="GET" style="display: flex; gap: 10px; width: 100%; max-width: 300px;">
                <input type="hidden" name="page" value="manajemen">
                <input type="hidden" name="sub" value="rekap_absensi">
                <input type="hidden" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>">
                <input type="hidden" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>">
                <input type="hidden" name="limit" value="<?= htmlspecialchars($limit_param) ?>">
                <input type="text" name="search_list" class="form-control" placeholder="Cari nama / NIK..." value="<?= htmlspecialchars($search_list) ?>">
                <button type="submit" class="btn btn-secondary">Cari</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table-custom" id="tabelRekapAbsensi">
                <thead>
                    <tr>
                        <th>NIK</th>
                        <th>Nama Pegawai</th>
                        <th>Departemen</th>
                        <th style="text-align: center;">Hadir</th>
                        <th style="text-align: center;">Telat</th>
                        <th style="text-align: center;">Cpt. Pulang</th>
                        <th style="text-align: center;">Alfa</th>
                        <th style="width: 120px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($pegawai_list as $p): 
                        $pid = $p['id'];
                        $rd = $rekap_data[$pid] ?? ['hadir'=>0, 'telat'=>0, 'cepat'=>0, 'alfa'=>0];
                    ?>
                    <tr>
                        <td data-label="NIK"><?= htmlspecialchars($p['nik']) ?></td>
                        <td data-label="Nama Pegawai"><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                        <td data-label="Departemen"><?= htmlspecialchars($p['departemen'] ?? '-') ?></td>
                        <td data-label="Hadir" style="text-align: center; color: #059669; font-weight: bold;"><?= $rd['hadir'] ?></td>
                        <td data-label="Telat" style="text-align: center; color: #ea580c; font-weight: bold;"><?= $rd['telat'] ?></td>
                        <td data-label="Cpt. Pulang" style="text-align: center; color: #d97706; font-weight: bold;"><?= $rd['cepat'] ?></td>
                        <td data-label="Alfa" style="text-align: center; color: #dc2626; font-weight: bold;"><?= $rd['alfa'] ?></td>
                        <td data-label="Aksi" style="text-align: center;">
                            <a href="index.php?page=manajemen&sub=rekap_absensi&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>&nik_pegawai=<?= urlencode($p['nik']) ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;">Lihat Rekap</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pegawai_list)): ?>
                    <tr><td colspan="8" style="text-align: center; color: var(--text-secondary); padding: 20px;">Data pegawai tidak ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px; flex-wrap: wrap; gap: 15px; padding: 12px 16px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px;">
            <div style="font-size: 13px; color: var(--text-secondary);">
                Menampilkan <span style="font-weight: 600; color: var(--text-primary);"><?= $total_peg > 0 ? $offset + 1 : 0 ?></span> - <span style="font-weight: 600; color: var(--text-primary);"><?= min($offset + $limit, $total_peg) ?></span> dari <span style="font-weight: 600; color: var(--text-primary);"><?= number_format($total_peg) ?></span> data
            </div>
            
            <div style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <label style="font-size: 13px; color: var(--text-secondary); margin: 0;">Tampil:</label>
                    <select class="form-control" style="width: auto; padding: 4px 10px; height: 32px; font-size: 13px;" onchange="window.location.href='index.php?page=manajemen&sub=rekap_absensi&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>&search_list=<?= urlencode($search_list) ?>&limit=' + this.value + '&p=1'">
                        <?php foreach($allowed_limits as $val => $label): ?>
                            <option value="<?= $val ?>" <?= (string)$limit_param === (string)$val ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="display: flex; align-items: center; gap: 8px;">
                    <label style="font-size: 13px; color: var(--text-secondary); margin: 0;">Ke Halaman:</label>
                    <select class="form-control" style="width: auto; padding: 4px 10px; height: 32px; font-size: 13px;" onchange="window.location.href='index.php?page=manajemen&sub=rekap_absensi&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>&search_list=<?= urlencode($search_list) ?>&limit=<?= urlencode($limit_param) ?>&p=' + this.value">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <option value="<?= $i ?>" <?= $i == $page_num ? 'selected' : '' ?>><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                    <span style="font-size: 13px; color: var(--text-secondary);">dari <?= $total_pages ?></span>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <a href="index.php?page=manajemen&sub=rekap_absensi&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>&limit=<?= urlencode($limit_param) ?>" class="btn btn-secondary" style="text-decoration: none;">&larr; Kembali ke Daftar Pegawai</a>
            <button type="button" onclick="copyTableToClipboard('tabelDetailAbsensi')" class="btn btn-secondary" style="padding: 6px 12px; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                Copy to Clipboard
            </button>
        </div>
        <div class="table-responsive">
            <table class="table-custom" id="tabelDetailAbsensi">
                <thead>
                    <tr>
                        <th style="width: 110px; text-align: center;">Tanggal</th>
                        <th>Jadwal Shift</th>
                        <th>Scan Masuk</th>
                        <th>Scan Keluar</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    foreach ($period_dates as $pdate): 
                        $date_str = $pdate['date'];
                        $y = $pdate['tahun'];
                        $m = $pdate['bulan'];
                        $col_h = $pdate['col'];
                        $display_tgl = $pdate['display_tgl'];
                        
                        $shift_hari_ini = $jadwal[$y][$m][$col_h] ?? '-';
                        if ($shift_hari_ini === '') $shift_hari_ini = '-';
                        
                        $data_absen = $absensi[$date_str] ?? null;
                        
                        $jam_masuk = '-';
                        $jam_keluar = '-';
                        $keterangan = '';
                        $keterangan_color = '';
                        
                        if ($data_absen) {
                            $jam_masuk = date('H:i:s', strtotime($data_absen['jam_masuk']));
                            
                            // Jika min != max (atau ada lebih dari 1 scan beda detik), maka ada jam keluar
                            if ($data_absen['jam_masuk'] !== $data_absen['jam_keluar']) {
                                $jam_keluar = date('H:i:s', strtotime($data_absen['jam_keluar']));
                            }
                            
                            $keterangan = "Hadir";
                            $keterangan_color = 'color: #059669; font-weight: bold;';

                            // Hitung Keterlambatan
                            if ($shift_hari_ini !== '-' && isset($map_jam_masuk[$shift_hari_ini])) {
                                $jadwal_masuk = $map_jam_masuk[$shift_hari_ini];
                                $jadwal_masuk_tol = date('H:i:s', strtotime("+$toleransi minutes", strtotime($jadwal_masuk)));
                                
                                if ($jam_masuk > $jadwal_masuk_tol) {
                                    $selisih = strtotime($jam_masuk) - strtotime($jadwal_masuk);
                                    $menit_telat = floor($selisih / 60);
                                    $keterangan .= " (Telat $menit_telat menit)";
                                    $keterangan_color = 'color: #ea580c; font-weight: bold;'; // Orange untuk telat
                                }
                            }

                        } else {
                            if ($shift_hari_ini !== '-') {
                                $keterangan = "Tidak ada scan";
                                $keterangan_color = 'color: #dc2626; font-weight: bold;';
                            }
                        }
                    ?>
                        <tr>
                            <td data-label="Tanggal" style="text-align: center;"><strong><?= $display_tgl ?></strong></td>
                            <td data-label="Jadwal Shift">
                                <?php if ($shift_hari_ini !== '-'): ?>
                                    <span class="badge badge-primary"><?= htmlspecialchars($shift_hari_ini) ?></span>
                                <?php else: ?>
                                    <span style="color: var(--text-secondary); font-size: 13px;">Libur / Kosong</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Scan Masuk"><?= $jam_masuk ?></td>
                            <td data-label="Scan Keluar"><?= $jam_keluar ?></td>
                            <td data-label="Keterangan" style="<?= $keterangan_color ?>"><?= $keterangan !== '' ? $keterangan : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
let debounceTimer;

async function suggestPegawai(query) {
    clearTimeout(debounceTimer);
    const suggestionsBox = document.getElementById('pegawai-suggestions');
    const hiddenNik = document.getElementById('selected_nik');
    
    if (!query) {
        suggestionsBox.style.display = 'none';
        hiddenNik.value = '';
        return;
    }
    
    if (query.length < 2) return;

    debounceTimer = setTimeout(async () => {
        try {
            const response = await fetch('index.php?page=manajemen&sub=rekap_absensi&ajax_search_pegawai=' + encodeURIComponent(query));
            const data = await response.json();
            
            suggestionsBox.innerHTML = '';
            if (data.length > 0) {
                data.forEach(item => {
                    const div = document.createElement('div');
                    div.className = 'autocomplete-suggestion';
                    div.innerHTML = `<strong>${item.nama}</strong><br><small>${item.nik}</small>`;
                    div.onclick = () => {
                        document.getElementById('search_pegawai').value = item.nik + ' - ' + item.nama;
                        hiddenNik.value = item.nik;
                        suggestionsBox.style.display = 'none';
                    };
                    suggestionsBox.appendChild(div);
                });
                suggestionsBox.style.display = 'block';
            } else {
                suggestionsBox.style.display = 'none';
            }
        } catch (error) {
            console.error('Error fetching pegawai:', error);
        }
    }, 300);
}

document.addEventListener('click', function(e) {
    if (!document.getElementById('search_pegawai').contains(e.target)) {
        document.getElementById('pegawai-suggestions').style.display = 'none';
    }
});

function copyTableToClipboard(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const range = document.createRange();
    range.selectNode(table);
    const selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
    
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            alert('✅ Data tabel berhasil disalin ke clipboard!');
        } else {
            alert('⚠️ Gagal menyalin tabel.');
        }
    } catch (err) {
        alert('⚠️ Gagal menyalin: ' + err);
    }
    selection.removeAllRanges();
}
</script>
