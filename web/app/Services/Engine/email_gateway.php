<?php
declare(strict_types=1);

require_once __DIR__ . '/secret_vault.php';
require_once __DIR__ . '/pvmbg_levels.php';

// Pengirim Email SMTP TLS (STARTTLS / SSL) murni PHP + Template HTML 4 Level PVMBG.
// Kredensial SMTP dibaca hanya dari Encrypted Vault (AES-256-GCM).

function build_level_email_html(array $prof, array $ctx): string {
  $lvl = max(1, min(4, (int)($prof['level'] ?? 1)));
  $zoneTier = (string)($ctx['zone_tier'] ?? '');
  $isDistantNews = !empty($ctx['is_distant_news']) || in_array($zoneTier, ['zona_3_regional', 'zona_4_jauh'], true);
  $isBufferZone = ($zoneTier === 'zona_2_penyangga');
  $color = $isDistantNews ? '#0284c7' : ($isBufferZone ? '#d97706' : e((string)$prof['color_hex']));
  $darkHeader = $isDistantNews ? '#102b46' : ($isBufferZone ? '#b45309' : match ($lvl) {
    4 => '#7f1d1d',
    3 => '#c2410c',
    2 => '#b45309',
    default => '#15803d',
  });
  $soft = $isDistantNews ? '#eff6ff' : ($isBufferZone ? '#fffbeb' : e((string)$prof['bg_soft']));
  $label = e((string)$prof['label']);
  $headline = !empty($ctx['custom_headline'])
    ? e((string)$ctx['custom_headline'])
    : ($isDistantNews
      ? 'Posisi Anda Aman — Kabar Peningkatan Aktivitas Gunung Api'
      : e((string)$prof['headline']));
  $officialDesc = e((string)$prof['official_description']);
  $eventTitle = e((string)($ctx['event_title'] ?? 'Pemantauan Gunung Api & Geologi Indonesia'));
  $region = e((string)($ctx['region'] ?? 'Indonesia'));
  $timeWib = e(date('d M Y, H:i') . ' WIB');
  $radiusGuide = e((string)$prof['radius_guidance']);
  $cadence = e((string)$prof['delivery_cadence']);
  $isDaily = !empty($ctx['is_daily_digest']) || $lvl === 1;
  $badgeText = !empty($ctx['custom_badge'])
    ? e((string)$ctx['custom_badge'])
    : ($isDistantNews
      ? 'KABAR GEOLOGI · POSISI ANDA AMAN'
      : ($isDaily ? 'INFO HARIAN KONDISI NORMAL · RADIUS 150 KM' : ('PERINGATAN RESMI PVMBG · ' . strtoupper((string)$prof['label']))));
  $confirmUrl = e((string)($ctx['confirm_url'] ?? 'http://localhost/geonova/#beranda'));
  $mapsUrl = e((string)($ctx['gmaps_url'] ?? 'https://magma.esdm.go.id/'));

  // Indikator 4 Level Visual (Normal / Waspada / Siaga / Awas)
  $steps = [
    1 => ['Normal', '#16a34a'],
    2 => ['Waspada', '#d97706'],
    3 => ['Siaga', '#ea580c'],
    4 => ['Awas', '#dc2626'],
  ];
  $meterCells = '';
  foreach ($steps as $k => [$nm, $hex]) {
    $isActive = ($k === $lvl);
    $bg = $isActive ? $hex : '#f1f5f9';
    $fg = $isActive ? '#ffffff' : '#64748b';
    $fw = $isActive ? '800' : '600';
    $meterCells .= "<td align=\"center\" style=\"width:25%;padding:7px 4px;background:{$bg};color:{$fg};font-size:11px;font-weight:{$fw};border-radius:6px\">{$k}. {$nm}</td>";
  }

  // Tabel gunung sekitar (untuk Level I Normal atau bila tersedia)
  $nearbyHtml = '';
  if (!empty($ctx['nearby_volcanoes']) && is_array($ctx['nearby_volcanoes'])) {
    $rows = '';
    foreach ($ctx['nearby_volcanoes'] as $nv) {
      $vName = e((string)($nv['name'] ?? 'Gunung Api'));
      $vReg = e((string)($nv['region'] ?? '-'));
      $vDist = number_format((float)($nv['_dist_km'] ?? 0), 1) . ' km';
      $vSt = e((string)($nv['status'] ?? 'Level I (Normal)'));
      $rows .= "<tr>
        <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;font-weight:700;color:#0f172a\">{$vName}<br><span style=\"font-weight:400;font-size:11px;color:#64748b\">{$vReg}</span></td>
        <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;color:#1d4ed8;font-weight:700;white-space:nowrap\">{$vDist}</td>
        <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;color:#334155;font-size:12px\">{$vSt}</td>
      </tr>";
    }
    $radLabel = (int)($ctx['radius_km'] ?? 150);
    $tblTitle = !empty($ctx['is_far_zone'])
      ? "Gunung Api Terdekat (Di Luar Radius {$radLabel} km — Posisi Anda Jauh &amp; Aman)"
      : "Gunung Api Sekitar Radius {$radLabel} km";
    $nearbyHtml = "
      <div style=\"margin:16px 0\">
        <div style=\"font-size:12px;font-weight:800;color:#0f172a;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:8px\">{$tblTitle}</div>
        <table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;font-size:12.5px\">
          <thead>
            <tr style=\"background:#f8fafc;color:#475569;text-align:left;font-size:11px\">
              <th style=\"padding:8px 10px;border-bottom:1px solid #cbd5e1\">Gunung Api</th>
              <th style=\"padding:8px 10px;border-bottom:1px solid #cbd5e1\">Jarak</th>
              <th style=\"padding:8px 10px;border-bottom:1px solid #cbd5e1\">Status PVMBG</th>
            </tr>
          </thead>
          <tbody>{$rows}</tbody>
        </table>
      </div>";
  }

  // Tabel kependudukan kecamatan/desa terdampak di sekitar gunung (sangat berguna untuk cek kerabat!)
  $affectedHtml = '';
  if (!empty($ctx['affected_zones']) && is_array($ctx['affected_zones'])) {
    $aRows = '';
    foreach (array_slice($ctx['affected_zones'], 0, 4) as $az) {
      $kec = e((string)($az['kecamatan'] ?? '-'));
      $desa = e((string)($az['desa'] ?? '-'));
      $pop = number_format((int)($az['total_penduduk'] ?? 0), 0, ',', '.');
      $rent = number_format((int)($az['kelompok_rentan'] ?? 0), 0, ',', '.');
      $posko = e((string)($az['titik_kumpul_resmi'] ?? '-'));
      $aRows .= "<tr>
        <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0\"><b>Kec. {$kec}</b><br><span style=\"font-size:11px;color:#64748b\">{$desa}</span></td>
        <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;font-size:12px\">{$pop} jiwa<br><span style=\"font-size:10.5px;color:#b45309\">{$rent} rentan</span></td>
        <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;font-size:12px;color:#15803d;font-weight:700\">{$posko}</td>
      </tr>";
    }
    $affectedHtml = "
      <div style=\"margin:14px 0\">
        <div style=\"font-size:12px;font-weight:800;color:#0f172a;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:6px\">Wilayah Kecamatan/Desa Sekitar Gunung &amp; Titik Kumpul</div>
        <table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse;border:1px solid #e2e8f0;font-size:12px\">
          <thead><tr style=\"background:#f8fafc;color:#475569;text-align:left;font-size:11px\"><th style=\"padding:7px 10px\">Kecamatan / Desa</th><th style=\"padding:7px 10px\">Penduduk</th><th style=\"padding:7px 10px\">Titik Kumpul Resmi</th></tr></thead>
          <tbody>{$aRows}</tbody>
        </table>
      </div>";
  }

  $countsHtml = $affectedHtml;

  $extraBlock = '';
  if ($nearbyHtml === '' && !empty($ctx['extra_summary'])) {
    $extraBlock = '<div style="margin:14px 0;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:12.5px;color:#334155;line-height:1.55">'
      . '<b>Ringkasan MAGMA PVMBG:</b><br>' . nl2br(e((string)$ctx['extra_summary'])) . '</div>';
  }

  $solHtml = '';
  foreach (($prof['solutions'] ?? []) as $idx => $s) {
    $num = $idx + 1;
    $solHtml .= "<tr>
      <td valign=\"top\" style=\"width:26px;padding:5px 0\"><span style=\"display:inline-block;width:20px;height:20px;line-height:20px;text-align:center;border-radius:50%;background:{$color};color:#ffffff;font-size:11px;font-weight:800\">{$num}</span></td>
      <td style=\"padding:5px 0 5px 8px;font-size:13px;color:#1e293b;line-height:1.5\">" . e((string)$s) . "</td>
    </tr>";
  }

  // Tombol CTA adaptif sesuai level & jarak (Normal, Waspada, dan Berita Jarak Jauh tanpa tombol darurat korban!)
  if ($lvl >= 3 && !$isDistantNews) {
    $ctaHtml = "
      <table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:18px 0 10px\">
        <tr>
          <td align=\"center\">
            <a href=\"{$confirmUrl}\" style=\"display:inline-block;background:#16a34a;color:#ffffff;text-decoration:none;font-weight:800;font-size:13px;padding:12px 20px;border-radius:8px;margin:4px\">✓ Konfirmasi Saya Selamat / Butuh Bantuan</a>
            <a href=\"{$mapsUrl}\" style=\"display:inline-block;background:#102b46;color:#ffffff;text-decoration:none;font-weight:800;font-size:13px;padding:12px 20px;border-radius:8px;margin:4px\">Buka Rute Evakuasi Aman →</a>
          </td>
        </tr>
      </table>";
  } else {
    $ctaHtml = "
      <table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:16px 0 10px\">
        <tr>
          <td align=\"center\">
            <a href=\"{$mapsUrl}\" style=\"display:inline-block;background:#102b46;color:#ffffff;text-decoration:none;font-weight:700;font-size:12.5px;padding:10px 20px;border-radius:8px\">Lihat Peta &amp; Pantauan Live MAGMA →</a>
          </td>
        </tr>
      </table>";
  }

  return <<<HTML
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:16px;background:#eef3f8;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#0f172a">
  <table width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #cbd5e1">
    <tr>
      <td style="background:{$darkHeader};padding:20px 24px;color:#ffffff">
        <div style="font-size:11px;font-weight:800;letter-spacing:0.08em;color:#fef08a">{$badgeText}</div>
        <h1 style="margin:6px 0 6px;font-size:20px;line-height:1.3;font-weight:800">{$headline}</h1>
        <div style="font-size:12.5px;color:#e2e8f0">{$eventTitle} &bull; {$region} &bull; {$timeWib}</div>
      </td>
    </tr>
    <tr>
      <td style="padding:18px 24px">
        <table width="100%" cellpadding="0" cellspacing="4" style="margin-bottom:14px"><tr>{$meterCells}</tr></table>

        <div style="background:{$soft};border-left:4px solid {$color};padding:12px 14px;border-radius:8px;margin-bottom:14px">
          <div style="font-size:11.5px;font-weight:800;color:{$color};margin-bottom:4px">KETERANGAN RESMI PVMBG · {$label}</div>
          <div style="font-size:13px;color:#1e293b;line-height:1.55">{$officialDesc}</div>
        </div>

        {$nearbyHtml}
        {$countsHtml}
        {$extraBlock}

        <div style="margin:14px 0 6px;font-size:12px;font-weight:800;color:#0f172a;text-transform:uppercase;letter-spacing:0.04em">Panduan Keselamatan &amp; Batas Aman</div>
        <div style="font-size:12.5px;color:#475569;margin-bottom:8px;background:#f8fafc;padding:8px 10px;border-radius:6px"><b>Batas Aman:</b> {$radiusGuide}</div>
        <table width="100%" cellpadding="0" cellspacing="0">{$solHtml}</table>

        {$ctaHtml}

        <div style="border-top:1px solid #e2e8f0;margin-top:14px;padding-top:12px;font-size:11.5px;color:#64748b;line-height:1.55">
          <b>Nomor Darurat Nasional:</b> 115 (BASARNAS) &bull; 117 (BNPB) &bull; 119 (Medis)<br>
          <b>Kebijakan Notifikasi:</b> {$cadence}<br>
          Dikirim oleh <b>GEO-SIGAP AI &bull; Tim GEO-SIGAP</b> — Terintegrasi MAGMA Open API v2 (PVMBG / Badan Geologi ESDM).
        </div>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

function smtp_read_response($fp): array {
  $lines = [];
  $code = 0;
  while (!feof($fp)) {
    $line = fgets($fp, 1024);
    if ($line === false) break;
    $lines[] = trim($line);
    if (preg_match('/^(\d{3})([\s-])/', $line, $m)) {
      $code = (int)$m[1];
      if ($m[2] === ' ') break;
    }
  }
  return ['code' => $code, 'text' => implode(' | ', $lines)];
}

function smtp_command($fp, string $cmd, array $expectCodes): array {
  fwrite($fp, $cmd . "\r\n");
  $resp = smtp_read_response($fp);
  $ok = in_array($resp['code'], $expectCodes, true);
  return ['ok' => $ok, 'code' => $resp['code'], 'text' => $resp['text']];
}

function smtp_send_via_port(string $host, int $port, string $user, string $pass, string $fromName, string $toEmail, string $subject, string $htmlBody): array {
  $remote = ($port === 465 ? 'ssl://' : '') . $host . ':' . $port;
  $errno = 0;
  $errstr = '';
  $ctx = stream_context_create([
    'ssl' => [
      'verify_peer' => false,
      'verify_peer_name' => false,
      'allow_self_signed' => true,
    ],
  ]);
  $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
  if (!$fp) {
    return ['ok' => false, 'status' => 'smtp_connect_failed', 'to' => $toEmail, 'error' => "Gagal koneksi SMTP port {$port} ({$errstr})"];
  }
  stream_set_timeout($fp, 12);

  try {
    $greet = smtp_read_response($fp);
    if ($greet['code'] !== 220) {
      return ['ok' => false, 'status' => 'smtp_error', 'to' => $toEmail, 'error' => 'SMTP greeting ditolak'];
    }
    $ehlo = smtp_command($fp, 'EHLO geosigap.web.id', [250]);
    if (!$ehlo['ok']) {
      return ['ok' => false, 'status' => 'smtp_error', 'to' => $toEmail, 'error' => 'EHLO gagal'];
    }
    if ($port === 587) {
      $tls = smtp_command($fp, 'STARTTLS', [220]);
      $crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT | STREAM_CRYPTO_METHOD_TLS_CLIENT;
      if (!$tls['ok'] || !@stream_socket_enable_crypto($fp, true, $crypto)) {
        return ['ok' => false, 'status' => 'smtp_tls_failed', 'to' => $toEmail, 'error' => 'Negotiation STARTTLS gagal'];
      }
      smtp_command($fp, 'EHLO geosigap.web.id', [250]);
    }

    $auth = smtp_command($fp, 'AUTH LOGIN', [334]);
    $uRes = $auth['ok'] ? smtp_command($fp, base64_encode($user), [334]) : $auth;
    $pRes = $uRes['ok'] ? smtp_command($fp, base64_encode($pass), [235]) : $uRes;
    if (!$pRes['ok']) {
      return ['ok' => false, 'status' => 'smtp_auth_failed', 'to' => $toEmail, 'error' => 'Autentikasi SMTP ditolak (cek Gmail App Password 16 digit)'];
    }

    $mFrom = smtp_command($fp, "MAIL FROM:<{$user}>", [250]);
    $rcpt = $mFrom['ok'] ? smtp_command($fp, "RCPT TO:<{$toEmail}>", [250, 251]) : $mFrom;
    $dataCmd = $rcpt['ok'] ? smtp_command($fp, 'DATA', [354]) : $rcpt;
    if (!$dataCmd['ok']) {
      return ['ok' => false, 'status' => 'smtp_rcpt_failed', 'to' => $toEmail, 'error' => 'Penerima email ditolak server SMTP'];
    }

    $encodedSubj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $isHtml = str_contains($htmlBody, '<!doctype') || str_contains($htmlBody, '<html') || str_contains($htmlBody, '<table');
    $contentType = $isHtml ? 'text/html; charset=UTF-8' : 'text/plain; charset=UTF-8';
    $headers = [
      "From: {$fromName} <{$user}>",
      "To: <{$toEmail}>",
      "Subject: {$encodedSubj}",
      'MIME-Version: 1.0',
      "Content-Type: {$contentType}",
      'Content-Transfer-Encoding: base64',
    ];
    $mimePayload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
    $sent = smtp_command($fp, $mimePayload, [250]);
    smtp_command($fp, 'QUIT', [221, 250]);

    return [
      'ok' => $sent['ok'],
      'status' => $sent['ok'] ? 'sent_live_smtp' : 'smtp_send_failed',
      'provider' => "smtp_tls_{$port}",
      'to' => $toEmail,
      'subject' => $subject,
      'error' => $sent['ok'] ? null : 'Server SMTP menolak pengiriman data',
    ];
  } finally {
    fclose($fp);
  }
}

function send_email_smtp(string $toEmail, string $subject, string $htmlBody): array {
  global $config;
  $toEmail = trim($toEmail);
  if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
    return ['ok' => false, 'status' => 'invalid_email', 'error' => 'Format alamat email tidak valid.'];
  }

  $vault = vault_load();
  $host = trim((string)($vault['smtp_host'] ?? ($config['email']['smtp_host'] ?? 'smtp.gmail.com')));
  $port = (int)($vault['smtp_port'] ?? ($config['email']['smtp_port'] ?? 587));
  $user = trim((string)($vault['smtp_user'] ?? ($config['email']['smtp_user'] ?? '')));
  $pass = str_replace(' ', '', trim((string)($vault['smtp_pass'] ?? ($config['email']['smtp_pass'] ?? ''))));
  $fromName = trim((string)($vault['smtp_from_name'] ?? 'GEO-SIGAP · PVMBG Alert'));

  if ($host === '' || $user === '' || $pass === '') {
    return [
      'ok' => true,
      'status' => 'archived_preview',
      'provider' => 'smtp_preview_ready',
      'to' => $toEmail,
      'subject' => $subject,
      'error' => null,
      'note' => 'Preview Email teks siap (isi Gmail + App Password 16 digit di Admin Vault -> Server Vault untuk kirim live ke inbox).',
    ];
  }

  // Coba port utama, lalu otomatis fallback ke port alternatif (587 <-> 465) untuk kompatibilitas cPanel
  $portsToTry = array_values(array_unique([$port, $port === 465 ? 587 : 465]));
  $lastRes = null;
  foreach ($portsToTry as $tryPort) {
    $res = smtp_send_via_port($host, $tryPort, $user, $pass, $fromName, $toEmail, $subject, $htmlBody);
    if (!empty($res['ok'])) {
      return $res;
    }
    $lastRes = $res;
    if (($res['status'] ?? '') === 'smtp_auth_failed') {
      break;
    }
  }

  // Fallback terakhir bila firewall hosting memblokir port SMTP keluar: gunakan PHP native mail() cPanel
  if (function_exists('mail')) {
    $encodedSubj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $isHtml = str_contains($htmlBody, '<!doctype') || str_contains($htmlBody, '<html') || str_contains($htmlBody, '<table');
    $contentType = $isHtml ? 'text/html; charset=UTF-8' : 'text/plain; charset=UTF-8';
    $fromHeader = "noreply@geosigap.web.id";
    $hdrs = "From: {$fromName} <{$fromHeader}>\r\nReply-To: {$user}\r\nMIME-Version: 1.0\r\nContent-Type: {$contentType}\r\nContent-Transfer-Encoding: base64";
    if (@mail($toEmail, $encodedSubj, chunk_split(base64_encode($htmlBody)), $hdrs)) {
      return [
        'ok' => true,
        'status' => 'sent_live_smtp',
        'provider' => 'hosting_sendmail_fallback',
        'to' => $toEmail,
        'subject' => $subject,
        'error' => null,
      ];
    }
  }

  return $lastRes ?? ['ok' => false, 'status' => 'smtp_send_failed', 'to' => $toEmail, 'error' => 'Gagal mengirim email'];
}
