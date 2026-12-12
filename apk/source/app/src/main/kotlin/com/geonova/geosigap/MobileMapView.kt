package com.geonova.geosigap

import android.annotation.SuppressLint
import android.graphics.Color as AndroidColor
import android.view.MotionEvent
import android.view.ViewGroup
import android.webkit.ConsoleMessage
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebResourceResponse
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import org.json.JSONArray
import org.json.JSONObject
import java.io.ByteArrayInputStream

private const val MAP_HOST = "appassets.androidplatform.net"

@SuppressLint("SetJavaScriptEnabled", "ClickableViewAccessibility")
@Composable
fun MobileLeafletMapView(
    hazards: List<HazardEvent>,
    payload: EmergencyAlertPayload?,
    userLat: Double,
    userLng: Double,
    mapScale: String = "indonesia",
    basemapMode: String = "satellite",
    focusLat: Double? = null,
    focusLng: Double? = null,
    focusName: String? = null,
    height: Dp = 270.dp,
    modifier: Modifier = Modifier
) {
    val mapHeightPx = height.value.toInt().coerceAtLeast(240)
    val baseKey = remember(
        hazards.size,
        hazards.firstOrNull()?.id,
        userLat,
        userLng,
        mapScale,
        basemapMode,
        mapHeightPx
    ) {
        "$basemapMode|$mapScale|${hazards.size}|$userLat|$userLng|$mapHeightPx"
    }

    val focusKey = remember(focusLat, focusLng, focusName) {
        "$focusLat|$focusLng|$focusName"
    }

    val htmlBytes = remember(baseKey) {
        buildMapHtml(
            hazards = hazards,
            payload = payload,
            userLat = userLat,
            userLng = userLng,
            mapScale = mapScale,
            basemapMode = basemapMode,
            focusLat = focusLat,
            focusLng = focusLng,
            focusName = focusName,
            heightCssPx = mapHeightPx
        ).toByteArray(Charsets.UTF_8)
    }

    // Hindari .clip(RoundedCornerShape) langsung pada AndroidView(WebView) karena menyebabkan layar blank pada GPU MediaTek/Mali
    Box(
        modifier = modifier
            .fillMaxWidth()
            .height(height)
            .background(Color(0xFF0B2340))
            .border(1.dp, Color(0xFFCBD5E1))
    ) {
        AndroidView(
            modifier = Modifier.fillMaxSize(),
            factory = { ctx ->
                val htmlHolder = arrayOf(htmlBytes)
                WebView(ctx).apply {
                    layoutParams = ViewGroup.LayoutParams(
                        ViewGroup.LayoutParams.MATCH_PARENT,
                        ViewGroup.LayoutParams.MATCH_PARENT
                    )
                    setBackgroundColor(AndroidColor.parseColor("#0B2340"))
                    settings.javaScriptEnabled = true
                    settings.domStorageEnabled = true
                    settings.allowFileAccess = true
                    settings.allowContentAccess = true
                    settings.loadsImagesAutomatically = true
                    settings.blockNetworkImage = false
                    settings.mixedContentMode = WebSettings.MIXED_CONTENT_ALWAYS_ALLOW
                    settings.cacheMode = WebSettings.LOAD_DEFAULT
                    settings.useWideViewPort = true
                    settings.loadWithOverviewMode = true
                    settings.userAgentString =
                        "Mozilla/5.0 (Linux; Android 14; Mobile) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36"

                    webChromeClient = object : WebChromeClient() {
                        override fun onConsoleMessage(consoleMessage: ConsoleMessage?): Boolean = true
                    }
                    webViewClient = object : WebViewClient() {
                        override fun shouldInterceptRequest(
                            view: WebView?,
                            request: WebResourceRequest?
                        ): WebResourceResponse? {
                            val uri = request?.url ?: return null
                            if (uri.host != MAP_HOST) return null
                            val path = uri.path.orEmpty()
                            return when {
                                path.endsWith("/map.html") || path == "/" -> {
                                    WebResourceResponse(
                                        "text/html",
                                        "UTF-8",
                                        ByteArrayInputStream(htmlHolder[0])
                                    )
                                }
                                path.endsWith("/leaflet/leaflet.css") -> {
                                    runCatching {
                                        WebResourceResponse(
                                            "text/css",
                                            "UTF-8",
                                            ctx.assets.open("leaflet/leaflet.css")
                                        )
                                    }.getOrNull()
                                }
                                path.endsWith("/leaflet/leaflet.js") -> {
                                    runCatching {
                                        WebResourceResponse(
                                            "application/javascript",
                                            "UTF-8",
                                            ctx.assets.open("leaflet/leaflet.js")
                                        )
                                    }.getOrNull()
                                }
                                else -> null
                            }
                        }
                    }

                    setOnTouchListener { v, ev ->
                        if (ev.action == MotionEvent.ACTION_DOWN || ev.action == MotionEvent.ACTION_MOVE) {
                            v.parent?.requestDisallowInterceptTouchEvent(true)
                        } else if (ev.action == MotionEvent.ACTION_UP || ev.action == MotionEvent.ACTION_CANCEL) {
                            v.parent?.requestDisallowInterceptTouchEvent(false)
                        }
                        false
                    }

                    setTag(R.id.tag_map_base_key, baseKey)
                    setTag(R.id.tag_map_focus_key, focusKey)
                    setTag(R.id.tag_map_html_holder, htmlHolder)
                    loadUrl("https://$MAP_HOST/map.html?k=${baseKey.hashCode()}")
                }
            },
            update = { webView ->
                @Suppress("UNCHECKED_CAST")
                val holder = webView.getTag(R.id.tag_map_html_holder) as? Array<ByteArray>
                val prevBase = webView.getTag(R.id.tag_map_base_key) as? String
                val prevFocus = webView.getTag(R.id.tag_map_focus_key) as? String

                if (prevBase != baseKey) {
                    holder?.set(0, htmlBytes)
                    webView.setTag(R.id.tag_map_base_key, baseKey)
                    webView.setTag(R.id.tag_map_focus_key, focusKey)
                    webView.loadUrl("https://$MAP_HOST/map.html?k=${baseKey.hashCode()}")
                } else if (prevFocus != focusKey) {
                    webView.setTag(R.id.tag_map_focus_key, focusKey)
                    if (focusLat != null && focusLng != null) {
                        val safeNm = (focusName ?: "").replace("\\", "\\\\").replace("'", "\\'")
                        webView.evaluateJavascript("window.focusVolcano && window.focusVolcano($focusLat, $focusLng, '$safeNm');", null)
                    } else if (mapScale == "local") {
                        webView.evaluateJavascript("window.focusLocal && window.focusLocal($userLat, $userLng);", null)
                    } else {
                        webView.evaluateJavascript("window.resetNational && window.resetNational();", null)
                    }
                }
            }
        )
    }
}

private fun buildMapHtml(
    hazards: List<HazardEvent>,
    payload: EmergencyAlertPayload?,
    userLat: Double,
    userLng: Double,
    mapScale: String,
    basemapMode: String,
    focusLat: Double?,
    focusLng: Double?,
    focusName: String?,
    heightCssPx: Int
): String {
    val routeJson = payload?.routeCoordinates?.joinToString(",") { "[${it.first},${it.second}]" } ?: ""
    val targetLat = payload?.primarySafePlace?.lat ?: (userLat + 0.004)
    val targetLng = payload?.primarySafePlace?.lng ?: (userLng + 0.004)
    val targetName = (payload?.primarySafePlace?.name ?: "Titik Aman").replace("'", "\\'")
    val safeFocusName = (focusName ?: "").replace("'", "\\'")

    val hzArray = JSONArray()
    hazards.filter { it.type == "volcano" }.forEach { h ->
        if (h.lat != 0.0 || h.lng != 0.0) {
            hzArray.put(
                JSONObject().apply {
                    put("name", h.name)
                    put("region", h.region)
                    put("lat", h.lat)
                    put("lng", h.lng)
                    put("status", h.status)
                    put("krb", h.krbRadiusKm)
                    put("lvl", h.pvmbgLevel)
                }
            )
        }
    }

    val hasFocus = focusLat != null && focusLng != null

    return """
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<link rel="stylesheet" href="https://$MAP_HOST/leaflet/leaflet.css">
<style>
  * { box-sizing:border-box; }
  html, body { margin:0; padding:0; width:100%; height:${heightCssPx}px; background:#0b2340; font-family:sans-serif; overflow:hidden; }
  #m { position:fixed; inset:0; width:100%; height:100%; min-height:${heightCssPx}px; background:#0b2340; }
  .lbl { background:#102b46; color:#fff; border:0; border-radius:6px; padding:2px 7px; font-size:10px; font-weight:700; box-shadow:0 2px 6px rgba(0,0,0,.25); }
  .lbl.safe { background:#15803d; }
  .lbl::before { display:none; }
  #tile-note { position:fixed; bottom:8px; left:8px; z-index:999; background:rgba(15,45,92,.88); color:#e2e8f0; font-size:10px; padding:3px 9px; border-radius:99px; pointer-events:none; }
</style>
</head>
<body>
<div id="m"></div>
<div id="tile-note">Memuat peta...</div>
<script src="https://$MAP_HOST/leaflet/leaflet.js"></script>
<script>
  var noteEl = document.getElementById('tile-note');
  window.onerror = function(msg) {
    if (noteEl) noteEl.textContent = 'Info Peta: ' + msg;
  };

  if (typeof L === 'undefined') {
    if (noteEl) noteEl.textContent = 'Gagal memuat modul Leaflet lokal.';
  } else {
    var poleBounds = L.latLngBounds([-82, -18000], [82, 18000]);
    var map = L.map('m', {
      zoomControl: true,
      minZoom: 3,
      maxZoom: 18,
      maxBounds: poleBounds,
      maxBoundsViscosity: 0.9,
      worldCopyJump: true
    }).setView([-2.2, 118.0], 4);

    var tileLoaded = false;
    var fallbackStep = 0;

    var baseMode = '$basemapMode';
    var esriSatUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
    var esriLblUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}';
    var esriTopoUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}';
    var bigRbiUrl = 'https://geoservices.big.go.id/rbi/rest/services/BASEMAP/Rupabumi_Indonesia/MapServer/tile/{z}/{y}/{x}';
    var googleHybridUrl = 'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}';
    var cartoUrl = 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png';

    function attachWatch(layer) {
      layer.on('tileload', function() {
        if (!tileLoaded) {
          tileLoaded = true;
          if (noteEl) noteEl.style.display = 'none';
        }
      });
      layer.on('tileerror', function() {
        if (tileLoaded) return;
        if (fallbackStep === 0) {
          fallbackStep = 1;
          if (noteEl) noteEl.textContent = 'Mengalihkan ke citra satelit cadangan...';
          var gLayer = L.tileLayer(googleHybridUrl, { minZoom: 3, maxZoom: 18, noWrap: false, attribution: 'Satellite' }).addTo(map);
          attachWatch(gLayer);
        } else if (fallbackStep === 1) {
          fallbackStep = 2;
          if (noteEl) noteEl.textContent = 'Mengalihkan ke peta vektor cadangan...';
          var cLayer = L.tileLayer(cartoUrl, { subdomains: 'abcd', minZoom: 3, maxZoom: 18, noWrap: false, attribution: 'CARTO' }).addTo(map);
          attachWatch(cLayer);
        }
      });
    }

    if (baseMode === 'big_rbi') {
      var tL = L.tileLayer(esriTopoUrl, { minZoom: 3, maxZoom: 18, noWrap: false }).addTo(map);
      attachWatch(tL);
      L.tileLayer(bigRbiUrl, { minZoom: 3, maxZoom: 18, noWrap: false, opacity: 0.96, attribution: 'BIG RBI' }).addTo(map);
    } else if (baseMode === 'topo') {
      var topoL = L.tileLayer(esriTopoUrl, { minZoom: 3, maxZoom: 18, noWrap: false, attribution: 'Esri Topo' }).addTo(map);
      attachWatch(topoL);
    } else {
      var satL = L.tileLayer(esriSatUrl, { minZoom: 3, maxZoom: 18, noWrap: false, attribution: 'Esri Satellite' }).addTo(map);
      attachWatch(satL);
      L.tileLayer(esriLblUrl, { minZoom: 3, maxZoom: 18, noWrap: false, opacity: 0.88 }).addTo(map);
    }

    function levelColor(lvl) {
      if (lvl >= 4) return '#dc2626';
      if (lvl === 3) return '#ea580c';
      if (lvl === 2) return '#d97706';
      return '#16a34a';
    }

    var markersByName = {};
    var hazards = $hzArray;
    hazards.forEach(function(h) {
      var lvl = h.lvl || 1;
      var col = levelColor(lvl);
      var mk = L.circleMarker([h.lat, h.lng], {
        radius: lvl >= 3 ? 8 : (lvl === 2 ? 6.5 : 5),
        color: '#ffffff',
        weight: 1.5,
        fillColor: col,
        fillOpacity: 0.94
      }).bindPopup('<b>' + h.name + '</b><br><span style="color:' + col + ';font-weight:700">' + (h.status || ('Level ' + lvl)) + '</span> · ' + h.region)
        .addTo(map);
      markersByName[h.name] = mk;
      if (lvl >= 3) {
        L.circle([h.lat, h.lng], { radius: (h.krb || 5) * 1000, color: col, weight: 1.4, fillOpacity: 0.16 }).addTo(map);
      }
    });

    var coords = [$routeJson];
    if (coords.length >= 2 && '$mapScale' === 'local') {
      L.polyline(coords, { color: '#16a34a', weight: 4, dashArray: '8 6' }).addTo(map);
      L.circleMarker([$targetLat, $targetLng], { radius: 7, color: '#fff', weight: 2, fillColor: '#15803d', fillOpacity: 1 })
        .bindTooltip('Aman: $targetName', { permanent: true, direction: 'bottom', offset: [0, 8], className: 'lbl safe' })
        .addTo(map);
    }

    L.circleMarker([$userLat, $userLng], { radius: 7, color: '#fff', weight: 2, fillColor: '#2563eb', fillOpacity: 1 })
      .bindTooltip('Lokasi Anda', { permanent: true, direction: 'top', offset: [0, -8], className: 'lbl' })
      .addTo(map);

    window.focusVolcano = function(lat, lng, nm) {
      map.flyTo([lat, lng], 10, { duration: 0.8 });
      if (nm && markersByName[nm]) {
        setTimeout(function() { markersByName[nm].openPopup(); }, 550);
      }
    };
    window.focusLocal = function(lat, lng) {
      map.flyTo([lat, lng], 10, { duration: 0.8 });
    };
    window.resetNational = function() {
      map.fitBounds([[-11.2, 94.8], [6.2, 141.2]], { padding: [12, 12] });
    };

    if ($hasFocus) {
      map.setView([${focusLat ?: -2.2}, ${focusLng ?: 118.0}], 10);
      if ('$safeFocusName' !== '' && markersByName['$safeFocusName']) {
        setTimeout(function() { markersByName['$safeFocusName'].openPopup(); }, 300);
      }
    } else if ('$mapScale' === 'local') {
      map.setView([$userLat, $userLng], 10);
    } else {
      map.fitBounds([[-11.2, 94.8], [6.2, 141.2]], { padding: [12, 12] });
    }

    setTimeout(function() { map.invalidateSize(); }, 250);
    setTimeout(function() {
      if (!tileLoaded && fallbackStep === 0) {
        fallbackStep = 1;
        var gLayer = L.tileLayer(googleHybridUrl, { minZoom: 3, maxZoom: 18, noWrap: false, attribution: 'Satellite' }).addTo(map);
        attachWatch(gLayer);
      }
    }, 3500);
  }
</script>
</body>
</html>
    """.trimIndent()
}
