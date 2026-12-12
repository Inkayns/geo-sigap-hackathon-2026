package com.geonova.geosigap

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.hardware.camera2.CameraCharacteristics
import android.hardware.camera2.CameraManager
import android.media.AudioAttributes
import android.media.AudioFocusRequest
import android.media.AudioFormat
import android.media.AudioManager
import android.media.AudioTrack
import android.net.Uri
import android.os.Build
import android.os.Handler
import android.os.IBinder
import android.os.Looper
import android.os.PowerManager
import android.os.SystemClock
import android.os.VibrationEffect
import android.os.Vibrator
import android.os.VibratorManager
import androidx.core.app.NotificationCompat
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import java.nio.ByteBuffer
import java.nio.ByteOrder
import java.util.Locale

data class AlarmCycleState(
    val active: Boolean = false,
    val ringing: Boolean = false,
    val phase: Int = 0,
    val phaseLabel: String = "",
    val remainingPhaseSec: Int = 0,
    val remainingTotalSec: Int = 0,
    val fastDemo: Boolean = false,
    val escalatedToSar: Boolean = false,
    val beaconUid: String = "",
    val pvmbgLevel: Int = 3
)

class EmergencyAlarmService : Service() {

    private data class PhaseSegment(
        val phase: Int,
        val ringing: Boolean,
        val startSec: Int,
        val endSec: Int,
        val label: String
    )

    private var audioTrack: AudioTrack? = null
    private var audioFocusReq: AudioFocusRequest? = null
    private var wakeLock: PowerManager.WakeLock? = null
    private var vibrator: Vibrator? = null
    private val handler = Handler(Looper.getMainLooper())

    private var activePayload: EmergencyAlertPayload? = null
    private var activeBeaconUid: String = ""
    private var cycleStartElapsedMs: Long = 0L
    private var fastDemoMode: Boolean = false
    private var lastSyncedPhase: Int = 0
    private var currentlyRingingAudio: Boolean = false

    private var torchCameraId: String? = null
    private var torchOn: Boolean = false
    private var sosStepIdx: Int = 0

    // Pola SOS LED Kamera (... --- ...) khusus Level IV Awas
    private val sosTimingsMs = longArrayOf(
        180, 160, 180, 160, 180, 360,
        520, 180, 520, 180, 520, 360,
        180, 160, 180, 160, 180, 880
    )

    private val torchStrobeRunnable = object : Runnable {
        override fun run() {
            val level = activePayload?.pvmbgLevel ?: 1
            if (!currentlyRingingAudio || level < 3) {
                setTorchSafe(false)
                return
            }
            if (level == 4) {
                val shouldBeOn = (sosStepIdx % 2 == 0)
                setTorchSafe(shouldBeOn)
                val delayMs = sosTimingsMs[sosStepIdx % sosTimingsMs.size]
                sosStepIdx = (sosStepIdx + 1) % sosTimingsMs.size
                handler.postDelayed(this, delayMs)
            } else {
                // Level III Siaga: kedip LED pelan & tenang
                torchOn = !torchOn
                setTorchSafe(torchOn)
                handler.postDelayed(this, 680L)
            }
        }
    }

    private val cycleTickerRunnable = object : Runnable {
        override fun run() {
            val payload = activePayload ?: return
            val level = payload.pvmbgLevel.coerceIn(1, 4)

            // Level II (Waspada): loop tenang tanpa eskalasi SAR 3-fase
            if (level == 2) {
                if (!currentlyRingingAudio) {
                    startAudioAndVibration(payload)
                }
                handler.postDelayed(this, 1000L)
                return
            }

            // Level III (Siaga) & IV (Awas): jalankan siklus 3-fase SAR
            val segments = buildScheduleSegments(fastDemoMode)
            val totalSec = segments.last().endSec
            val elapsedSec = ((SystemClock.elapsedRealtime() - cycleStartElapsedMs) / 1000L).toInt()

            if (elapsedSec >= totalSec) {
                escalateUnresponsiveToSar(payload)
                return
            }

            val seg = segments.firstOrNull { elapsedSec in it.startSec until it.endSec } ?: segments.first()
            val remainSeg = (seg.endSec - elapsedSec).coerceAtLeast(0)
            val remainTotal = (totalSec - elapsedSec).coerceAtLeast(0)

            if (seg.phase > lastSyncedPhase) {
                lastSyncedPhase = seg.phase
                SarBeaconStore.recordAndSync(
                    context = this@EmergencyAlarmService,
                    action = "phase_update",
                    beaconUid = activeBeaconUid,
                    payload = payload,
                    alarmPhase = seg.phase,
                    status = "monitoring",
                    scheduleMode = if (fastDemoMode) "fast_demo" else "standard_13m",
                    notes = "Memasuki Alarm Fase ${seg.phase}/3 (${HazardCalculator.pvmbgLevelSpec(level).label}) tanpa konfirmasi aman."
                )
            }

            if (seg.ringing && !currentlyRingingAudio) {
                startAudioAndVibration(payload)
            } else if (!seg.ringing && currentlyRingingAudio) {
                pauseAudioAndVibration()
            }

            _isRinging.value = seg.ringing
            _cycleState.value = AlarmCycleState(
                active = true,
                ringing = seg.ringing,
                phase = seg.phase,
                phaseLabel = seg.label,
                remainingPhaseSec = remainSeg,
                remainingTotalSec = remainTotal,
                fastDemo = fastDemoMode,
                escalatedToSar = false,
                beaconUid = activeBeaconUid,
                pvmbgLevel = level
            )

            if (elapsedSec % 5 == 0 || remainSeg == (seg.endSec - seg.startSec)) {
                val nm = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
                nm.notify(NOTIFICATION_ID, buildAlarmNotification(payload, _cycleState.value))
            }

            handler.postDelayed(this, 1000L)
        }
    }

    private fun buildScheduleSegments(fastDemo: Boolean): List<PhaseSegment> {
        return if (fastDemo) {
            listOf(
                PhaseSegment(1, true, 0, 6, "FASE 1/3 · Bunyi 1 Menit (Demo 6 dtk)"),
                PhaseSegment(1, false, 6, 10, "JEDA 1 · Menuju Menit ke-5 (Demo 4 dtk)"),
                PhaseSegment(2, true, 10, 16, "FASE 2/3 · Bunyi Ulang 1 Menit (Demo 6 dtk)"),
                PhaseSegment(2, false, 16, 20, "JEDA 2 · Menuju Menit ke-10 (Demo 4 dtk)"),
                PhaseSegment(3, true, 20, 30, "FASE 3/3 · Bunyi Panjang 3 Menit (Demo 10 dtk)")
            )
        } else {
            listOf(
                PhaseSegment(1, true, 0, 60, "FASE 1/3 · Bunyi 1 Menit (Mnt 0–1)"),
                PhaseSegment(1, false, 60, 300, "JEDA 1 · Bunyi Ulang di Menit ke-5"),
                PhaseSegment(2, true, 300, 360, "FASE 2/3 · Bunyi Ulang 1 Menit (Mnt 5–6)"),
                PhaseSegment(2, false, 360, 600, "JEDA 2 · Eskalasi Akhir di Menit ke-10"),
                PhaseSegment(3, true, 600, 780, "FASE 3/3 · Bunyi Panjang 3 Menit (Mnt 10–13)")
            )
        }
    }

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onCreate() {
        super.onCreate()
        createAlarmChannel()
        SarBeaconStore.load(this)
        torchCameraId = findFlashCameraId()
    }

    private fun findFlashCameraId(): String? {
        return runCatching {
            val cm = getSystemService(Context.CAMERA_SERVICE) as CameraManager
            cm.cameraIdList.firstOrNull { id ->
                cm.getCameraCharacteristics(id).get(CameraCharacteristics.FLASH_INFO_AVAILABLE) == true
            }
        }.getOrNull()
    }

    private fun setTorchSafe(enabled: Boolean) {
        val camId = torchCameraId ?: return
        runCatching {
            val cm = getSystemService(Context.CAMERA_SERVICE) as CameraManager
            cm.setTorchMode(camId, enabled)
        }
    }

    private fun acquireWakeLock() {
        releaseWakeLock()
        runCatching {
            val pm = getSystemService(Context.POWER_SERVICE) as PowerManager
            wakeLock = pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "geosigap:alarm_loop_lock").apply {
                setReferenceCounted(false)
                acquire(15 * 60 * 1000L)
            }
        }
    }

    private fun releaseWakeLock() {
        runCatching {
            if (wakeLock?.isHeld == true) wakeLock?.release()
        }
        wakeLock = null
    }

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        when (intent?.action) {
            ACTION_STOP -> {
                val payload = activePayload
                val uid = activeBeaconUid
                if (payload != null && uid.isNotBlank() && payload.pvmbgLevel >= 3 && !_cycleState.value.escalatedToSar) {
                    SarBeaconStore.recordAndSync(
                        context = this,
                        action = "dismiss_safe",
                        beaconUid = uid,
                        payload = payload,
                        alarmPhase = _cycleState.value.phase.coerceAtLeast(1),
                        status = "safe_dismissed",
                        scheduleMode = if (fastDemoMode) "fast_demo" else "standard_13m",
                        notes = "Pengguna mengonfirmasi Saya Selamat / mematikan alarm."
                    )
                }
                stopAlarmEverything()
                stopSelf()
                return START_NOT_STICKY
            }

            ACTION_START_ALARM -> {
                @Suppress("DEPRECATION")
                val payload = intent.getSerializableExtra(EXTRA_PAYLOAD) as? EmergencyAlertPayload
                    ?: _currentAlert.value
                val fastDemo = intent.getBooleanExtra(EXTRA_FAST_DEMO, false)
                if (payload != null) {
                    val level = payload.pvmbgLevel.coerceIn(1, 4)
                    // LEVEL I (NORMAL): TIDAK ADA ALARM / STROBE — cukup pesan WA/Email harian yang menenangkan!
                    if (level <= 1) {
                        stopAlarmEverything()
                        stopSelf()
                        return START_NOT_STICKY
                    }

                    stopAlarmEverything()
                    acquireWakeLock()
                    activePayload = payload
                    val spec = HazardCalculator.pvmbgLevelSpec(level)
                    fastDemoMode = fastDemo
                    activeBeaconUid = "SAR-APK-${System.currentTimeMillis()}"
                    cycleStartElapsedMs = SystemClock.elapsedRealtime()
                    lastSyncedPhase = 1
                    _currentAlert.value = payload

                    // Siklus pencatatan Tim SAR hanya untuk Level III (Siaga) & Level IV (Awas)
                    if (level >= 3) {
                        SarBeaconStore.recordAndSync(
                            context = this,
                            action = "register_trigger",
                            beaconUid = activeBeaconUid,
                            payload = payload,
                            alarmPhase = 1,
                            status = "monitoring",
                            scheduleMode = if (fastDemo) "fast_demo" else "standard_13m",
                            notes = "Fase 1 aktif (${spec.label}). Lokasi terakhir dikunci di DB untuk antisipasi HP rusak/tertimbun."
                        )
                    }

                    val initLabel = if (level == 2) {
                        "LEVEL II (WASPADA) · Notifikasi Tenang Kesiapsiagaan"
                    } else {
                        buildScheduleSegments(fastDemo).first().label
                    }
                    val initState = AlarmCycleState(
                        active = level >= 3,
                        ringing = true,
                        phase = 1,
                        phaseLabel = initLabel,
                        remainingPhaseSec = if (level >= 3) buildScheduleSegments(fastDemo).first().endSec else 0,
                        remainingTotalSec = if (level >= 3) buildScheduleSegments(fastDemo).last().endSec else 0,
                        fastDemo = fastDemo,
                        escalatedToSar = false,
                        beaconUid = activeBeaconUid,
                        pvmbgLevel = level
                    )
                    _cycleState.value = initState
                    _isRinging.value = true

                    startForeground(NOTIFICATION_ID, buildAlarmNotification(payload, initState))
                    startAudioAndVibration(payload)
                    handler.postDelayed(cycleTickerRunnable, 1000L)

                    val fullScreenIntent = Intent(this, EmergencyAlertActivity::class.java).apply {
                        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP)
                        putExtra(EXTRA_PAYLOAD, payload)
                    }
                    runCatching { startActivity(fullScreenIntent) }
                }
            }
        }
        return START_STICKY
    }

    private fun escalateUnresponsiveToSar(payload: EmergencyAlertPayload) {
        pauseAudioAndVibration()
        handler.removeCallbacks(cycleTickerRunnable)
        releaseWakeLock()
        _isRinging.value = false

        val notes = "TIDAK ADA RESPONS hingga 3 fase alarm selesai (1m → mnt 5: 1m → mnt 10: 3m). Lokasi terakhir dikunci untuk Tim SAR (BASARNAS/BPBD)."
        SarBeaconStore.recordAndSync(
            context = this,
            action = "mark_unresponsive",
            beaconUid = activeBeaconUid,
            payload = payload,
            alarmPhase = 4,
            status = "unresponsive_sar",
            scheduleMode = if (fastDemoMode) "fast_demo" else "standard_13m",
            notes = notes
        )

        _cycleState.value = AlarmCycleState(
            active = false,
            ringing = false,
            phase = 4,
            phaseLabel = "TERCATAT UNTUK TIM SAR (Tanpa Respons 3 Fase)",
            remainingPhaseSec = 0,
            remainingTotalSec = 0,
            fastDemo = fastDemoMode,
            escalatedToSar = true,
            beaconUid = activeBeaconUid,
            pvmbgLevel = payload.pvmbgLevel
        )

        val nm = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        val sarNotif = NotificationCompat.Builder(this, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_launcher_foreground)
            .setContentTitle("LOKASI TERAKHIR DICATAT UNTUK TIM SAR")
            .setContentText("Tanpa respons 3 fase · GPS ${String.format(Locale.US, "%.5f, %.5f", payload.userLat, payload.userLng)}")
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setAutoCancel(true)
            .build()
        nm.notify(NOTIFICATION_ID + 1, sarNotif)

        stopForeground(STOP_FOREGROUND_REMOVE)
        stopSelf()
    }

    private fun createAlarmChannel() {
        val manager = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        val channel = NotificationChannel(
            CHANNEL_ID,
            "Peringatan Aktivitas PVMBG (Waspada / Siaga / Awas)",
            NotificationManager.IMPORTANCE_HIGH
        ).apply {
            description = "Peringatan status gunung api dan geologi dengan intensitas bunyi berbeda sesuai level PVMBG."
            enableVibration(true)
            lockscreenVisibility = Notification.VISIBILITY_PUBLIC
            setBypassDnd(true)
            setSound(null, null)
        }
        manager.createNotificationChannel(channel)
    }

    private fun buildAlarmNotification(payload: EmergencyAlertPayload, cycle: AlarmCycleState): Notification {
        val level = payload.pvmbgLevel.coerceIn(2, 4)
        val spec = HazardCalculator.pvmbgLevelSpec(level)
        val openActivityIntent = Intent(this, EmergencyAlertActivity::class.java).apply {
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP)
            putExtra(EXTRA_PAYLOAD, payload)
        }
        val fullScreenPending = PendingIntent.getActivity(
            this, 1001, openActivityIntent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
        val stopIntent = Intent(this, EmergencyAlarmService::class.java).apply { action = ACTION_STOP }
        val stopPending = PendingIntent.getService(
            this, 1002, stopIntent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
        val mapsIntent = Intent(Intent.ACTION_VIEW, Uri.parse(payload.googleMapsUrl)).apply {
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        val mapsPending = PendingIntent.getActivity(
            this, 1003, mapsIntent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val builder = NotificationCompat.Builder(this, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_launcher_foreground)
            .setContentTitle("${spec.label} · ${payload.place}")
            .setContentText("${cycle.phaseLabel} · ${spec.solutionSummary}")
            .setStyle(NotificationCompat.BigTextStyle().bigText("${spec.headline}\n${spec.officialDescription}\n\n${spec.solutionSummary}"))
            .setPriority(if (level >= 3) NotificationCompat.PRIORITY_MAX else NotificationCompat.PRIORITY_HIGH)
            .setCategory(NotificationCompat.CATEGORY_ALARM)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setOngoing(level >= 3)
            .setAutoCancel(level == 2)
            .setContentIntent(fullScreenPending)
            .setFullScreenIntent(fullScreenPending, true)
            .addAction(0, if (level >= 3) "Saya Selamat" else "Tutup", stopPending)

        if (level >= 3) {
            builder.addAction(0, "Rute Aman", mapsPending)
        }
        return builder.build()
    }

    private fun startAudioAndVibration(payload: EmergencyAlertPayload) {
        val level = payload.pvmbgLevel.coerceIn(1, 4)
        if (level <= 1) return
        currentlyRingingAudio = true

        val rawRes = when (level) {
            2 -> R.raw.sirine_waspada
            3 -> R.raw.sirine_siaga
            else -> R.raw.sirine_awas
        }
        val gain = when (level) {
            2 -> 0.42f  // Waspada: lembut & tenang
            3 -> 0.76f  // Siaga: tegas tapi terkontrol
            else -> 1.0f // Awas: maksimal & berisik
        }

        // Khusus Level IV Awas: pastikan volume saluran ALARM perangkat dinaikkan minimal 90% agar pasti terdengar
        if (level == 4) {
            runCatching {
                val am = getSystemService(Context.AUDIO_SERVICE) as AudioManager
                val maxVol = am.getStreamMaxVolume(AudioManager.STREAM_ALARM)
                val curVol = am.getStreamVolume(AudioManager.STREAM_ALARM)
                val targetVol = (maxVol * 0.92f).toInt().coerceAtLeast(1)
                if (curVol < targetVol) {
                    am.setStreamVolume(AudioManager.STREAM_ALARM, targetVol, 0)
                }
            }
        }

        startHardwareLoopingAudioTrack(rawRes, gain)
        startLevelVibration(level)

        if (level >= 3) {
            sosStepIdx = 0
            handler.removeCallbacks(torchStrobeRunnable)
            handler.post(torchStrobeRunnable)
        }
    }

    private fun pauseAudioAndVibration() {
        currentlyRingingAudio = false
        handler.removeCallbacks(torchStrobeRunnable)
        setTorchSafe(false)
        stopAudioTrack()
        runCatching { vibrator?.cancel() }
    }

    // Hardware AudioFlinger PCM loop via AudioTrack(MODE_STATIC) — memperbaiki bug MediaPlayer.isLooping yang gagal mengulang WAV
    private fun startHardwareLoopingAudioTrack(rawResId: Int, gain: Float) {
        stopAudioTrack()
        runCatching {
            val wavBytes = resources.openRawResource(rawResId).use { it.readBytes() }
            if (wavBytes.size <= 44) return

            // Baca sample rate dari header WAV (byte 24..27 little-endian), fallback 22050 Hz
            val sampleRate = runCatching {
                ByteBuffer.wrap(wavBytes, 24, 4).order(ByteOrder.LITTLE_ENDIAN).int
            }.getOrDefault(22050).coerceIn(8000, 48000)

            // Cari chunk "data" secara akurat agar tidak memutar header WAV
            var dataOffset = 44
            var dataSize = wavBytes.size - 44
            var pos = 12
            while (pos + 8 <= wavBytes.size) {
                val chunkId = String(wavBytes, pos, 4, Charsets.US_ASCII)
                val chunkSize = ByteBuffer.wrap(wavBytes, pos + 4, 4).order(ByteOrder.LITTLE_ENDIAN).int
                if (chunkId == "data" && chunkSize > 0 && pos + 8 + chunkSize <= wavBytes.size) {
                    dataOffset = pos + 8
                    dataSize = chunkSize
                    break
                }
                if (chunkSize < 0) break
                pos += 8 + chunkSize + (chunkSize % 2)
            }

            // Pastikan panjang genap (16-bit mono = 2 byte/frame)
            val alignedSize = dataSize - (dataSize % 2)
            val frameCount = alignedSize / 2
            if (frameCount <= 0) return

            val audioAttrs = AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_ALARM)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build()

            val am = getSystemService(Context.AUDIO_SERVICE) as AudioManager
            val focusReq = AudioFocusRequest.Builder(AudioManager.AUDIOFOCUS_GAIN_TRANSIENT_MAY_DUCK)
                .setAudioAttributes(audioAttrs)
                .build()
            audioFocusReq = focusReq
            am.requestAudioFocus(focusReq)

            val track = AudioTrack.Builder()
                .setAudioAttributes(audioAttrs)
                .setAudioFormat(
                    AudioFormat.Builder()
                        .setEncoding(AudioFormat.ENCODING_PCM_16BIT)
                        .setSampleRate(sampleRate)
                        .setChannelMask(AudioFormat.CHANNEL_OUT_MONO)
                        .build()
                )
                .setBufferSizeInBytes(alignedSize)
                .setTransferMode(AudioTrack.MODE_STATIC)
                .build()

            track.write(wavBytes, dataOffset, alignedSize)
            track.setLoopPoints(0, frameCount, -1) // -1 = loop tanpa henti di level AudioFlinger!
            track.setVolume(gain.coerceIn(0.1f, 1.0f))
            track.play()
            audioTrack = track
        }
    }

    private fun startLevelVibration(level: Int) {
        vibrator = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            (getSystemService(Context.VIBRATOR_MANAGER_SERVICE) as VibratorManager).defaultVibrator
        } else {
            @Suppress("DEPRECATION")
            getSystemService(Context.VIBRATOR_SERVICE) as Vibrator
        }
        val pattern = when (level) {
            2 -> longArrayOf(0, 180, 2600)                      // Waspada: getar sangat halus & jarang
            3 -> longArrayOf(0, 380, 320, 380, 1200)            // Siaga: getar tegas dengan jeda napas
            else -> longArrayOf(0, 680, 180, 680, 180)          // Awas: getar darurat intens tanpa henti
        }
        runCatching { vibrator?.vibrate(VibrationEffect.createWaveform(pattern, 0)) }
    }

    private fun stopAudioTrack() {
        runCatching {
            audioTrack?.pause()
            audioTrack?.flush()
            audioTrack?.stop()
            audioTrack?.release()
        }
        audioTrack = null
        audioFocusReq?.let { req ->
            runCatching {
                val am = getSystemService(Context.AUDIO_SERVICE) as AudioManager
                am.abandonAudioFocusRequest(req)
            }
        }
        audioFocusReq = null
    }

    private fun stopAlarmEverything() {
        _isRinging.value = false
        _cycleState.value = AlarmCycleState()
        handler.removeCallbacks(cycleTickerRunnable)
        pauseAudioAndVibration()
        releaseWakeLock()
        stopForeground(STOP_FOREGROUND_REMOVE)
    }

    override fun onDestroy() {
        handler.removeCallbacks(cycleTickerRunnable)
        pauseAudioAndVibration()
        releaseWakeLock()
        super.onDestroy()
    }

    companion object {
        const val CHANNEL_ID = "geosigap_emergency_alarm_v3"
        const val NOTIFICATION_ID = 91101
        const val ACTION_START_ALARM = "com.geonova.geosigap.ACTION_START_ALARM"
        const val ACTION_STOP = "com.geonova.geosigap.ACTION_STOP"
        const val EXTRA_PAYLOAD = "extra_alert_payload"
        const val EXTRA_FAST_DEMO = "extra_fast_demo"

        private val _isRinging = MutableStateFlow(false)
        val isRinging: StateFlow<Boolean> = _isRinging

        private val _currentAlert = MutableStateFlow<EmergencyAlertPayload?>(null)
        val currentAlert: StateFlow<EmergencyAlertPayload?> = _currentAlert

        private val _cycleState = MutableStateFlow(AlarmCycleState())
        val cycleState: StateFlow<AlarmCycleState> = _cycleState

        fun triggerAlarm(context: Context, payload: EmergencyAlertPayload, fastDemo: Boolean = false) {
            if (payload.pvmbgLevel <= 1) return // Normal tidak memakai alarm
            val intent = Intent(context, EmergencyAlarmService::class.java).apply {
                action = ACTION_START_ALARM
                putExtra(EXTRA_PAYLOAD, payload)
                putExtra(EXTRA_FAST_DEMO, fastDemo)
            }
            context.startForegroundService(intent)
        }

        fun stopAlarm(context: Context) {
            val intent = Intent(context, EmergencyAlarmService::class.java).apply {
                action = ACTION_STOP
            }
            context.startService(intent)
        }
    }
}
