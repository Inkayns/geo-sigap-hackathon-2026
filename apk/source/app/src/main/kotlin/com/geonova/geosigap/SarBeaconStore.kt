package com.geonova.geosigap

import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.os.BatteryManager
import android.os.Build
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import org.json.JSONArray
import org.json.JSONObject
import java.io.OutputStreamWriter
import java.net.HttpURLConnection
import java.net.URL
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import kotlin.concurrent.thread

data class SarBeaconRecord(
    val beaconUid: String,
    val eventTitle: String,
    val lat: Double,
    val lng: Double,
    val locationLabel: String,
    val batteryPct: Int,
    val scheduleMode: String,
    val alarmPhase: Int,
    val status: String,
    val notes: String,
    val timestampText: String,
    val syncedToServer: Boolean = false
)

object SarBeaconStore {
    private const val PREFS_NAME = "geosigap_prefs"
    private const val KEY_BEACONS = "sar_beacons_json"
    const val DEFAULT_BFF_SERVER_URL = "http://10.20.100.90/geonova"
    private val idLocale = Locale.forLanguageTag("id-ID")

    private val _records = MutableStateFlow<List<SarBeaconRecord>>(emptyList())
    val records: StateFlow<List<SarBeaconRecord>> = _records

    fun load(context: Context): List<SarBeaconRecord> {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val raw = prefs.getString(KEY_BEACONS, "[]") ?: "[]"
        val list = mutableListOf<SarBeaconRecord>()
        runCatching {
            val arr = JSONArray(raw)
            for (i in 0 until arr.length()) {
                val o = arr.getJSONObject(i)
                list.add(
                    SarBeaconRecord(
                        beaconUid = o.optString("beacon_uid"),
                        eventTitle = o.optString("event_title"),
                        lat = o.optDouble("last_lat", -5.4292),
                        lng = o.optDouble("last_lng", 105.2610),
                        locationLabel = o.optString("location_label"),
                        batteryPct = o.optInt("battery_pct", -1),
                        scheduleMode = o.optString("schedule_mode", "standard_13m"),
                        alarmPhase = o.optInt("alarm_phase", 1),
                        status = o.optString("status", "monitoring"),
                        notes = o.optString("notes", ""),
                        timestampText = o.optString("timestamp_text", ""),
                        syncedToServer = o.optBoolean("synced_to_server", false)
                    )
                )
            }
        }
        _records.value = list
        return list
    }

    private fun saveAll(context: Context, list: List<SarBeaconRecord>) {
        val trimmed = list.take(25)
        val arr = JSONArray()
        trimmed.forEach { r ->
            arr.put(
                JSONObject().apply {
                    put("beacon_uid", r.beaconUid)
                    put("event_title", r.eventTitle)
                    put("last_lat", r.lat)
                    put("last_lng", r.lng)
                    put("location_label", r.locationLabel)
                    put("battery_pct", r.batteryPct)
                    put("schedule_mode", r.scheduleMode)
                    put("alarm_phase", r.alarmPhase)
                    put("status", r.status)
                    put("notes", r.notes)
                    put("timestamp_text", r.timestampText)
                    put("synced_to_server", r.syncedToServer)
                }
            )
        }
        context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
            .edit()
            .putString(KEY_BEACONS, arr.toString())
            .apply()
        _records.value = trimmed
    }

    fun getBatteryPercent(context: Context): Int {
        return runCatching {
            val intent = context.registerReceiver(null, IntentFilter(Intent.ACTION_BATTERY_CHANGED))
            val level = intent?.getIntExtra(BatteryManager.EXTRA_LEVEL, -1) ?: -1
            val scale = intent?.getIntExtra(BatteryManager.EXTRA_SCALE, 100) ?: 100
            if (level >= 0 && scale > 0) (level * 100) / scale else -1
        }.getOrDefault(-1)
    }

    fun recordAndSync(
        context: Context,
        action: String,
        beaconUid: String,
        payload: EmergencyAlertPayload,
        alarmPhase: Int,
        status: String,
        scheduleMode: String,
        notes: String
    ) {
        val battery = getBatteryPercent(context)
        val nowText = SimpleDateFormat("dd MMM, HH:mm:ss", idLocale).format(Date())
        val locLabel = String.format(Locale.US, "GPS %.5f, %.5f", payload.userLat, payload.userLng)
        val existing = load(context).toMutableList()
        val idx = existing.indexOfFirst { it.beaconUid == beaconUid }
        val rec = SarBeaconRecord(
            beaconUid = beaconUid,
            eventTitle = "${payload.title} · ${payload.place}",
            lat = payload.userLat,
            lng = payload.userLng,
            locationLabel = locLabel,
            batteryPct = battery,
            scheduleMode = scheduleMode,
            alarmPhase = alarmPhase,
            status = status,
            notes = notes,
            timestampText = nowText,
            syncedToServer = false
        )
        if (idx >= 0) existing[idx] = rec else existing.add(0, rec)
        saveAll(context, existing)

        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val serverUrl = (prefs.getString("server_url", DEFAULT_BFF_SERVER_URL) ?: DEFAULT_BFF_SERVER_URL).trim().trimEnd('/')
        if (serverUrl.isEmpty()) return

        thread(name = "sar-beacon-sync") {
            val synced = runCatching {
                val url = URL("$serverUrl/api/sar_beacon.php")
                val conn = (url.openConnection() as HttpURLConnection).apply {
                    requestMethod = "POST"
                    connectTimeout = 4500
                    readTimeout = 4500
                    doOutput = true
                    setRequestProperty("Content-Type", "application/json; charset=UTF-8")
                    setRequestProperty("User-Agent", "GEO-SIGAP-GEOSIGAP-Mobile/4.0")
                }
                val body = JSONObject().apply {
                    put("action", action)
                    put("beacon_uid", beaconUid)
                    put("source_platform", "android_apk")
                    put("user_label", "Perangkat ${Build.MODEL}")
                    put("device_info", "${Build.MANUFACTURER} ${Build.MODEL} (Android ${Build.VERSION.RELEASE})")
                    put("event_id", payload.eventId)
                    put("event_title", "${payload.title} · ${payload.place}")
                    put("hazard_type", "earthquake")
                    put("last_lat", payload.userLat)
                    put("last_lng", payload.userLng)
                    put("location_label", locLabel)
                    if (battery >= 0) put("battery_pct", battery)
                    put("schedule_mode", scheduleMode)
                    put("alarm_phase", alarmPhase)
                    put("notes", notes)
                }
                OutputStreamWriter(conn.outputStream, Charsets.UTF_8).use { it.write(body.toString()) }
                conn.responseCode in 200..299
            }.getOrDefault(false)

            if (synced) {
                val current = load(context).toMutableList()
                val i = current.indexOfFirst { it.beaconUid == beaconUid }
                if (i >= 0) {
                    current[i] = current[i].copy(syncedToServer = true)
                    saveAll(context, current)
                }
            }
        }
    }
}
