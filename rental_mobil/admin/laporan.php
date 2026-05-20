<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require_once '../koneksi.php';

// ─── Filter ───────────────────────────────────────────
$filter_bulan  = isset($_GET['bulan'])  ? (int)$_GET['bulan']                              : 0;
$filter_tahun  = isset($_GET['tahun'])  ? (int)$_GET['tahun']                              : (int)date('Y');
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

// ─── Build WHERE ──────────────────────────────────────
$where_parts = ["1=1"];
if ($filter_bulan > 0)   $where_parts[] = "MONTH(p.tanggal_sewa) = $filter_bulan";
if ($filter_tahun > 0)   $where_parts[] = "YEAR(p.tanggal_sewa)  = $filter_tahun";
if ($filter_status !== '') $where_parts[] = "p.status = '$filter_status'";
$where = implode(' AND ', $where_parts);

// ─── Query Laporan ────────────────────────────────────
$q_laporan = mysqli_query($conn, "
    SELECT
        p.id_sewa,
        u.nama            AS nama_penyewa,
        m.nama_mobil,
        p.jumlah_sewa,
        m.harga_sewa,
        p.tanggal_sewa,
        p.tanggal_kembali,
        p.status,
        CASE
            WHEN p.tanggal_kembali IS NOT NULL
                THEN (p.jumlah_sewa * m.harga_sewa * GREATEST(DATEDIFF(p.tanggal_kembali, p.tanggal_sewa), 1))
            ELSE (p.jumlah_sewa * m.harga_sewa * GREATEST(DATEDIFF(CURDATE(), p.tanggal_sewa), 1))
        END AS total
    FROM penyewaan p
    JOIN user  u ON p.id_user  = u.id_user
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE $where
    ORDER BY p.tanggal_sewa DESC
");

// ─── Summary Stats ────────────────────────────────────
$stat = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*)                        AS total_transaksi,
        COUNT(DISTINCT p.id_user)       AS total_penyewa,
        COUNT(DISTINCT p.id_mobil)      AS total_mobil_disewa,
        SUM(p.status = 'disewa')        AS jml_aktif,
        SUM(p.status = 'dikembalikan')  AS jml_selesai
    FROM penyewaan p
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE $where
"));

// Hitung pendapatan hanya dari yang sudah dikembalikan
$stat_pendapatan = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(p.jumlah_sewa * m.harga_sewa * GREATEST(DATEDIFF(p.tanggal_kembali, p.tanggal_sewa),1)), 0) AS total_pendapatan
    FROM penyewaan p
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.status = 'dikembalikan' AND $where
"));

$total_transaksi    = $stat['total_transaksi'];
$total_penyewa      = $stat['total_penyewa'];
$total_mobil_disewa = $stat['total_mobil_disewa'];
$jml_aktif          = $stat['jml_aktif'];
$jml_selesai        = $stat['jml_selesai'];
$total_pendapatan   = $stat_pendapatan['total_pendapatan'];

$bulan_arr = ['Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];

// Helper: label & badge class untuk status
function statusBadge($status) {
    return match($status) {
        'dikembalikan' => ['badge-green', 'Dikembalikan'],
        'disewa'       => ['badge-blue',  'Sedang Disewa'],
        'dibatalkan'   => ['badge-red',   'Dibatalkan'],
        default        => ['badge-gold',  ucfirst($status)],
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Laporan — RentaCar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --bg:#0b0e14; --sidebar:#0e1219; --panel:#12161f; --panel2:#151922;
      --border:#1e2535; --border2:#252d3d;
      --accent:#e8b84b; --accent2:#c9973a; --accent-dim:rgba(232,184,75,.12);
      --text:#eef0f5; --muted:#6b7280; --muted2:#4a5568;
      --success:#34d399; --success-dim:rgba(52,211,153,.1);
      --danger:#f87171;  --danger-dim:rgba(248,113,113,.1);
      --info:#60a5fa;    --info-dim:rgba(96,165,250,.1);
      --purple:#a78bfa;  --purple-dim:rgba(167,139,250,.1);
      --warning:#fbbf24; --warning-dim:rgba(251,191,36,.1);
      --sidebar-w:240px; --radius:14px;
    }
    html,body{height:100%;font-family:'Poppins',sans-serif;background:var(--bg);color:var(--text);}
    .layout{display:flex;min-height:100vh;}

    /* ── Sidebar ── */
    .sidebar{width:var(--sidebar-w);min-height:100vh;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;left:0;top:0;bottom:0;z-index:100;animation:slideInLeft .5s cubic-bezier(.22,1,.36,1) both;}
    .sidebar-logo{padding:28px 24px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;}
    .logo-icon{width:38px;height:38px;background:var(--accent);border-radius:9px;display:grid;place-items:center;flex-shrink:0;}
    .logo-icon svg{width:20px;height:20px;}
    .logo-text{font-weight:800;font-size:1.2rem;letter-spacing:-.4px;}
    .logo-text span{color:var(--accent);}
    .sidebar-nav{flex:1;padding:16px 12px;display:flex;flex-direction:column;gap:4px;}
    .nav-section-label{font-size:.65rem;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted2);padding:12px 12px 6px;}
    .nav-item{display:flex;align-items:center;gap:12px;padding:11px 14px;border-radius:10px;text-decoration:none;font-size:.88rem;font-weight:500;color:var(--muted);transition:all .2s;position:relative;}
    .nav-item svg{width:18px;height:18px;flex-shrink:0;}
    .nav-item:hover{background:var(--accent-dim);color:var(--text);}
    .nav-item.active{background:var(--accent-dim);color:var(--accent);}
    .nav-item.active::before{content:'';position:absolute;left:0;top:20%;bottom:20%;width:3px;background:var(--accent);border-radius:0 4px 4px 0;}
    .nav-logout{margin:12px;padding:12px 14px;border-radius:10px;display:flex;align-items:center;gap:12px;color:var(--danger);font-size:.88rem;font-weight:500;text-decoration:none;border:1px solid rgba(248,113,113,.15);transition:all .2s;}
    .nav-logout svg{width:18px;height:18px;}
    .nav-logout:hover{background:var(--danger-dim);border-color:rgba(248,113,113,.35);}
    .sidebar-user{padding:16px;border-top:1px solid var(--border);display:flex;align-items:center;gap:10px;}
    .user-avatar{width:34px;height:34px;border-radius:50%;background:var(--accent-dim);border:1.5px solid var(--accent);display:grid;place-items:center;font-weight:700;font-size:.85rem;color:var(--accent);flex-shrink:0;}
    .user-info{min-width:0;}
    .user-name{font-size:.83rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .user-role{font-size:.72rem;color:var(--muted);margin-top:1px;}

    /* ── Main ── */
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;}
    .topbar{height:68px;background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 32px;position:sticky;top:0;z-index:50;animation:fadeDown .5s cubic-bezier(.22,1,.36,1) both;}
    .topbar-left{display:flex;flex-direction:column;}
    .topbar-title{font-size:1.1rem;font-weight:700;letter-spacing:-.3px;}
    .topbar-breadcrumb{font-size:.75rem;color:var(--muted);margin-top:1px;}
    .topbar-breadcrumb span{color:var(--accent);}
    .topbar-right{display:flex;align-items:center;gap:12px;}
    .topbar-date{font-size:.8rem;color:var(--muted);background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:6px 14px;}
    .topbar-badge{width:36px;height:36px;background:var(--accent-dim);border:1px solid rgba(232,184,75,.2);border-radius:9px;display:grid;place-items:center;color:var(--accent);cursor:pointer;transition:background .2s;}
    .topbar-badge:hover{background:rgba(232,184,75,.2);}
    .topbar-badge svg{width:18px;height:18px;}
    .page-body{padding:32px;flex:1;}

    /* ── Stats ── */
    .stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:28px;}
    .stat-card{background:var(--panel);border:1px solid var(--border);border-radius:var(--radius);padding:22px 22px 20px;position:relative;overflow:hidden;transition:border-color .2s,transform .2s;animation:fadeUp .5s cubic-bezier(.22,1,.36,1) both;}
    .stat-card:nth-child(1){animation-delay:.05s}.stat-card:nth-child(2){animation-delay:.10s}
    .stat-card:nth-child(3){animation-delay:.15s}.stat-card:nth-child(4){animation-delay:.20s}
    .stat-card:hover{border-color:var(--border2);transform:translateY(-2px);}
    .stat-card::after{content:'';position:absolute;top:0;right:0;width:80px;height:80px;border-radius:50%;filter:blur(30px);opacity:.5;}
    .stat-card.gold::after{background:var(--accent);}.stat-card.blue::after{background:var(--info);}
    .stat-card.green::after{background:var(--success);}.stat-card.purple::after{background:var(--purple);}
    .stat-icon{width:42px;height:42px;border-radius:10px;display:grid;place-items:center;margin-bottom:16px;}
    .stat-icon svg{width:20px;height:20px;}
    .stat-card.gold .stat-icon{background:var(--accent-dim);color:var(--accent);}
    .stat-card.blue .stat-icon{background:var(--info-dim);color:var(--info);}
    .stat-card.green .stat-icon{background:var(--success-dim);color:var(--success);}
    .stat-card.purple .stat-icon{background:var(--purple-dim);color:var(--purple);}
    .stat-value{font-size:1.7rem;font-weight:800;line-height:1;letter-spacing:-1px;}
    .stat-value.sm{font-size:1.15rem;}
    .stat-card.gold .stat-value{color:var(--accent);}.stat-card.blue .stat-value{color:var(--info);}
    .stat-card.green .stat-value{color:var(--success);}.stat-card.purple .stat-value{color:var(--purple);}
    .stat-label{font-size:.82rem;color:var(--muted);margin-top:6px;}
    .stat-footer{margin-top:14px;padding-top:12px;border-top:1px solid var(--border);font-size:.75rem;color:var(--muted);display:flex;align-items:center;gap:5px;}
    .stat-footer svg{width:13px;height:13px;}

    /* ── Status mini pills inside stat card ── */
    .stat-pills{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;}
    .stat-pill{font-size:.7rem;font-weight:600;padding:3px 9px;border-radius:99px;}
    .pill-blue{background:var(--info-dim);color:var(--info);}
    .pill-green{background:var(--success-dim);color:var(--success);}

    /* ── Filter bar ── */
    .filter-bar{background:var(--panel);border:1px solid var(--border);border-radius:var(--radius);padding:16px 20px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:24px;animation:fadeUp .5s .22s cubic-bezier(.22,1,.36,1) both;}
    .filter-label{font-size:.78rem;font-weight:600;color:var(--muted);letter-spacing:.5px;text-transform:uppercase;white-space:nowrap;display:flex;align-items:center;gap:6px;}
    .filter-label svg{width:14px;height:14px;}
    .filter-sep{height:24px;width:1px;background:var(--border);}
    .form-select-sm{background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:7px 12px;font-family:'Poppins',sans-serif;font-size:.83rem;color:var(--text);outline:none;transition:border-color .2s;cursor:pointer;}
    .form-select-sm:focus{border-color:var(--accent);}
    .form-select-sm option{background:var(--panel);}
    .filter-actions{display:flex;gap:8px;margin-left:auto;}

    /* ── Section ── */
    .section{background:var(--panel);border:1px solid var(--border);border-radius:var(--radius);animation:fadeUp .5s .30s cubic-bezier(.22,1,.36,1) both;}
    .section-header{padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
    .section-title{font-size:1rem;font-weight:700;letter-spacing:-.2px;}
    .section-sub{font-size:.78rem;color:var(--muted);margin-top:2px;}
    .section-actions{display:flex;align-items:center;gap:10px;}

    .search-wrap{position:relative;}
    .search-wrap svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:15px;height:15px;color:var(--muted);pointer-events:none;}
    #searchInput{background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px 12px 8px 34px;font-family:'Poppins',sans-serif;font-size:.83rem;color:var(--text);outline:none;width:200px;transition:border-color .2s;}
    #searchInput::placeholder{color:var(--muted2);}
    #searchInput:focus{border-color:var(--accent);}

    .btn{display:inline-flex;align-items:center;gap:7px;padding:8px 16px;border-radius:8px;font-family:'Poppins',sans-serif;font-size:.83rem;font-weight:600;cursor:pointer;border:none;text-decoration:none;transition:all .2s;}
    .btn svg{width:15px;height:15px;}
    .btn-gold{background:var(--accent);color:#0b0e14;}
    .btn-gold:hover{background:var(--accent2);box-shadow:0 4px 16px rgba(232,184,75,.25);}
    .btn-ghost{background:var(--bg);color:var(--muted);border:1px solid var(--border);}
    .btn-ghost:hover{color:var(--text);border-color:var(--border2);}
    .btn-green{background:var(--success-dim);color:var(--success);border:1px solid rgba(52,211,153,.2);}
    .btn-green:hover{background:rgba(52,211,153,.2);}

    /* ── Table ── */
    .table-wrap{overflow-x:auto;}
    table{width:100%;border-collapse:collapse;}
    thead th{padding:13px 20px;font-size:.72rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--muted);text-align:left;border-bottom:1px solid var(--border);white-space:nowrap;background:var(--panel2);}
    tbody tr{border-bottom:1px solid var(--border);transition:background .15s;}
    tbody tr:last-child{border-bottom:none;}
    tbody tr:hover{background:rgba(255,255,255,.02);}
    td{padding:14px 20px;font-size:.86rem;color:var(--text);vertical-align:middle;}

    /* row tint by status */
    tbody tr.row-returned{border-left:3px solid rgba(52,211,153,.3);}
    tbody tr.row-active{border-left:3px solid rgba(96,165,250,.3);}

    .td-id{font-size:.75rem;color:var(--muted);font-weight:600;}
    .penyewa-cell{display:flex;align-items:center;gap:10px;font-weight:600;}
    .penyewa-avatar{width:32px;height:32px;border-radius:50%;background:var(--info-dim);display:grid;place-items:center;flex-shrink:0;color:var(--info);font-size:.78rem;font-weight:700;}
    .mobil-cell{display:flex;align-items:center;gap:8px;}
    .mobil-icon{width:30px;height:30px;background:var(--accent-dim);border-radius:7px;display:grid;place-items:center;color:var(--accent);flex-shrink:0;}
    .mobil-icon svg{width:15px;height:15px;}
    .harga{font-size:.83rem;font-weight:600;color:var(--muted);}
    .total{font-size:.88rem;font-weight:700;color:var(--accent);}
    .total.dimmed{color:var(--muted);font-style:italic;font-weight:400;font-size:.8rem;}

    .badge{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;font-size:.72rem;font-weight:600;}
    .badge-dot{width:6px;height:6px;border-radius:50%;}
    .badge-green{background:var(--success-dim);color:var(--success);} .badge-green .badge-dot{background:var(--success);}
    .badge-blue{background:var(--info-dim);color:var(--info);}         .badge-blue .badge-dot{background:var(--info);}
    .badge-red{background:var(--danger-dim);color:var(--danger);}      .badge-red .badge-dot{background:var(--danger);}
    .badge-gold{background:var(--accent-dim);color:var(--accent);}     .badge-gold .badge-dot{background:var(--accent);}

    .empty-state{padding:60px 24px;text-align:center;color:var(--muted);}
    .empty-state svg{width:48px;height:48px;margin-bottom:12px;opacity:.3;}
    .empty-state p{font-size:.9rem;}

    .table-footer{padding:14px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;font-size:.78rem;color:var(--muted);background:var(--panel2);border-radius:0 0 var(--radius) var(--radius);flex-wrap:wrap;gap:8px;}
    .footer-total{display:flex;align-items:center;gap:6px;font-size:.82rem;}
    .footer-total strong{color:var(--accent);font-size:.95rem;}

    @media print{
      .sidebar,.topbar,.filter-bar,.section-actions,.btn{display:none!important;}
      .main{margin-left:0!important;} .page-body{padding:0!important;}
      body{background:#fff!important;color:#000!important;}
      thead th{background:#f5f5f5!important;color:#333!important;}
    }
    @keyframes slideInLeft{from{transform:translateX(-20px);opacity:0}to{transform:translateX(0);opacity:1}}
    @keyframes fadeDown{from{transform:translateY(-10px);opacity:0}to{transform:translateY(0);opacity:1}}
    @keyframes fadeUp{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
    ::-webkit-scrollbar{width:6px;height:6px;}
    ::-webkit-scrollbar-track{background:var(--bg);}
    ::-webkit-scrollbar-thumb{background:var(--border2);border-radius:99px;}
  </style>
</head>
<body>
<div class="layout">

  <!-- ══ SIDEBAR ══ -->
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
      <a href="dashboard.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
        </svg>
        Dashboard
      </a>
      <a href="data_penyewaan.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
          <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
        </svg>
        Data Penyewaan
      </a>
      <a href="laporan.php" class="nav-item active">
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

  <!-- ══ MAIN ══ -->
  <main class="main">
    <div class="topbar">
      <div class="topbar-left">
        <div class="topbar-title">Laporan Penyewaan</div>
        <div class="topbar-breadcrumb">RentaCar / <span>Laporan</span></div>
      </div>
      <div class="topbar-right">
        <div class="topbar-date"><?= date('d F Y') ?></div>
        <div class="topbar-badge" onclick="window.print()" title="Cetak">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 6 2 18 2 18 9"/>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
            <rect x="6" y="14" width="12" height="8"/>
          </svg>
        </div>
      </div>
    </div>

    <div class="page-body">

      <!-- ── Stats ── -->
      <div class="stats-grid">

        <div class="stat-card gold">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="1" x2="12" y2="23"/>
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
          </div>
          <div class="stat-value sm">Rp <?= number_format($total_pendapatan,0,',','.') ?></div>
          <div class="stat-label">Pendapatan (selesai)</div>
          <div class="stat-footer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Dari transaksi dikembalikan
          </div>
        </div>

        <div class="stat-card blue">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
            </svg>
          </div>
          <div class="stat-value"><?= $total_transaksi ?></div>
          <div class="stat-label">Total Transaksi</div>
          <div class="stat-pills">
            <span class="stat-pill pill-blue"><?= $jml_aktif ?> aktif</span>
            <span class="stat-pill pill-green"><?= $jml_selesai ?> selesai</span>
          </div>
        </div>

        <div class="stat-card green">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
              <circle cx="9" cy="7" r="4"/>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
          </div>
          <div class="stat-value"><?= $total_penyewa ?></div>
          <div class="stat-label">Total Penyewa</div>
          <div class="stat-footer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Pelanggan unik
          </div>
        </div>

        <div class="stat-card purple">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="1" y="3" width="15" height="13" rx="2"/>
              <path d="M16 8h5l3 4v5h-8V8z"/>
              <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
            </svg>
          </div>
          <div class="stat-value"><?= $total_mobil_disewa ?></div>
          <div class="stat-label">Mobil Disewa</div>
          <div class="stat-footer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Jenis kendaraan unik
          </div>
        </div>

      </div>

      <!-- ── Filter Bar ── -->
      <form method="GET" class="filter-bar">
        <div class="filter-label">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
          </svg>
          Filter
        </div>
        <div class="filter-sep"></div>

        <select name="bulan" class="form-select-sm">
          <option value="0">Semua Bulan</option>
          <?php foreach ($bulan_arr as $i => $b): $val = $i+1; ?>
          <option value="<?= $val ?>" <?= $filter_bulan==$val?'selected':'' ?>><?= $b ?></option>
          <?php endforeach; ?>
        </select>

        <select name="tahun" class="form-select-sm">
          <?php for ($y=(int)date('Y'); $y>=(int)date('Y')-5; $y--): ?>
          <option value="<?= $y ?>" <?= $filter_tahun==$y?'selected':'' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>

        <select name="status" class="form-select-sm">
          <option value="">Semua Status</option>
          <option value="disewa"        <?= $filter_status==='disewa'        ?'selected':'' ?>>Sedang Disewa</option>
          <option value="dikembalikan"  <?= $filter_status==='dikembalikan'  ?'selected':'' ?>>Dikembalikan</option>
          <option value="dibatalkan"    <?= $filter_status==='dibatalkan'    ?'selected':'' ?>>Dibatalkan</option>
        </select>

        <div class="filter-actions">
          <button type="submit" class="btn btn-gold">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            Terapkan
          </button>
          <a href="laporan.php" class="btn btn-ghost">Reset</a>
        </div>
      </form>

      <!-- ── Tabel ── -->
      <div class="section">
        <div class="section-header">
          <div>
            <div class="section-title">Data Laporan Penyewaan</div>
            <div class="section-sub">
              <?= $filter_bulan>0 ? $bulan_arr[$filter_bulan-1].' ' : 'Semua bulan ' ?>
              <?= $filter_tahun ?>
              <?php if ($filter_status): ?>
                · <span style="color:var(--accent)"><?= ucfirst($filter_status) ?></span>
              <?php endif; ?>
              — <?= $total_transaksi ?> transaksi
            </div>
          </div>
          <div class="section-actions">
            <div class="search-wrap">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
              <input type="text" id="searchInput" placeholder="Cari transaksi...">
            </div>
            <button class="btn btn-green" onclick="window.print()">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"/>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <rect x="6" y="14" width="12" height="8"/>
              </svg>
              Cetak
            </button>
          </div>
        </div>

        <div class="table-wrap">
          <table id="tableLaporan">
            <thead>
              <tr>
                <th>#ID</th>
                <th>Penyewa</th>
                <th>Mobil</th>
                <th>Jumlah</th>
                <th>Harga/Hari</th>
                <th>Total</th>
                <th>Tanggal Sewa</th>
                <th>Tanggal Kembali</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
            <?php if (!$q_laporan || mysqli_num_rows($q_laporan) === 0): ?>
              <tr><td colspan="9">
                <div class="empty-state">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                    <line x1="6" y1="20" x2="6" y2="14"/><line x1="2" y1="20" x2="22" y2="20"/>
                  </svg>
                  <p>Tidak ada data untuk periode / filter yang dipilih.</p>
                </div>
              </td></tr>
            <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($q_laporan)):
              [$badge_cls, $status_label] = statusBadge($row['status']);
              $is_returned = ($row['status'] === 'dikembalikan');
              $row_class   = $is_returned ? 'row-returned' : ($row['status']==='disewa' ? 'row-active' : '');
            ?>
              <tr class="<?= $row_class ?>">
                <td><span class="td-id">#<?= str_pad($row['id_sewa'],4,'0',STR_PAD_LEFT) ?></span></td>

                <td>
                  <div class="penyewa-cell">
                    <div class="penyewa-avatar"><?= strtoupper(substr($row['nama_penyewa'],0,1)) ?></div>
                    <?= htmlspecialchars($row['nama_penyewa']) ?>
                  </div>
                </td>

                <td>
                  <div class="mobil-cell">
                    <div class="mobil-icon">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13" rx="2"/>
                        <path d="M16 8h5l3 4v5h-8V8z"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                      </svg>
                    </div>
                    <?= htmlspecialchars($row['nama_mobil']) ?>
                  </div>
                </td>

                <td style="text-align:center">
                  <strong><?= $row['jumlah_sewa'] ?></strong>
                  <span style="color:var(--muted);font-size:.78rem"> unit</span>
                </td>

                <td><span class="harga">Rp <?= number_format($row['harga_sewa'],0,',','.') ?></span></td>

                <td>
                  <?php if ($is_returned): ?>
                    <span class="total">Rp <?= number_format($row['total'],0,',','.') ?></span>
                  <?php else: ?>
                    <span class="total dimmed">belum selesai</span>
                  <?php endif; ?>
                </td>

                <td style="font-size:.82rem;color:var(--muted)"><?= date('d M Y', strtotime($row['tanggal_sewa'])) ?></td>

                <td style="font-size:.82rem;color:var(--muted)">
                  <?= $row['tanggal_kembali'] ? date('d M Y', strtotime($row['tanggal_kembali'])) : '<span style="color:var(--muted2)">—</span>' ?>
                </td>

                <td>
                  <span class="badge <?= $badge_cls ?>">
                    <span class="badge-dot"></span>
                    <?= $status_label ?>
                  </span>
                </td>
              </tr>
            <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <span>Menampilkan <strong style="color:var(--text)"><?= $total_transaksi ?></strong> transaksi</span>
          <div class="footer-total">
            Pendapatan (selesai): <strong>Rp <?= number_format($total_pendapatan,0,',','.') ?></strong>
          </div>
        </div>
      </div>

    </div>
  </main>
</div>

<script>
  document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tableLaporan tbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
</script>
</body>
</html>