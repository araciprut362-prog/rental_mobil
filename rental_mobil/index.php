<?php
session_start();
if (isset($_SESSION['id_user'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: penyewa/dashboard.php");
    }
    exit();
}
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — RentaCar</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:        #0b0e14;
      --panel:     #12161f;
      --border:    #1e2535;
      --accent:    #e8b84b;
      --accent2:   #c9973a;
      --text:      #eef0f5;
      --muted:     #6b7280;
      --error-bg:  #1f1018;
      --error:     #f87171;
      --input-bg:  #0e121a;
      --radius:    14px;
    }

    html, body {
      height: 100%;
      font-family: 'Poppins', sans-serif;
      background: var(--bg);
      color: var(--text);
      overflow: hidden;
    }

    /* ─── Background Scene ─── */
    .scene {
      position: fixed; inset: 0;
      display: grid;
      place-items: center;
    }

    .scene::before {
      content: '';
      position: absolute; inset: 0;
      background:
        radial-gradient(ellipse 80% 60% at 70% 50%, rgba(232,184,75,.08) 0%, transparent 65%),
        radial-gradient(ellipse 50% 80% at 10% 80%, rgba(232,184,75,.04) 0%, transparent 60%);
    }

    /* Grid lines */
    .grid-lines {
      position: absolute; inset: 0;
      background-image:
        linear-gradient(rgba(232,184,75,.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(232,184,75,.03) 1px, transparent 1px);
      background-size: 60px 60px;
      mask-image: radial-gradient(ellipse 80% 80% at 70% 50%, black 30%, transparent 80%);
    }

    /* ─── Left brand panel ─── */
    .brand-panel {
      position: absolute;
      left: 0; top: 0; bottom: 0;
      width: 48%;
      padding: 60px 56px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      animation: fadeInLeft .9s cubic-bezier(.22,1,.36,1) both;
    }

    .brand-logo {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .logo-icon {
      width: 42px; height: 42px;
      background: var(--accent);
      border-radius: 10px;
      display: grid;
      place-items: center;
    }

    .logo-icon svg { width: 24px; height: 24px; }

    .logo-text {
      font-family: 'Poppins', sans-serif;
      font-weight: 800;
      font-size: 1.4rem;
      letter-spacing: -.5px;
      color: var(--text);
    }

    .logo-text span { color: var(--accent); }

    .brand-body { flex: 1; display: flex; flex-direction: column; justify-content: center; }

    .brand-tagline {
      font-family: 'Poppins', sans-serif;
      font-size: clamp(2rem, 3.5vw, 3rem);
      font-weight: 800;
      line-height: 1.1;
      letter-spacing: -1px;
      color: var(--text);
      margin-bottom: 20px;
    }

    .brand-tagline em {
      font-style: normal;
      color: var(--accent);
    }

    .brand-desc {
      font-size: .95rem;
      color: var(--muted);
      line-height: 1.7;
      max-width: 360px;
    }

    .stats {
      display: flex;
      gap: 36px;
      margin-top: 48px;
    }

    .stat-num {
      font-family: 'Poppins', sans-serif;
      font-size: 1.6rem;
      font-weight: 700;
      color: var(--accent);
    }

    .stat-label {
      font-size: .78rem;
      color: var(--muted);
      margin-top: 2px;
      letter-spacing: .5px;
      text-transform: uppercase;
    }

    .brand-footer {
      font-size: .78rem;
      color: var(--muted);
    }

    /* ─── Right login card ─── */
    .card-wrap {
      position: absolute;
      right: 0; top: 0; bottom: 0;
      width: 52%;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px;
      animation: fadeInRight .9s cubic-bezier(.22,1,.36,1) both;
    }

    .card {
      width: 100%;
      max-width: 420px;
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: 44px 44px 40px;
      box-shadow:
        0 0 0 1px rgba(232,184,75,.06),
        0 32px 80px rgba(0,0,0,.5),
        inset 0 1px 0 rgba(255,255,255,.04);
    }

    .card-header { margin-bottom: 32px; }

    .card-eyebrow {
      font-size: .72rem;
      font-weight: 600;
      letter-spacing: 2px;
      text-transform: uppercase;
      color: var(--accent);
      margin-bottom: 10px;
    }

    .card-title {
      font-family: 'Poppins', sans-serif;
      font-size: 1.7rem;
      font-weight: 700;
      letter-spacing: -.5px;
      line-height: 1.2;
    }

    .card-sub {
      margin-top: 6px;
      font-size: .88rem;
      color: var(--muted);
    }

    /* Error */
    .alert-error {
      display: flex;
      align-items: center;
      gap: 10px;
      background: var(--error-bg);
      border: 1px solid rgba(248,113,113,.2);
      border-radius: 10px;
      padding: 12px 14px;
      margin-bottom: 22px;
      font-size: .85rem;
      color: var(--error);
      animation: shake .4s ease;
    }

    .alert-error svg { flex-shrink: 0; width: 16px; height: 16px; }

    /* Form */
    .field { margin-bottom: 18px; }

    label {
      display: block;
      font-size: .8rem;
      font-weight: 500;
      color: var(--muted);
      margin-bottom: 8px;
      letter-spacing: .3px;
    }

    .input-wrap {
      position: relative;
    }

    .input-wrap svg {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      width: 17px; height: 17px;
      color: var(--muted);
      pointer-events: none;
      transition: color .2s;
    }

    input[type="text"],
    input[type="password"] {
      width: 100%;
      background: var(--input-bg);
      border: 1.5px solid var(--border);
      border-radius: 10px;
      padding: 13px 14px 13px 42px;
      font-family: 'DM Sans', sans-serif;
      font-size: .93rem;
      color: var(--text);
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }

    input::placeholder { color: #3a4155; }

    input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(232,184,75,.12);
    }

    input:focus + svg,
    .input-wrap:has(input:focus) svg { color: var(--accent); }

    /* Toggle password */
    .toggle-pw {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: var(--muted);
      display: grid;
      place-items: center;
      padding: 0;
      transition: color .2s;
    }

    .toggle-pw:hover { color: var(--accent); }
    .toggle-pw svg { width: 17px; height: 17px; }

    /* Submit */
    .btn-login {
      width: 100%;
      margin-top: 8px;
      padding: 14px;
      background: var(--accent);
      color: #0b0e14;
      border: none;
      border-radius: 10px;
      font-family: 'Poppins', sans-serif;
      font-size: 1rem;
      font-weight: 700;
      letter-spacing: .3px;
      cursor: pointer;
      transition: background .2s, transform .15s, box-shadow .2s;
      position: relative;
      overflow: hidden;
    }

    .btn-login::after {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(255,255,255,.15) 0%, transparent 60%);
    }

    .btn-login:hover {
      background: var(--accent2);
      box-shadow: 0 8px 24px rgba(232,184,75,.3);
      transform: translateY(-1px);
    }

    .btn-login:active { transform: translateY(0); }

    .card-footer {
      margin-top: 28px;
      text-align: center;
      font-size: .8rem;
      color: var(--muted);
    }

    .divider {
      height: 1px;
      background: var(--border);
      margin: 0 -44px 28px;
    }

    /* Decorative car silhouette */
    .car-deco {
      position: absolute;
      bottom: 48px;
      left: 56px;
      opacity: .06;
      width: 320px;
      pointer-events: none;
    }

    /* ─── Animations ─── */
    @keyframes fadeInLeft {
      from { opacity: 0; transform: translateX(-30px); }
      to   { opacity: 1; transform: translateX(0); }
    }

    @keyframes fadeInRight {
      from { opacity: 0; transform: translateX(30px); }
      to   { opacity: 1; transform: translateX(0); }
    }

    @keyframes shake {
      0%,100% { transform: translateX(0); }
      20%      { transform: translateX(-6px); }
      40%      { transform: translateX(6px); }
      60%      { transform: translateX(-4px); }
      80%      { transform: translateX(4px); }
    }

    /* ─── Responsive ─── */
    @media (max-width: 768px) {
      .brand-panel { display: none; }
      .card-wrap { width: 100%; position: static; height: 100%; }
      .scene { overflow-y: auto; align-items: flex-start; }
      .grid-lines { mask-image: none; }
    }
  </style>
</head>
<body>

<div class="scene">
  <div class="grid-lines"></div>

  <!-- ─── Brand Panel ─── -->
  <div class="brand-panel">
    <div class="brand-logo">
      <div class="logo-icon">
        <!-- Car icon -->
        <svg viewBox="0 0 24 24" fill="#0b0e14" xmlns="http://www.w3.org/2000/svg">
          <path d="M5 11l1.5-4.5h11L19 11M5 11H3v3h1v2h3v-2h10v2h3v-2h1v-3h-2M5 11h14M7.5 15.5a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm9 0a1 1 0 1 0 0 2 1 1 0 0 0 0-2z" stroke="#0b0e14" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
          <path d="M6.5 6.5l1-3h9l1 3" fill="#0b0e14" opacity=".3"/>
        </svg>
      </div>
      <span class="logo-text">Renta<span>Car</span></span>
    </div>

    <div class="brand-body">
      <h1 class="brand-tagline">
        Rental Mobil<br>
        <em>Mudah & Terpercaya</em>
      </h1>
      <p class="brand-desc">
        Sistem manajemen rental mobil terintegrasi. Kelola armada, penyewa, dan transaksi dalam satu platform yang efisien.
      </p>
      <div class="stats">
        <div>
          <div class="stat-num">100+</div>
          <div class="stat-label">Armada Mobil</div>
        </div>
        <div>
          <div class="stat-num">24/7</div>
          <div class="stat-label">Layanan</div>
        </div>
        <div>
          <div class="stat-num">500+</div>
          <div class="stat-label">Pelanggan</div>
        </div>
      </div>
    </div>

    <div class="brand-footer">© 2025 RentaCar. Sistem Manajemen Rental.</div>
  </div>

  <!-- Decorative car -->
  <svg class="car-deco" viewBox="0 0 400 160" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M40 110 L80 60 L320 60 L360 110 Z" fill="white"/>
    <path d="M100 60 L130 20 L270 20 L300 60" fill="white"/>
    <circle cx="100" cy="115" r="28" fill="white"/>
    <circle cx="300" cy="115" r="28" fill="white"/>
    <rect x="30" y="100" width="340" height="30" rx="8" fill="white"/>
  </svg>

  <!-- ─── Login Card ─── -->
  <div class="card-wrap">
    <div class="card">
      <div class="card-header">
        <p class="card-eyebrow">Selamat Datang</p>
        <h2 class="card-title">Masuk ke Akun</h2>
        <p class="card-sub">Masukkan kredensial Anda untuk melanjutkan.</p>
      </div>

      <?php if ($error): ?>
      <div class="alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <?= $error ?>
      </div>
      <?php endif; ?>

      <form action="login.php" method="POST" autocomplete="off">
        <div class="field">
          <label for="username">Username</label>
          <div class="input-wrap">
            <input
              type="text"
              id="username"
              name="username"
              placeholder="Masukkan username Anda"
              required
              autocomplete="username"
              value="<?= isset($_GET['u']) ? htmlspecialchars($_GET['u']) : '' ?>"
            >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
            </svg>
          </div>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="input-wrap">
            <input
              type="password"
              id="password"
              name="password"
              placeholder="Masukkan password Anda"
              required
              autocomplete="current-password"
            >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            <button type="button" class="toggle-pw" id="togglePw" title="Tampilkan password">
              <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-login">Masuk Sekarang</button>
      </form>

      <div class="divider" style="margin-top:28px; margin-bottom:0;"></div>
      <div class="card-footer">
        Butuh bantuan? Hubungi administrator sistem Anda.
      </div>
    </div>
  </div>
</div>

<script>
  const togglePw = document.getElementById('togglePw');
  const pwInput  = document.getElementById('password');
  const eyeIcon  = document.getElementById('eyeIcon');

  const eyeOpen = `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>`;
  const eyeOff  = `<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>`;

  togglePw.addEventListener('click', () => {
    const isHidden = pwInput.type === 'password';
    pwInput.type = isHidden ? 'text' : 'password';
    eyeIcon.innerHTML = isHidden ? eyeOff : eyeOpen;
  });
</script>
</body>
</html>