<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require_once '../koneksi.php';

// ─── Stats ───────────────────────────────────────────
// Sesuai struktur DB: penyewaan tidak memiliki kolom status & tanggal_kembali
$total_mobil    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM mobil"))[0];
$total_sewa     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM penyewaan"))[0];
$unit_tersedia  = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) FROM mobil"))[0];
$mobil_dipinjam = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_sewa),0) FROM penyewaan WHERE status='disewa'"))[0];

// ─── Tabel Mobil (pakai logika PHP, tidak bergantung function SQL) ────────
$q_mobil = mysqli_query($conn, "SELECT * FROM mobil ORDER BY id_mobil DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard Admin — RentaCar</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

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

    html, body { height: 100%; font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text); }

    /* ══════════════ LAYOUT ══════════════ */
    .layout { display: flex; min-height: 100vh; }

    /* ══════════════ SIDEBAR ══════════════ */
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
      font-family: 'Poppins', sans-serif;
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

    .nav-item:hover {
      background: var(--accent-dim);
      color: var(--text);
    }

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
      background: var(--accent-dim);
      border: 1.5px solid var(--accent);
      display: grid;
      place-items: center;
      font-family: 'Poppins', sans-serif;
      font-weight: 700;
      font-size: .85rem;
      color: var(--accent);
      flex-shrink: 0;
    }

    .user-info { min-width: 0; }
    .user-name { font-size: .83rem; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .user-role { font-size: .72rem; color: var(--muted); margin-top: 1px; }

    /* ══════════════ MAIN CONTENT ══════════════ */
    .main {
      margin-left: var(--sidebar-w);
      flex: 1;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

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
      top: 0;
      z-index: 50;
      animation: fadeDown .5s cubic-bezier(.22,1,.36,1) both;
    }

    .topbar-left { display: flex; flex-direction: column; }

    .topbar-title {
      font-family: 'Poppins', sans-serif;
      font-size: 1.1rem;
      font-weight: 700;
      letter-spacing: -.3px;
    }

    .topbar-breadcrumb {
      font-size: .75rem;
      color: var(--muted);
      margin-top: 1px;
    }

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

    .topbar-badge {
      width: 36px; height: 36px;
      background: var(--accent-dim);
      border: 1px solid rgba(232,184,75,.2);
      border-radius: 9px;
      display: grid;
      place-items: center;
      color: var(--accent);
      cursor: pointer;
      transition: background .2s;
    }

    .topbar-badge:hover { background: rgba(232,184,75,.2); }
    .topbar-badge svg { width: 18px; height: 18px; }

    /* ── Page Body ── */
    .page-body { padding: 32px; flex: 1; }

    /* ══════════════ STATS CARDS ══════════════ */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      margin-bottom: 32px;
    }

    .stat-card {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 22px 22px 20px;
      position: relative;
      overflow: hidden;
      transition: border-color .2s, transform .2s;
      animation: fadeUp .5s cubic-bezier(.22,1,.36,1) both;
    }

    .stat-card:nth-child(1) { animation-delay: .05s; }
    .stat-card:nth-child(2) { animation-delay: .1s; }
    .stat-card:nth-child(3) { animation-delay: .15s; }
    .stat-card:nth-child(4) { animation-delay: .2s; }

    .stat-card:hover { border-color: var(--border2); transform: translateY(-2px); }

    .stat-card::after {
      content: '';
      position: absolute;
      top: 0; right: 0;
      width: 80px; height: 80px;
      border-radius: 50%;
      filter: blur(30px);
      opacity: .5;
    }

    .stat-card.gold::after   { background: var(--accent); }
    .stat-card.blue::after   { background: var(--info); }
    .stat-card.green::after  { background: var(--success); }
    .stat-card.red::after    { background: var(--danger); }

    .stat-icon {
      width: 42px; height: 42px;
      border-radius: 10px;
      display: grid;
      place-items: center;
      margin-bottom: 16px;
    }

    .stat-icon svg { width: 20px; height: 20px; }
    .stat-card.gold  .stat-icon { background: var(--accent-dim);  color: var(--accent); }
    .stat-card.blue  .stat-icon { background: var(--info-dim);    color: var(--info); }
    .stat-card.green .stat-icon { background: var(--success-dim); color: var(--success); }
    .stat-card.red   .stat-icon { background: var(--danger-dim);  color: var(--danger); }

    .stat-value {
      font-family: 'Poppins', sans-serif;
      font-size: 2rem;
      font-weight: 800;
      line-height: 1;
      letter-spacing: -1px;
      counter-reset: num var(--val);
    }

    .stat-card.gold  .stat-value { color: var(--accent); }
    .stat-card.blue  .stat-value { color: var(--info); }
    .stat-card.green .stat-value { color: var(--success); }
    .stat-card.red   .stat-value { color: var(--danger); }

    .stat-label {
      font-size: .82rem;
      color: var(--muted);
      margin-top: 6px;
      font-weight: 400;
    }

    .stat-footer {
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid var(--border);
      font-size: .75rem;
      color: var(--muted);
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .stat-footer svg { width: 13px; height: 13px; }

    /* ══════════════ TABLE SECTION ══════════════ */
    .section {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      animation: fadeUp .5s .25s cubic-bezier(.22,1,.36,1) both;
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

    .section-title {
      font-family: 'Poppins', sans-serif;
      font-size: 1rem;
      font-weight: 700;
      letter-spacing: -.2px;
    }

    .section-sub { font-size: .78rem; color: var(--muted); }

    .section-actions { display: flex; align-items: center; gap: 10px; }

    .search-wrap {
      position: relative;
    }

    .search-wrap svg {
      position: absolute;
      left: 11px;
      top: 50%;
      transform: translateY(-50%);
      width: 15px; height: 15px;
      color: var(--muted);
      pointer-events: none;
    }

    #searchInput {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 8px 12px 8px 34px;
      font-family: 'Poppins', sans-serif;
      font-size: .83rem;
      color: var(--text);
      outline: none;
      width: 200px;
      transition: border-color .2s;
    }

    #searchInput::placeholder { color: var(--muted2); }
    #searchInput:focus { border-color: var(--accent); }

    .btn {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 8px 16px;
      border-radius: 8px;
      font-family: 'Poppins', sans-serif;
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

    .btn-gold:hover { background: var(--accent2); box-shadow: 0 4px 16px rgba(232,184,75,.25); }

    .btn-ghost {
      background: var(--bg);
      color: var(--muted);
      border: 1px solid var(--border);
    }

    .btn-ghost:hover { color: var(--text); border-color: var(--border2); }

    .btn-sm { padding: 5px 11px; font-size: .77rem; }

    .btn-danger-ghost {
      background: transparent;
      color: var(--danger);
      border: 1px solid rgba(248,113,113,.2);
    }

    .btn-danger-ghost:hover { background: var(--danger-dim); }

    /* Table */
    .table-wrap { overflow-x: auto; }

    table {
      width: 100%;
      border-collapse: collapse;
    }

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

    thead th:first-child { border-radius: 0; }

    tbody tr {
      border-bottom: 1px solid var(--border);
      transition: background .15s;
    }

    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: rgba(255,255,255,.02); }

    td {
      padding: 14px 20px;
      font-size: .86rem;
      color: var(--text);
      vertical-align: middle;
    }

    .td-id {
      font-family: 'Poppins', sans-serif;
      font-size: .75rem;
      color: var(--muted);
      font-weight: 600;
    }

    .car-name {
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .car-thumb {
      width: 36px; height: 36px;
      background: var(--accent-dim);
      border-radius: 8px;
      display: grid;
      place-items: center;
      flex-shrink: 0;
      color: var(--accent);
    }

    .car-thumb svg { width: 18px; height: 18px; }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: .72rem;
      font-weight: 600;
    }

    .badge-dot {
      width: 6px; height: 6px;
      border-radius: 50%;
    }

    .badge-green  { background: var(--success-dim); color: var(--success); }
    .badge-green  .badge-dot { background: var(--success); }
    .badge-red    { background: var(--danger-dim);  color: var(--danger);  }
    .badge-red    .badge-dot { background: var(--danger); }
    .badge-gold   { background: var(--accent-dim);  color: var(--accent);  }
    .badge-gold   .badge-dot { background: var(--accent); }

    .harga { font-family: 'Poppins', sans-serif; font-size: .83rem; font-weight: 700; color: var(--accent); }

    .actions { display: flex; gap: 6px; }

    /* Empty state */
    .empty-state {
      padding: 60px 24px;
      text-align: center;
      color: var(--muted);
    }

    .empty-state svg { width: 48px; height: 48px; margin-bottom: 12px; opacity: .3; }
    .empty-state p { font-size: .9rem; }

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

    /* ══════════════ MODAL ══════════════ */
    .modal-overlay {
      position: fixed; inset: 0;
      background: rgba(0,0,0,.7);
      backdrop-filter: blur(4px);
      z-index: 200;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
      animation: fadeIn .2s ease;
    }

    .modal-overlay.open { display: flex; }

    .modal {
      background: var(--panel);
      border: 1px solid var(--border2);
      border-radius: 18px;
      width: 100%;
      max-width: 480px;
      box-shadow: 0 32px 80px rgba(0,0,0,.6);
      animation: scaleIn .25s cubic-bezier(.22,1,.36,1);
    }

    .modal-header {
      padding: 22px 24px 0;
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
    }

    .modal-title {
      font-family: 'Poppins', sans-serif;
      font-size: 1.1rem;
      font-weight: 700;
    }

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

    .modal-close:hover { color: var(--text); border-color: var(--border2); }
    .modal-close svg { width: 16px; height: 16px; }

    .modal-body { padding: 20px 24px; }

    .form-row { margin-bottom: 16px; }

    .form-label {
      display: block;
      font-size: .78rem;
      font-weight: 500;
      color: var(--muted);
      margin-bottom: 7px;
      letter-spacing: .3px;
    }

    .form-input, .form-select {
      width: 100%;
      background: var(--bg);
      border: 1.5px solid var(--border);
      border-radius: 9px;
      padding: 10px 14px;
      font-family: 'Poppins', sans-serif;
      font-size: .88rem;
      color: var(--text);
      outline: none;
      transition: border-color .2s;
      appearance: none;
    }

    .form-input::placeholder { color: var(--muted2); }
    .form-input:focus, .form-select:focus { border-color: var(--accent); }

    .form-select option { background: var(--panel); }

    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

    .modal-footer {
      padding: 0 24px 22px;
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }

    /* ══════════════ ANIMATIONS ══════════════ */
    @keyframes slideInLeft {
      from { transform: translateX(-20px); opacity: 0; }
      to   { transform: translateX(0);     opacity: 1; }
    }

    @keyframes fadeDown {
      from { transform: translateY(-10px); opacity: 0; }
      to   { transform: translateY(0);     opacity: 1; }
    }

    @keyframes fadeUp {
      from { transform: translateY(16px); opacity: 0; }
      to   { transform: translateY(0);    opacity: 1; }
    }

    @keyframes fadeIn  { from { opacity: 0; } to { opacity: 1; } }

    @keyframes scaleIn {
      from { transform: scale(.95); opacity: 0; }
      to   { transform: scale(1);   opacity: 1; }
    }

    /* ══════════════ SCROLLBAR ══════════════ */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: var(--bg); }
    ::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 99px; }

    /* ══════════════ ALERT ══════════════ */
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
  </style>
</head>
<body>

<div class="layout">

  <!-- ══════ SIDEBAR ══════ -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="logo-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="#0b0e14" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M5 17H3a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v3"/>
          <rect x="9" y="11" width="14" height="10" rx="2"/>
          <circle cx="12" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
        </svg>
      </div>
      <span class="logo-text">Renta<span>Car</span></span>
    </div>

    <nav class="sidebar-nav">
      <span class="nav-section-label">Menu Utama</span>

      <a href="dashboard.php" class="nav-item active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
        </svg>
        Dashboard
      </a>

      <a href="data_penyewaan.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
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

  <!-- ══════ MAIN ══════ -->
  <main class="main">

    <!-- Topbar -->
    <div class="topbar">
      <div class="topbar-left">
        <div class="topbar-title">Dashboard</div>
        <div class="topbar-breadcrumb">RentaCar / <span>Overview</span></div>
      </div>
      <div class="topbar-right">
        <div class="topbar-date"><?= date('d F Y') ?></div>
        <div class="topbar-badge">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
          </svg>
        </div>
      </div>
    </div>

    <!-- Page Body -->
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

      <!-- ── Stats Cards ── -->
      <div class="stats-grid">

        <div class="stat-card gold">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="1" y="3" width="15" height="13" rx="2"/>
              <path d="M16 8h5l3 4v5h-8V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
            </svg>
          </div>
          <div class="stat-value"><?= $total_mobil ?></div>
          <div class="stat-label">Total Armada Mobil</div>
          <div class="stat-footer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Semua unit terdaftar
          </div>
        </div>

        <div class="stat-card blue">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/><line x1="12" y1="12" x2="8" y2="12"/><line x1="12" y1="16" x2="8" y2="16"/><line x1="16" y1="12" x2="16" y2="12"/>
            </svg>
          </div>
          <div class="stat-value"><?= $total_sewa ?></div>
          <div class="stat-label">Total Penyewaan</div>
          <div class="stat-footer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Seluruh transaksi
          </div>
        </div>

        <div class="stat-card green">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
          </div>
          <div class="stat-value"><?= $unit_tersedia ?></div>
          <div class="stat-label">Unit Tersedia</div>
          <div class="stat-footer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Stok > 0 unit
          </div>
        </div>

        <div class="stat-card red">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
          </div>
          <div class="stat-value"><?= $mobil_dipinjam ?></div>
          <div class="stat-label">Total Unit Disewa</div>
          <div class="stat-footer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Akumulasi semua transaksi
          </div>
        </div>

      </div>

      <!-- ── Tabel Kelola Mobil ── -->
      <div class="section">
        <div class="section-header">
          <div class="section-title-wrap">
            <div class="section-title">Kelola Data Mobil</div>
            <div class="section-sub">Manajemen armada kendaraan rental</div>
          </div>
          <div class="section-actions">
            <div class="search-wrap">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
              <input type="text" id="searchInput" placeholder="Cari mobil...">
            </div>
            <button class="btn btn-gold" onclick="openModal('modal-tambah')">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              Tambah Mobil
            </button>
          </div>
        </div>

        <div class="table-wrap">
          <table id="tableMobil">
            <thead>
              <tr>
                <th>#ID</th>
                <th>Nama Mobil</th>
                <th>Stok Unit</th>
                <th>Kondisi</th>
                <th>Harga Sewa/Hari</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($q_mobil) === 0): ?>
              <tr>
                <td colspan="7">
                  <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l3 4v5h-8V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <p>Belum ada data mobil. Tambahkan mobil pertama Anda.</p>
                  </div>
                </td>
              </tr>
              <?php else: ?>
              <?php while ($row = mysqli_fetch_assoc($q_mobil)):
                $stok_ok = $row['jumlah'] > 0;
                $kondisi_lower = strtolower($row['kondisi']);
              ?>
              <tr>
                <td><span class="td-id">#<?= str_pad($row['id_mobil'], 3, '0', STR_PAD_LEFT) ?></span></td>
                <td>
                  <div class="car-name">
                    <div class="car-thumb">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13" rx="2"/>
                        <path d="M16 8h5l3 4v5h-8V8z"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                      </svg>
                    </div>
                    <?= htmlspecialchars($row['nama_mobil']) ?>
                  </div>
                </td>
                <td><?= $row['jumlah'] ?> unit</td>
                <td>
                  <?php
                    $k = strtolower($row['kondisi']);
                    if (str_contains($k,'baik') || str_contains($k,'bagus')) $cls = 'badge-green';
                    elseif (str_contains($k,'rusak') || str_contains($k,'buruk')) $cls = 'badge-red';
                    else $cls = 'badge-gold';
                  ?>
                  <span class="badge <?= $cls ?>">
                    <span class="badge-dot"></span>
                    <?= htmlspecialchars($row['kondisi']) ?>
                  </span>
                </td>
                <td><span class="harga">Rp <?= number_format($row['harga_sewa'], 0, ',', '.') ?></span></td>
                <td>
                  <span class="badge <?= $stok_ok ? 'badge-green' : 'badge-red' ?>">
                    <span class="badge-dot"></span>
                    <?= $stok_ok ? 'Tersedia' : 'Tidak Tersedia' ?>
                  </span>
                </td>
                <td>
                  <div class="actions">
                    <button class="btn btn-ghost btn-sm" onclick="openEdit(
                      '<?= $row['id_mobil'] ?>',
                      '<?= addslashes($row['nama_mobil']) ?>',
                      '<?= $row['jumlah'] ?>',
                      '<?= addslashes($row['kondisi']) ?>',
                      '<?= $row['harga_sewa'] ?>'
                    )">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                      Edit
                    </button>
                    <button class="btn btn-danger-ghost btn-sm" onclick="confirmHapus('<?= $row['id_mobil'] ?>', '<?= addslashes($row['nama_mobil']) ?>')">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                      Hapus
                    </button>
                  </div>
                </td>
              </tr>
              <?php endwhile; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <span>Total <strong style="color:var(--text)"><?= $total_mobil ?></strong> kendaraan terdaftar</span>
          <span>RentaCar Management System</span>
        </div>
      </div>

    </div><!-- /page-body -->
  </main>
</div>

<!-- ══════ MODAL TAMBAH ══════ -->
<div class="modal-overlay" id="modal-tambah">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Tambah Mobil Baru</div>
      <button class="modal-close" onclick="closeModal('modal-tambah')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST" action="proses_mobil.php">
      <input type="hidden" name="aksi" value="tambah">
      <div class="modal-body">
        <div class="form-row">
          <label class="form-label">Nama Mobil</label>
          <input type="text" name="nama_mobil" class="form-input" placeholder="Contoh: Toyota Avanza" required>
        </div>
        <div class="form-grid">
          <div class="form-row">
            <label class="form-label">Jumlah Unit</label>
            <input type="number" name="jumlah" class="form-input" min="0" placeholder="0" required>
          </div>
          <div class="form-row">
            <label class="form-label">Kondisi</label>
            <select name="kondisi" class="form-select" required>
              <option value="">Pilih kondisi</option>
              <option value="Baik">Baik</option>
              <option value="Cukup Baik">Cukup Baik</option>
              <option value="Perlu Servis">Perlu Servis</option>
              <option value="Rusak">Rusak</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <label class="form-label">Harga Sewa per Hari (Rp)</label>
          <input type="number" name="harga_sewa" class="form-input" min="0" placeholder="Contoh: 250000" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-tambah')">Batal</button>
        <button type="submit" class="btn btn-gold">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Simpan Mobil
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ══════ MODAL EDIT ══════ -->
<div class="modal-overlay" id="modal-edit">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Edit Data Mobil</div>
      <button class="modal-close" onclick="closeModal('modal-edit')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST" action="proses_mobil.php">
      <input type="hidden" name="aksi" value="edit">
      <input type="hidden" name="id_mobil" id="edit_id">
      <div class="modal-body">
        <div class="form-row">
          <label class="form-label">Nama Mobil</label>
          <input type="text" name="nama_mobil" id="edit_nama" class="form-input" required>
        </div>
        <div class="form-grid">
          <div class="form-row">
            <label class="form-label">Jumlah Unit</label>
            <input type="number" name="jumlah" id="edit_jumlah" class="form-input" min="0" required>
          </div>
          <div class="form-row">
            <label class="form-label">Kondisi</label>
            <select name="kondisi" id="edit_kondisi" class="form-select" required>
              <option value="Baik">Baik</option>
              <option value="Cukup Baik">Cukup Baik</option>
              <option value="Perlu Servis">Perlu Servis</option>
              <option value="Rusak">Rusak</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <label class="form-label">Harga Sewa per Hari (Rp)</label>
          <input type="number" name="harga_sewa" id="edit_harga" class="form-input" min="0" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-edit')">Batal</button>
        <button type="submit" class="btn btn-gold">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ══════ MODAL HAPUS ══════ -->
<div class="modal-overlay" id="modal-hapus">
  <div class="modal" style="max-width:400px">
    <div class="modal-header">
      <div class="modal-title" style="color:var(--danger)">Hapus Mobil</div>
      <button class="modal-close" onclick="closeModal('modal-hapus')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST" action="proses_mobil.php">
      <input type="hidden" name="aksi" value="hapus">
      <input type="hidden" name="id_mobil" id="hapus_id">
      <div class="modal-body">
        <p style="font-size:.9rem;color:var(--muted);line-height:1.7">
          Anda akan menghapus <strong id="hapus_nama" style="color:var(--text)"></strong>.<br>
          Data yang dihapus tidak dapat dikembalikan.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-hapus')">Batal</button>
        <button type="submit" class="btn" style="background:var(--danger);color:#fff;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
          Ya, Hapus
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  // ── Modal helpers ──
  function openModal(id) {
    document.getElementById(id).classList.add('open');
  }

  function closeModal(id) {
    document.getElementById(id).classList.remove('open');
  }

  // Close on backdrop click
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
      if (e.target === overlay) overlay.classList.remove('open');
    });
  });

  // ── Edit modal ──
  function openEdit(id, nama, jumlah, kondisi, harga) {
    document.getElementById('edit_id').value    = id;
    document.getElementById('edit_nama').value  = nama;
    document.getElementById('edit_jumlah').value = jumlah;
    document.getElementById('edit_harga').value = harga;

    const sel = document.getElementById('edit_kondisi');
    for (let opt of sel.options) {
      if (opt.value.toLowerCase() === kondisi.toLowerCase()) {
        opt.selected = true; break;
      }
    }

    openModal('modal-edit');
  }

  // ── Hapus modal ──
  function confirmHapus(id, nama) {
    document.getElementById('hapus_id').value  = id;
    document.getElementById('hapus_nama').textContent = nama;
    openModal('modal-hapus');
  }

  // ── Search filter ──
  document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tableMobil tbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });

  // ── ESC to close ──
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
    }
  });

  // ── Auto-dismiss alerts ──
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