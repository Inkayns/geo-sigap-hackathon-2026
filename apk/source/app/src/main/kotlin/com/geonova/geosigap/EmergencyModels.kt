package com.geonova.geosigap

import java.io.Serializable

data class HazardEvent(
    val id: String,
    val type: String,
    val name: String,
    val region: String,
    val lat: Double,
    val lng: Double,
    val mag: Double = 0.0,
    val depthKm: Double = 15.0,
    val status: String = "",
    val krbRadiusKm: Double = 4.0,
    val tsunamiPotential: Boolean = false,
    val recommendation: String = "",
    val timeText: String = "",
    val source: String = "SIMULASI DEMO",
    val pvmbgLevel: Int = 2
) : Serializable

data class PvmbgLevelSpec(
    val level: Int,
    val code: String,
    val label: String,
    val officialDescription: String,
    val headline: String,
    val solutionSummary: String,
    val solutions: List<String>,
    val soundLabel: String,
    val strobeLabel: String,
    val cadenceLabel: String
)

data class SafePlace(
    val name: String,
    val kind: String,
    val lat: Double,
    val lng: Double,
    val distanceKm: Double
) : Serializable

data class TectonicZone(
    val id: String,
    val name: String,
    val rateLabel: String = "",
    val plateInteraction: String,
    val mechanism: String,
    val affectedRegions: String,
    val hazardPotential: String,
    val mitigationTip: String,
    val coordinates: List<Pair<Double, Double>>
) : Serializable

data class EmergencyAlertPayload(
    val eventId: String,
    val title: String,
    val place: String,
    val magnitude: Double,
    val depthKm: Double,
    val tsunamiPotential: Boolean,
    val quakeLat: Double,
    val quakeLng: Double,
    val userLat: Double,
    val userLng: Double,
    val distanceToEpicenterKm: Double,
    val mmiAtUser: Double,
    val riskLevel: String,
    val severeRadiusKm: Double,
    val moderateRadiusKm: Double,
    val safeEvalRadiusKm: Double,
    val localClearMeters: Int,
    val primarySafePlace: SafePlace,
    val backupSafePlace: SafePlace?,
    val nearestHospital: SafePlace?,
    val routeDistanceKm: Double,
    val routeDurationMin: Int,
    val routeSource: String,
    val googleMapsUrl: String,
    val cascadingWarnings: List<String>,
    val actionSteps: List<String>,
    val fullMessageText: String,
    val spokenScript: String,
    val routeSteps: List<String>,
    val routeCoordinates: List<Pair<Double, Double>>,
    val pvmbgLevel: Int = 3
) : Serializable

data class VolcanoLiveReport(
    val code: String,
    val name: String,
    val region: String,
    val elevation: Int,
    val level: Int,
    val lat: Double,
    val lng: Double,
    val krbRadiusKm: Double,
    val dateText: String,
    val observer: String,
    val visual: String,
    val seismic: String,
    val recommendation: String,
    val photoUrl: String = ""
)

data class LiveMagmaHubState(
    val isLive: Boolean = false,
    val connectionLabel: String = "Snapshot Resmi PVMBG (Menghubungkan Live...)",
    val fetchedAt: String = "",
    val liveModulesCount: Int = 0,
    val volcanoes: List<VolcanoLiveReport> = emptyList(),
    val venEntries: List<Triple<String, String, String>> = emptyList(),
    val vonaEntries: List<Triple<String, String, String>> = emptyList(),
    val eqEntries: List<Triple<String, String, String>> = emptyList(),
    val gmEntries: List<Triple<String, String, String>> = emptyList(),
    val prEntries: List<Triple<String, String, String>> = emptyList(),
    val myLocationSummary: String = "",
    val levelCounts: Map<Int, Int> = mapOf(1 to 0, 2 to 0, 3 to 0, 4 to 0)
)

data class SecurityAuditState(
    val loaded: Boolean = false,
    val model: String = "Zero-Client-Secret BFF Proxy + AES-256-GCM Server Vault",
    val cipher: String = "AES-256-GCM (IV 96-bit + Auth Tag 128-bit)",
    val masterKeySource: String = "External File / Environment Variable",
    val clientExposure: String = "0 Secret Key di APK / Klien",
    val appIdMasked: String = "65e0d6••••ccd2",
    val secretStored: Boolean = true,
    val loginPolicy: String = "1x Login / 1 Jam / 1 Kredensial (flock + Hard Cooldown)",
    val bearerValid: Boolean = false,
    val tokenExpiredAt: String = "Menunggu koneksi server BFF",
    val cooldownSec: Int = 0,
    val waReady: Boolean = false,
    val emailReady: Boolean = false,
    val ndaPurgeRule: String = "NDA Pasal 7: Hapus Vault & cache pasca kompetisi"
)

data class SqlConfirmationRow(
    val id: Int,
    val reporterName: String,
    val conditionStatus: String,
    val injuredCount: Int,
    val casualtyCount: Int,
    val locationLabel: String,
    val notes: String,
    val createdAt: String,
    val sourcePlatform: String
)
