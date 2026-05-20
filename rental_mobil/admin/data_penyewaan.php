<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require_once '../koneksi.php';

// ─── Data aktif (sedang disewa) ───────────────────────
$q = mysqli_query($conn, "
    SELECT p.id_sewa, p.jumlah_sewa, p.tanggal_sewa, p.status,
           u.nama AS nama_penyewa,
           m.nama_mobil, m.harga_sewa, m.kondisi
    FROM penyewaan p
    JOIN user  u ON p.id_user  = u.id_user
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.status = 'disewa'
    ORDER BY p.id_sewa DESC
");

$total_aktif = mysqli_num_rows($q);
$rows = [];
$total_unit = 0;
$total_nilai = 0;

while ($r = mysqli_fetch_assoc($q)) {
    $rows[] = $r;
    $total_unit  += (int) $r['jumlah_sewa'];
    $total_nilai += (int) $r['harga_sewa'] * (int) $r['jumlah_sewa'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Data Penyewaan — RentaCar Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Syne:wght@700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:          #0b0e14;
      --sidebar:     #0e1219;
      --panel:       #12161f;
      --panel2:      #151922;
      --border:      #1e2535;
      --border2:     #252d3d;
      --accent:      #e8b84b;
      --accent2:     #c9973a;
      --accent-dim:  rgba(232,184,75,.12);
      --text:        #eef0f5;
      --muted:       #6b7280;
      --muted2:      #4a5568;
      --success:     #34d399;
      --success-dim: rgba(52,211,153,.1);
      --danger:      #f87171;
      --danger-dim:  rgba(248,113,113,.1);
      --info:        #60a5fa;
      --info-dim:    rgba(96,165,250,.1);
      --warning:     #fbbf24;
      --warning-dim: rgba(251,191,36,.1);
      --sidebar-w:   240px;
      --radius:      14px;
    }

    html, body { height: 100%; font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text); }
    .layout { display: flex; min-height: 100vh; }

    /* ── SIDEBAR ── */
    .sidebar {
      width: var(--sidebar-w); min-height: 100vh;
      background: var(--sidebar); border-right: 1px solid var(--border);
      display: flex; flex-direction: column;
      position: fixed; left: 0; top: 0; bottom: 0; z-index: 100;
      animation: slideInLeft .5s cubic-bezier(.22,1,.36,1) both;
    }
    .sidebar-logo { padding: 28px 24px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 12px; }
    .logo-icon { width: 38px; height: 38px; background: var(--accent); border-radius: 9px; display: grid; place-items: center; flex-shrink: 0; }
    .logo-icon svg { width: 20px; height: 20px; }
    .logo-text { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.2rem; letter-spacing: -.4px; }
    .logo-text span { color: var(--accent); }
    .sidebar-nav { flex: 1; padding: 16px 12px; display: flex; flex-direction: column; gap: 4px; }
    .nav-section-label { font-size: .65rem; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted2); padding: 12px 12px 6px; }
    .nav-item {
      display: flex; align-items: center; gap: 12px;
      padding: 11px 14px; border-radius: 10px; text-decoration: none;
      font-size: .88rem; font-weight: 500; color: var(--muted);
      transition: all .2s; position: relative;
    }
    .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; }
    .nav-item:hover { background: var(--accent-dim); color: var(--text); }
    .nav-item.active { background: var(--accent-dim); color: var(--accent); }
    .nav-item.active::before { content: ''; position: absolute; left: 0; top: 20%; bottom: 20%; width: 3px; background: var(--accent); border-radius: 0 4px 4px 0; }
    .nav-logout { margin: 12px; padding: 12px 14px; border-radius: 10px; display: flex; align-items: center; gap: 12px; color: var(--danger); font-size: .88rem; font-weight: 500; text-decoration: none; border: 1px solid rgba(248,113,113,.15); transition: all .2s; }
    .nav-logout svg { width: 18px; height: 18px; }
    .nav-logout:hover { background: var(--danger-dim); border-color: rgba(248,113,113,.35); }
    .sidebar-user { padding: 16px; border-top: 1px solid var(--border); display: flex; align-items: center; gap: 10px; }
    .user-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--accent-dim); border: 1.5px solid var(--accent); display: grid; place-items: center; font-family: 'Poppins', sans-serif; font-weight: 700; font-size: .85rem; color: var(--accent); flex-shrink: 0; }
    .user-info { min-width: 0; }
    .user-name { font-size: .83rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .user-role { font-size: .72rem; color: var(--muted); margin-top: 1px; }

    /* ── MAIN ── */
    .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
    .topbar {
      height: 68px; background: var(--panel); border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 32px; position: sticky; top: 0; z-index: 50;
      animation: fadeDown .5s cubic-bezier(.22,1,.36,1) both;
    }
    .topbar-left { display: flex; flex-direction: column; }
    .topbar-title { font-family: 'Syne', sans-serif; font-size: 1.1rem; font-weight: 700; letter-spacing: -.3px; }
    .topbar-breadcrumb { font-size: .75rem; color: var(--muted); margin-top: 1px; }
    .topbar-breadcrumb span { color: var(--accent); }
    .topbar-date { font-size: .8rem; color: var(--muted); background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 6px 14px; }
    .page-body { padding: 32px; flex: 1; }

    /* ── STATS ── */
    .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 28px; }
    .stat-card {
      background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius);
      padding: 22px; display: flex; align-items: center; gap: 18px;
      position: relative; overflow: hidden;
      animation: fadeUp .5s cubic-bezier(.22,1,.36,1) both;
    }
    .stat-card:nth-child(2) { animation-delay: .06s; }
    .stat-card:nth-child(3) { animation-delay: .12s; }
    .stat-card::after { content: ''; position: absolute; top: -20px; right: -20px; width: 90px; height: 90px; border-radius: 50%; filter: blur(35px); opacity: .4; }
    .stat-card.orange::after { background: var(--warning); }
    .stat-card.blue::after   { background: var(--info); }
    .stat-card.green::after  { background: var(--success); }
    .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; }
    .stat-icon svg { width: 22px; height: 22px; }
    .stat-card.orange .stat-icon { background: var(--warning-dim); color: var(--warning); }
    .stat-card.blue   .stat-icon { background: var(--info-dim);    color: var(--info); }
    .stat-card.green  .stat-icon { background: var(--success-dim); color: var(--success); }
    .stat-num { font-family: 'Syne', sans-serif; font-size: 1.9rem; font-weight: 800; line-height: 1; }
    .stat-card.orange .stat-num { color: var(--warning); }
    .stat-card.blue   .stat-num { color: var(--info); }
    .stat-card.green  .stat-num { color: var(--success); }
    .stat-num.sm { font-size: 1.1rem; }
    .stat-label { font-size: .75rem; color: var(--muted); margin-top: 5px; }

    /* ── SECTION ── */
    .section { background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius); animation: fadeUp .5s .15s cubic-bezier(.22,1,.36,1) both; }
    .section-header {
      padding: 20px 24px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .section-title { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; }
    .section-sub { font-size: .78rem; color: var(--muted); margin-top: 2px; }
    .header-right { display: flex; align-items: center; gap: 10px; }

    /* search */
    .search-wrap { position: relative; }
    .search-wrap svg { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: var(--muted); pointer-events: none; }
    #searchInput { background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 8px 12px 8px 34px; font-family: 'Poppins', sans-serif; font-size: .83rem; color: var(--text); outline: none; width: 210px; transition: border-color .2s; }
    #searchInput::placeholder { color: var(--muted2); }
    #searchInput:focus { border-color: var(--accent); }

    /* filter tabs */
    .filter-tabs { display: flex; gap: 6px; }
    .filter-tab {
      padding: 6px 14px; border-radius: 7px; font-size: .78rem; font-weight: 600;
      cursor: pointer; border: 1px solid var(--border); background: var(--bg);
      color: var(--muted); transition: all .2s;
    }
    .filter-tab:hover { color: var(--text); border-color: var(--border2); }
    .filter-tab.active { background: var(--accent-dim); color: var(--accent); border-color: rgba(232,184,75,.3); }

    /* ── TABLE ── */
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    thead th {
      padding: 13px 20px; font-size: .71rem; font-weight: 600;
      letter-spacing: 1px; text-transform: uppercase; color: var(--muted);
      text-align: left; border-bottom: 1px solid var(--border);
      white-space: nowrap; background: var(--panel2);
    }
    tbody tr { border-bottom: 1px solid var(--border); transition: background .15s; }
    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: rgba(255,255,255,.025); }
    td { padding: 14px 20px; font-size: .86rem; vertical-align: middle; }

    .td-id { font-family: 'Poppins', sans-serif; font-size: .74rem; color: var(--muted); font-weight: 600; }

    /* penyewa */
    .penyewa-cell { display: flex; align-items: center; gap: 11px; }
    .penyewa-avatar {
      width: 36px; height: 36px; border-radius: 50%;
      background: var(--info-dim); border: 1.5px solid rgba(96,165,250,.3);
      display: grid; place-items: center;
      font-family: 'Poppins', sans-serif; font-weight: 700; font-size: .82rem;
      color: var(--info); flex-shrink: 0; text-transform: uppercase;
    }
    .penyewa-name { font-weight: 600; font-size: .87rem; }

    /* mobil */
    .mobil-cell { display: flex; align-items: center; gap: 10px; }
    .mobil-thumb { width: 36px; height: 36px; background: var(--accent-dim); border-radius: 9px; display: grid; place-items: center; flex-shrink: 0; color: var(--accent); }
    .mobil-thumb svg { width: 18px; height: 18px; }
    .mobil-name { font-weight: 600; font-size: .87rem; }
    .mobil-kondisi { font-size: .72rem; color: var(--muted); margin-top: 1px; }

    .badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: .72rem; font-weight: 600; }
    .badge-dot { width: 6px; height: 6px; border-radius: 50%; }
    .badge-green  { background: var(--success-dim); color: var(--success); }
    .badge-green  .badge-dot { background: var(--success); }
    .badge-orange { background: var(--warning-dim); color: var(--warning); }
    .badge-orange .badge-dot { background: var(--warning); }

    .unit-num { font-family: 'Syne', sans-serif; font-size: .9rem; font-weight: 700; color: var(--text); }
    .harga-val { font-family: 'Syne', sans-serif; font-size: .88rem; font-weight: 700; color: var(--accent); }
    .harga-sub { font-family: 'Poppins', sans-serif; font-size: .7rem; color: var(--muted); font-weight: 400; }

    .date-main { font-size: .85rem; font-weight: 500; }
    .date-since { font-size: .72rem; color: var(--muted); margin-top: 2px; }

    /* duration pill */
    .dur-pill {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 3px 10px; border-radius: 999px;
      background: var(--info-dim); color: var(--info);
      font-size: .72rem; font-weight: 600;
    }
    .dur-pill svg { width: 11px; height: 11px; }

    /* empty */
    .empty-state { padding: 64px 24px; text-align: center; color: var(--muted); }
    .empty-state svg { width: 52px; height: 52px; margin-bottom: 14px; opacity: .25; }
    .empty-state p { font-size: .9rem; }

    /* footer */
    .table-footer {
      padding: 14px 20px; border-top: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      font-size: .78rem; color: var(--muted);
      background: var(--panel2); border-radius: 0 0 var(--radius) var(--radius);
    }
    .footer-summary { display: flex; gap: 20px; align-items: center; }
    .footer-chip {
      display: flex; align-items: center; gap: 6px;
      background: var(--bg); border: 1px solid var(--border);
      border-radius: 7px; padding: 4px 10px; font-size: .75rem;
    }
    .footer-chip strong { color: var(--text); }

    /* alert */
    .alert { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 10px; font-size: .85rem; margin-bottom: 24px; animation: fadeUp .3s ease; }
    .alert-success { background: var(--success-dim); color: var(--success); border: 1px solid rgba(52,211,153,.2); }
    .alert-error   { background: var(--danger-dim);  color: var(--danger);  border: 1px solid rgba(248,113,113,.2); }
    .alert svg { width: 16px; height: 16px; flex-shrink: 0; }

    /* ANIMATIONS */
    @keyframes slideInLeft { from { transform: translateX(-20px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    @keyframes fadeDown    { from { transform: translateY(-10px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    @keyframes fadeUp      { from { transform: translateY(16px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    @keyframes fadeIn      { from { opacity: 0; } to { opacity: 1; } }
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: var(--bg); }
    ::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 99px; }
  </style>
</head>
<body>
<div class="layout">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="logo-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="#0b0e14" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l3 4v5h-8V8z"/>
          <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
        </svg>
      </div>
      <span class="logo-text">Renta<span>Car</span></span>
    </div>

    <nav class="sidebar-nav">
      <span class="nav-section-label">Menu Utama</span>

      <a href="dashboard.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
        </svg>
        Dashboard
      </a>

      <!-- <a href="data_mobil.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l3 4v5h-8V8z"/>
          <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
        </svg>
        Data Mobil
      </a> -->

      <a href="data_penyewaan.php" class="nav-item active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
          <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
        </svg>
        Data Penyewaan
      </a>

      <a href="laporan.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
          <line x1="6" y1="20" x2="6" y2="14"/><line x1="2" y1="20" x2="22" y2="20"/>
        </svg>
        Laporan
      </a>
    </nav>

    <a href="../logout.php" class="nav-logout">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Logout
    </a>

    <div class="sidebar-user">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['nama'], 0, 1)) ?></div>
      <div class="user-info">
        <div class="user-name"><?= htmlspecialchars($_SESSION['nama']) ?></div>
        <div class="user-role">Administrator</div>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main">
    <div class="topbar">
      <div class="topbar-left">
        <div class="topbar-title">Data Penyewaan</div>
        <div class="topbar-breadcrumb">RentaCar / <span>Mobil Disewa</span></div>
      </div>
      <div class="topbar-date"><?= date('d F Y') ?></div>
    </div>

    <div class="page-body">

      <?php if (isset($_GET['msg'])): ?>
      <div class="alert alert-success">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        <?= htmlspecialchars($_GET['msg']) ?>
      </div>
      <?php endif; ?>
      <?php if (isset($_GET['err'])): ?>
      <div class="alert alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= htmlspecialchars($_GET['err']) ?>
      </div>
      <?php endif; ?>

      <!-- STATS -->
      <div class="stats-grid">
        <div class="stat-card orange">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l3 4v5h-8V8z"/>
              <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
            </svg>
          </div>
          <div>
            <div class="stat-num"><?= $total_aktif ?></div>
            <div class="stat-label">Transaksi Aktif</div>
          </div>
        </div>

        <div class="stat-card blue">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
              <circle cx="9" cy="7" r="4"/>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
          </div>
          <div>
            <div class="stat-num"><?= $total_unit ?></div>
            <div class="stat-label">Total Unit Disewa</div>
          </div>
        </div>

        <div class="stat-card green">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
          </div>
          <div>
            <div class="stat-num sm">Rp <?= number_format($total_nilai, 0, ',', '.') ?></div>
            <div class="stat-label">Nilai Sewa Aktif /hari</div>
          </div>
        </div>
      </div>

      <!-- TABLE -->
      <div class="section">
        <div class="section-header">
          <div>
            <div class="section-title">Kendaraan Sedang Disewa</div>
            <div class="section-sub">Data real-time penyewaan yang masih aktif</div>
          </div>
          <div class="header-right">
            <div class="search-wrap">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
              <input type="text" id="searchInput" placeholder="Cari penyewa / mobil...">
            </div>
          </div>
        </div>

        <div class="table-wrap">
          <table id="tabelSewa">
            <thead>
              <tr>
                <th>#</th>
                <th>Penyewa</th>
                <th>Kendaraan</th>
                <th>Jumlah Unit</th>
                <th>Harga/Hari</th>
                <th>Total/Hari</th>
                <th>Tanggal Sewa</th>
                <th>Durasi</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($rows)): ?>
              <tr>
                <td colspan="9">
                  <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
                      <rect x="1" y="3" width="15" height="13" rx="2"/>
                      <path d="M16 8h5l3 4v5h-8V8z"/>
                      <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                    </svg>
                    <p>Tidak ada kendaraan yang sedang disewa saat ini.</p>
                  </div>
                </td>
              </tr>
              <?php else: ?>
              <?php foreach ($rows as $i => $r):
                $hari_berjalan = (int) floor((time() - strtotime($r['tanggal_sewa'])) / 86400);
                $hari_berjalan = max($hari_berjalan, 0);
                $total_per_hari = (int)$r['harga_sewa'] * (int)$r['jumlah_sewa'];
              ?>
              <tr>
                <td><span class="td-id"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span></td>

                <td>
                  <div class="penyewa-cell">
                    <div class="penyewa-avatar"><?= strtoupper(substr($r['nama_penyewa'], 0, 1)) ?></div>
                    <span class="penyewa-name"><?= htmlspecialchars($r['nama_penyewa']) ?></span>
                  </div>
                </td>

                <td>
                  <div class="mobil-cell">
                    <div class="mobil-thumb">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l3 4v5h-8V8z"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                      </svg>
                    </div>
                    <div>
                      <div class="mobil-name"><?= htmlspecialchars($r['nama_mobil']) ?></div>
                      <div class="mobil-kondisi">Kondisi: <?= htmlspecialchars($r['kondisi']) ?></div>
                    </div>
                  </div>
                </td>

                <td>
                  <span class="unit-num"><?= $r['jumlah_sewa'] ?></span>
                  <span style="font-size:.74rem;color:var(--muted)"> unit</span>
                </td>

                <td>
                  <span class="harga-val">Rp <?= number_format($r['harga_sewa'], 0, ',', '.') ?></span>
                  <div class="harga-sub">/unit/hari</div>
                </td>

                <td>
                  <span class="harga-val">Rp <?= number_format($total_per_hari, 0, ',', '.') ?></span>
                  <div class="harga-sub">/hari</div>
                </td>

                <td>
                  <div class="date-main"><?= date('d M Y', strtotime($r['tanggal_sewa'])) ?></div>
                  <div class="date-since"><?= date('H:i', strtotime($r['tanggal_sewa'])) ?> WIB</div>
                </td>

                <td>
                  <span class="dur-pill">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <?= $hari_berjalan ?> hari
                  </span>
                </td>

                <td>
                  <span class="badge badge-orange">
                    <span class="badge-dot"></span>
                    Disewa
                  </span>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <div class="footer-summary">
            <div class="footer-chip">
              Aktif: <strong><?= $total_aktif ?> transaksi</strong>
            </div>
            <div class="footer-chip">
              Unit: <strong><?= $total_unit ?> unit</strong>
            </div>
            <div class="footer-chip">
              Nilai: <strong>Rp <?= number_format($total_nilai, 0, ',', '.') ?>/hari</strong>
            </div>
          </div>
          <span><?= date('d M Y, H:i') ?> WIB</span>
        </div>
      </div>

    </div>
  </main>
</div>

<script>
  document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tabelSewa tbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });

  setTimeout(() => {
    document.querySelectorAll('.alert').forEach(a => {
      a.style.transition = 'opacity .4s';
      a.style.opacity = '0';
      setTimeout(() => a.remove(), 400);
    });
  }, 4000);
</script>
</body>
</html>