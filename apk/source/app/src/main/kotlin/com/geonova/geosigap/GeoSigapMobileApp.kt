package com.geonova.geosigap

import android.Manifest
import android.annotation.SuppressLint
import android.content.Context
import android.content.pm.PackageManager
import android.location.Location
import android.location.LocationManager
import android.os.Build
import android.os.CancellationSignal
import androidx.activity.compose.BackHandler
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarDefaults
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableDoubleStateOf
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.tooling.preview.Preview
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.content.ContextCompat
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import java.util.Locale

private val NavyDark = Color(0xFF0F2D5C)
private val RoyalBlue = Color(0xFF1D63DC)
private val BgCanvas = Color(0xFFF4F7FB)
private val BorderSoft = Color(0xFFDCE6F2)
private val DangerRed = Color(0xFFDC2626)
private val DeepRed = Color(0xFF7F1D1D)
private val VolcanoOrange = Color(0xFFEA580C)
private val CautionAmber = Color(0xFFD97706)
private val SafeGreen = Color(0xFF16A34A)
private val MutedText = Color(0xFF526A82)

private fun levelAccent(level: Int): Color = when (level.coerceIn(1, 4)) {
    4 -> DangerRed
    3 -> VolcanoOrange
    2 -> CautionAmber
    else -> SafeGreen
}

private fun levelSoftBg(level: Int): Color = when (level.coerceIn(1, 4)) {
    4 -> Color(0xFFFEF2F2)
    3 -> Color(0xFFFFF7ED)
    2 -> Color(0xFFFFFBEB)
    else -> Color(0xFFECFDF3)
}

@Composable
private fun InfoVectorBadge(
    iconRes: Int,
    tint: Color,
    bgColor: Color,
    sizeDp: Int = 36
) {
    Box(
        contentAlignment = Alignment.Center,
        modifier = Modifier
            .size(sizeDp.dp)
            .clip(RoundedCornerShape(10.dp))
            .background(bgColor)
            .border(1.dp, tint.copy(alpha = 0.28f), RoundedCornerShape(10.dp))
    ) {
        Icon(
            painter = painterResource(id = iconRes),
            contentDescription = null,
            tint = tint,
            modifier = Modifier.size((sizeDp * 0.56f).dp)
        )
    }
}

@Composable
fun GeoSigapMobileApp() {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val prefs = remember { context.getSharedPreferences("geosigap_prefs", Context.MODE_PRIVATE) }

    val snapshot = remember { HazardCalculator.loadOfficialSnapshot(context) }
    var selectedTab by remember { mutableIntStateOf(0) }
    var hazards by remember { mutableStateOf(snapshot.hazards) }
    var liveHub by remember { mutableStateOf(HazardCalculator.buildSnapshotHubState(snapshot)) }
    var securityAudit by remember { mutableStateOf(SecurityAuditState()) }
    var sqlConfirmations by remember { mutableStateOf<List<SqlConfirmationRow>>(emptyList()) }
    var citizensSummary by remember { mutableStateOf(HazardCalculator.CitizensSqlSummary()) }

    var userLat by remember { mutableDoubleStateOf(-5.4292) }
    var userLng by remember { mutableDoubleStateOf(105.2610) }
    var locationLabel by remember { mutableStateOf("Bandar Lampung, Lampung") }
    var locationGranted by remember { mutableStateOf(false) }

    var mapScale by remember { mutableStateOf("indonesia") }
    var basemapMode by remember { mutableStateOf("satellite") }
    var focusLat by remember { mutableStateOf<Double?>(null) }
    var focusLng by remember { mutableStateOf<Double?>(null) }
    var focusName by remember { mutableStateOf<String?>(null) }
    var isRefreshingLive by remember { mutableStateOf(false) }

    val initialUrl = remember {
        val saved = prefs.getString("server_url", "")?.trim().orEmpty()
        val isLegacyLocal = saved.contains("10.20.100.90") || saved.contains("localhost") || saved.contains("127.0.0.1")
        if (saved.isNotBlank() && !isLegacyLocal) {
            saved
        } else {
            prefs.edit().putString("server_url", SarBeaconStore.DEFAULT_BFF_SERVER_URL).apply()
            SarBeaconStore.DEFAULT_BFF_SERVER_URL
        }
    }
    var serverUrl by remember { mutableStateOf(initialUrl) }
    var autoMonitorEnabled by remember { mutableStateOf(prefs.getBoolean("auto_monitor_enabled", true)) }
    var lastAutoTriggerLabel by remember { mutableStateOf("Siaga menerima sinyal otomatis server & MAGMA ≤10 km") }
    var adminSessionEmail by remember { mutableStateOf(prefs.getString("admin_email", "") ?: "") }
    var adminSessionName by remember { mutableStateOf(prefs.getString("admin_name", "") ?: "") }
    var adminSessionRole by remember { mutableStateOf(prefs.getString("admin_role", "") ?: "") }

    // Studio Uji 4 Level x 4 Zona State (mendukung seluruh 69 gunung api)
    var selectedTestVolcano by remember {
        mutableStateOf(
            liveHub.volcanoes.firstOrNull { it.name.contains("Merapi", ignoreCase = true) }
                ?: liveHub.volcanoes.firstOrNull()
                ?: VolcanoLiveReport(
                    code = "MER",
                    name = "G. Merapi",
                    region = "DI Yogyakarta & Jawa Tengah",
                    elevation = 2968,
                    level = 3,
                    lat = -7.541,
                    lng = 110.446,
                    krbRadiusKm = 5.0,
                    dateText = "",
                    observer = "PVMBG",
                    visual = "",
                    seismic = "",
                    recommendation = "",
                    photoUrl = ""
                )
        )
    }
    var testExtraWa by remember { mutableStateOf(prefs.getString("tester_wa", "") ?: "") }
    var testExtraEmail by remember { mutableStateOf(prefs.getString("tester_email", "") ?: "") }
    var testZoneKey by remember { mutableStateOf("zona_1_dekat") }
    var testFormat by remember { mutableStateOf("wa") }
    var testBusy by remember { mutableStateOf(false) }
    var testResult by remember { mutableStateOf<HazardCalculator.Broadcast4ZoneResult?>(null) }
    var testStatusText by remember { mutableStateOf("Pilih gunung & level di bawah untuk mengirim pesan WA/Email sekaligus menguji alarm.") }

    val isRinging by EmergencyAlarmService.isRinging.collectAsState()

    fun syncAllFromServer(urlToUse: String = serverUrl, lat: Double = userLat, lng: Double = userLng) {
        val clean = urlToUse.trim().trimEnd('/')
        if (clean.isEmpty()) return
        scope.launch {
            isRefreshingLive = true
            val (remoteHazards, remoteHub) = HazardCalculator.fetchLiveMagmaHub(clean, lat, lng)
            if (remoteHazards != null && remoteHazards.isNotEmpty()) hazards = remoteHazards
            if (remoteHub != null) {
                liveHub = remoteHub
                val matched = remoteHub.volcanoes.firstOrNull { it.name == selectedTestVolcano.name }
                if (matched != null) selectedTestVolcano = matched
            }
            HazardCalculator.fetchSecurityAudit(clean)?.let { securityAudit = it }
            HazardCalculator.fetchCitizensSql(clean)?.let { citizensSummary = it }
            HazardCalculator.flushPendingConfirmations(context, clean)
            HazardCalculator.fetchSqlConfirmations(clean)?.let { sqlConfirmations = it }
            isRefreshingLive = false
        }
    }

    val permLauncher = rememberLauncherForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { result ->
        val fine = result[Manifest.permission.ACCESS_FINE_LOCATION] == true
        val coarse = result[Manifest.permission.ACCESS_COARSE_LOCATION] == true
        locationGranted = fine || coarse
        if (locationGranted) {
            requestDeviceLocation(context) { loc ->
                if (loc != null) {
                    userLat = loc.latitude
                    userLng = loc.longitude
                    locationLabel = String.format(Locale.US, "GPS %.4f, %.4f", loc.latitude, loc.longitude)
                    syncAllFromServer(serverUrl, loc.latitude, loc.longitude)
                }
            }
        }
    }

    LaunchedEffect(Unit) {
        SarBeaconStore.load(context)
        val hasFine = ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
        val hasCoarse = ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
        locationGranted = hasFine || hasCoarse
        if (locationGranted) {
            requestDeviceLocation(context) { loc ->
                if (loc != null) {
                    userLat = loc.latitude
                    userLng = loc.longitude
                    locationLabel = String.format(Locale.US, "GPS %.4f, %.4f", loc.latitude, loc.longitude)
                }
            }
        }
        syncAllFromServer(serverUrl, userLat, userLng)
    }

    // Auto-Monitor Bencana Otomatis (Server Push & Eskalasi Live MAGMA <=10 km)
    LaunchedEffect(serverUrl, autoMonitorEnabled) {
        if (!autoMonitorEnabled) return@LaunchedEffect
        var tick = 0
        while (true) {
            val sig = HazardCalculator.fetchLiveAlertSignal(serverUrl)
            if (sig != null && sig.level >= 2) {
                val lastSeen = prefs.getString("last_auto_signal_id", "") ?: ""
                if (sig.signalId != lastSeen) {
                    prefs.edit().putString("last_auto_signal_id", sig.signalId).apply()
                    lastAutoTriggerLabel = "Otomatis dipicu: ${sig.eventTitle}"
                    val hz = HazardEvent(
                        id = sig.signalId,
                        type = "volcano",
                        name = sig.volcanoName,
                        region = locationLabel,
                        lat = sig.volcanoLat,
                        lng = sig.volcanoLng,
                        status = HazardCalculator.pvmbgLevelSpec(sig.level).label,
                        krbRadiusKm = if (sig.level == 4) 10.0 else 5.0,
                        recommendation = HazardCalculator.pvmbgLevelSpec(sig.level).solutionSummary,
                        timeText = "Sinyal Otomatis Server",
                        source = "GEO-SIGAP AI Auto-Push",
                        pvmbgLevel = sig.level
                    )
                    val computed = HazardCalculator.computeEmergencyPlan(userLat, userLng, hz, "dalam_gedung")
                    EmergencyAlarmService.triggerAlarm(context, computed, fastDemo = true)
                }
            }
            if (tick % 15 == 0 && liveHub.volcanoes.isNotEmpty()) {
                val dangerNear = liveHub.volcanoes.firstOrNull { v ->
                    v.level >= 3 && HazardCalculator.haversineKm(userLat, userLng, v.lat, v.lng) <= 10.0
                }
                if (dangerNear != null) {
                    val magmaKey = "magma_${dangerNear.code}_lv${dangerNear.level}"
                    val lastMagma = prefs.getString("last_magma_auto_key", "") ?: ""
                    if (magmaKey != lastMagma) {
                        prefs.edit().putString("last_magma_auto_key", magmaKey).apply()
                        lastAutoTriggerLabel = "Deteksi Live MAGMA ≤10 km: ${dangerNear.name} (Lv ${dangerNear.level})"
                        val hz = HazardEvent(
                            id = magmaKey,
                            type = "volcano",
                            name = dangerNear.name,
                            region = dangerNear.region,
                            lat = dangerNear.lat,
                            lng = dangerNear.lng,
                            status = HazardCalculator.pvmbgLevelSpec(dangerNear.level).label,
                            krbRadiusKm = dangerNear.krbRadiusKm,
                            recommendation = dangerNear.recommendation,
                            timeText = dangerNear.dateText,
                            source = "MAGMA PVMBG Live",
                            pvmbgLevel = dangerNear.level
                        )
                        val computed = HazardCalculator.computeEmergencyPlan(userLat, userLng, hz, "dalam_gedung")
                        EmergencyAlarmService.triggerAlarm(context, computed, fastDemo = false)
                    }
                }
            }
            tick++
            delay(4000L)
        }
    }

    BackHandler(enabled = selectedTab != 0) {
        selectedTab = 0
    }

    data class AppNotifItem(
        val id: String,
        val title: String,
        val level: Int,
        val timeText: String,
        val desc: String
    )
    var notifHistory by remember { mutableStateOf<List<AppNotifItem>>(emptyList()) }
    var showNotifConfirmDialog by remember { mutableStateOf(false) }

    fun pushNotifItem(title: String, level: Int, desc: String) {
        val nowTxt = java.text.SimpleDateFormat("HH:mm:ss", Locale.US).format(java.util.Date())
        val item = AppNotifItem(
            id = "n_${System.currentTimeMillis()}_$level",
            title = title,
            level = level,
            timeText = nowTxt,
            desc = desc
        )
        notifHistory = (listOf(item) + notifHistory).take(12)
    }

    fun trigger4ZoneBroadcast(level: Int) {
        val vol = selectedTestVolcano
        val lvLabel = HazardCalculator.pvmbgLevelSpec(level).label
        pushNotifItem(
            title = "${vol.name} — $lvLabel",
            level = level,
            desc = if (level >= 2) {
                "Peringatan uji/kejadian terbaru. Ketuk untuk mengisi konfirmasi Saya Selamat atau Saya Butuh Bantuan."
            } else {
                "Kondisi stabil (Level I Normal). Tidak memerlukan form konfirmasi darurat."
            }
        )
        prefs.edit()
            .putString("tester_wa", testExtraWa.trim())
            .putString("tester_email", testExtraEmail.trim())
            .apply()

        // Pastikan alarm/hasil sebelumnya langsung dibersihkan sebelum memicu level baru
        testResult = null
        if (level == 1) {
            EmergencyAlarmService.stopAlarm(context)
        }

        scope.launch {
            testBusy = true
            testStatusText = "Mengirim notifikasi ${vol.name} (Level $level) ke WA/Email & SQL..."
            val res = HazardCalculator.broadcastCitizens4Zone(
                serverUrl = serverUrl,
                volcanoName = vol.name,
                volcanoLat = vol.lat,
                volcanoLng = vol.lng,
                level = level,
                extraWa = testExtraWa,
                extraEmail = testExtraEmail,
                extraZone = testZoneKey,
                sendLive = true
            )
            testBusy = false
            if (res != null && res.ok) {
                if (res.signalId.isNotBlank()) {
                    prefs.edit().putString("last_auto_signal_id", res.signalId).apply()
                }
                testResult = res
                val waChips = res.deliveries.filter { it.channel.equals("WhatsApp", true) }
                val emChips = res.deliveries.filter { it.channel.equals("Email", true) }
                val waSummary = when {
                    waChips.any { it.ok } -> "WA terkirim live"
                    waChips.isNotEmpty() -> "WA gagal (${waChips.first().status})"
                    else -> "WA simulasi SQL"
                }
                val emSummary = when {
                    emChips.any { it.ok } -> "Email terkirim live"
                    emChips.isNotEmpty() -> "Email: ${emChips.first().status}"
                    else -> ""
                }
                val deliverNote = listOf(waSummary, emSummary).filter { it.isNotBlank() }.joinToString(" · ")
                testStatusText = if (level == 1) {
                    "✓ Level I (Normal) — ${vol.name} selesai ($deliverNote). Kondisi stabil, tanpa alarm."
                } else {
                    "✓ ${vol.name} Level $level selesai ($deliverNote)."
                }
            } else {
                testStatusText = if (level == 1) {
                    "Level I (Normal) — ${vol.name}: kondisi stabil tanpa alarm (server $serverUrl tidak terjangkau)."
                } else {
                    "Server BFF ($serverUrl) tidak terjangkau — pastikan koneksi internet aktif. Alarm lokal tetap dijalankan."
                }
            }

            if (level >= 2) {
                val hz = HazardEvent(
                    id = "test_lv_${level}_${vol.code}_${System.currentTimeMillis()}",
                    type = "volcano",
                    name = vol.name,
                    region = vol.region.ifBlank { locationLabel },
                    lat = vol.lat,
                    lng = vol.lng,
                    status = HazardCalculator.pvmbgLevelSpec(level).label,
                    krbRadiusKm = if (level == 4) 10.0 else 5.0,
                    recommendation = HazardCalculator.pvmbgLevelSpec(level).solutionSummary,
                    timeText = "Uji Sistem",
                    source = "GEO-SIGAP",
                    pvmbgLevel = level
                )
                val computed = HazardCalculator.computeEmergencyPlan(userLat, userLng, hz, "dalam_gedung")
                EmergencyAlarmService.triggerAlarm(context, computed, fastDemo = true)
            } else {
                EmergencyAlarmService.stopAlarm(context)
            }
        }
    }

    if (showNotifConfirmDialog) {
        SafetyConfirmDialog(
            serverUrl = serverUrl,
            userLat = userLat,
            userLng = userLng,
            locationLabel = locationLabel,
            notifications = notifHistory.map { Triple(it.title, it.level, "${it.timeText} · ${it.desc}") },
            onDismiss = { showNotifConfirmDialog = false }
        )
    }

    Scaffold(
        containerColor = BgCanvas,
        contentWindowInsets = WindowInsets(0, 0, 0, 0),
        topBar = {
            Surface(color = Color.White, shadowElevation = 1.dp) {
                Column(modifier = Modifier.fillMaxWidth().statusBarsPadding()) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 14.dp, vertical = 10.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(10.dp),
                            modifier = Modifier.weight(1f)
                        ) {
                            Image(
                                painter = painterResource(id = R.drawable.logo_geonova),
                                contentDescription = "GEO-SIGAP AI",
                                modifier = Modifier.size(34.dp).clip(CircleShape)
                            )
                            Column {
                                Text("GEO-SIGAP AI", color = NavyDark, fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, maxLines = 1)
                                Text("PVMBG · Badan Geologi ESDM", color = MutedText, fontSize = 10.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
                            }
                        }
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(6.dp)
                        ) {
                            OutlinedButton(
                                onClick = { showNotifConfirmDialog = true },
                                contentPadding = PaddingValues(horizontal = 9.dp, vertical = 4.dp),
                                shape = RoundedCornerShape(99.dp),
                                border = BorderStroke(1.dp, RoyalBlue.copy(alpha = 0.35f)),
                                modifier = Modifier.height(32.dp)
                            ) { Text("Notifikasi", fontSize = 10.5.sp, fontWeight = FontWeight.Bold, color = RoyalBlue) }

                            if (isRinging) {
                                Button(
                                    onClick = { EmergencyAlarmService.stopAlarm(context) },
                                    colors = ButtonDefaults.buttonColors(containerColor = DangerRed),
                                    contentPadding = PaddingValues(horizontal = 10.dp, vertical = 4.dp),
                                    shape = RoundedCornerShape(99.dp),
                                    modifier = Modifier.height(32.dp)
                                ) { Text("Matikan", fontSize = 10.5.sp, fontWeight = FontWeight.Bold) }
                            } else if (isRefreshingLive) {
                                CircularProgressIndicator(strokeWidth = 2.dp, modifier = Modifier.size(20.dp), color = RoyalBlue)
                            } else {
                                OutlinedButton(
                                    onClick = { syncAllFromServer() },
                                    contentPadding = PaddingValues(horizontal = 9.dp, vertical = 4.dp),
                                    shape = RoundedCornerShape(99.dp),
                                    border = BorderStroke(1.dp, Color(0xFFCBD5E1)),
                                    modifier = Modifier.height(32.dp)
                                ) { Text("↻ Live", fontSize = 10.5.sp, fontWeight = FontWeight.Bold, color = NavyDark) }
                            }
                        }
                    }
                    HorizontalDivider(color = BorderSoft, thickness = 1.dp)
                }
            }
        },
        bottomBar = {
            Column {
                HorizontalDivider(color = BorderSoft, thickness = 1.dp)
                NavigationBar(
                    containerColor = Color.White,
                    tonalElevation = 0.dp,
                    windowInsets = NavigationBarDefaults.windowInsets
                ) {
                    val tabs = listOf(
                        "Beranda" to R.drawable.ic_nav_monitor,
                        "Uji Sistem" to R.drawable.ic_nav_test,
                        "Admin Vault" to R.drawable.ic_nav_security
                    )
                    tabs.forEachIndexed { idx, (label, iconRes) ->
                        val active = selectedTab == idx
                        NavigationBarItem(
                            selected = active,
                            onClick = { selectedTab = idx },
                            icon = {
                                Icon(
                                    painter = painterResource(id = iconRes),
                                    contentDescription = label,
                                    tint = if (active) RoyalBlue else MutedText,
                                    modifier = Modifier.size(22.dp)
                                )
                            },
                            label = {
                                Text(
                                    label,
                                    fontSize = 11.sp,
                                    fontWeight = if (active) FontWeight.ExtraBold else FontWeight.Medium,
                                    color = if (active) RoyalBlue else MutedText,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis
                                )
                            }
                        )
                    }
                }
            }
        }
    ) { innerPadding ->
        Box(modifier = Modifier.fillMaxSize().padding(innerPadding)) {
            when (selectedTab) {
                0 -> MobileBerandaTab(
                    hazards = hazards,
                    liveHub = liveHub,
                    userLat = userLat,
                    userLng = userLng,
                    locationLabel = locationLabel,
                    locationGranted = locationGranted,
                    autoMonitorEnabled = autoMonitorEnabled,
                    autoMonitorLabel = lastAutoTriggerLabel,
                    mapScale = mapScale,
                    basemapMode = basemapMode,
                    focusLat = focusLat,
                    focusLng = focusLng,
                    focusName = focusName,
                    onRequestLocation = {
                        permLauncher.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
                    },
                    onChangeBasemap = { basemapMode = it },
                    onResetNational = {
                        focusLat = null
                        focusLng = null
                        focusName = null
                        mapScale = "indonesia"
                    },
                    onFocusLocal = {
                        focusLat = null
                        focusLng = null
                        focusName = null
                        mapScale = "local"
                    },
                    onSelectVolcanoOnMap = { v ->
                        focusLat = v.lat
                        focusLng = v.lng
                        focusName = v.name
                    }
                )

                1 -> MobileTestingStudioTab(
                    allVolcanoes = liveHub.volcanoes,
                    selectedVolcano = selectedTestVolcano,
                    onSelectVolcano = { selectedTestVolcano = it },
                    extraWa = testExtraWa,
                    onExtraWaChange = { testExtraWa = it },
                    extraEmail = testExtraEmail,
                    onExtraEmailChange = { testExtraEmail = it },
                    activeZoneKey = testZoneKey,
                    onChangeZoneKey = { testZoneKey = it },
                    activeFormat = testFormat,
                    onChangeFormat = { testFormat = it },
                    isBusy = testBusy,
                    statusText = testStatusText,
                    result = testResult,
                    isRinging = isRinging,
                    onStopAlarm = { EmergencyAlarmService.stopAlarm(context) },
                    onRunLevel = { lvl -> trigger4ZoneBroadcast(lvl) }
                )

                2 -> MobileAdminVaultTab(
                    serverUrl = serverUrl,
                    adminEmail = adminSessionEmail,
                    adminName = adminSessionName,
                    adminRole = adminSessionRole,
                    onAdminLogin = { email, password, onDone ->
                        scope.launch {
                            val res = HazardCalculator.loginAdminSql(serverUrl, email, password)
                            if (res.ok) {
                                adminSessionEmail = res.email
                                adminSessionName = res.name
                                adminSessionRole = res.role
                                prefs.edit()
                                    .putString("admin_email", res.email)
                                    .putString("admin_name", res.name)
                                    .putString("admin_role", res.role)
                                    .apply()
                                syncAllFromServer()
                            }
                            onDone(res.ok, res.message)
                        }
                    },
                    onAdminLogout = {
                        adminSessionEmail = ""
                        adminSessionName = ""
                        adminSessionRole = ""
                        prefs.edit()
                            .remove("admin_email")
                            .remove("admin_name")
                            .remove("admin_role")
                            .apply()
                    },
                    onSaveServerUrl = { newUrl ->
                        serverUrl = newUrl
                        prefs.edit().putString("server_url", newUrl).apply()
                        syncAllFromServer(newUrl, userLat, userLng)
                    },
                    autoMonitorEnabled = autoMonitorEnabled,
                    onToggleAutoMonitor = { enabled ->
                        autoMonitorEnabled = enabled
                        prefs.edit().putBoolean("auto_monitor_enabled", enabled).apply()
                    },
                    citizensSummary = citizensSummary,
                    sqlConfirmations = sqlConfirmations,
                    audit = securityAudit,
                    onRefreshAll = { syncAllFromServer() },
                    onAddCitizen = { zoneId, nama, wa, email, kat, isLive, onDone ->
                        scope.launch {
                            val (ok, msg) = HazardCalculator.addCitizenSql(serverUrl, zoneId, nama, wa, email, kat, isLive)
                            if (ok) {
                                HazardCalculator.fetchCitizensSql(serverUrl)?.let { citizensSummary = it }
                            }
                            onDone(ok, msg)
                        }
                    },
                    onDeleteCitizen = { cid, onDone ->
                        scope.launch {
                            val (ok, msg) = HazardCalculator.deleteCitizenSql(serverUrl, cid)
                            if (ok) {
                                HazardCalculator.fetchCitizensSql(serverUrl)?.let { citizensSummary = it }
                            }
                            onDone(ok, msg)
                        }
                    },
                    onToggleCitizenLive = { cid, onDone ->
                        scope.launch {
                            val (ok, msg) = HazardCalculator.toggleCitizenLiveSql(serverUrl, cid)
                            if (ok) {
                                HazardCalculator.fetchCitizensSql(serverUrl)?.let { citizensSummary = it }
                            }
                            onDone(ok, msg)
                        }
                    }
                )
            }
        }
    }
}

@Composable
private fun MobileBerandaTab(
    hazards: List<HazardEvent>,
    liveHub: LiveMagmaHubState,
    userLat: Double,
    userLng: Double,
    locationLabel: String,
    locationGranted: Boolean,
    autoMonitorEnabled: Boolean,
    autoMonitorLabel: String,
    mapScale: String,
    basemapMode: String,
    focusLat: Double?,
    focusLng: Double?,
    focusName: String?,
    onRequestLocation: () -> Unit,
    onChangeBasemap: (String) -> Unit,
    onResetNational: () -> Unit,
    onFocusLocal: () -> Unit,
    onSelectVolcanoOnMap: (VolcanoLiveReport) -> Unit
) {
    var searchQuery by remember { mutableStateOf("") }
    var levelFilter by remember { mutableIntStateOf(0) }

    val filteredVolcanoes = remember(liveHub.volcanoes, searchQuery, levelFilter) {
        val q = searchQuery.trim().lowercase()
        liveHub.volcanoes.filter { v ->
            (levelFilter == 0 || v.level == levelFilter) &&
                (q.isEmpty() || "${v.name} ${v.region} ${v.code}".lowercase().contains(q))
        }
    }

    LazyColumn(
        contentPadding = PaddingValues(12.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp),
        modifier = Modifier.fillMaxSize()
    ) {
        item {
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, BorderSoft),
                shape = RoundedCornerShape(16.dp)
            ) {
                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text("Platform Informasi Kebencanaan Geologi", fontSize = 10.5.sp, fontWeight = FontWeight.Bold, color = RoyalBlue)
                    Text("Pantauan Live 69 Gunung Api Indonesia", fontSize = 16.sp, fontWeight = FontWeight.ExtraBold, color = NavyDark)
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(7.dp),
                        modifier = Modifier
                            .fillMaxWidth()
                            .clip(RoundedCornerShape(9.dp))
                            .background(if (autoMonitorEnabled) Color(0xFFECFDF3) else Color(0xFFF1F5F9))
                            .border(1.dp, if (autoMonitorEnabled) SafeGreen.copy(alpha = 0.35f) else Color(0xFFCBD5E1), RoundedCornerShape(9.dp))
                            .padding(horizontal = 10.dp, vertical = 7.dp)
                    ) {
                        Box(
                            modifier = Modifier
                                .size(8.dp)
                                .clip(CircleShape)
                                .background(if (autoMonitorEnabled) SafeGreen else MutedText)
                        )
                        Text(
                            text = if (autoMonitorEnabled) "Auto-Alarm Aktif · $autoMonitorLabel" else "Auto-Alarm Nonaktif (Aktifkan di Admin Vault)",
                            fontSize = 10.5.sp,
                            fontWeight = FontWeight.Bold,
                            color = if (autoMonitorEnabled) Color(0xFF166534) else MutedText,
                            maxLines = 2,
                            overflow = TextOverflow.Ellipsis
                        )
                    }
                    if (!locationGranted) {
                        OutlinedButton(
                            onClick = onRequestLocation,
                            shape = RoundedCornerShape(9.dp),
                            contentPadding = PaddingValues(horizontal = 10.dp, vertical = 6.dp),
                            modifier = Modifier.fillMaxWidth().height(36.dp)
                        ) { Text("Izinkan GPS Lokasi Anda ($locationLabel)", fontSize = 11.sp, maxLines = 1, overflow = TextOverflow.Ellipsis) }
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                        MiniLevelOverviewBox("Lv I · Normal", "Stabil tanpa perubahan", SafeGreen, Color(0xFFECFDF3), Modifier.weight(1f))
                        MiniLevelOverviewBox("Lv II · Waspada", "Aktivitas awal meningkat", CautionAmber, Color(0xFFFFFBEB), Modifier.weight(1f))
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                        MiniLevelOverviewBox("Lv III · Siaga", "Siapkan tas & rute evakuasi", VolcanoOrange, Color(0xFFFFF7ED), Modifier.weight(1f))
                        MiniLevelOverviewBox("Lv IV · Awas", "Erupsi utama / darurat", DangerRed, Color(0xFFFEF2F2), Modifier.weight(1f))
                    }
                }
            }
        }

        item {
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, BorderSoft),
                shape = RoundedCornerShape(16.dp)
            ) {
                Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text("Peta Sebaran Gunung Api (Nasional)", fontWeight = FontWeight.ExtraBold, fontSize = 13.5.sp, color = NavyDark)
                            Text(
                                focusName?.let { "Fokus: $it" } ?: "Satelit nasional · bebas geser kiri/kanan",
                                fontSize = 10.5.sp,
                                color = MutedText,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                        }
                        OutlinedButton(
                            onClick = onResetNational,
                            contentPadding = PaddingValues(horizontal = 10.dp, vertical = 2.dp),
                            shape = RoundedCornerShape(8.dp),
                            modifier = Modifier.height(30.dp)
                        ) { Text("Nasional", fontSize = 10.5.sp, fontWeight = FontWeight.Bold) }
                    }

                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.fillMaxWidth()) {
                        listOf("satellite" to "Satelit", "big_rbi" to "RBI", "topo" to "Topo").forEach { (key, lbl) ->
                            val active = basemapMode == key
                            Button(
                                onClick = { onChangeBasemap(key) },
                                colors = ButtonDefaults.buttonColors(
                                    containerColor = if (active) NavyDark else Color(0xFFEFF4FA),
                                    contentColor = if (active) Color.White else NavyDark
                                ),
                                contentPadding = PaddingValues(horizontal = 6.dp, vertical = 2.dp),
                                shape = RoundedCornerShape(8.dp),
                                modifier = Modifier.weight(1f).height(32.dp)
                            ) { Text(lbl, fontSize = 10.5.sp, fontWeight = FontWeight.Bold, maxLines = 1) }
                        }
                        OutlinedButton(
                            onClick = onFocusLocal,
                            contentPadding = PaddingValues(horizontal = 6.dp, vertical = 2.dp),
                            shape = RoundedCornerShape(8.dp),
                            modifier = Modifier.weight(1f).height(32.dp)
                        ) { Text("Sekitar", fontSize = 10.5.sp, fontWeight = FontWeight.Bold, maxLines = 1) }
                    }

                    MobileLeafletMapView(
                        hazards = hazards,
                        payload = null,
                        userLat = userLat,
                        userLng = userLng,
                        mapScale = mapScale,
                        basemapMode = basemapMode,
                        focusLat = focusLat,
                        focusLng = focusLng,
                        focusName = focusName,
                        height = 270.dp
                    )
                }
            }
        }

        item {
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, BorderSoft),
                shape = RoundedCornerShape(16.dp)
            ) {
                Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Text("Daftar Gunung Api (${filteredVolcanoes.size})", fontWeight = FontWeight.ExtraBold, fontSize = 14.sp, color = NavyDark)
                        Text("Ketuk → fokus peta", fontSize = 10.5.sp, color = RoyalBlue, fontWeight = FontWeight.SemiBold)
                    }

                    OutlinedTextField(
                        value = searchQuery,
                        onValueChange = { searchQuery = it },
                        placeholder = { Text("Cari gunung (Merapi, Semeru, Awu...)", fontSize = 12.sp) },
                        singleLine = true,
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    )

                    LazyRow(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                        val filters = listOf(
                            Triple(0, "Semua (${liveHub.volcanoes.size})", NavyDark),
                            Triple(4, "Awas (${liveHub.levelCounts[4] ?: 0})", DangerRed),
                            Triple(3, "Siaga (${liveHub.levelCounts[3] ?: 0})", VolcanoOrange),
                            Triple(2, "Waspada (${liveHub.levelCounts[2] ?: 0})", CautionAmber),
                            Triple(1, "Normal (${liveHub.levelCounts[1] ?: 0})", SafeGreen)
                        )
                        items(filters) { (lvl, lbl, col) ->
                            val active = levelFilter == lvl
                            Button(
                                onClick = { levelFilter = lvl },
                                colors = ButtonDefaults.buttonColors(
                                    containerColor = if (active) col else Color(0xFFF1F5F9),
                                    contentColor = if (active) Color.White else col
                                ),
                                contentPadding = PaddingValues(horizontal = 10.dp, vertical = 4.dp),
                                shape = RoundedCornerShape(9.dp),
                                modifier = Modifier.height(32.dp)
                            ) { Text(lbl, fontSize = 11.sp, fontWeight = FontWeight.Bold, maxLines = 1) }
                        }
                    }
                }
            }
        }

        items(filteredVolcanoes.take(69), key = { "${it.code}_${it.name}" }) { v ->
            val col = levelAccent(v.level)
            val dist = HazardCalculator.haversineKm(userLat, userLng, v.lat, v.lng)
            val isSelected = focusName == v.name
            Card(
                colors = CardDefaults.cardColors(containerColor = if (isSelected) Color(0xFFEFF6FF) else Color.White),
                border = BorderStroke(if (isSelected || v.level >= 3) 1.5.dp else 1.dp, if (isSelected) RoyalBlue else col.copy(alpha = 0.35f)),
                shape = RoundedCornerShape(12.dp),
                modifier = Modifier.fillMaxWidth().clickable { onSelectVolcanoOnMap(v) }
            ) {
                Row(
                    modifier = Modifier.padding(10.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(10.dp)
                ) {
                    InfoVectorBadge(iconRes = R.drawable.ic_info_volcano, tint = col, bgColor = levelSoftBg(v.level), sizeDp = 36)
                    Column(modifier = Modifier.weight(1f)) {
                        Text(v.name, fontWeight = FontWeight.ExtraBold, fontSize = 13.sp, color = NavyDark, maxLines = 1, overflow = TextOverflow.Ellipsis)
                        Text(
                            "${v.region} · ${String.format(Locale.US, "%.0f", dist)} km",
                            fontSize = 11.sp,
                            color = MutedText,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis
                        )
                    }
                    Box(
                        modifier = Modifier
                            .clip(RoundedCornerShape(99.dp))
                            .background(col)
                            .padding(horizontal = 8.dp, vertical = 3.dp)
                    ) {
                        Text("Lv ${v.level}", color = Color.White, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold)
                    }
                }
            }
        }
    }
}

@Composable
private fun MiniLevelOverviewBox(title: String, desc: String, accent: Color, bg: Color, modifier: Modifier = Modifier) {
    Column(
        modifier = modifier
            .clip(RoundedCornerShape(11.dp))
            .background(bg)
            .border(1.dp, accent.copy(alpha = 0.35f), RoundedCornerShape(11.dp))
            .padding(9.dp),
        verticalArrangement = Arrangement.spacedBy(2.dp)
    ) {
        Text(title, fontSize = 11.sp, fontWeight = FontWeight.ExtraBold, color = accent, maxLines = 1, overflow = TextOverflow.Ellipsis)
        Text(desc, fontSize = 10.sp, color = NavyDark, maxLines = 1, overflow = TextOverflow.Ellipsis)
    }
}

@Composable
private fun MobileTestingStudioTab(
    allVolcanoes: List<VolcanoLiveReport>,
    selectedVolcano: VolcanoLiveReport,
    onSelectVolcano: (VolcanoLiveReport) -> Unit,
    extraWa: String,
    onExtraWaChange: (String) -> Unit,
    extraEmail: String,
    onExtraEmailChange: (String) -> Unit,
    activeZoneKey: String,
    onChangeZoneKey: (String) -> Unit,
    activeFormat: String,
    onChangeFormat: (String) -> Unit,
    isBusy: Boolean,
    statusText: String,
    result: HazardCalculator.Broadcast4ZoneResult?,
    isRinging: Boolean,
    onStopAlarm: () -> Unit,
    onRunLevel: (Int) -> Unit
) {
    var showVolcanoPicker by remember { mutableStateOf(false) }
    var volcanoSearch by remember { mutableStateOf("") }

    if (showVolcanoPicker) {
        val filtered = remember(allVolcanoes, volcanoSearch) {
            val q = volcanoSearch.trim().lowercase()
            allVolcanoes.filter { q.isEmpty() || "${it.name} ${it.region} ${it.code}".lowercase().contains(q) }
        }
        AlertDialog(
            onDismissRequest = { showVolcanoPicker = false },
            containerColor = Color.White,
            title = {
                Text("Pilih Gunung Api (${allVolcanoes.size})", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = NavyDark)
            },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedTextField(
                        value = volcanoSearch,
                        onValueChange = { volcanoSearch = it },
                        placeholder = { Text("Cari nama gunung / provinsi...", fontSize = 12.sp) },
                        singleLine = true,
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                    LazyColumn(
                        verticalArrangement = Arrangement.spacedBy(6.dp),
                        modifier = Modifier.fillMaxWidth().heightIn(max = 360.dp)
                    ) {
                        items(filtered, key = { "${it.code}_${it.name}" }) { v ->
                            val col = levelAccent(v.level)
                            val isSel = v.name == selectedVolcano.name
                            Row(
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(8.dp),
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .clip(RoundedCornerShape(10.dp))
                                    .background(if (isSel) Color(0xFFEFF6FF) else Color(0xFFF8FAFC))
                                    .border(1.dp, if (isSel) RoyalBlue else BorderSoft, RoundedCornerShape(10.dp))
                                    .clickable {
                                        onSelectVolcano(v)
                                        showVolcanoPicker = false
                                    }
                                    .padding(10.dp)
                            ) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(v.name, fontWeight = FontWeight.ExtraBold, fontSize = 12.5.sp, color = NavyDark, maxLines = 1, overflow = TextOverflow.Ellipsis)
                                    Text(v.region, fontSize = 10.5.sp, color = MutedText, maxLines = 1, overflow = TextOverflow.Ellipsis)
                                }
                                Box(
                                    modifier = Modifier
                                        .clip(RoundedCornerShape(99.dp))
                                        .background(col)
                                        .padding(horizontal = 7.dp, vertical = 2.dp)
                                ) {
                                    Text("Lv ${v.level}", color = Color.White, fontSize = 9.5.sp, fontWeight = FontWeight.ExtraBold)
                                }
                            }
                        }
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = { showVolcanoPicker = false }) { Text("Tutup") }
            }
        )
    }

    LazyColumn(
        contentPadding = PaddingValues(12.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp),
        modifier = Modifier.fillMaxSize()
    ) {
        // 1. Pilih Gunung (Semua 69 Gunung) & Kontak Penguji WA/Email
        item {
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, BorderSoft),
                shape = RoundedCornerShape(16.dp)
            ) {
                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text("Studio Uji Peringatan (Semua 69 Gunung)", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = NavyDark)

                    // Pemilih Gunung Api (Semua 69 Gunung)
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween,
                        modifier = Modifier
                            .fillMaxWidth()
                            .clip(RoundedCornerShape(12.dp))
                            .background(Color(0xFFF4F8FF))
                            .border(1.dp, RoyalBlue.copy(alpha = 0.35f), RoundedCornerShape(12.dp))
                            .clickable { showVolcanoPicker = true }
                            .padding(horizontal = 12.dp, vertical = 10.dp)
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text("GUNUNG TARGET UJI", fontSize = 9.5.sp, fontWeight = FontWeight.ExtraBold, color = RoyalBlue)
                            Text(selectedVolcano.name, fontSize = 14.sp, fontWeight = FontWeight.ExtraBold, color = NavyDark, maxLines = 1, overflow = TextOverflow.Ellipsis)
                            Text("${selectedVolcano.region} · Status Live Lv ${selectedVolcano.level}", fontSize = 11.sp, color = MutedText, maxLines = 1, overflow = TextOverflow.Ellipsis)
                        }
                        Button(
                            onClick = { showVolcanoPicker = true },
                            colors = ButtonDefaults.buttonColors(containerColor = RoyalBlue),
                            contentPadding = PaddingValues(horizontal = 10.dp, vertical = 4.dp),
                            shape = RoundedCornerShape(9.dp),
                            modifier = Modifier.height(34.dp)
                        ) { Text("Ganti (${allVolcanoes.size})", fontSize = 11.sp, fontWeight = FontWeight.Bold) }
                    }

                    OutlinedTextField(
                        value = extraWa,
                        onValueChange = onExtraWaChange,
                        label = { Text("No. WA Penguji (Kirim Live Fonnte)", fontSize = 11.5.sp) },
                        placeholder = { Text("08159816230", fontSize = 12.sp) },
                        singleLine = true,
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    )

                    OutlinedTextField(
                        value = extraEmail,
                        onValueChange = onExtraEmailChange,
                        label = { Text("Email Penguji (Opsional · Plain Text)", fontSize = 11.5.sp) },
                        placeholder = { Text("penguji@gmail.com", fontSize = 12.sp) },
                        singleLine = true,
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    )

                    Column(verticalArrangement = Arrangement.spacedBy(5.dp)) {
                        Text("Format Zona yang Dikirim ke WA/Email Penguji:", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = MutedText)
                        Row(horizontalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.fillMaxWidth()) {
                            listOf(
                                "zona_1_dekat" to "≤10 km",
                                "zona_2_penyangga" to "10–50",
                                "zona_3_regional" to "50–150",
                                "zona_4_jauh" to ">150 km"
                            ).forEach { (zk, lbl) ->
                                val active = activeZoneKey == zk
                                Button(
                                    onClick = { onChangeZoneKey(zk) },
                                    colors = ButtonDefaults.buttonColors(
                                        containerColor = if (active) NavyDark else Color(0xFFF1F5F9),
                                        contentColor = if (active) Color.White else NavyDark
                                    ),
                                    contentPadding = PaddingValues(horizontal = 4.dp, vertical = 2.dp),
                                    shape = RoundedCornerShape(8.dp),
                                    modifier = Modifier.weight(1f).height(32.dp)
                                ) { Text(lbl, fontSize = 10.5.sp, fontWeight = FontWeight.Bold, maxLines = 1) }
                            }
                        }
                    }

                    if (isRinging) {
                        Button(
                            onClick = onStopAlarm,
                            colors = ButtonDefaults.buttonColors(containerColor = SafeGreen),
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.fillMaxWidth().height(42.dp)
                        ) { Text("✓ Matikan Alarm Aktif", fontWeight = FontWeight.ExtraBold, fontSize = 12.5.sp) }
                    }
                }
            }
        }

        // 2. Grid 2x2 Kartu Pilihan Uji Level (Ukuran Seragam & Rapi)
        item {
            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
                    MobileLevelTriggerCard(
                        title = "Level I · Normal",
                        chip = "0 ALARM",
                        desc = "Info harian semua jarak.",
                        bg = Color(0xFFECFDF3),
                        accent = SafeGreen,
                        darkCard = false,
                        btnLabel = "Tes Normal",
                        enabled = !isBusy,
                        onClick = { onRunLevel(1) },
                        modifier = Modifier.weight(1f)
                    )
                    MobileLevelTriggerCard(
                        title = "Level II · Waspada",
                        chip = "≤10 KM",
                        desc = "Aktivitas awal kawah.",
                        bg = Color(0xFFFFFBEB),
                        accent = CautionAmber,
                        darkCard = false,
                        btnLabel = "Tes Waspada",
                        enabled = !isBusy,
                        onClick = { onRunLevel(2) },
                        modifier = Modifier.weight(1f)
                    )
                }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
                    MobileLevelTriggerCard(
                        title = "Level III · Siaga",
                        chip = "≤10 & 10–50 KM",
                        desc = "Siapkan tas & rute aman.",
                        bg = Color(0xFFFFF7ED),
                        accent = VolcanoOrange,
                        darkCard = false,
                        btnLabel = "Tes Siaga",
                        enabled = !isBusy,
                        onClick = { onRunLevel(3) },
                        modifier = Modifier.weight(1f)
                    )
                    MobileLevelTriggerCard(
                        title = "Level IV · Awas",
                        chip = "4 ZONA + SAR",
                        desc = "Darurat + senter SOS.",
                        bg = DeepRed,
                        accent = DangerRed,
                        darkCard = true,
                        btnLabel = "Tes Awas",
                        enabled = !isBusy,
                        onClick = { onRunLevel(4) },
                        modifier = Modifier.weight(1f)
                    )
                }
            }
        }

        // 3. Status Kirim WA/Email + 4 KPI Zona Jarak
        item {
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, BorderSoft),
                shape = RoundedCornerShape(16.dp)
            ) {
                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        if (isBusy) CircularProgressIndicator(strokeWidth = 2.dp, modifier = Modifier.size(16.dp), color = RoyalBlue)
                        Text(statusText, fontSize = 11.5.sp, fontWeight = FontWeight.Bold, color = NavyDark, lineHeight = 16.sp)
                    }

                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.fillMaxWidth()) {
                        ZoneKpiChip("≤10 km", "${result?.z1Count ?: "—"}", DangerRed, Color(0xFFFEF2F2), Modifier.weight(1f))
                        ZoneKpiChip("10–50", "${result?.z2Count ?: "—"}", CautionAmber, Color(0xFFFFFBEB), Modifier.weight(1f))
                        ZoneKpiChip("50–150", "${result?.z3Count ?: "—"}", RoyalBlue, Color(0xFFEFF6FF), Modifier.weight(1f))
                        ZoneKpiChip(">150 km", "${result?.z4Count ?: "—"}", SafeGreen, Color(0xFFECFDF3), Modifier.weight(1f))
                    }

                    if (result != null && result.deliveries.isNotEmpty()) {
                        Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            Text("Hasil Pengiriman Live (WA & Email)", fontSize = 11.5.sp, fontWeight = FontWeight.ExtraBold, color = NavyDark)
                            result.deliveries.forEach { d ->
                                val okBg = if (d.ok) Color(0xFFECFDF3) else Color(0xFFFEF2F2)
                                val okFg = if (d.ok) Color(0xFF166534) else DangerRed
                                Column(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .clip(RoundedCornerShape(9.dp))
                                        .background(okBg)
                                        .border(1.dp, okFg.copy(alpha = 0.25f), RoundedCornerShape(9.dp))
                                        .padding(horizontal = 10.dp, vertical = 7.dp)
                                ) {
                                    Text(
                                        text = "${if (d.ok) "✓" else "!"} ${d.channel} → ${d.target} (${d.status})",
                                        fontSize = 11.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        color = okFg
                                    )
                                    if (d.error.isNotBlank()) {
                                        Text(d.error, fontSize = 10.sp, color = MutedText)
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        // 4. Pratinjau Isi Pesan WA & Email Plain Text
        if (result != null) {
            val activePreview = result.previews[activeZoneKey] ?: result.previews["zona_1_dekat"]
            if (activePreview != null) {
                item {
                    Card(
                        colors = CardDefaults.cardColors(containerColor = Color.White),
                        border = BorderStroke(1.dp, BorderSoft),
                        shape = RoundedCornerShape(16.dp)
                    ) {
                        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                Text(activePreview.badge, fontSize = 11.sp, fontWeight = FontWeight.ExtraBold, color = RoyalBlue, modifier = Modifier.weight(1f), maxLines = 1, overflow = TextOverflow.Ellipsis)
                                Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                                    listOf("wa" to "WA", "email" to "Email").forEach { (fk, fl) ->
                                        val act = activeFormat == fk
                                        Button(
                                            onClick = { onChangeFormat(fk) },
                                            colors = ButtonDefaults.buttonColors(
                                                containerColor = if (act) RoyalBlue else Color(0xFFF1F5F9),
                                                contentColor = if (act) Color.White else NavyDark
                                            ),
                                            contentPadding = PaddingValues(horizontal = 10.dp, vertical = 2.dp),
                                            shape = RoundedCornerShape(8.dp),
                                            modifier = Modifier.height(28.dp)
                                        ) { Text(fl, fontSize = 10.5.sp, fontWeight = FontWeight.Bold) }
                                    }
                                }
                            }
                            Box(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .clip(RoundedCornerShape(10.dp))
                                    .background(if (activeFormat == "wa") Color(0xFFECFDF5) else Color(0xFFF8FAFC))
                                    .border(1.dp, BorderSoft, RoundedCornerShape(10.dp))
                                    .padding(12.dp)
                            ) {
                                Text(
                                    text = if (activeFormat == "wa") activePreview.waText else "Subject: ${activePreview.subject}\n\n${activePreview.emailPlain}",
                                    fontSize = 11.5.sp,
                                    color = Color(0xFF0F172A),
                                    lineHeight = 16.5.sp
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun MobileLevelTriggerCard(
    title: String,
    chip: String,
    desc: String,
    bg: Color,
    accent: Color,
    darkCard: Boolean,
    btnLabel: String,
    enabled: Boolean,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier
            .height(132.dp)
            .clip(RoundedCornerShape(14.dp))
            .background(bg)
            .border(1.2.dp, accent.copy(alpha = 0.45f), RoundedCornerShape(14.dp))
            .padding(11.dp),
        verticalArrangement = Arrangement.SpaceBetween
    ) {
        Column(verticalArrangement = Arrangement.spacedBy(3.dp)) {
            Box(
                modifier = Modifier
                    .clip(RoundedCornerShape(99.dp))
                    .background(if (darkCard) Color.White.copy(alpha = 0.16f) else accent.copy(alpha = 0.14f))
                    .padding(horizontal = 7.dp, vertical = 2.dp)
            ) {
                Text(
                    chip,
                    fontSize = 9.sp,
                    fontWeight = FontWeight.ExtraBold,
                    color = if (darkCard) Color(0xFFFEF08A) else accent,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
            }
            Text(title, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold, color = if (darkCard) Color.White else NavyDark, maxLines = 1, overflow = TextOverflow.Ellipsis)
            Text(desc, fontSize = 10.5.sp, color = if (darkCard) Color(0xFFFEE2E2) else MutedText, maxLines = 2, lineHeight = 13.5.sp, overflow = TextOverflow.Ellipsis)
        }
        Button(
            enabled = enabled,
            onClick = onClick,
            colors = ButtonDefaults.buttonColors(
                containerColor = if (darkCard) Color.White else accent,
                contentColor = if (darkCard) DeepRed else Color.White
            ),
            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp),
            shape = RoundedCornerShape(9.dp),
            modifier = Modifier.fillMaxWidth().height(34.dp)
        ) { Text(btnLabel, fontSize = 11.sp, fontWeight = FontWeight.ExtraBold, maxLines = 1) }
    }
}

@Composable
private fun ZoneKpiChip(label: String, value: String, accent: Color, bg: Color, modifier: Modifier = Modifier) {
    Column(
        horizontalAlignment = Alignment.CenterHorizontally,
        modifier = modifier
            .clip(RoundedCornerShape(10.dp))
            .background(bg)
            .border(1.dp, accent.copy(alpha = 0.28f), RoundedCornerShape(10.dp))
            .padding(vertical = 8.dp, horizontal = 4.dp)
    ) {
        Text(label, fontSize = 9.5.sp, fontWeight = FontWeight.Bold, color = MutedText, maxLines = 1)
        Text(value, fontSize = 16.sp, fontWeight = FontWeight.ExtraBold, color = accent, maxLines = 1)
    }
}

@Composable
private fun MobileAdminVaultTab(
    serverUrl: String,
    adminEmail: String,
    adminName: String,
    adminRole: String,
    onAdminLogin: (String, String, (Boolean, String) -> Unit) -> Unit,
    onAdminLogout: () -> Unit,
    onSaveServerUrl: (String) -> Unit,
    autoMonitorEnabled: Boolean,
    onToggleAutoMonitor: (Boolean) -> Unit,
    citizensSummary: HazardCalculator.CitizensSqlSummary,
    sqlConfirmations: List<SqlConfirmationRow>,
    audit: SecurityAuditState,
    onRefreshAll: () -> Unit,
    onAddCitizen: (Int, String, String, String, String, Boolean, (Boolean, String) -> Unit) -> Unit,
    onDeleteCitizen: (Int, (Boolean, String) -> Unit) -> Unit,
    onToggleCitizenLive: (Int, (Boolean, String) -> Unit) -> Unit
) {
    if (adminEmail.isBlank()) {
        var emailInput by remember { mutableStateOf("admin@geosigap.web.id") }
        var passwordInput by remember { mutableStateOf("") }
        var showPassword by remember { mutableStateOf(false) }
        var loginError by remember { mutableStateOf("") }
        var isLoggingIn by remember { mutableStateOf(false) }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, BorderSoft),
                shape = RoundedCornerShape(18.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(
                    modifier = Modifier.padding(18.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(10.dp)
                    ) {
                        Image(
                            painter = painterResource(id = R.drawable.logo_geonova),
                            contentDescription = "Logo GEO-SIGAP",
                            modifier = Modifier.size(38.dp).clip(RoundedCornerShape(10.dp))
                        )
                        Column {
                            Text("GEO-SIGAP", fontWeight = FontWeight.ExtraBold, fontSize = 16.sp, color = NavyDark)
                            Text("Portal Administrator & Pelaporan Kebencanaan", fontSize = 11.sp, color = MutedText)
                        }
                    }

                    HorizontalDivider(color = BorderSoft)

                    Text("Masuk Administrator", fontWeight = FontWeight.ExtraBold, fontSize = 19.sp, color = NavyDark)
                    Text(
                        "Kelola database kependudukan SQL, log beacon SAR, dan konfigurasi server BFF terenkripsi.",
                        fontSize = 12.sp,
                        color = MutedText,
                        lineHeight = 17.sp
                    )

                    if (loginError.isNotBlank()) {
                        Surface(
                            color = Color(0xFFFEF2F2),
                            shape = RoundedCornerShape(10.dp),
                            border = BorderStroke(1.dp, DangerRed.copy(alpha = 0.35f)),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Text(
                                loginError,
                                color = DangerRed,
                                fontSize = 12.sp,
                                fontWeight = FontWeight.Bold,
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 10.dp)
                            )
                        }
                    }

                    OutlinedTextField(
                        value = emailInput,
                        onValueChange = {
                            emailInput = it
                            loginError = ""
                        },
                        label = { Text("Email Administrator", fontSize = 12.sp) },
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )

                    OutlinedTextField(
                        value = passwordInput,
                        onValueChange = {
                            passwordInput = it
                            loginError = ""
                        },
                        label = { Text("Kata Sandi", fontSize = 12.sp) },
                        singleLine = true,
                        visualTransformation = if (showPassword) VisualTransformation.None else PasswordVisualTransformation(),
                        trailingIcon = {
                            TextButton(onClick = { showPassword = !showPassword }) {
                                Text(if (showPassword) "Sembunyi" else "Lihat", fontSize = 11.sp, color = RoyalBlue)
                            }
                        },
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )

                    Button(
                        onClick = {
                            isLoggingIn = true
                            loginError = ""
                            onAdminLogin(emailInput, passwordInput) { ok, msg ->
                                isLoggingIn = false
                                if (!ok) loginError = msg
                            }
                        },
                        enabled = !isLoggingIn,
                        colors = ButtonDefaults.buttonColors(containerColor = RoyalBlue),
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth().height(46.dp)
                    ) {
                        if (isLoggingIn) {
                            CircularProgressIndicator(color = Color.White, strokeWidth = 2.dp, modifier = Modifier.size(18.dp))
                        } else {
                            Text("Masuk ke Portal Administrator", fontWeight = FontWeight.Bold, fontSize = 13.5.sp)
                        }
                    }

                    Surface(
                        color = Color(0xFFF0F6FF),
                        shape = RoundedCornerShape(12.dp),
                        border = BorderStroke(1.dp, RoyalBlue.copy(alpha = 0.22f)),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                            Text("Akun Login Administrator:", fontWeight = FontWeight.ExtraBold, fontSize = 11.5.sp, color = NavyDark)
                            Text("Super Admin: admin@geosigap.web.id / Geosigap2026!", fontSize = 11.5.sp, color = Color(0xFF1E3A8A))
                        }
                    }
                }
            }
        }
        return
    }

    var subTab by remember { mutableIntStateOf(0) }
    var urlInput by remember(serverUrl) { mutableStateOf(serverUrl) }
    var citizenSearch by remember { mutableStateOf("") }
    var adminFeedback by remember { mutableStateOf("") }
    var showAddDialog by remember { mutableStateOf(false) }
    var deleteTarget by remember { mutableStateOf<HazardCalculator.CitizenSqlRow?>(null) }

    val sarRecords by SarBeaconStore.records.collectAsState()

    val filteredCitizens = remember(citizensSummary.rows, citizenSearch) {
        val q = citizenSearch.trim().lowercase()
        citizensSummary.rows.filter {
            q.isEmpty() || "${it.nama} ${it.kecamatan} ${it.desa} ${it.noWa} ${it.email}".lowercase().contains(q)
        }
    }

    // Dialog Tambah Penduduk Baru ke SQL
    if (showAddDialog) {
        AddCitizenSqlDialog(
            zones = citizensSummary.zoneOptions,
            onDismiss = { showAddDialog = false },
            onSubmit = { zoneId, nama, wa, email, kat, isLive ->
                onAddCitizen(zoneId, nama, wa, email, kat, isLive) { ok, msg ->
                    adminFeedback = if (ok) "✓ $msg" else "! $msg"
                    if (ok) showAddDialog = false
                }
            }
        )
    }

    // Dialog Konfirmasi Hapus Data Warga dari SQL
    deleteTarget?.let { row ->
        AlertDialog(
            onDismissRequest = { deleteTarget = null },
            containerColor = Color.White,
            title = { Text("Hapus Data Warga dari SQL?", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = NavyDark) },
            text = {
                Text(
                    "Hapus ${row.nama} (+${row.noWa}) · Kec. ${row.kecamatan}, ${row.desa} dari database kependudukan SQL?",
                    fontSize = 12.5.sp,
                    color = MutedText
                )
            },
            confirmButton = {
                Button(
                    onClick = {
                        val id = row.id
                        deleteTarget = null
                        onDeleteCitizen(id) { ok, msg ->
                            adminFeedback = if (ok) "✓ $msg" else "! $msg"
                        }
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = DangerRed)
                ) { Text("Hapus", fontWeight = FontWeight.Bold) }
            },
            dismissButton = {
                TextButton(onClick = { deleteTarget = null }) { Text("Batal") }
            }
        )
    }

    LazyColumn(
        contentPadding = PaddingValues(12.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp),
        modifier = Modifier.fillMaxSize()
    ) {
        // Header Sesi Administrator + Tombol Keluar
        item {
            Surface(
                color = Color(0xFFEFF6FF),
                shape = RoundedCornerShape(12.dp),
                border = BorderStroke(1.dp, RoyalBlue.copy(alpha = 0.25f))
            ) {
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween,
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 12.dp, vertical = 9.dp)
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(
                            adminName.ifBlank { "Administrator" },
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 13.sp,
                            color = NavyDark
                        )
                        Text(
                            "$adminEmail · ${adminRole.ifBlank { "super_admin" }}",
                            fontSize = 10.5.sp,
                            color = MutedText,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis
                        )
                    }
                    OutlinedButton(
                        onClick = onAdminLogout,
                        border = BorderStroke(1.dp, DangerRed.copy(alpha = 0.45f)),
                        contentPadding = PaddingValues(horizontal = 10.dp, vertical = 4.dp),
                        shape = RoundedCornerShape(8.dp),
                        modifier = Modifier.height(32.dp)
                    ) {
                        Text("Keluar", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = DangerRed)
                    }
                }
            }
        }

        // Segmented Sub-Tab Admin Vault
        item {
            Surface(
                color = Color.White,
                shape = RoundedCornerShape(12.dp),
                border = BorderStroke(1.dp, BorderSoft)
            ) {
                Row(
                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                    modifier = Modifier.fillMaxWidth().padding(5.dp)
                ) {
                    listOf("Penduduk SQL", "Log SAR", "Server & Vault").forEachIndexed { idx, lbl ->
                        val active = subTab == idx
                        Button(
                            onClick = { subTab = idx },
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (active) RoyalBlue else Color.Transparent,
                                contentColor = if (active) Color.White else NavyDark
                            ),
                            elevation = ButtonDefaults.buttonElevation(0.dp, 0.dp),
                            contentPadding = PaddingValues(horizontal = 6.dp, vertical = 4.dp),
                            shape = RoundedCornerShape(9.dp),
                            modifier = Modifier.weight(1f).height(36.dp)
                        ) { Text(lbl, fontSize = 11.sp, fontWeight = FontWeight.Bold, maxLines = 1, overflow = TextOverflow.Ellipsis) }
                    }
                }
            }
        }

        if (adminFeedback.isNotBlank()) {
            item {
                val isOk = adminFeedback.startsWith("✓")
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween,
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(10.dp))
                        .background(if (isOk) Color(0xFFECFDF3) else Color(0xFFFEF2F2))
                        .border(1.dp, (if (isOk) SafeGreen else DangerRed).copy(alpha = 0.3f), RoundedCornerShape(10.dp))
                        .padding(horizontal = 12.dp, vertical = 8.dp)
                ) {
                    Text(
                        adminFeedback,
                        fontSize = 11.5.sp,
                        fontWeight = FontWeight.Bold,
                        color = if (isOk) Color(0xFF166534) else DangerRed,
                        modifier = Modifier.weight(1f)
                    )
                    Text(
                        "Tutup",
                        fontSize = 10.5.sp,
                        fontWeight = FontWeight.Bold,
                        color = MutedText,
                        modifier = Modifier.clickable { adminFeedback = "" }.padding(start = 8.dp)
                    )
                }
            }
        }

        if (subTab == 0) {
            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, BorderSoft),
                    shape = RoundedCornerShape(16.dp)
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text("Database Penduduk SQL", fontWeight = FontWeight.ExtraBold, fontSize = 14.5.sp, color = NavyDark)
                                Text("${citizensSummary.total} warga terdaftar di ${citizensSummary.zones} wilayah", fontSize = 11.sp, color = MutedText)
                            }
                            Button(
                                onClick = { showAddDialog = true },
                                colors = ButtonDefaults.buttonColors(containerColor = RoyalBlue),
                                contentPadding = PaddingValues(horizontal = 12.dp, vertical = 6.dp),
                                shape = RoundedCornerShape(10.dp),
                                modifier = Modifier.height(36.dp)
                            ) { Text("+ Tambah", fontSize = 11.5.sp, fontWeight = FontWeight.ExtraBold) }
                        }

                        Row(horizontalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.fillMaxWidth()) {
                            ZoneKpiChip("Total", "${citizensSummary.total}", NavyDark, Color(0xFFF1F5F9), Modifier.weight(1f))
                            ZoneKpiChip("WA Saja", "${citizensSummary.waOnly}", RoyalBlue, Color(0xFFEFF6FF), Modifier.weight(1f))
                            ZoneKpiChip("WA+Email", "${citizensSummary.waEmail}", VolcanoOrange, Color(0xFFFFF7ED), Modifier.weight(1f))
                            ZoneKpiChip("Live", "${citizensSummary.liveCount}", SafeGreen, Color(0xFFECFDF3), Modifier.weight(1f))
                        }

                        OutlinedTextField(
                            value = citizenSearch,
                            onValueChange = { citizenSearch = it },
                            placeholder = { Text("Cari nama warga, kecamatan, atau WA...", fontSize = 12.sp) },
                            singleLine = true,
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.fillMaxWidth()
                        )
                    }
                }
            }

            if (filteredCitizens.isEmpty()) {
                item {
                    Card(colors = CardDefaults.cardColors(containerColor = Color.White), shape = RoundedCornerShape(14.dp)) {
                        Column(modifier = Modifier.padding(16.dp).fillMaxWidth(), horizontalAlignment = Alignment.CenterHorizontally) {
                            Text("Belum ada data SQL termuat.", fontWeight = FontWeight.Bold, fontSize = 12.5.sp, color = NavyDark)
                            Text("Pastikan server XAMPP aktif lalu tekan ↻ Live di kanan atas.", fontSize = 11.sp, color = MutedText)
                        }
                    }
                }
            } else {
                items(filteredCitizens, key = { it.id }) { c ->
                    Card(
                        colors = CardDefaults.cardColors(containerColor = Color.White),
                        border = BorderStroke(1.dp, BorderSoft),
                        shape = RoundedCornerShape(13.dp)
                    ) {
                        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(5.dp)) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Text(
                                    c.nama,
                                    fontWeight = FontWeight.ExtraBold,
                                    fontSize = 13.sp,
                                    color = NavyDark,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis,
                                    modifier = Modifier.weight(1f)
                                )
                                Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                                    Box(
                                        modifier = Modifier
                                            .clip(RoundedCornerShape(99.dp))
                                            .background(if (c.isLive) Color(0xFFECFDF3) else Color(0xFFF1F5F9))
                                            .border(1.dp, if (c.isLive) SafeGreen.copy(alpha = 0.4f) else Color(0xFFCBD5E1), RoundedCornerShape(99.dp))
                                            .clickable {
                                                onToggleCitizenLive(c.id) { ok, msg ->
                                                    adminFeedback = if (ok) "✓ $msg" else "! $msg"
                                                }
                                            }
                                            .padding(horizontal = 8.dp, vertical = 3.dp)
                                    ) {
                                        Text(
                                            if (c.isLive) "● LIVE" else "Simulasi",
                                            fontSize = 9.5.sp,
                                            fontWeight = FontWeight.ExtraBold,
                                            color = if (c.isLive) SafeGreen else MutedText
                                        )
                                    }
                                    Box(
                                        modifier = Modifier
                                            .clip(RoundedCornerShape(99.dp))
                                            .background(Color(0xFFFEF2F2))
                                            .border(1.dp, DangerRed.copy(alpha = 0.35f), RoundedCornerShape(99.dp))
                                            .clickable { deleteTarget = c }
                                            .padding(horizontal = 8.dp, vertical = 3.dp)
                                    ) {
                                        Text("Hapus", fontSize = 9.5.sp, fontWeight = FontWeight.ExtraBold, color = DangerRed)
                                    }
                                }
                            }
                            Text("Kec. ${c.kecamatan}, ${c.desa} · +${c.noWa}", fontSize = 11.5.sp, color = RoyalBlue, fontWeight = FontWeight.SemiBold, maxLines = 1, overflow = TextOverflow.Ellipsis)
                            Text(
                                if (c.email.isNotBlank()) "Email: ${c.email} · Posko: ${c.titikKumpul}" else "Hanya WhatsApp · Posko: ${c.titikKumpul}",
                                fontSize = 10.5.sp,
                                color = MutedText,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                        }
                    }
                }
            }
        } else if (subTab == 1) {
            val safeCount = sqlConfirmations.count { it.conditionStatus.equals("selamat", true) }
            val helpCount = sqlConfirmations.count { it.conditionStatus.equals("butuh_bantuan", true) }
            val casCount = sqlConfirmations.sumOf { it.casualtyCount }
            val prioSar = sarRecords.count { it.status.contains("sar", true) }

            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, BorderSoft),
                    shape = RoundedCornerShape(16.dp)
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Log Tim SAR (Khusus ≤10 km) & Konfirmasi", fontWeight = FontWeight.ExtraBold, fontSize = 14.sp, color = NavyDark)
                        Text("Pencatatan koordinat terakhir Tim SAR hanya aktif untuk perangkat dalam zona bahaya ≤10 km.", fontSize = 11.sp, color = MutedText)
                        Row(horizontalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.fillMaxWidth()) {
                            ZoneKpiChip("SAR ≤10km", "$prioSar", DangerRed, Color(0xFFFEF2F2), Modifier.weight(1f))
                            ZoneKpiChip("Selamat", "$safeCount", SafeGreen, Color(0xFFECFDF3), Modifier.weight(1f))
                            ZoneKpiChip("Bantuan", "$helpCount", CautionAmber, Color(0xFFFFFBEB), Modifier.weight(1f))
                            ZoneKpiChip("Korban", "$casCount", RoyalBlue, Color(0xFFEFF6FF), Modifier.weight(1f))
                        }
                    }
                }
            }

            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, BorderSoft),
                    shape = RoundedCornerShape(14.dp)
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text("Riwayat Beacon Perangkat (${sarRecords.size})", fontWeight = FontWeight.ExtraBold, fontSize = 13.sp, color = NavyDark)
                        if (sarRecords.isEmpty()) {
                            Text("Belum ada beacon SAR aktif.", fontSize = 11.5.sp, color = MutedText)
                        } else {
                            sarRecords.take(10).forEach { rec ->
                                Column(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .clip(RoundedCornerShape(10.dp))
                                        .background(Color(0xFFF8FAFC))
                                        .border(1.dp, BorderSoft, RoundedCornerShape(10.dp))
                                        .padding(10.dp),
                                    verticalArrangement = Arrangement.spacedBy(2.dp)
                                ) {
                                    Text("${rec.status.uppercase()} · ${rec.eventTitle}", fontSize = 11.5.sp, fontWeight = FontWeight.Bold, color = NavyDark)
                                    Text("GPS: ${String.format(Locale.US, "%.5f, %.5f", rec.lat, rec.lng)} · ${rec.timestampText}", fontSize = 10.5.sp, color = MutedText)
                                }
                            }
                        }
                    }
                }
            }
        } else {
            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, BorderSoft),
                    shape = RoundedCornerShape(16.dp)
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Koneksi Server BFF & Keamanan Vault", fontWeight = FontWeight.ExtraBold, fontSize = 14.5.sp, color = NavyDark)

                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .clip(RoundedCornerShape(12.dp))
                                .background(Color(0xFFF0FDF4))
                                .border(1.dp, SafeGreen.copy(alpha = 0.35f), RoundedCornerShape(12.dp))
                                .padding(horizontal = 12.dp, vertical = 8.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.SpaceBetween
                        ) {
                            Column(modifier = Modifier.weight(1f).padding(end = 8.dp)) {
                                Text("Auto-Alarm Bencana Otomatis", fontSize = 12.5.sp, fontWeight = FontWeight.ExtraBold, color = NavyDark)
                                Text("Otomatis bunyikan sirine + senter LED saat server mengirim darurat atau MAGMA ≤10 km naik level.", fontSize = 10.5.sp, color = MutedText, lineHeight = 14.sp)
                            }
                            Switch(checked = autoMonitorEnabled, onCheckedChange = onToggleAutoMonitor)
                        }

                        OutlinedTextField(
                            value = urlInput,
                            onValueChange = { urlInput = it },
                            label = { Text("Alamat Server BFF XAMPP", fontSize = 11.5.sp) },
                            singleLine = true,
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.fillMaxWidth()
                        )
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                            Button(
                                onClick = {
                                    onSaveServerUrl(urlInput.trim())
                                    adminFeedback = "✓ Alamat Server BFF disimpan & disinkronkan."
                                },
                                colors = ButtonDefaults.buttonColors(containerColor = RoyalBlue),
                                shape = RoundedCornerShape(10.dp),
                                modifier = Modifier.weight(1f).height(40.dp)
                            ) { Text("Simpan & Sinkron", fontSize = 12.sp, fontWeight = FontWeight.Bold) }
                            OutlinedButton(
                                onClick = onRefreshAll,
                                shape = RoundedCornerShape(10.dp),
                                modifier = Modifier.height(40.dp)
                            ) { Text("↻", fontSize = 15.sp, fontWeight = FontWeight.Bold) }
                        }

                        HorizontalDivider(color = BorderSoft)
                        Text("Status Keamanan AES-256-GCM", fontSize = 12.5.sp, fontWeight = FontWeight.ExtraBold, color = NavyDark)
                        AuditRow("Model Vault", audit.model)
                        AuditRow("Enkripsi", audit.cipher)
                        AuditRow("Kredensial di APK", audit.clientExposure)
                        AuditRow("Kebijakan Login", audit.loginPolicy)
                        AuditRow("WhatsApp Fonnte", if (audit.waReady) "Aktif Live" else "Belum Diisi")
                        AuditRow("Email SMTP", if (audit.emailReady) "Aktif Live" else "Isi di Web Admin Vault")
                    }
                }
            }
        }
    }
}

@Composable
private fun AddCitizenSqlDialog(
    zones: List<HazardCalculator.PopulationZoneOption>,
    onDismiss: () -> Unit,
    onSubmit: (Int, String, String, String, String, Boolean) -> Unit
) {
    var nama by remember { mutableStateOf("") }
    var wa by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var kategori by remember { mutableStateOf("umum") }
    var isLive by remember { mutableStateOf(true) }
    var selectedZone by remember(zones) { mutableStateOf(zones.firstOrNull()) }
    var showZonePicker by remember { mutableStateOf(false) }
    var localErr by remember { mutableStateOf("") }

    if (showZonePicker) {
        AlertDialog(
            onDismissRequest = { showZonePicker = false },
            containerColor = Color.White,
            title = { Text("Pilih Wilayah Kecamatan & Desa (${zones.size})", fontWeight = FontWeight.ExtraBold, fontSize = 14.5.sp, color = NavyDark) },
            text = {
                LazyColumn(
                    verticalArrangement = Arrangement.spacedBy(6.dp),
                    modifier = Modifier.fillMaxWidth().heightIn(max = 340.dp)
                ) {
                    items(zones, key = { it.id }) { z ->
                        val isSel = selectedZone?.id == z.id
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .clip(RoundedCornerShape(9.dp))
                                .background(if (isSel) Color(0xFFEFF6FF) else Color(0xFFF8FAFC))
                                .border(1.dp, if (isSel) RoyalBlue else BorderSoft, RoundedCornerShape(9.dp))
                                .clickable {
                                    selectedZone = z
                                    showZonePicker = false
                                }
                                .padding(10.dp)
                        ) {
                            Text("Kec. ${z.kecamatan}, ${z.desa}", fontWeight = FontWeight.Bold, fontSize = 12.sp, color = NavyDark)
                            Text("${z.kabupaten} · Ref: ${z.gunungRef}", fontSize = 10.5.sp, color = MutedText)
                        }
                    }
                }
            },
            confirmButton = { TextButton(onClick = { showZonePicker = false }) { Text("Tutup") } }
        )
    }

    AlertDialog(
        onDismissRequest = onDismiss,
        containerColor = Color.White,
        title = { Text("Tambah Warga Baru ke SQL", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = NavyDark) },
        text = {
            Column(
                verticalArrangement = Arrangement.spacedBy(8.dp),
                modifier = Modifier.verticalScroll(rememberScrollState())
            ) {
                OutlinedTextField(
                    value = nama,
                    onValueChange = { nama = it },
                    label = { Text("Nama Lengkap *", fontSize = 11.5.sp) },
                    singleLine = true,
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.fillMaxWidth()
                )

                // Pemilih Wilayah SQL
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(10.dp))
                        .background(Color(0xFFF4F8FF))
                        .border(1.dp, RoyalBlue.copy(alpha = 0.35f), RoundedCornerShape(10.dp))
                        .clickable { if (zones.isNotEmpty()) showZonePicker = true }
                        .padding(10.dp)
                ) {
                    Text("WILAYAH KECAMATAN & DESA *", fontSize = 9.5.sp, fontWeight = FontWeight.ExtraBold, color = RoyalBlue)
                    Text(
                        selectedZone?.let { "Kec. ${it.kecamatan}, ${it.desa}" } ?: "Sinkronkan server dulu agar daftar wilayah muncul",
                        fontSize = 12.sp,
                        fontWeight = FontWeight.Bold,
                        color = NavyDark
                    )
                    selectedZone?.let {
                        Text("${it.kabupaten} · ${it.gunungRef} (Ketuk untuk ganti)", fontSize = 10.sp, color = MutedText)
                    }
                }

                OutlinedTextField(
                    value = wa,
                    onValueChange = { wa = it },
                    label = { Text("No. WhatsApp * (08... / 628...)", fontSize = 11.5.sp) },
                    singleLine = true,
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.fillMaxWidth()
                )

                OutlinedTextField(
                    value = email,
                    onValueChange = { email = it },
                    label = { Text("Email (Opsional)", fontSize = 11.5.sp) },
                    singleLine = true,
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.fillMaxWidth()
                )

                LazyRow(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    items(listOf("umum" to "Umum", "lansia" to "Lansia", "balita" to "Balita", "ibu_hamil" to "Ibu Hamil", "disabilitas" to "Disabilitas")) { (k, lbl) ->
                        val act = kategori == k
                        Button(
                            onClick = { kategori = k },
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (act) NavyDark else Color(0xFFF1F5F9),
                                contentColor = if (act) Color.White else NavyDark
                            ),
                            contentPadding = PaddingValues(horizontal = 10.dp, vertical = 2.dp),
                            shape = RoundedCornerShape(8.dp),
                            modifier = Modifier.height(30.dp)
                        ) { Text(lbl, fontSize = 10.5.sp, fontWeight = FontWeight.Bold) }
                    }
                }

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text("Tandai sebagai Nomor Live", fontSize = 11.5.sp, fontWeight = FontWeight.SemiBold, color = NavyDark)
                    Switch(checked = isLive, onCheckedChange = { isLive = it })
                }

                if (localErr.isNotBlank()) {
                    Text(localErr, fontSize = 11.sp, color = DangerRed, fontWeight = FontWeight.Bold)
                }
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    val z = selectedZone
                    if (z == null) {
                        localErr = "Wilayah belum dimuat dari server SQL."
                        return@Button
                    }
                    if (nama.trim().isEmpty() || wa.trim().length < 9) {
                        localErr = "Nama warga dan nomor WA valid wajib diisi."
                        return@Button
                    }
                    localErr = ""
                    onSubmit(z.id, nama, wa, email, kategori, isLive)
                },
                colors = ButtonDefaults.buttonColors(containerColor = RoyalBlue)
            ) { Text("Simpan ke SQL", fontWeight = FontWeight.Bold) }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Batal") }
        }
    )
}

@Composable
private fun SafetyConfirmDialog(
    serverUrl: String,
    userLat: Double,
    userLng: Double,
    locationLabel: String,
    notifications: List<Triple<String, Int, String>>,
    onDismiss: () -> Unit
) {
    val scope = rememberCoroutineScope()
    var selectedEvent by remember { mutableStateOf<Pair<String, Int>?>(null) }
    var mode by remember { mutableStateOf("selamat") }
    var name by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var loc by remember { mutableStateOf(locationLabel) }
    var injured by remember { mutableStateOf("0") }
    var casualty by remember { mutableStateOf("0") }
    var notes by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var feedback by remember { mutableStateOf("") }

    AlertDialog(
        onDismissRequest = onDismiss,
        containerColor = Color.White,
        title = {
            Column {
                Text(
                    if (selectedEvent == null) "Pusat Notifikasi GEO-SIGAP" else "Konfirmasi Keselamatan",
                    fontWeight = FontWeight.ExtraBold,
                    fontSize = 15.sp,
                    color = NavyDark
                )
                Text(
                    if (selectedEvent == null) {
                        "Ketuk notifikasi kejadian gunung api terbaru (Level II–IV) untuk mengisi konfirmasi."
                    } else {
                        "Kejadian: ${selectedEvent!!.first}"
                    },
                    fontSize = 11.sp,
                    color = MutedText
                )
            }
        },
        text = {
            if (selectedEvent == null) {
                Column(
                    modifier = Modifier.verticalScroll(rememberScrollState()),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    if (notifications.isEmpty()) {
                        Surface(
                            color = Color(0xFFF8FAFC),
                            shape = RoundedCornerShape(12.dp),
                            border = BorderStroke(1.dp, BorderSoft),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Column(
                                modifier = Modifier.padding(16.dp),
                                horizontalAlignment = Alignment.CenterHorizontally,
                                verticalArrangement = Arrangement.spacedBy(4.dp)
                            ) {
                                Text("Belum Ada Notifikasi Kejadian Aktif", fontWeight = FontWeight.ExtraBold, fontSize = 12.5.sp, color = NavyDark)
                                Text(
                                    "Form Saya Selamat & Saya Butuh Bantuan hanya muncul saat ada peringatan gunung api atau hasil uji sistem (Level II–IV).",
                                    fontSize = 11.sp,
                                    color = MutedText,
                                    lineHeight = 15.sp
                                )
                            }
                        }
                    } else {
                        notifications.forEach { (title, lv, subtitle) ->
                            val badgeCol = when {
                                lv >= 4 -> DangerRed
                                lv == 3 -> VolcanoOrange
                                lv == 2 -> CautionAmber
                                else -> SafeGreen
                            }
                            val badgeLbl = when {
                                lv >= 4 -> "LEVEL IV · AWAS"
                                lv == 3 -> "LEVEL III · SIAGA"
                                lv == 2 -> "LEVEL II · WASPADA"
                                else -> "LEVEL I · NORMAL"
                            }
                            val canConfirm = lv >= 2
                            Card(
                                colors = CardDefaults.cardColors(containerColor = Color.White),
                                border = BorderStroke(if (canConfirm) 1.5.dp else 1.dp, if (canConfirm) badgeCol.copy(alpha = 0.45f) else BorderSoft),
                                shape = RoundedCornerShape(12.dp),
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .clickable(enabled = canConfirm) {
                                        selectedEvent = Pair(title, lv)
                                        feedback = ""
                                    }
                            ) {
                                Column(modifier = Modifier.padding(11.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                    Text(badgeLbl, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold, color = badgeCol)
                                    Text(title, fontSize = 12.5.sp, fontWeight = FontWeight.ExtraBold, color = NavyDark)
                                    Text(subtitle, fontSize = 11.sp, color = MutedText, lineHeight = 15.sp)
                                    if (canConfirm) {
                                        Text("Isi Konfirmasi Selamat / Butuh Bantuan →", fontSize = 11.sp, fontWeight = FontWeight.ExtraBold, color = RoyalBlue)
                                    }
                                }
                            }
                        }
                    }
                }
            } else {
                Column(
                    modifier = Modifier.verticalScroll(rememberScrollState()),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    TextButton(
                        onClick = { selectedEvent = null; feedback = "" },
                        contentPadding = PaddingValues(0.dp)
                    ) { Text("← Kembali ke Daftar Notifikasi", fontSize = 11.5.sp, fontWeight = FontWeight.Bold, color = RoyalBlue) }

                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                        Button(
                            onClick = { mode = "selamat"; feedback = "" },
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (mode == "selamat") SafeGreen else Color(0xFFE2E8F0),
                                contentColor = if (mode == "selamat") Color.White else NavyDark
                            ),
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 4.dp),
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.weight(1f).height(36.dp)
                        ) { Text("✓ Saya Selamat", fontSize = 11.sp, fontWeight = FontWeight.Bold) }

                        Button(
                            onClick = { mode = "butuh_bantuan"; feedback = "" },
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (mode == "butuh_bantuan") DangerRed else Color(0xFFE2E8F0),
                                contentColor = if (mode == "butuh_bantuan") Color.White else NavyDark
                            ),
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 4.dp),
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.weight(1f).height(36.dp)
                        ) { Text("⚠ Butuh Bantuan", fontSize = 11.sp, fontWeight = FontWeight.Bold) }
                    }

                    OutlinedTextField(
                        value = name,
                        onValueChange = { name = it },
                        label = { Text("Nama Lengkap *", fontSize = 11.5.sp) },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = phone,
                        onValueChange = { phone = it },
                        label = { Text("No. WA / Telepon", fontSize = 11.5.sp) },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = loc,
                        onValueChange = { loc = it },
                        label = { Text("Lokasi / Posko Saat Ini", fontSize = 11.5.sp) },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    if (mode == "butuh_bantuan") {
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                            OutlinedTextField(
                                value = injured,
                                onValueChange = { injured = it.filter { ch -> ch.isDigit() } },
                                label = { Text("Luka/Terjebak", fontSize = 11.sp) },
                                singleLine = true,
                                modifier = Modifier.weight(1f)
                            )
                            OutlinedTextField(
                                value = casualty,
                                onValueChange = { casualty = it.filter { ch -> ch.isDigit() } },
                                label = { Text("Korban Jiwa", fontSize = 11.sp) },
                                singleLine = true,
                                modifier = Modifier.weight(1f)
                            )
                        }
                    }
                    OutlinedTextField(
                        value = notes,
                        onValueChange = { notes = it },
                        label = { Text("Keterangan Tambahan", fontSize = 11.5.sp) },
                        maxLines = 2,
                        modifier = Modifier.fillMaxWidth()
                    )
                    if (feedback.isNotBlank()) {
                        Text(
                            feedback,
                            fontSize = 11.5.sp,
                            fontWeight = FontWeight.Bold,
                            color = if (feedback.startsWith("✓")) Color(0xFF166534) else DangerRed
                        )
                    }
                }
            }
        },
        confirmButton = {
            if (selectedEvent != null) {
                Button(
                    enabled = !busy,
                    onClick = {
                        if (name.trim().isEmpty()) {
                            feedback = "Nama lengkap wajib diisi."
                            return@Button
                        }
                        busy = true
                        feedback = ""
                        val ev = selectedEvent!!
                        scope.launch {
                            val inj = if (mode == "butuh_bantuan") injured.toIntOrNull() ?: 0 else 0
                            val cas = if (mode == "butuh_bantuan") casualty.toIntOrNull() ?: 0 else 0
                            val finalStatus = if (cas > 0) "korban_jiwa" else mode
                            val (ok, msg) = HazardCalculator.submitVictimConfirmation(
                                serverUrl = serverUrl,
                                reporterName = name.trim(),
                                phone = phone.trim(),
                                conditionStatus = finalStatus,
                                injuredCount = inj,
                                casualtyCount = cas,
                                lat = userLat,
                                lng = userLng,
                                locationLabel = loc.trim().ifBlank { locationLabel },
                                notes = notes.trim(),
                                eventLevel = ev.second,
                                eventTitle = ev.first,
                                beaconUid = ""
                            )
                            busy = false
                            feedback = if (ok) "✓ Laporan berhasil dikirim ke SQL Tim SAR." else msg.ifBlank { "Gagal terhubung ke server, coba lagi." }
                        }
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = if (mode == "butuh_bantuan") DangerRed else SafeGreen)
                ) { Text(if (busy) "Mengirim..." else "Kirim Laporan", fontWeight = FontWeight.Bold) }
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Tutup") }
        }
    )
}

@Composable
private fun AuditRow(label: String, value: String) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(8.dp))
            .background(Color(0xFFF8FAFC))
            .padding(horizontal = 10.dp, vertical = 7.dp),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(label, fontSize = 11.sp, fontWeight = FontWeight.Bold, color = MutedText)
        Text(value, fontSize = 11.sp, fontWeight = FontWeight.SemiBold, color = NavyDark, maxLines = 1, overflow = TextOverflow.Ellipsis)
    }
}

@SuppressLint("MissingPermission")
private fun requestDeviceLocation(context: Context, onResult: (Location?) -> Unit) {
    val lm = context.getSystemService(Context.LOCATION_SERVICE) as? LocationManager ?: run {
        onResult(null)
        return
    }
    try {
        val last = listOf(LocationManager.GPS_PROVIDER, LocationManager.NETWORK_PROVIDER)
            .mapNotNull { runCatching { lm.getLastKnownLocation(it) }.getOrNull() }
            .maxByOrNull { it.time }
        if (last != null) {
            onResult(last)
            return
        }
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            val prov = if (lm.isProviderEnabled(LocationManager.GPS_PROVIDER)) LocationManager.GPS_PROVIDER else LocationManager.NETWORK_PROVIDER
            lm.getCurrentLocation(prov, CancellationSignal(), context.mainExecutor) { loc -> onResult(loc) }
        } else {
            onResult(null)
        }
    } catch (_: Throwable) {
        onResult(null)
    }
}

@Preview(showBackground = true, widthDp = 390, heightDp = 844)
@Composable
fun PreviewAndroidLoginAdmin() {
    Box(modifier = Modifier.fillMaxSize().background(BgCanvas)) {
        MobileAdminVaultTab(
            serverUrl = "https://geosigap.web.id",
            adminEmail = "",
            adminName = "",
            adminRole = "",
            onAdminLogin = { _, _, _ -> },
            onAdminLogout = {},
            onSaveServerUrl = {},
            autoMonitorEnabled = true,
            onToggleAutoMonitor = {},
            citizensSummary = HazardCalculator.CitizensSqlSummary(),
            sqlConfirmations = emptyList(),
            audit = SecurityAuditState(),
            onRefreshAll = {},
            onAddCitizen = { _, _, _, _, _, _, _ -> },
            onDeleteCitizen = { _, _ -> },
            onToggleCitizenLive = { _, _ -> }
        )
    }
}

@Preview(showBackground = true, widthDp = 390, heightDp = 844)
@Composable
fun PreviewAndroidAdminVault() {
    val sampleRows = listOf(
        HazardCalculator.CitizenSqlRow(1, "Erick Yusiandra", "Kalianda", "Desa Rajabasa", "628159816230", "erickyusiandra@gmail.com", "Warga", "Lapangan Korpri Kalianda", "G. Anak Krakatau", true),
        HazardCalculator.CitizenSqlRow(2, "Bpk. Hendra Kurniawan", "Pronojiwo", "Desa Supiturang", "6281231004001", "hendra@example.id", "Relawan", "Lapangan Pronojiwo", "G. Semeru", false),
        HazardCalculator.CitizenSqlRow(3, "Ibu Siti Rahmawati", "Pakem", "Desa Hargobinangun", "6281231004002", "siti@example.id", "Warga", "Balai Desa Pakem", "G. Merapi", false)
    )
    Box(modifier = Modifier.fillMaxSize().background(BgCanvas)) {
        MobileAdminVaultTab(
            serverUrl = "https://geosigap.web.id",
            adminEmail = "admin@geosigap.web.id",
            adminName = "Erick Yusiandra",
            adminRole = "super_admin",
            onAdminLogin = { _, _, _ -> },
            onAdminLogout = {},
            onSaveServerUrl = {},
            autoMonitorEnabled = true,
            onToggleAutoMonitor = {},
            citizensSummary = HazardCalculator.CitizensSqlSummary(total = 32, zones = 12, waOnly = 10, waEmail = 22, liveCount = 2, rows = sampleRows),
            sqlConfirmations = emptyList(),
            audit = SecurityAuditState(),
            onRefreshAll = {},
            onAddCitizen = { _, _, _, _, _, _, _ -> },
            onDeleteCitizen = { _, _ -> },
            onToggleCitizenLive = { _, _ -> }
        )
    }
}

@Preview(showBackground = true, widthDp = 390, heightDp = 844)
@Composable
fun PreviewAndroidUjiSistem() {
    val sampleVol = VolcanoLiveReport(
        code = "MER",
        name = "G. Merapi",
        region = "DI Yogyakarta & Jawa Tengah",
        elevation = 2968,
        level = 3,
        lat = -7.541,
        lng = 110.446,
        krbRadiusKm = 5.0,
        dateText = "12 Des 2026",
        observer = "PVMBG",
        visual = "Teramati asap kawah putih sedang.",
        seismic = "Gempa guguran terpantau.",
        recommendation = "Masyarakat agar menjauhi daerah bahaya.",
        photoUrl = ""
    )
    Box(modifier = Modifier.fillMaxSize().background(BgCanvas)) {
        MobileTestingStudioTab(
            allVolcanoes = listOf(sampleVol),
            selectedVolcano = sampleVol,
            onSelectVolcano = {},
            extraWa = "08159816230",
            onExtraWaChange = {},
            extraEmail = "erickyusiandra@gmail.com",
            onExtraEmailChange = {},
            activeZoneKey = "zona_1_dekat",
            onChangeZoneKey = {},
            activeFormat = "wa",
            onChangeFormat = {},
            isBusy = false,
            statusText = "Pilih gunung & level di bawah untuk mengirim pesan WA/Email sekaligus menguji alarm.",
            result = null,
            isRinging = false,
            onStopAlarm = {},
            onRunLevel = {}
        )
    }
}
