<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'penyewa') {
    header("Location: ../index.php");
    exit();
}
require_once '../koneksi.php';

$id_user = (int) $_SESSION['id_user'];

$q = mysqli_query($conn, "
    SELECT p.id_sewa, p.jumlah_sewa, p.tanggal_sewa, p.tanggal_kembali, p.status,
           m.nama_mobil, m.kondisi, m.harga_sewa
    FROM penyewaan p
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.id_user = $id_user
    ORDER BY p.id_sewa DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Riwayat Sewa — RentaCar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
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
    html, body { height: 100%; font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); }
    .layout { display: flex; min-height: 100vh; }

    /* SIDEBAR */
    .sidebar {
      width: var(--sidebar-w); min-height: 100vh;
      background: var(--sidebar); border-right: 1px solid var(--border);
      display: flex; flex-direction: column;
      position: fixed; left: 0; top: 0; bottom: 0; z-index: 100;
      animation: slideInLeft .5s cubic-bezier(.22,1,.36,1) both;
    }
    .sidebar-logo {
      padding: 28px 24px 24px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; gap: 12px;
    }
    .logo-icon {
      width: 38px; height: 38px; background: var(--accent);
      border-radius: 9px; display: grid; place-items: center; flex-shrink: 0;
    }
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
    .nav-item.active::before {
      content: ''; position: absolute; left: 0; top: 20%; bottom: 20%;
      width: 3px; background: var(--accent); border-radius: 0 4px 4px 0;
    }
    .nav-logout {
      margin: 12px; padding: 12px 14px; border-radius: 10px;
      display: flex; align-items: center; gap: 12px;
      color: var(--danger); font-size: .88rem; font-weight: 500;
      text-decoration: none; border: 1px solid rgba(248,113,113,.15); transition: all .2s;
    }
    .nav-logout svg { width: 18px; height: 18px; }
    .nav-logout:hover { background: var(--danger-dim); border-color: rgba(248,113,113,.35); }
    .sidebar-user {
      padding: 16px; border-top: 1px solid var(--border);
      display: flex; align-items: center; gap: 10px;
    }
    .user-avatar {
      width: 34px; height: 34px; border-radius: 50%;
      background: var(--info-dim); border: 1.5px solid var(--info);
      display: grid; place-items: center;
      font-family: 'Syne', sans-serif; font-weight: 700; font-size: .85rem;
      color: var(--info); flex-shrink: 0;
    }
    .user-info { min-width: 0; }
    .user-name { font-size: .83rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .user-role { font-size: .72rem; color: var(--muted); margin-top: 1px; }

    /* MAIN */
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

    /* STATS */
    .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 28px; }
    .stat-card {
      background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius);
      padding: 20px 24px; display: flex; align-items: center; gap: 16px;
      animation: fadeUp .5s cubic-bezier(.22,1,.36,1) both;
    }
    .stat-icon {
      width: 44px; height: 44px; border-radius: 11px;
      display: grid; place-items: center; flex-shrink: 0;
    }
    .stat-icon svg { width: 20px; height: 20px; }
    .stat-icon.gold   { background: var(--accent-dim); color: var(--accent); }
    .stat-icon.green  { background: var(--success-dim); color: var(--success); }
    .stat-icon.orange { background: var(--warning-dim); color: var(--warning); }
    .stat-num { font-family: 'Syne', sans-serif; font-size: 1.6rem; font-weight: 800; line-height: 1; }
    .stat-label { font-size: .75rem; color: var(--muted); margin-top: 4px; }

    /* SECTION */
    .section { background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius); animation: fadeUp .5s .1s cubic-bezier(.22,1,.36,1) both; }
    .section-header {
      padding: 20px 24px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .section-title { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; }
    .section-sub { font-size: .78rem; color: var(--muted); margin-top: 2px; }
    .search-wrap { position: relative; }
    .search-wrap svg { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: var(--muted); pointer-events: none; }
    #searchInput {
      background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
      padding: 8px 12px 8px 34px; font-family: 'DM Sans', sans-serif;
      font-size: .83rem; color: var(--text); outline: none; width: 200px; transition: border-color .2s;
    }
    #searchInput::placeholder { color: var(--muted2); }
    #searchInput:focus { border-color: var(--accent); }

    /* TABLE */
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    thead th {
      padding: 13px 20px; font-size: .72rem; font-weight: 600;
      letter-spacing: 1px; text-transform: uppercase; color: var(--muted);
      text-align: left; border-bottom: 1px solid var(--border);
      white-space: nowrap; background: var(--panel2);
    }
    tbody tr { border-bottom: 1px solid var(--border); transition: background .15s; }
    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: rgba(255,255,255,.02); }
    td { padding: 14px 20px; font-size: .86rem; color: var(--text); vertical-align: middle; }
    .td-id { font-family: 'Syne', sans-serif; font-size: .75rem; color: var(--muted); font-weight: 600; }
    .car-name { display: flex; align-items: center; gap: 12px; }
    .car-thumb {
      width: 40px; height: 40px; background: var(--accent-dim);
      border-radius: 10px; display: grid; place-items: center; flex-shrink: 0; color: var(--accent);
    }
    .car-thumb svg { width: 20px; height: 20px; }
    .car-meta { display: flex; flex-direction: column; gap: 2px; }
    .car-meta-name { font-size: .88rem; font-weight: 600; }
    .car-meta-sub { font-size: .74rem; color: var(--muted); }

    .badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: .72rem; font-weight: 600; }
    .badge-dot { width: 6px; height: 6px; border-radius: 50%; }
    .badge-green  { background: var(--success-dim); color: var(--success); }
    .badge-green  .badge-dot { background: var(--success); }
    .badge-orange { background: var(--warning-dim); color: var(--warning); }
    .badge-orange .badge-dot { background: var(--warning); }

    .harga { font-family: 'Syne', sans-serif; font-size: .88rem; font-weight: 700; color: var(--accent); }
    .date-cell { display: flex; flex-direction: column; gap: 2px; }
    .date-main { font-size: .86rem; font-weight: 500; }
    .date-sub  { font-size: .72rem; color: var(--muted); }

    /* BUTTONS */
    .btn {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 8px 14px; border-radius: 8px;
      font-family: 'DM Sans', sans-serif; font-size: .83rem; font-weight: 600;
      cursor: pointer; border: none; text-decoration: none; transition: all .2s;
    }
    .btn svg { width: 14px; height: 14px; }
    .btn-return { background: var(--warning-dim); color: var(--warning); border: 1px solid rgba(251,191,36,.25); }
    .btn-return:hover { background: rgba(251,191,36,.2); border-color: rgba(251,191,36,.5); transform: translateY(-1px); }
    .btn-done { background: var(--success-dim); color: var(--success); border: 1px solid rgba(52,211,153,.2); font-size: .78rem; padding: 6px 12px; cursor: default; }

    .table-footer {
      padding: 14px 20px; border-top: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      font-size: .78rem; color: var(--muted); background: var(--panel2);
      border-radius: 0 0 var(--radius) var(--radius);
    }

    /* ALERT */
    .alert {
      display: flex; align-items: center; gap: 10px;
      padding: 12px 16px; border-radius: 10px; font-size: .85rem;
      margin-bottom: 24px; animation: fadeUp .3s ease;
    }
    .alert-success { background: var(--success-dim); color: var(--success); border: 1px solid rgba(52,211,153,.2); }
    .alert-error   { background: var(--danger-dim);  color: var(--danger);  border: 1px solid rgba(248,113,113,.2); }
    .alert svg { width: 16px; height: 16px; flex-shrink: 0; }

    /* EMPTY */
    .empty-state { padding: 60px 24px; text-align: center; color: var(--muted); }
    .empty-state svg { width: 48px; height: 48px; margin-bottom: 12px; opacity: .3; }
    .empty-state p { font-size: .9rem; }
    .empty-state a { color: var(--accent); text-decoration: none; font-weight: 600; }

    /* MODAL */
    .modal-overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,.72);
      backdrop-filter: blur(5px); z-index: 200;
      display: none; align-items: center; justify-content: center; padding: 20px;
    }
    .modal-overlay.open { display: flex; animation: fadeIn .2s ease; }
    .modal {
      background: var(--panel); border: 1px solid var(--border2);
      border-radius: 20px; width: 100%; max-width: 420px;
      box-shadow: 0 32px 80px rgba(0,0,0,.6);
      animation: scaleIn .25s cubic-bezier(.22,1,.36,1);
    }
    .modal-header { padding: 24px 24px 0; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .modal-title-wrap { display: flex; align-items: center; gap: 12px; }
    .modal-icon {
      width: 44px; height: 44px; background: var(--warning-dim);
      border-radius: 11px; display: grid; place-items: center; color: var(--warning);
    }
    .modal-icon svg { width: 22px; height: 22px; }
    .modal-title { font-family: 'Syne', sans-serif; font-size: 1.05rem; font-weight: 700; }
    .modal-sub { font-size: .78rem; color: var(--muted); margin-top: 2px; }
    .modal-close {
      background: var(--bg); border: 1px solid var(--border); color: var(--muted);
      width: 32px; height: 32px; border-radius: 8px; cursor: pointer;
      display: grid; place-items: center; flex-shrink: 0; transition: all .2s;
    }
    .modal-close:hover { color: var(--text); }
    .modal-close svg { width: 16px; height: 16px; }
    .modal-body { padding: 20px 24px; }
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 16px; }
    .info-item {
      background: var(--bg); border: 1px solid var(--border);
      border-radius: 9px; padding: 12px 14px;
    }
    .info-item-label { font-size: .7rem; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 4px; }
    .info-item-val { font-size: .88rem; font-weight: 600; }
    .info-item-val.accent { color: var(--accent); font-family: 'Syne', sans-serif; }
    .info-item-val.warning { color: var(--warning); }
    .confirm-note {
      background: var(--warning-dim); border: 1px solid rgba(251,191,36,.2);
      border-radius: 9px; padding: 12px 14px;
      font-size: .82rem; color: var(--warning); display: flex; gap: 8px; align-items: flex-start;
    }
    .confirm-note svg { width: 15px; height: 15px; flex-shrink: 0; margin-top: 1px; }
    .modal-footer { padding: 0 24px 24px; display: flex; justify-content: flex-end; gap: 10px; }
    .btn-ghost { background: var(--bg); color: var(--muted); border: 1px solid var(--border); }
    .btn-ghost:hover { color: var(--text); border-color: var(--border2); }
    .btn-confirm { background: var(--warning); color: #0b0e14; font-weight: 700; }
    .btn-confirm:hover { background: #f59e0b; box-shadow: 0 4px 16px rgba(251,191,36,.3); transform: translateY(-1px); }

    /* ANIMATIONS */
    @keyframes slideInLeft { from { transform: translateX(-20px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    @keyframes fadeDown    { from { transform: translateY(-10px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    @keyframes fadeUp      { from { transform: translateY(16px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    @keyframes fadeIn      { from { opacity: 0; } to { opacity: 1; } }
    @keyframes scaleIn     { from { transform: scale(.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }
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
      <span class="nav-section-label">Menu</span>
      <a href="dashboard.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
        </svg>
        Dashboard
      </a>
      <a href="riwayat.php" class="nav-item active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
          <line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="12" y2="17"/>
        </svg>
        Riwayat Sewa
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
        <div class="user-role">Penyewa</div>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main">
    <div class="topbar">
      <div class="topbar-left">
        <div class="topbar-title">Riwayat Sewa</div>
        <div class="topbar-breadcrumb">RentaCar / <span>Riwayat</span></div>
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

      <?php
      // Hitung stats
      $rows = [];
      $total = $disewa = $kembali = 0;
      if ($q) {
        while ($r = mysqli_fetch_assoc($q)) { $rows[] = $r; $total++; if ($r['status'] === 'dikembalikan') $kembali++; else $disewa++; }
      }
      ?>

      <!-- STATS -->
      <div class="stats-row">
        <div class="stat-card">
          <div class="stat-icon gold">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
            </svg>
          </div>
          <div>
            <div class="stat-num"><?= $total ?></div>
            <div class="stat-label">Total Transaksi</div>
          </div>
        </div>
        <div class="stat-card" style="animation-delay:.05s">
          <div class="stat-icon orange">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l3 4v5h-8V8z"/>
              <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
            </svg>
          </div>
          <div>
            <div class="stat-num" style="color:var(--warning)"><?= $disewa ?></div>
            <div class="stat-label">Sedang Disewa</div>
          </div>
        </div>
        <div class="stat-card" style="animation-delay:.1s">
          <div class="stat-icon green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
          </div>
          <div>
            <div class="stat-num" style="color:var(--success)"><?= $kembali ?></div>
            <div class="stat-label">Dikembalikan</div>
          </div>
        </div>
      </div>

      <!-- TABLE -->
      <div class="section">
        <div class="section-header">
          <div>
            <div class="section-title">Daftar Riwayat Sewa</div>
            <div class="section-sub">Semua transaksi sewa kendaraan Anda</div>
          </div>
          <div class="search-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="searchInput" placeholder="Cari mobil...">
          </div>
        </div>

        <div class="table-wrap">
          <table id="tabelRiwayat">
            <thead>
              <tr>
                <th>#</th>
                <th>Kendaraan</th>
                <th>Jumlah</th>
                <th>Tanggal Sewa</th>
                <th>Tanggal Kembali</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($rows)): ?>
              <tr>
                <td colspan="7">
                  <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                    </svg>
                    <p>Belum ada riwayat sewa. <a href="dashboard.php">Sewa sekarang →</a></p>
                  </div>
                </td>
              </tr>
              <?php else: ?>
              <?php foreach ($rows as $i => $r):
                $sudah_kembali = ($r['status'] === 'dikembalikan');
              ?>
              <tr>
                <td><span class="td-id"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span></td>
                <td>
                  <div class="car-name">
                    <div class="car-thumb">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l3 4v5h-8V8z"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                      </svg>
                    </div>
                    <div class="car-meta">
                      <span class="car-meta-name"><?= htmlspecialchars($r['nama_mobil']) ?></span>
                      <span class="car-meta-sub">Kondisi: <?= htmlspecialchars($r['kondisi']) ?></span>
                    </div>
                  </div>
                </td>
                <td><span class="harga"><?= $r['jumlah_sewa'] ?> <small style="color:var(--muted);font-family:'DM Sans',sans-serif;font-size:.72rem">unit</small></span></td>
                <td>
                  <div class="date-cell">
                    <span class="date-main"><?= date('d M Y', strtotime($r['tanggal_sewa'])) ?></span>
                  </div>
                </td>
                <td>
                  <div class="date-cell">
                    <?php if ($r['tanggal_kembali']): ?>
                      <span class="date-main"><?= date('d M Y', strtotime($r['tanggal_kembali'])) ?></span>
                    <?php else: ?>
                      <span class="date-sub">—</span>
                    <?php endif; ?>
                  </div>
                </td>
                <td>
                  <?php if ($sudah_kembali): ?>
                  <span class="badge badge-green"><span class="badge-dot"></span>Dikembalikan</span>
                  <?php else: ?>
                  <span class="badge badge-orange"><span class="badge-dot"></span>Disewa</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($sudah_kembali): ?>
                  <span class="btn btn-done">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                    Selesai
                  </span>
                  <?php else: ?>
                  <button class="btn btn-return" onclick="bukaModa(
                    '<?= $r['id_sewa'] ?>',
                    '<?= addslashes($r['nama_mobil']) ?>',
                    '<?= $r['jumlah_sewa'] ?>',
                    '<?= date('d M Y', strtotime($r['tanggal_sewa'])) ?>'
                  )">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4"/>
                    </svg>
                    Kembalikan
                  </button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <span><?= $total ?> transaksi ditemukan</span>
          <span><?= date('d M Y, H:i') ?> WIB</span>
        </div>
      </div>

    </div>
  </main>
</div>

<!-- MODAL KONFIRMASI PENGEMBALIAN -->
<div class="modal-overlay" id="modal-kembali">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title-wrap">
        <div class="modal-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4"/>
          </svg>
        </div>
        <div>
          <div class="modal-title">Konfirmasi Pengembalian</div>
          <div class="modal-sub">Pastikan kendaraan sudah siap dikembalikan</div>
        </div>
      </div>
      <button class="modal-close" onclick="tutupModal()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>

    <div class="modal-body">
      <div class="info-grid">
        <div class="info-item">
          <div class="info-item-label">Kendaraan</div>
          <div class="info-item-val" id="m-nama">—</div>
        </div>
        <div class="info-item">
          <div class="info-item-label">Jumlah Unit</div>
          <div class="info-item-val accent" id="m-jumlah">—</div>
        </div>
        <div class="info-item" style="grid-column:span 2">
          <div class="info-item-label">Tanggal Sewa</div>
          <div class="info-item-val" id="m-tgl">—</div>
        </div>
      </div>
      <div class="confirm-note">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        Stok unit akan otomatis bertambah setelah pengembalian dikonfirmasi.
      </div>
    </div>

    <form method="POST" action="proses_pengembalian.php">
      <input type="hidden" name="id_sewa" id="m-id-sewa">
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="tutupModal()">Batal</button>
        <button type="submit" class="btn btn-confirm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px">
            <polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4"/>
          </svg>
          Ya, Kembalikan
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  function bukaModa(id, nama, jumlah, tgl) {
    document.getElementById('m-id-sewa').value = id;
    document.getElementById('m-nama').textContent   = nama;
    document.getElementById('m-jumlah').textContent = jumlah + ' unit';
    document.getElementById('m-tgl').textContent    = tgl;
    document.getElementById('modal-kembali').classList.add('open');
  }

  function tutupModal() {
    document.getElementById('modal-kembali').classList.remove('open');
  }

  document.getElementById('modal-kembali').addEventListener('click', function(e) {
    if (e.target === this) tutupModal();
  });

  document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupModal(); });

  document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tabelRiwayat tbody tr').forEach(tr => {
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