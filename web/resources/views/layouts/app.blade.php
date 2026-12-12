<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'GEO-SIGAP AI — Geological Intelligence Platform (MAGMA PVMBG)')</title>
  <link rel="icon" type="image/png" href="assets/logo-geosigap.png">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="assets/style.css?v=35">
</head>
<body class="lp-body">
  @yield('content')

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="assets/app.js?v=37"></script>
</body>
</html>
