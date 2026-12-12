package com.geonova.geosigap

import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.view.WindowManager
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import java.util.Locale

class EmergencyAlertActivity : ComponentActivity() {

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O_MR1) {
            setShowWhenLocked(true)
            setTurnScreenOn(true)
        }
        window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)

        @Suppress("DEPRECATION")
        val payload = intent.getSerializableExtra(EmergencyAlarmService.EXTRA_PAYLOAD) as? EmergencyAlertPayload
            ?: EmergencyAlarmService.currentAlert.value

        if ((payload?.pvmbgLevel ?: 1) >= 4) {
            val lp = window.attributes
            lp.screenBrightness = 1.0f
            window.attributes = lp
        }

        val prefs = getSharedPreferences("geosigap_prefs", Context.MODE_PRIVATE)
        val serverUrl = prefs.getString("server_url", SarBeaconStore.DEFAULT_BFF_SERVER_URL)
            ?: SarBeaconStore.DEFAULT_BFF_SERVER_URL

        setContent {
            Surface(modifier = Modifier.fillMaxSize()) {
                if (payload != null) {
                    LevelAdaptiveAlertScreen(
                        payload = payload,
                        serverUrl = serverUrl,
                        onOpenRoute = {
                            runCatching { startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(payload.googleMapsUrl))) }
                        },
                        onDialSar = {
                            runCatching { startActivity(Intent(Intent.ACTION_DIAL, Uri.parse("tel:115"))) }
                        },
                        onSafeAndStop = {
                            EmergencyAlarmService.stopAlarm(this)
                            finish()
                        }
                    )
                } else {
                    Box(
                        modifier = Modifier
                            .fillMaxSize()
                            .statusBarsPadding()
                            .navigationBarsPadding(),
                        contentAlignment = Alignment.Center
                    ) {
                        Button(onClick = {
                            EmergencyAlarmService.stopAlarm(this@EmergencyAlertActivity)
                            finish()
                        }) { Text("Tutup Layar Peringatan") }
                    }
                }
            }
        }
    }
}

@Composable
private fun LevelAdaptiveAlertScreen(
    payload: EmergencyAlertPayload,
    serverUrl: String,
    onOpenRoute: () -> Unit,
    onDialSar: () -> Unit,
    onSafeAndStop: () -> Unit
) {
    val cycle by EmergencyAlarmService.cycleState.collectAsState()
    val scope = rememberCoroutineScope()
    val level = payload.pvmbgLevel.coerceIn(2, 4)
    val spec = remember(level) { HazardCalculator.pvmbgLevelSpec(level) }
    val fmtSec: (Int) -> String = { s -> String.format(Locale.US, "%02d:%02d", s / 60, s % 60) }

    var flashToggle by remember { mutableStateOf(true) }
    LaunchedEffect(level, cycle.ringing) {
        if (level <= 2) {
            flashToggle = true
            return@LaunchedEffect
        }
        val periodMs = if (level == 3) 560L else 190L
        while (true) {
            flashToggle = !flashToggle
            delay(periodMs)
        }
    }

    val screenBg = when (level) {
        2 -> Color(0xFFFFFBEB)
        3 -> if (flashToggle) Color(0xFFEA580C) else Color(0xFFFFEDD5)
        else -> if (flashToggle) Color(0xFFDC2626) else Color(0xFFFFFFFF)
    }
    val headerBg = when (level) {
        2 -> Color(0xFFB45309)
        3 -> Color(0xFFC2410C)
        else -> Color(0xFF7F1D1D)
    }

    var isSubmittingSafe by remember { mutableStateOf(false) }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(screenBg)
            .statusBarsPadding()
            .navigationBarsPadding()
            .padding(horizontal = 16.dp, vertical = 12.dp)
    ) {
        Column(
            modifier = Modifier
                .weight(1f)
                .verticalScroll(rememberScrollState()),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            // Header Status Level PVMBG
            Card(
                colors = CardDefaults.cardColors(containerColor = headerBg),
                shape = RoundedCornerShape(16.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text(
                        text = when (level) {
                            2 -> "PERINGATAN WASPADA · LEVEL II"
                            3 -> "PERINGATAN SIAGA · LEVEL III"
                            else -> "PERINGATAN DARURAT · LEVEL IV (AWAS)"
                        },
                        color = Color(0xFFFEF08A),
                        fontSize = 11.5.sp,
                        fontWeight = FontWeight.ExtraBold
                    )
                    Text(
                        text = spec.headline,
                        color = Color.White,
                        fontSize = if (level == 4) 20.sp else 18.sp,
                        fontWeight = FontWeight.ExtraBold,
                        lineHeight = 24.sp
                    )
                    Text(
                        text = "${payload.place} · ${spec.officialDescription}",
                        color = Color(0xFFF1F5F9),
                        fontSize = 12.5.sp,
                        lineHeight = 17.5.sp
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.padding(top = 4.dp)) {
                        AlertPill(
                            text = if (level == 4) "SIRINE AWAS + LED SOS" else if (level == 3) "SIRINE SIAGA + LED" else "NADA WASPADA",
                            fg = Color.White,
                            bg = Color.Black.copy(alpha = 0.25f)
                        )
                        AlertPill(
                            text = String.format(Locale.US, "Jarak %.1f km", payload.distanceToEpicenterKm),
                            fg = Color(0xFFFEF08A),
                            bg = Color(0xFF451A03)
                        )
                    }
                }
            }

            // Informasi Arahan Praktis & Tepat Sesuai Level
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, headerBg.copy(alpha = 0.25f)),
                shape = RoundedCornerShape(14.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(15.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text(
                        text = when (level) {
                            2 -> "Arahan Kesiapsiagaan (Belum Perlu Mengungsi)"
                            3 -> "Langkah Persiapan Penting (Status Siaga)"
                            else -> "Langkah Evakuasi Segera (Status Awas)"
                        },
                        color = Color(0xFF102B46),
                        fontWeight = FontWeight.ExtraBold,
                        fontSize = 14.sp
                    )
                    spec.solutions.forEachIndexed { idx, step ->
                        Row(
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Text(
                                text = "${idx + 1}.",
                                fontSize = 12.5.sp,
                                fontWeight = FontWeight.ExtraBold,
                                color = headerBg
                            )
                            Text(
                                text = step,
                                fontSize = 12.5.sp,
                                color = Color(0xFF1E293B),
                                lineHeight = 18.sp,
                                modifier = Modifier.weight(1f)
                            )
                        }
                    }
                }
            }

            // Informasi Titik Kumpul & Rute Aman
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                shape = RoundedCornerShape(14.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text(
                        text = "Titik Kumpul & Akses Cepat",
                        color = Color(0xFF102B46),
                        fontWeight = FontWeight.ExtraBold,
                        fontSize = 13.sp
                    )
                    Text(
                        text = "Posko Terdekat: ${payload.primarySafePlace.name} (${HazardCalculator.formatDistance(payload.routeDistanceKm)} · ±${payload.routeDurationMin} mnt)",
                        color = Color(0xFF166534),
                        fontWeight = FontWeight.Bold,
                        fontSize = 12.5.sp
                    )
                    if (level >= 3) {
                        Text(
                            text = if (cycle.escalatedToSar) {
                                "Koordinat terakhir perangkat telah dicatat untuk bantuan Tim SAR."
                            } else {
                                "Pemantauan keselamatan 3-fase aktif (${cycle.phaseLabel.ifBlank { "Fase 1/3" }} · sisa ${fmtSec(cycle.remainingTotalSec)}). Tekan 'Saya Selamat' di bawah bila Anda dalam kondisi aman."
                            },
                            fontSize = 11.5.sp,
                            color = Color(0xFF475569),
                            lineHeight = 16.sp
                        )
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                        OutlinedButton(
                            onClick = onOpenRoute,
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.weight(1f).height(42.dp)
                        ) { Text("Rute Evakuasi", fontWeight = FontWeight.Bold, fontSize = 12.sp) }
                        OutlinedButton(
                            onClick = onDialSar,
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.weight(1f).height(42.dp)
                        ) { Text("Hubungi SAR 115", fontWeight = FontWeight.Bold, fontSize = 12.sp, color = Color(0xFFB91C1C)) }
                    }
                }
            }

            Spacer(modifier = Modifier.height(6.dp))
        }

        // Tombol Tunggal di Bagian Paling Bawah: Saya Selamat
        Spacer(modifier = Modifier.height(10.dp))
        Button(
            enabled = !isSubmittingSafe,
            onClick = {
                if (level == 2) {
                    onSafeAndStop()
                } else {
                    isSubmittingSafe = true
                    scope.launch {
                        HazardCalculator.submitVictimConfirmation(
                            serverUrl = serverUrl,
                            reporterName = "Pengguna Mobile GEO-SIGAP",
                            phone = "",
                            conditionStatus = "selamat",
                            injuredCount = 0,
                            casualtyCount = 0,
                            lat = payload.userLat,
                            lng = payload.userLng,
                            locationLabel = String.format(Locale.US, "GPS %.5f, %.5f", payload.userLat, payload.userLng),
                            notes = "Konfirmasi SELAMAT dari layar peringatan ${spec.label}.",
                            eventLevel = level,
                            eventTitle = payload.place,
                            beaconUid = cycle.beaconUid
                        )
                        onSafeAndStop()
                    }
                }
            },
            colors = ButtonDefaults.buttonColors(
                containerColor = if (level == 2) Color(0xFFB45309) else Color(0xFF15803D),
                contentColor = Color.White
            ),
            shape = RoundedCornerShape(12.dp),
            modifier = Modifier
                .fillMaxWidth()
                .height(52.dp)
        ) {
            Text(
                text = if (level == 2) "✓ Saya Mengerti — Tutup Peringatan" else "✓ Saya Selamat — Matikan Alarm",
                fontWeight = FontWeight.ExtraBold,
                fontSize = 14.5.sp
            )
        }
    }
}

@Composable
private fun AlertPill(text: String, fg: Color, bg: Color) {
    Surface(color = bg, shape = RoundedCornerShape(99.dp)) {
        Text(
            text = text,
            color = fg,
            fontSize = 10.sp,
            fontWeight = FontWeight.ExtraBold,
            modifier = Modifier.padding(horizontal = 9.dp, vertical = 4.dp)
        )
    }
}
