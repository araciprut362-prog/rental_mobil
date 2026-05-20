<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'penyewa') {
    header("Location: ../index.php");
    exit();
}
require_once '../koneksi.php';

// ─── Data ─────────────────────────────────────────────
$id_user     = $_SESSION['id_user'];
$total_sewa  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM penyewaan WHERE id_user=$id_user AND status='disewa'"))[0];
$total_unit  = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_sewa),0) FROM penyewaan WHERE id_user=$id_user AND status='disewa'"))[0];
$mobil_tersedia = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM mobil WHERE jumlah > 0"))[0];

// ─── Daftar mobil tersedia ─────────────────────────────
$q_mobil = mysqli_query($conn, "SELECT * FROM mobil ORDER BY jumlah DESC, nama_mobil ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard Penyewa — RentaCar</title>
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
      --sidebar-w:   240px;
      --radius:      14px;
    }

    html, body { height: 100%; font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); }

    /* ══ LAYOUT ══ */
    .layout { display: flex; min-height: 100vh; }

    /* ══ SIDEBAR ══ */
    .sidebar {
      width: var(--sidebar-w);
      min-height: 100vh;
      background: var(--sidebar);
      border-right: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      position: fixed;
      left: 0; top: 0; bottom: 0;
      z-index: 100;
      animation: slideInLeft .5s cubic-bezier(.22,1,.36,1) both;
    }

    .sidebar-logo {
      padding: 28px 24px 24px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .logo-icon {
      width: 38px; height: 38px;
      background: var(--accent);
      border-radius: 9px;
      display: grid;
      place-items: center;
      flex-shrink: 0;
    }

    .logo-icon svg { width: 20px; height: 20px; }

    .logo-text {
      font-family: 'Syne', sans-serif;
      font-weight: 800;
      font-size: 1.2rem;
      letter-spacing: -.4px;
    }

    .logo-text span { color: var(--accent); }

    .sidebar-nav { flex: 1; padding: 16px 12px; display: flex; flex-direction: column; gap: 4px; }

    .nav-section-label {
      font-size: .65rem;
      font-weight: 600;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      color: var(--muted2);
      padding: 12px 12px 6px;
    }

    .nav-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 11px 14px;
      border-radius: 10px;
      text-decoration: none;
      font-size: .88rem;
      font-weight: 500;
      color: var(--muted);
      transition: all .2s;
      position: relative;
    }

    .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; }

    .nav-item:hover { background: var(--accent-dim); color: var(--text); }

    .nav-item.active {
      background: var(--accent-dim);
      color: var(--accent);
    }

    .nav-item.active::before {
      content: '';
      position: absolute;
      left: 0; top: 20%; bottom: 20%;
      width: 3px;
      background: var(--accent);
      border-radius: 0 4px 4px 0;
    }

    .nav-logout {
      margin: 12px;
      padding: 12px 14px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      gap: 12px;
      color: var(--danger);
      font-size: .88rem;
      font-weight: 500;
      text-decoration: none;
      border: 1px solid rgba(248,113,113,.15);
      transition: all .2s;
    }

    .nav-logout svg { width: 18px; height: 18px; }
    .nav-logout:hover { background: var(--danger-dim); border-color: rgba(248,113,113,.35); }

    .sidebar-user {
      padding: 16px;
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .user-avatar {
      width: 34px; height: 34px;
      border-radius: 50%;
      background: var(--info-dim);
      border: 1.5px solid var(--info);
      display: grid;
      place-items: center;
      font-family: 'Syne', sans-serif;
      font-weight: 700;
      font-size: .85rem;
      color: var(--info);
      flex-shrink: 0;
    }

    .user-info { min-width: 0; }
    .user-name { font-size: .83rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .user-role { font-size: .72rem; color: var(--muted); margin-top: 1px; }

    /* ══ MAIN ══ */
    .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

    /* ── Topbar ── */
    .topbar {
      height: 68px;
      background: var(--panel);
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 32px;
      position: sticky;
      top: 0; z-index: 50;
      animation: fadeDown .5s cubic-bezier(.22,1,.36,1) both;
    }

    .topbar-left { display: flex; flex-direction: column; }

    .topbar-title {
      font-family: 'Syne', sans-serif;
      font-size: 1.1rem;
      font-weight: 700;
      letter-spacing: -.3px;
    }

    .topbar-breadcrumb { font-size: .75rem; color: var(--muted); margin-top: 1px; }
    .topbar-breadcrumb span { color: var(--accent); }

    .topbar-right { display: flex; align-items: center; gap: 12px; }

    .topbar-date {
      font-size: .8rem;
      color: var(--muted);
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 6px 14px;
    }

    /* ── Page Body ── */
    .page-body { padding: 32px; flex: 1; }

    /* ══ WELCOME BANNER ══ */
    .welcome-banner {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 28px 32px;
      margin-bottom: 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 24px;
      position: relative;
      overflow: hidden;
      animation: fadeUp .5s cubic-bezier(.22,1,.36,1) both;
    }

    .welcome-banner::before {
      content: '';
      position: absolute;
      right: -40px; top: -40px;
      width: 200px; height: 200px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(232,184,75,.12) 0%, transparent 70%);
    }

    .welcome-text h2 {
      font-family: 'Syne', sans-serif;
      font-size: 1.4rem;
      font-weight: 700;
      letter-spacing: -.4px;
    }

    .welcome-text h2 span { color: var(--accent); }

    .welcome-text p {
      font-size: .88rem;
      color: var(--muted);
      margin-top: 6px;
    }

    .welcome-stats {
      display: flex;
      gap: 32px;
      flex-shrink: 0;
    }

    .ws-item { text-align: center; }

    .ws-num {
      font-family: 'Syne', sans-serif;
      font-size: 1.8rem;
      font-weight: 800;
      color: var(--accent);
      line-height: 1;
    }

    .ws-label { font-size: .72rem; color: var(--muted); margin-top: 4px; text-transform: uppercase; letter-spacing: .5px; }

    .ws-divider { width: 1px; background: var(--border); align-self: stretch; }

    /* ══ SECTION ══ */
    .section {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      animation: fadeUp .5s .1s cubic-bezier(.22,1,.36,1) both;
    }

    .section-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    .section-title-wrap { display: flex; flex-direction: column; gap: 2px; }
    .section-title { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; }
    .section-sub { font-size: .78rem; color: var(--muted); }

    .search-wrap { position: relative; }
    .search-wrap svg {
      position: absolute; left: 11px; top: 50%;
      transform: translateY(-50%);
      width: 15px; height: 15px;
      color: var(--muted); pointer-events: none;
    }

    #searchInput {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 8px 12px 8px 34px;
      font-family: 'DM Sans', sans-serif;
      font-size: .83rem;
      color: var(--text);
      outline: none;
      width: 200px;
      transition: border-color .2s;
    }

    #searchInput::placeholder { color: var(--muted2); }
    #searchInput:focus { border-color: var(--accent); }

    /* ══ TABLE ══ */
    .table-wrap { overflow-x: auto; }

    table { width: 100%; border-collapse: collapse; }

    thead th {
      padding: 13px 20px;
      font-size: .72rem;
      font-weight: 600;
      letter-spacing: 1px;
      text-transform: uppercase;
      color: var(--muted);
      text-align: left;
      border-bottom: 1px solid var(--border);
      white-space: nowrap;
      background: var(--panel2);
    }

    tbody tr { border-bottom: 1px solid var(--border); transition: background .15s; }
    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: rgba(255,255,255,.02); }

    td {
      padding: 14px 20px;
      font-size: .86rem;
      color: var(--text);
      vertical-align: middle;
    }

    .td-id { font-family: 'Syne', sans-serif; font-size: .75rem; color: var(--muted); font-weight: 600; }

    .car-name {
      display: flex;
      align-items: center;
      gap: 12px;
      font-weight: 600;
    }

    .car-thumb {
      width: 40px; height: 40px;
      background: var(--accent-dim);
      border-radius: 10px;
      display: grid;
      place-items: center;
      flex-shrink: 0;
      color: var(--accent);
    }

    .car-thumb svg { width: 20px; height: 20px; }

    .car-meta { display: flex; flex-direction: column; gap: 2px; }
    .car-meta-name { font-size: .88rem; font-weight: 600; }
    .car-meta-kondisi { font-size: .74rem; color: var(--muted); }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: .72rem;
      font-weight: 600;
    }

    .badge-dot { width: 6px; height: 6px; border-radius: 50%; }
    .badge-green  { background: var(--success-dim); color: var(--success); }
    .badge-green  .badge-dot { background: var(--success); }
    .badge-red    { background: var(--danger-dim);  color: var(--danger);  }
    .badge-red    .badge-dot { background: var(--danger); }

    .harga { font-family: 'Syne', sans-serif; font-size: .88rem; font-weight: 700; color: var(--accent); }
    .harga small { font-family: 'DM Sans', sans-serif; font-size: .72rem; font-weight: 400; color: var(--muted); }

    .stok-num {
      font-family: 'Syne', sans-serif;
      font-weight: 700;
      font-size: .9rem;
    }

    /* ── Buttons ── */
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 8px 16px;
      border-radius: 8px;
      font-family: 'DM Sans', sans-serif;
      font-size: .83rem;
      font-weight: 600;
      cursor: pointer;
      border: none;
      text-decoration: none;
      transition: all .2s;
    }

    .btn svg { width: 15px; height: 15px; }

    .btn-gold {
      background: var(--accent);
      color: #0b0e14;
    }

    .btn-gold:hover { background: var(--accent2); box-shadow: 0 4px 16px rgba(232,184,75,.3); transform: translateY(-1px); }

    .btn-ghost {
      background: var(--bg);
      color: var(--muted);
      border: 1px solid var(--border);
    }

    .btn-ghost:hover { color: var(--text); border-color: var(--border2); }

    .btn-disabled {
      background: var(--border);
      color: var(--muted2);
      cursor: not-allowed;
      opacity: .6;
    }

    /* Table footer */
    .table-footer {
      padding: 14px 20px;
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: .78rem;
      color: var(--muted);
      background: var(--panel2);
      border-radius: 0 0 var(--radius) var(--radius);
    }

    /* ══ ALERT ══ */
    .alert {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px 16px;
      border-radius: 10px;
      font-size: .85rem;
      margin-bottom: 24px;
      animation: fadeUp .3s ease;
    }

    .alert-success { background: var(--success-dim); color: var(--success); border: 1px solid rgba(52,211,153,.2); }
    .alert-error   { background: var(--danger-dim);  color: var(--danger);  border: 1px solid rgba(248,113,113,.2); }
    .alert svg { width: 16px; height: 16px; flex-shrink: 0; }

    /* ══ MODAL ══ */
    .modal-overlay {
      position: fixed; inset: 0;
      background: rgba(0,0,0,.72);
      backdrop-filter: blur(5px);
      z-index: 200;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .modal-overlay.open { display: flex; animation: fadeIn .2s ease; }

    .modal {
      background: var(--panel);
      border: 1px solid var(--border2);
      border-radius: 20px;
      width: 100%;
      max-width: 460px;
      box-shadow: 0 32px 80px rgba(0,0,0,.6);
      animation: scaleIn .25s cubic-bezier(.22,1,.36,1);
    }

    .modal-header {
      padding: 24px 24px 0;
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
    }

    .modal-car-info { display: flex; align-items: center; gap: 14px; }

    .modal-car-icon {
      width: 48px; height: 48px;
      background: var(--accent-dim);
      border-radius: 12px;
      display: grid;
      place-items: center;
      color: var(--accent);
      flex-shrink: 0;
    }

    .modal-car-icon svg { width: 24px; height: 24px; }

    .modal-car-name {
      font-family: 'Syne', sans-serif;
      font-size: 1.1rem;
      font-weight: 700;
    }

    .modal-car-sub { font-size: .8rem; color: var(--muted); margin-top: 3px; }

    .modal-close {
      background: var(--bg);
      border: 1px solid var(--border);
      color: var(--muted);
      width: 32px; height: 32px;
      border-radius: 8px;
      cursor: pointer;
      display: grid;
      place-items: center;
      flex-shrink: 0;
      transition: all .2s;
    }

    .modal-close:hover { color: var(--text); }
    .modal-close svg { width: 16px; height: 16px; }

    .modal-body { padding: 20px 24px; }

    /* Harga preview */
    .harga-preview {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 14px 16px;
      margin-bottom: 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .harga-preview-label { font-size: .8rem; color: var(--muted); }
    .harga-preview-val { font-family: 'Syne', sans-serif; font-size: 1.1rem; font-weight: 700; color: var(--accent); }

    /* Total estimasi */
    .estimasi-box {
      background: var(--accent-dim);
      border: 1px solid rgba(232,184,75,.2);
      border-radius: 10px;
      padding: 14px 16px;
      margin-top: 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .estimasi-label { font-size: .8rem; color: var(--accent); }
    .estimasi-val { font-family: 'Syne', sans-serif; font-size: 1.15rem; font-weight: 800; color: var(--accent); }

    .form-row { margin-bottom: 14px; }

    .form-label {
      display: block;
      font-size: .78rem;
      font-weight: 500;
      color: var(--muted);
      margin-bottom: 7px;
      letter-spacing: .3px;
    }

    .form-input {
      width: 100%;
      background: var(--bg);
      border: 1.5px solid var(--border);
      border-radius: 9px;
      padding: 10px 14px;
      font-family: 'DM Sans', sans-serif;
      font-size: .88rem;
      color: var(--text);
      outline: none;
      transition: border-color .2s;
    }

    .form-input:focus { border-color: var(--accent); }
    .form-input::placeholder { color: var(--muted2); }
    .form-input::-webkit-calendar-picker-indicator { filter: invert(.5); }

    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

    .modal-footer {
      padding: 0 24px 24px;
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }

    /* ══ EMPTY ══ */
    .empty-state {
      padding: 60px 24px;
      text-align: center;
      color: var(--muted);
    }

    .empty-state svg { width: 48px; height: 48px; margin-bottom: 12px; opacity: .3; }

    /* ══ ANIMATIONS ══ */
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

  <!-- ══ SIDEBAR ══ -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="logo-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="#0b0e14" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="1" y="3" width="15" height="13" rx="2"/>
          <path d="M16 8h5l3 4v5h-8V8z"/>
          <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
        </svg>
      </div>
      <span class="logo-text">Renta<span>Car</span></span>
    </div>

    <nav class="sidebar-nav">
      <span class="nav-section-label">Menu</span>

      <a href="dashboard.php" class="nav-item active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
        </svg>
        Dashboard
      </a>

      <a href="riwayat.php" class="nav-item">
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

  <!-- ══ MAIN ══ -->
  <main class="main">

    <div class="topbar">
      <div class="topbar-left">
        <div class="topbar-title">Dashboard Penyewa</div>
        <div class="topbar-breadcrumb">RentaCar / <span>Sewa Mobil</span></div>
      </div>
      <div class="topbar-right">
        <div class="topbar-date"><?= date('d F Y') ?></div>
      </div>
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

      <!-- ── Welcome Banner ── -->
      <div class="welcome-banner">
        <div class="welcome-text">
          <h2>Halo, <span><?= htmlspecialchars(explode(' ', $_SESSION['nama'])[0]) ?></span> 👋</h2>
          <p>Pilih kendaraan yang tersedia dan lakukan pemesanan sewa dengan mudah.</p>
        </div>
        <div class="welcome-stats">
          <div class="ws-item">
            <div class="ws-num"><?= $total_sewa ?></div>
            <div class="ws-label">Total Sewa</div>
          </div>
          <div class="ws-divider"></div>
          <div class="ws-item">
            <div class="ws-num"><?= $total_unit ?></div>
            <div class="ws-label">Unit Disewa</div>
          </div>
          <div class="ws-divider"></div>
          <div class="ws-item">
            <div class="ws-num"><?= $mobil_tersedia ?></div>
            <div class="ws-label">Tersedia</div>
          </div>
        </div>
      </div>

      <!-- ── Tabel Daftar Mobil ── -->
      <div class="section">
        <div class="section-header">
          <div class="section-title-wrap">
            <div class="section-title">Daftar Kendaraan</div>
            <div class="section-sub">Pilih kendaraan yang ingin Anda sewa</div>
          </div>
          <div class="search-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="searchInput" placeholder="Cari mobil...">
          </div>
        </div>

        <div class="table-wrap">
          <table id="tableMobil">
            <thead>
              <tr>
                <th>#</th>
                <th>Kendaraan</th>
                <th>Stok Tersedia</th>
                <th>Harga Sewa</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($q_mobil) === 0): ?>
              <tr>
                <td colspan="6">
                  <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l3 4v5h-8V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <p>Belum ada kendaraan tersedia saat ini.</p>
                  </div>
                </td>
              </tr>
              <?php else: ?>
              <?php $no = 1; while ($row = mysqli_fetch_assoc($q_mobil)): $tersedia = $row['jumlah'] > 0; ?>
              <tr>
                <td><span class="td-id"><?= str_pad($no++, 2, '0', STR_PAD_LEFT) ?></span></td>
                <td>
                  <div class="car-name">
                    <div class="car-thumb">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13" rx="2"/>
                        <path d="M16 8h5l3 4v5h-8V8z"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                      </svg>
                    </div>
                    <div class="car-meta">
                      <span class="car-meta-name"><?= htmlspecialchars($row['nama_mobil']) ?></span>
                      <span class="car-meta-kondisi">Kondisi: <?= htmlspecialchars($row['kondisi']) ?></span>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="stok-num" style="color:<?= $tersedia ? 'var(--success)' : 'var(--danger)' ?>">
                    <?= $row['jumlah'] ?> unit
                  </span>
                </td>
                <td>
                  <span class="harga">
                    Rp <?= number_format($row['harga_sewa'], 0, ',', '.') ?>
                    <small>/hari</small>
                  </span>
                </td>
                <td>
                  <span class="badge <?= $tersedia ? 'badge-green' : 'badge-red' ?>">
                    <span class="badge-dot"></span>
                    <?= $tersedia ? 'Tersedia' : 'Habis' ?>
                  </span>
                </td>
                <td>
                  <?php if ($tersedia): ?>
                  <button class="btn btn-gold" onclick="openSewa(
                    '<?= $row['id_mobil'] ?>',
                    '<?= addslashes($row['nama_mobil']) ?>',
                    '<?= $row['harga_sewa'] ?>',
                    '<?= $row['jumlah'] ?>',
                    '<?= addslashes($row['kondisi']) ?>'
                  )">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M5 12h14"/><path d="M12 5l7 7-7 7"/>
                    </svg>
                    Sewa Sekarang
                  </button>
                  <?php else: ?>
                  <span class="btn btn-disabled">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                    Tidak Tersedia
                  </span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endwhile; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <span>Menampilkan semua kendaraan terdaftar</span>
          <span><?= date('d M Y, H:i') ?> WIB</span>
        </div>
      </div>

    </div><!-- /page-body -->
  </main>
</div>

<!-- ══ MODAL SEWA ══ -->
<div class="modal-overlay" id="modal-sewa">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-car-info">
        <div class="modal-car-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <rect x="1" y="3" width="15" height="13" rx="2"/>
            <path d="M16 8h5l3 4v5h-8V8z"/>
            <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
          </svg>
        </div>
        <div>
          <div class="modal-car-name" id="modal-nama">Toyota Avanza</div>
          <div class="modal-car-sub" id="modal-kondisi">Kondisi: Baik</div>
        </div>
      </div>
      <button class="modal-close" onclick="closeModal()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>

    <form method="POST" action="proses_sewa.php" id="formSewa">
      <input type="hidden" name="id_mobil" id="input-id-mobil">
      <input type="hidden" name="harga_sewa" id="input-harga">

      <div class="modal-body">
        <div class="harga-preview">
          <span class="harga-preview-label">Harga per hari</span>
          <span class="harga-preview-val" id="modal-harga">Rp 0</span>
        </div>

        <div class="form-grid">
          <div class="form-row">
            <label class="form-label">Jumlah Unit</label>
            <input type="number" name="jumlah_sewa" id="input-jumlah"
              class="form-input" min="1" value="1" required
              oninput="hitungEstimasi()">
          </div>
          <div class="form-row">
            <label class="form-label">Tanggal Sewa</label>
            <input type="date" name="tanggal_sewa" id="input-tgl-sewa"
              class="form-input" required oninput="hitungEstimasi()">
          </div>
        </div>

        <div class="form-row">
          <label class="form-label">Tanggal Kembali</label>
          <input type="date" name="tanggal_kembali" id="input-tgl-kembali"
            class="form-input" required oninput="hitungEstimasi()">
        </div>

        <div class="estimasi-box" id="estimasi-box" style="display:none">
          <span class="estimasi-label">
            <span id="esti-durasi"></span> hari × <span id="esti-unit"></span> unit
          </span>
          <span class="estimasi-val" id="esti-total">Rp 0</span>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn btn-gold">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"/>
          </svg>
          Konfirmasi Sewa
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  let hargaPerHari = 0;

  function openSewa(id, nama, harga, stok, kondisi) {
    document.getElementById('input-id-mobil').value = id;
    document.getElementById('input-harga').value    = harga;
    document.getElementById('modal-nama').textContent    = nama;
    document.getElementById('modal-kondisi').textContent = 'Kondisi: ' + kondisi;
    document.getElementById('modal-harga').textContent   = 'Rp ' + Number(harga).toLocaleString('id-ID');
    document.getElementById('input-jumlah').max = stok;

    hargaPerHari = parseInt(harga);

    // Set default tanggal: hari ini & besok
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(today.getDate() + 1);

    document.getElementById('input-tgl-sewa').value    = formatDate(today);
    document.getElementById('input-tgl-sewa').min      = formatDate(today);
    document.getElementById('input-tgl-kembali').value = formatDate(tomorrow);
    document.getElementById('input-tgl-kembali').min   = formatDate(tomorrow);

    hitungEstimasi();
    document.getElementById('modal-sewa').classList.add('open');
  }

  function closeModal() {
    document.getElementById('modal-sewa').classList.remove('open');
    document.getElementById('estimasi-box').style.display = 'none';
  }

  function formatDate(d) {
    return d.toISOString().split('T')[0];
  }

  function hitungEstimasi() {
    const tglSewa    = document.getElementById('input-tgl-sewa').value;
    const tglKembali = document.getElementById('input-tgl-kembali').value;
    const jumlah     = parseInt(document.getElementById('input-jumlah').value) || 1;

    // Update min tanggal kembali sesuai tanggal sewa
    if (tglSewa) {
      const nextDay = new Date(tglSewa);
      nextDay.setDate(nextDay.getDate() + 1);
      document.getElementById('input-tgl-kembali').min = formatDate(nextDay);
      if (tglKembali && tglKembali <= tglSewa) {
        document.getElementById('input-tgl-kembali').value = formatDate(nextDay);
      }
    }

    if (tglSewa && tglKembali && tglKembali > tglSewa) {
      const durasi = Math.ceil((new Date(tglKembali) - new Date(tglSewa)) / (1000 * 60 * 60 * 24));
      const total  = durasi * jumlah * hargaPerHari;

      document.getElementById('esti-durasi').textContent = durasi;
      document.getElementById('esti-unit').textContent   = jumlah;
      document.getElementById('esti-total').textContent  = 'Rp ' + total.toLocaleString('id-ID');
      document.getElementById('estimasi-box').style.display = 'flex';
    } else {
      document.getElementById('estimasi-box').style.display = 'none';
    }
  }

  // Search
  document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tableMobil tbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });

  // Close on backdrop
  document.getElementById('modal-sewa').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });

  // ESC
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeModal();
  });

  // Auto-dismiss alerts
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