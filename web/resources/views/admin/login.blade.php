<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Administrator — GEO-SIGAP AI</title>
  <link rel="icon" type="image/png" href="{{ url('assets/logo-geosigap.png') }}">
  <link rel="stylesheet" href="{{ url('assets/admin.css?v=2') }}">
</head>
<body class="adm-login-body">
  <main class="adm-login-card">
    <div class="adm-login-brand">
      <img src="{{ url('assets/logo-geosigap.png') }}" alt="GEO-SIGAP AI">
      <div>
        <strong>GEO-SIGAP AI</strong>
        <small>Portal Administrator &amp; Pelaporan Kebencanaan</small>
      </div>
    </div>

    <h1>Masuk Administrator</h1>
    <p class="adm-muted">Kelola log penggunaan API, data korban jiwa, akun pengguna, beacon SAR, dan laporan eksekutif.</p>

    @if ($errors->any())
      <div class="adm-alert danger">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.login.submit') }}" class="adm-form">
      @csrf
      <label class="adm-field">
        <span>Email Administrator</span>
        <input type="email" name="email" value="{{ old('email', 'admin@geosigap.web.id') }}" required autofocus placeholder="admin@geosigap.web.id">
      </label>
      <label class="adm-field">
        <span>Kata Sandi</span>
        <input type="password" name="password" required placeholder="••••••••">
      </label>
      <label class="adm-check">
        <input type="checkbox" name="remember" value="1" checked>
        <span>Ingat sesi login ini</span>
      </label>
      <button type="submit" class="adm-btn primary full">Masuk ke Portal Administrator</button>
    </form>

    <div class="adm-login-hint">
      <b>Akun Login Administrator:</b><br>
      Super Admin: <code>admin@geosigap.web.id</code> / <code>Geosigap2026!</code>
    </div>

    <div style="text-align:center;margin-top:14px">
      <a href="{{ route('dashboard') }}" class="adm-link">← Kembali ke Halaman Publik GEO-SIGAP AI</a>
    </div>
  </main>
</body>
</html>
