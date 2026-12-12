package com.geonova.geosigap

import android.content.Context
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONArray
import org.json.JSONObject
import java.io.BufferedReader
import java.io.InputStreamReader
import java.net.HttpURLConnection
import java.net.URL
import java.net.URLEncoder
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import kotlin.math.asin
import kotlin.math.atan2
import kotlin.math.cos
import kotlin.math.log10
import kotlin.math.max
import kotlin.math.min
import kotlin.math.pow
import kotlin.math.roundToInt
import kotlin.math.sin
import kotlin.math.sqrt

object HazardCalculator {

    private val idLocale = Locale.forLanguageTag("id-ID")

    fun allPvmbgLevels(): List<PvmbgLevelSpec> = listOf(
        PvmbgLevelSpec(
            level = 1,
            code = "NORMAL",
            label = "Level I (Normal)",
            officialDescription = "Aktivitas vulkanik stabil tanpa perubahan signifikan.",
            headline = "Kondisi Stabil — Tetap Tenang Beraktivitas",
            solutionSummary = "Tidak ada ancaman signifikan. Laporan harian rutin dikirim tiap hari agar keluarga tenang.",
            solutions = listOf(
                "Aktivitas gunung api berada pada batas normal; masyarakat dapat beraktivitas sehari-hari dengan tenang.",
                "Simpan nomor darurat nasional (115 SAR, 117 BNPB, 119 Medis) dan kenali titik kumpul terdekat.",
                "Periksa kelengkapan Tas Siaga Keluarga (air, obat, senter, dokumen) secara berkala."
            ),
            soundLabel = "Hening (Tanpa Alarm — WA/Email Harian)",
            strobeLabel = "Kartu Hijau Tenang (Tanpa Kedip)",
            cadenceLabel = "Pesan WA/Email Harian Gunung Sekitar Radius"
        ),
        PvmbgLevelSpec(
            level = 2,
            code = "WASPADA",
            label = "Level II (Waspada)",
            officialDescription = "Mulai ada peningkatan aktivitas; ancaman terbatas di sekitar pusat erupsi/kawah.",
            headline = "Peningkatan Aktivitas — Tetap Tenang & Siaga Awal",
            solutionSummary = "Belum perlu mengungsi. Jauhi radius kawah 2–3 km, siapkan masker & simpan dokumen penting di tempat mudah dijangkau.",
            solutions = listOf(
                "Anda tetap dapat beraktivitas sehari-hari dengan waspada dan belum perlu mengungsi.",
                "Jangan mendaki atau mendekati bibir kawah aktif dalam radius bahaya PVMBG (2–3 km).",
                "Siapkan masker medis/N95, kacamata debu, senter, dan rapikan dokumen penting agar mudah dijangkau.",
                "Pantau pembaruan resmi PVMBG dan jangan terpancing kabar yang belum terverifikasi."
            ),
            soundLabel = "Nada Halus Tempo Pelan",
            strobeLabel = "Aksen Kuning-Amber Lembut",
            cadenceLabel = "Notifikasi Tenang + WA/Email Saat Naik Level"
        ),
        PvmbgLevelSpec(
            level = 3,
            code = "SIAGA",
            label = "Level III (Siaga)",
            officialDescription = "Peningkatan aktivitas semakin nyata; potensi erupsi mengancam sekitar pusat erupsi atau dapat terjadi erupsi besar dalam kurun sekitar dua minggu.",
            headline = "Status SIAGA — Siapkan Tas Siaga & Jalur Evakuasi",
            solutionSummary = "Kumpulkan dokumen & barang berharga dalam satu tas siaga, siapkan kendaraan/rute titik kumpul, dan prioritaskan kelompok rentan.",
            solutions = listOf(
                "Kumpulkan dokumen penting (KTP, KK, akta, ijazah) dan barang berharga di satu tas yang sama di dekat pintu agar mudah langsung dibawa sewaktu-waktu.",
                "Siapkan perlengkapan 72 jam: masker N95/medis, kacamata pelindung abu, obat rutin, air minum, pakaian ganti, senter, dan powerbank terisi penuh.",
                "Pastikan kendaraan terisi bahan bakar cukup serta sepakati titik kumpul dan rute keluar bersama seluruh anggota keluarga.",
                "Dahulukan persiapan evakuasi lebih awal bagi lansia, balita, ibu hamil, serta jauhi lembah sungai berhulu puncak saat hujan (potensi lahar dingin)."
            ),
            soundLabel = "Alarm Hi-Lo Terkontrol",
            strobeLabel = "Strobe Oranye Terukur + LED Pelan",
            cadenceLabel = "Alarm Siaga + WA & Email"
        ),
        PvmbgLevelSpec(
            level = 4,
            code = "AWAS",
            label = "Level IV (Awas)",
            officialDescription = "Tingkat tertinggi; erupsi utama sedang berlangsung atau berpotensi besar terjadi dalam waktu dekat (sekitar 24 jam) dan mengancam permukiman.",
            headline = "DARURAT LEVEL IV (AWAS) — EVAKUASI SEGERA!",
            solutionSummary = "Segera menuju titik kumpul di luar zona merah (≤10 km), bawa tas siaga & dokumen penting, bantu lansia/anak.",
            solutions = listOf(
                "Segera tinggalkan zona bahaya (≤10 km / KRB) menuju titik kumpul resmi dengan tenang dan tertib.",
                "Bawa tas siaga yang berisi dokumen penting & obat rutin — jangan menunda untuk membawa barang berat atau perabotan rumah.",
                "Dahulukan lansia, balita, ibu hamil, serta kenakan masker N95/kain basah dan kacamata pelindung debu.",
                "Matikan kompor gas & listrik sebelum keluar rumah, lalu jauhi lembah sungai/jembatan berhulu puncak (jalur awan panas & lahar)."
            ),
            soundLabel = "Sirine Intensitas Maksimal",
            strobeLabel = "Flashlight Merah–Putih 100% + LED SOS",
            cadenceLabel = "Alarm Darurat + SAR ≤10 km + WA/Email"
        )
    )

    fun pvmbgLevelSpec(level: Int): PvmbgLevelSpec {
        val clamped = level.coerceIn(1, 4)
        return allPvmbgLevels().first { it.level == clamped }
    }

    data class OfficialMagmaSnapshot(
        val hazards: List<HazardEvent>,
        val varEntries: List<Triple<String, String, String>>,
        val venEntries: List<Triple<String, String, String>>,
        val vonaEntries: List<Triple<String, String, String>>,
        val eqEntries: List<Triple<String, String, String>>,
        val levelCounts: Map<Int, Int>
    )

    fun loadOfficialSnapshot(context: Context): OfficialMagmaSnapshot {
        val parsed = runCatching {
            val raw = context.assets.open("magma_official_snapshot.json").bufferedReader().use { it.readText() }
            val root = JSONObject(raw)
            val allHazards = mutableListOf<HazardEvent>()
            val counts = mutableMapOf(1 to 0, 2 to 0, 3 to 0, 4 to 0)

            val vols = root.optJSONArray("volcanoes") ?: JSONArray()
            for (i in 0 until vols.length()) {
                val o = vols.getJSONObject(i)
                val lv = o.optInt("level_num", 1).coerceIn(1, 4)
                counts[lv] = (counts[lv] ?: 0) + 1
                allHazards.add(
                    HazardEvent(
                        id = o.optString("id", "vol_$i"),
                        type = "volcano",
                        name = o.optString("name", "Gunung Api"),
                        region = o.optString("region", "Indonesia"),
                        lat = o.optDouble("lat", 0.0),
                        lng = o.optDouble("lng", 0.0),
                        status = o.optString("status", pvmbgLevelSpec(lv).label),
                        krbRadiusKm = o.optDouble("krb_radius_km", 3.0),
                        recommendation = o.optString("recommendation", ""),
                        timeText = o.optString("time", ""),
                        source = "MAGMA Indonesia (PVMBG)",
                        pvmbgLevel = lv
                    )
                )
            }

            val eqs = root.optJSONArray("earthquakes") ?: JSONArray()
            val eqList = mutableListOf<Triple<String, String, String>>()
            for (i in 0 until eqs.length()) {
                val o = eqs.getJSONObject(i)
                val mag = o.optDouble("mag", 5.0)
                val dep = o.optDouble("depth_km", 15.0)
                val lv = o.optInt("pvmbg_level", 2).coerceIn(1, 4)
                val nm = o.optString("name", "Gempa Bumi")
                val reg = o.optString("region", "Indonesia")
                val rec = o.optString("recommendation", "")
                allHazards.add(
                    HazardEvent(
                        id = o.optString("id", "eq_$i"),
                        type = "earthquake",
                        name = nm,
                        region = reg,
                        lat = o.optDouble("lat", 0.0),
                        lng = o.optDouble("lng", 0.0),
                        mag = mag,
                        depthKm = dep,
                        tsunamiPotential = o.optBoolean("tsunami_potential", false),
                        recommendation = rec,
                        timeText = o.optString("time", ""),
                        source = "MAGMA Indonesia (PVMBG)",
                        pvmbgLevel = lv
                    )
                )
                if (eqList.size < 6) {
                    eqList.add(Triple("M ${String.format(Locale.US, "%.1f", mag)} · ${dep.toInt()} km · ${o.optString("time", "")}", nm, rec.ifBlank { o.optString("deskripsi", "") }.take(180)))
                }
            }

            val gms = root.optJSONArray("ground_movements") ?: JSONArray()
            for (i in 0 until gms.length()) {
                val o = gms.getJSONObject(i)
                allHazards.add(
                    HazardEvent(
                        id = o.optString("id", "gm_$i"),
                        type = "ground_movement",
                        name = o.optString("name", "Gerakan Tanah"),
                        region = o.optString("region", "Indonesia"),
                        lat = o.optDouble("lat", 0.0),
                        lng = o.optDouble("lng", 0.0),
                        status = o.optString("susceptibility", "Menengah-Tinggi"),
                        krbRadiusKm = 4.0,
                        recommendation = o.optString("detail", ""),
                        timeText = o.optString("time", ""),
                        source = "MAGMA Indonesia (PVMBG)",
                        pvmbgLevel = 3
                    )
                )
            }

            val varEntries = mutableListOf<Triple<String, String, String>>()
            val varArr = root.optJSONArray("var") ?: JSONArray()
            for (i in 0 until min(8, varArr.length())) {
                val o = varArr.getJSONObject(i)
                val st = o.optInt("status", 1).coerceIn(1, 4)
                varEntries.add(
                    Triple(
                        "Level $st · ${o.optString("tanggal", "")} · ${o.optString("dibuat_oleh", "PVMBG")}",
                        "G. ${o.optString("name", "")} (${o.optString("code", "")})",
                        "Visual: ${o.optString("visual", "-").take(130)} | Kegempaan: ${o.optString("kegempaan", "-").take(100)}"
                    )
                )
            }

            val venEntries = mutableListOf<Triple<String, String, String>>()
            val venArr = root.optJSONArray("ven") ?: JSONArray()
            for (i in 0 until min(6, venArr.length())) {
                val o = venArr.getJSONObject(i)
                venEntries.add(
                    Triple(
                        "${o.optString("local_datetime", "")} ${o.optString("time_zone", "")} · ${o.optString("tingkat_aktivitas", "")}",
                        "Letusan G. ${o.optString("nama_gunung_api", "")} (${o.optString("code_ga", "")})",
                        o.optString("rekomendasi", "Jauhi radius bahaya kawah.").take(170)
                    )
                )
            }

            val vonaEntries = mutableListOf<Triple<String, String, String>>()
            val vonaArr = root.optJSONArray("vona") ?: JSONArray()
            for (i in 0 until min(6, vonaArr.length())) {
                val o = vonaArr.getJSONObject(i)
                vonaEntries.add(
                    Triple(
                        "VONA ${o.optString("cu_code", "GREEN")} · ${o.optString("issued_utc", "")}",
                        "G. ${o.optString("volcano", "")} (${o.optString("noticenumber", "")})",
                        "Kolom Abu: ${o.optString("vch_asl", "-")} · ${o.optString("vas", "").take(130)}"
                    )
                )
            }

            OfficialMagmaSnapshot(allHazards, varEntries, venEntries, vonaEntries, eqList, counts)
        }.getOrNull()

        return parsed ?: OfficialMagmaSnapshot(
            hazards = defaultHazards(),
            varEntries = emptyList(),
            venEntries = emptyList(),
            vonaEntries = emptyList(),
            eqEntries = emptyList(),
            levelCounts = mapOf(1 to 1, 2 to 1, 3 to 2, 4 to 1)
        )
    }

    fun tectonicZones(): List<TectonicZone> = listOf(
        TectonicZone(
            id = "megathrust_sunda",
            name = "Megathrust Selat Sunda – Selatan Jawa",
            rateLabel = "±6–7 cm/thn",
            plateInteraction = "Lempeng Indo-Australia menunjam ke bawah Eurasia",
            mechanism = "Subduksi / Sesar Naik",
            affectedRegions = "Lampung, Banten, Jabar, DIY, Jateng, Jatim",
            hazardPotential = "Gempa kuat M 6,5–8,7 & potensi tsunami pesisir selatan",
            mitigationTip = "Terapkan aturan 20-20-20 di pesisir: guncangan >20 dtk → naik ke elevasi >20 m.",
            coordinates = listOf(-5.6 to 102.5, -6.7 to 104.8, -7.9 to 107.6, -8.8 to 110.5, -9.1 to 113.5)
        ),
        TectonicZone(
            id = "sesar_sumatra",
            name = "Sesar Besar Sumatra (Semangko)",
            rateLabel = "±1–2,5 cm/thn",
            plateInteraction = "Pergerakan geser kanan sepanjang Bukit Barisan",
            mechanism = "Sesar Geser Dangkal",
            affectedRegions = "Aceh, Sumut, Sumbar, Bengkulu, Lampung Barat",
            hazardPotential = "Gempa dangkal merusak (<20 km) & longsor lereng curam",
            mitigationTip = "Perkuat struktur bangunan dan hindari bermukim di kaki tebing curam.",
            coordinates = listOf(5.2 to 95.6, 2.4 to 98.4, -0.4 to 100.4, -3.2 to 102.2, -5.8 to 105.0)
        ),
        TectonicZone(
            id = "sesar_jawa",
            name = "Sesar Darat Jawa (Cimandiri – Lembang – Opak)",
            rateLabel = "±0,3–0,6 cm/thn",
            plateInteraction = "Akumulasi tegangan kerak darat Jawa",
            mechanism = "Sesar Geser / Naik",
            affectedRegions = "Sukabumi, Cianjur, Bandung, Bantul, Yogyakarta",
            hazardPotential = "Guncangan lokal VI–VIII MMI pada tanah lunak",
            mitigationTip = "Tambatkan lemari berat ke dinding dan kenali ruang terbuka <300 m.",
            coordinates = listOf(-7.0 to 106.5, -6.82 to 107.6, -7.88 to 110.42)
        ),
        TectonicZone(
            id = "sesar_palu_koro",
            name = "Sesar Aktif Palu-Koro & Matano",
            rateLabel = "±3–4 cm/thn",
            plateInteraction = "Pertemuan Eurasia, Indo-Australia & Laut Filipina",
            mechanism = "Sesar Geser Cepat",
            affectedRegions = "Palu, Donggala, Sigi, Sulawesi Tengah",
            hazardPotential = "Gempa dangkal, tsunami teluk & risiko likuifaksi",
            mitigationTip = "Waspadai tanah mencair/ambles; segera tuju tanah keras yang lebih tinggi.",
            coordinates = listOf(0.2 to 119.7, -0.85 to 119.86, -2.1 to 120.4, -2.6 to 121.3)
        ),
        TectonicZone(
            id = "busur_banda_papua",
            name = "Busur Laut Banda & Sesar Yapen – Sorong",
            rateLabel = "±7–10 cm/thn",
            plateInteraction = "Tumbukan Lempeng Indo-Australia, Pasifik & Mikro-Banda",
            mechanism = "Subduksi & Sesar Geser",
            affectedRegions = "Maluku, Ambon, Banda, Sorong, Biak, Jayapura",
            hazardPotential = "Gempa menengah–dalam & potensi tsunami kepulauan",
            mitigationTip = "Kenali bukit evakuasi terdekat di tiap pulau & siapkan tas siaga 72 jam.",
            coordinates = listOf(-6.5 to 127.0, -5.2 to 130.0, -2.1 to 134.0, -1.9 to 136.5, -2.5 to 140.7)
        ),
        TectonicZone(
            id = "subduksi_sangihe_halmahera",
            name = "Subduksi Ganda Laut Maluku (Sangihe – Halmahera)",
            rateLabel = "±5–8 cm/thn",
            plateInteraction = "Tumbukan ganda busur Sangihe & Halmahera (Lempeng Laut Maluku)",
            mechanism = "Subduksi Ganda Aktif",
            affectedRegions = "Sulawesi Utara, Manado, Ternate, Halmahera, Sangihe",
            hazardPotential = "Gempa tektonik kuat & aktivitas gunung api busur kepulauan",
            mitigationTip = "Pantau peringatan dini tsunami pesisir & status KRB gunung api kepulauan.",
            coordinates = listOf(3.6 to 125.5, 1.5 to 126.1, 0.4 to 126.8, 1.8 to 127.8)
        )
    )

    fun defaultHazards(): List<HazardEvent> = listOf(
        HazardEvent(
            id = "demo_eq_selat_sunda",
            type = "earthquake",
            name = "Selat Sunda - Pesisir Lampung & Banten",
            region = "Lampung / Banten",
            lat = -5.88,
            lng = 105.32,
            mag = 6.4,
            depthKm = 18.0,
            tsunamiPotential = true,
            recommendation = "Waspada guncangan kuat & potensi gelombang pesisir. Jika di pantai dan guncangan >20 detik, segera menuju dataran tinggi.",
            timeText = "Pembaruan Terkini",
            pvmbgLevel = 4
        ),
        HazardEvent(
            id = "demo_vol_lewotobi",
            type = "volcano",
            name = "Gunung Lewotobi Laki-laki",
            region = "Nusa Tenggara Timur",
            lat = -8.542,
            lng = 122.775,
            status = "Level IV (Awas) · VONA RED",
            krbRadiusKm = 7.0,
            recommendation = "Kosongkan radius 7 km dari pusat erupsi dan gunakan masker N95 saat hujan abu.",
            timeText = "Level IV · Awas",
            pvmbgLevel = 4
        ),
        HazardEvent(
            id = "demo_vol_krakatau",
            type = "volcano",
            name = "Gunung Anak Krakatau",
            region = "Lampung (Selat Sunda)",
            lat = -6.102,
            lng = 105.423,
            status = "Level III (Siaga) · VONA ORANGE",
            krbRadiusKm = 5.0,
            recommendation = "Tidak mendekati tubuh gunung dalam radius 5 km. Waspada hujan abu ke arah Timur Laut.",
            timeText = "Level III · Siaga",
            pvmbgLevel = 3
        ),
        HazardEvent(
            id = "demo_vol_merapi",
            type = "volcano",
            name = "Gunung Merapi",
            region = "DI Yogyakarta / Jawa Tengah",
            lat = -7.541,
            lng = 110.446,
            status = "Level III (Siaga) · VONA ORANGE",
            krbRadiusKm = 7.0,
            recommendation = "Waspada awan panas guguran & lahar hujan pada sungai berhulu puncak.",
            timeText = "Level III · Siaga",
            pvmbgLevel = 3
        ),
        HazardEvent(
            id = "demo_vol_lokon",
            type = "volcano",
            name = "Gunung Lokon / Ruang",
            region = "Sulawesi Utara",
            lat = 1.358,
            lng = 124.792,
            status = "Level II (Waspada) · VONA YELLOW",
            krbRadiusKm = 3.0,
            recommendation = "Mulai ada peningkatan aktivitas; tidak mendekati kawah radius 3 km dan siapkan masker.",
            timeText = "Level II · Waspada",
            pvmbgLevel = 2
        ),
        HazardEvent(
            id = "demo_vol_agung",
            type = "volcano",
            name = "Gunung Agung",
            region = "Karangasem, Bali",
            lat = -8.342,
            lng = 115.508,
            status = "Level I (Normal) · Stabil",
            krbRadiusKm = 1.5,
            recommendation = "Aktivitas vulkanik stabil tanpa perubahan signifikan. Masyarakat dapat beraktivitas dengan tenang.",
            timeText = "Level I · Normal",
            pvmbgLevel = 1
        ),
        HazardEvent(
            id = "demo_eq_yogyakarta",
            type = "earthquake",
            name = "Selatan Yogyakarta - Pacitan",
            region = "DI Yogyakarta / Jawa Timur",
            lat = -8.35,
            lng = 110.42,
            mag = 5.6,
            depthKm = 22.0,
            tsunamiPotential = false,
            recommendation = "Periksa struktur bangunan dan hindari lereng rawan longsor saat gempa susulan.",
            timeText = "2 jam lalu",
            pvmbgLevel = 3
        ),
        HazardEvent(
            id = "demo_gm_lampung",
            type = "ground_movement",
            name = "Zona Lereng Liwa - Tanggamus",
            region = "Lampung",
            lat = -5.12,
            lng = 104.58,
            status = "Kerentanan Tinggi",
            krbRadiusKm = 4.5,
            recommendation = "Hindari lereng terjal saat hujan deras atau pasca gempa dangkal.",
            timeText = "Gerakan Tanah",
            pvmbgLevel = 3
        ),
        HazardEvent(
            id = "demo_tsu_sunda",
            type = "tsunami",
            name = "Zona Pesisir Selat Sunda",
            region = "Lampung Selatan / Banten",
            lat = -5.78,
            lng = 105.55,
            status = "Siaga Pesisir",
            tsunamiPotential = true,
            recommendation = "Siapkan jalur evakuasi pesisir menuju perbukitan/elevasi >20 m mdpl.",
            timeText = "Pemantauan Pesisir",
            pvmbgLevel = 3
        )
    )

    fun haversineKm(lat1: Double, lng1: Double, lat2: Double, lng2: Double): Double {
        val r = 6371.0
        val dLat = Math.toRadians(lat2 - lat1)
        val dLng = Math.toRadians(lng2 - lng1)
        val a = sin(dLat / 2).pow(2) +
            cos(Math.toRadians(lat1)) * cos(Math.toRadians(lat2)) * sin(dLng / 2).pow(2)
        return 2 * r * asin(min(1.0, sqrt(a)))
    }

    fun destinationPoint(lat: Double, lng: Double, bearingDeg: Double, distKm: Double): Pair<Double, Double> {
        val r = 6371.0
        val delta = distKm / r
        val theta = Math.toRadians(bearingDeg)
        val phi1 = Math.toRadians(lat)
        val lam1 = Math.toRadians(lng)
        val phi2 = asin(sin(phi1) * cos(delta) + cos(phi1) * sin(delta) * cos(theta))
        val lam2 = lam1 + atan2(sin(theta) * sin(delta) * cos(phi1), cos(delta) - sin(phi1) * sin(phi2))
        return Pair(Math.toDegrees(phi2), Math.toDegrees(lam2))
    }

    fun estimateMmi(mag: Double, epiDistKm: Double, depthKm: Double): Double {
        val hypo = sqrt(max(1.0, epiDistKm.pow(2) + max(5.0, depthKm).pow(2)))
        val raw = 1.5 * mag - 3.5 * log10(hypo) + 3.0
        return (max(1.0, min(10.0, raw)) * 10.0).roundToInt() / 10.0
    }

    fun radiusForMmi(mag: Double, depthKm: Double, targetMmi: Double): Double {
        val exp = (1.5 * mag + 3.0 - targetMmi) / 3.5
        val hypo = 10.0.pow(exp)
        val sq = hypo.pow(2) - max(5.0, depthKm).pow(2)
        if (sq <= 0.0) return 0.0
        return (min(450.0, sqrt(sq)) * 10.0).roundToInt() / 10.0
    }

    fun formatDistance(km: Double): String {
        return if (km < 1.0) {
            val m = max(50, ((km * 1000.0) / 10.0).roundToInt() * 10)
            "$m m"
        } else {
            String.format(idLocale, "%.2f km", km)
        }
    }

    private fun httpGet(urlStr: String, timeoutMs: Int = 5000): String? {
        return runCatching {
            val conn = (URL(urlStr).openConnection() as HttpURLConnection).apply {
                requestMethod = "GET"
                connectTimeout = timeoutMs
                readTimeout = timeoutMs
                setRequestProperty("User-Agent", "GEO-SIGAP-GEOSIGAP-Mobile/2.0")
            }
            if (conn.responseCode in 200..299) {
                BufferedReader(InputStreamReader(conn.inputStream)).use { it.readText() }
            } else {
                null
            }
        }.getOrNull()
    }

    private fun stripHtml(raw: String): String {
        return raw
            .replace(Regex("<[^>]+>"), " ")
            .replace("&ndash;", "–")
            .replace("&nbsp;", " ")
            .replace("&amp;", "&")
            .replace("&deg;", "°")
            .replace("&quot;", "\"")
            .replace(Regex("\\s+"), " ")
            .trim()
    }

    fun buildSnapshotHubState(snapshot: OfficialMagmaSnapshot): LiveMagmaHubState {
        val vols = snapshot.hazards
            .filter { it.type == "volcano" }
            .sortedWith(compareByDescending<HazardEvent> { it.pvmbgLevel }.thenBy { it.name })
            .map { h ->
                VolcanoLiveReport(
                    code = h.id,
                    name = h.name,
                    region = h.region,
                    elevation = 0,
                    level = h.pvmbgLevel.coerceIn(1, 4),
                    lat = h.lat,
                    lng = h.lng,
                    krbRadiusKm = h.krbRadiusKm,
                    dateText = h.timeText.ifBlank { "Data PVMBG" },
                    observer = "PVMBG Badan Geologi",
                    visual = h.status.ifBlank { pvmbgLevelSpec(h.pvmbgLevel).officialDescription },
                    seismic = "Terpantau pos pengamatan gunung api PVMBG.",
                    recommendation = h.recommendation.ifBlank { pvmbgLevelSpec(h.pvmbgLevel).solutionSummary },
                    photoUrl = ""
                )
            }
        return LiveMagmaHubState(
            isLive = false,
            connectionLabel = "Data Resmi PVMBG (Menghubungkan Live Server...)",
            fetchedAt = "",
            liveModulesCount = 0,
            volcanoes = vols,
            venEntries = snapshot.venEntries,
            vonaEntries = snapshot.vonaEntries,
            eqEntries = snapshot.eqEntries,
            gmEntries = emptyList(),
            prEntries = emptyList(),
            myLocationSummary = "",
            levelCounts = snapshot.levelCounts
        )
    }

    suspend fun fetchLiveMagmaHub(
        serverUrl: String,
        lat: Double,
        lng: Double
    ): Pair<List<HazardEvent>?, LiveMagmaHubState?> = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext Pair(null, null)

        val dataRaw = httpGet("$base/api/data.php?type=all", 7000)
        val hubRaw = httpGet("$base/api/magma_hub.php?lat=$lat&lng=$lng", 9000)
        if (dataRaw == null && hubRaw == null) return@withContext Pair(null, null)

        val hazardsList = mutableListOf<HazardEvent>()
        val volRegionByCode = mutableMapOf<String, String>()
        val volKrbByCode = mutableMapOf<String, Double>()
        val counts = mutableMapOf(1 to 0, 2 to 0, 3 to 0, 4 to 0)

        if (dataRaw != null) {
            runCatching {
                val root = JSONObject(dataRaw)
                val hz = root.optJSONObject("hazards")
                if (hz != null) {
                    listOf("volcano", "earthquake", "ground_movement", "tsunami").forEach { type ->
                        val arr = hz.optJSONArray(type) ?: JSONArray()
                        for (i in 0 until arr.length()) {
                            val o = arr.getJSONObject(i)
                            val lv = o.optInt("pvmbg_level", o.optInt("level_num", 1)).coerceIn(1, 4)
                            val id = o.optString("id", "${type}_$i")
                            val reg = o.optString("region", "Indonesia")
                            val krb = o.optDouble("krb_radius_km", o.optDouble("impact_radius_km", 4.0))
                            if (type == "volcano") {
                                volRegionByCode[id.uppercase(Locale.US)] = reg
                                volKrbByCode[id.uppercase(Locale.US)] = krb
                                counts[lv] = (counts[lv] ?: 0) + 1
                            }
                            hazardsList.add(
                                HazardEvent(
                                    id = id,
                                    type = type,
                                    name = o.optString("name", "Kejadian Geologi"),
                                    region = reg,
                                    lat = o.optDouble("lat", -5.4292),
                                    lng = o.optDouble("lng", 105.2610),
                                    mag = o.optDouble("mag", 0.0),
                                    depthKm = o.optDouble("depth_km", 15.0),
                                    status = o.optString("status", o.optString("susceptibility", "")),
                                    krbRadiusKm = krb,
                                    tsunamiPotential = o.optBoolean("tsunami_potential", false),
                                    recommendation = stripHtml(o.optString("recommendation", o.optString("detail", ""))),
                                    timeText = o.optString("time", ""),
                                    source = o.optString("source", "MAGMA API v2 (LIVE)"),
                                    pvmbgLevel = lv
                                )
                            )
                        }
                    }
                }
            }
        }

        val hubState = if (hubRaw != null) {
            runCatching {
                val root = JSONObject(hubRaw)
                val mods = root.optJSONObject("modules") ?: JSONObject()
                val liveCount = root.optInt("live_modules_count", 0)
                val fetchedAt = root.optString("fetched_at", "")
                val isLive = liveCount > 0

                val volcanoes = mutableListOf<VolcanoLiveReport>()
                val varItems = mods.optJSONObject("var")?.optJSONArray("items") ?: JSONArray()
                val hubCounts = mutableMapOf(1 to 0, 2 to 0, 3 to 0, 4 to 0)
                for (i in 0 until varItems.length()) {
                    val it = varItems.getJSONObject(i)
                    val ga = it.optJSONObject("gunung_api")
                    val lap = it.optJSONObject("laporan_terakhir")
                    val code = ga?.optString("code", "")?.ifBlank { it.optString("code", "GA$i") } ?: it.optString("code", "GA$i")
                    val rawName = ga?.optString("nama", "")?.ifBlank { it.optString("name", "Gunung Api") } ?: it.optString("name", "Gunung Api")
                    val displayName = if (rawName.startsWith("G.", ignoreCase = true) || rawName.startsWith("Gunung", ignoreCase = true)) rawName else "G. $rawName"
                    val lv = (ga?.optInt("status", it.optInt("status", 1)) ?: it.optInt("status", 1)).coerceIn(1, 4)
                    hubCounts[lv] = (hubCounts[lv] ?: 0) + 1
                    val elev = (ga?.optDouble("elevation", it.optDouble("elevation", 0.0)) ?: it.optDouble("elevation", 0.0)).roundToInt()
                    val ko = ga?.optJSONObject("koordinat")
                    val vLat = ko?.optDouble("latitude", it.optDouble("latitude", 0.0)) ?: it.optDouble("latitude", 0.0)
                    val vLng = ko?.optDouble("longitude", it.optDouble("longitude", 0.0)) ?: it.optDouble("longitude", 0.0)

                    val visObj = lap?.optJSONObject("visual")
                    val visualDesc = stripHtml(visObj?.optString("deskripsi", "")?.ifBlank { it.optString("visual", "") } ?: it.optString("visual", ""))
                    val photoUrl = visObj?.optString("foto", "") ?: ""

                    val gempaObj = lap?.optJSONObject("gempa")
                    val gempaDescAny = gempaObj?.opt("deskripsi")
                    val seismicText = when (gempaDescAny) {
                        is JSONArray -> (0 until gempaDescAny.length()).joinToString(" • ") { idx -> stripHtml(gempaDescAny.optString(idx, "")) }
                        is String -> stripHtml(gempaDescAny)
                        else -> stripHtml(it.optString("kegempaan", ""))
                    }.ifBlank { "Data kegempaan terekam di Pos Pengamatan PVMBG." }

                    val recAny = lap?.opt("rekomendasi")
                    val recText = when (recAny) {
                        is JSONArray -> (0 until recAny.length()).joinToString("\n") { idx -> stripHtml(recAny.optString(idx, "")) }
                        is String -> stripHtml(recAny)
                        else -> stripHtml(it.optString("rekomendasi", ""))
                    }.ifBlank { pvmbgLevelSpec(lv).solutionSummary }

                    val regFromDesc = ga?.optString("deskripsi", "") ?: ""
                    val region = volRegionByCode[code.uppercase(Locale.US)]
                        ?: Regex("Kab/Kota\\s+([^,]+,\\s*[^\\s]+(?:\\s+[^\\s]+)?)(?:\\s+dengan)?").find(regFromDesc)?.groupValues?.getOrNull(1)
                        ?: "Indonesia"

                    volcanoes.add(
                        VolcanoLiveReport(
                            code = code,
                            name = displayName,
                            region = region,
                            elevation = elev,
                            level = lv,
                            lat = vLat,
                            lng = vLng,
                            krbRadiusKm = volKrbByCode[code.uppercase(Locale.US)] ?: (if (lv >= 4) 7.0 else if (lv == 3) 5.0 else if (lv == 2) 3.0 else 1.5),
                            dateText = lap?.optString("tanggal", "")?.ifBlank { it.optString("tanggal", "") } ?: "",
                            observer = lap?.optString("dibuat_oleh", "PVMBG")?.ifBlank { "PVMBG" } ?: "PVMBG",
                            visual = visualDesc.ifBlank { pvmbgLevelSpec(lv).officialDescription },
                            seismic = seismicText,
                            recommendation = recText,
                            photoUrl = photoUrl
                        )
                    )
                }
                volcanoes.sortWith(compareByDescending<VolcanoLiveReport> { it.level }.thenBy { it.name })

                val venList = mutableListOf<Triple<String, String, String>>()
                val venItems = mods.optJSONObject("ven")?.optJSONArray("items") ?: JSONArray()
                for (i in 0 until min(10, venItems.length())) {
                    val o = venItems.getJSONObject(i)
                    venList.add(
                        Triple(
                            "${o.optString("local_datetime", "")} ${o.optString("time_zone", "")} · ${o.optString("tingkat_aktivitas", "")}",
                            "Letusan G. ${o.optString("nama_gunung_api", "-")} (${o.optString("code_ga", "")})",
                            stripHtml(o.optString("rekomendasi", "Jauhi radius bahaya kawah dan gunakan masker.")).take(210)
                        )
                    )
                }

                val vonaList = mutableListOf<Triple<String, String, String>>()
                val vonaItems = mods.optJSONObject("vona")?.optJSONArray("items") ?: JSONArray()
                for (i in 0 until min(10, vonaItems.length())) {
                    val o = vonaItems.getJSONObject(i)
                    val vchNum = o.optInt("vch_asl", 0)
                    val vchStr = if (vchNum > 0) "$vchNum m ASL" else o.optString("vch_other", "Terpantau")
                    vonaList.add(
                        Triple(
                            "Kode Abu ${o.optString("cu_code", "GREEN")} · ${o.optString("issued", o.optString("issued_utc", ""))}",
                            "G. ${o.optString("volcano", "-")} (${o.optString("noticenumber", "")})",
                            "Kolom Abu: $vchStr · ${stripHtml(o.optString("vas", "")).take(170)}"
                        )
                    )
                }

                val eqList = mutableListOf<Triple<String, String, String>>()
                val eqItems = mods.optJSONObject("earthquake")?.optJSONArray("items") ?: JSONArray()
                for (i in 0 until min(10, eqItems.length())) {
                    val o = eqItems.getJSONObject(i)
                    val mag = o.optDouble("magnitude", o.optDouble("mag", 0.0))
                    val dep = o.optDouble("kedalaman", o.optDouble("depth_km", 0.0)).roundToInt()
                    eqList.add(
                        Triple(
                            "M ${String.format(Locale.US, "%.1f", mag)} · $dep km · ${o.optString("local_datetime", o.optString("time", ""))}",
                            o.optString("judul", o.optString("lokasi", "Kajian Gempa PVMBG")),
                            stripHtml(o.optString("rekomendasi", o.optString("deskripsi", ""))).take(210)
                        )
                    )
                }

                val gmList = mutableListOf<Triple<String, String, String>>()
                val gmItems = mods.optJSONObject("ground_movement")?.optJSONArray("items") ?: JSONArray()
                for (i in 0 until min(10, gmItems.length())) {
                    val o = gmItems.getJSONObject(i)
                    gmList.add(
                        Triple(
                            "${o.optString("kabupaten_kota", "")}, ${o.optString("provinsi", "")} · ${o.optString("local_datetime", "")}",
                            o.optString("judul", "Tanggapan Gerakan Tanah"),
                            stripHtml(o.optString("deskripsi", "")).take(210)
                        )
                    )
                }

                val prList = mutableListOf<Triple<String, String, String>>()
                val prItems = mods.optJSONObject("press_release")?.optJSONArray("items") ?: JSONArray()
                for (i in 0 until min(8, prItems.length())) {
                    val o = prItems.getJSONObject(i)
                    prList.add(
                        Triple(
                            "${o.optString("date", "").take(10)} · ${o.optString("author", "PVMBG")}",
                            o.optString("title", "Laporan Khusus PVMBG"),
                            o.optString("letter_number", "Rilis Resmi Badan Geologi ESDM")
                        )
                    )
                }

                val myLocData = root.optJSONObject("my_location")?.optJSONObject("data")
                val myLocSummary = if (myLocData != null) {
                    val kab = myLocData.optString("kab_kota", "")
                    val prov = myLocData.optString("provinsi", "")
                    val vol = myLocData.optJSONObject("volcano")?.optString("namobj", "")
                    val gm = myLocData.optJSONObject("ground_movement")?.optString("unsur", "Rendah") ?: "Rendah"
                    val volTxt = if (!vol.isNullOrBlank()) "Zona KRB $vol" else "Di luar zona kawah langsung"
                    "$kab, $prov · $volTxt · Gerakan Tanah: $gm"
                } else ""

                val finalCounts = if (volcanoes.isNotEmpty()) hubCounts else counts
                LiveMagmaHubState(
                    isLive = isLive,
                    connectionLabel = if (isLive) "LIVE MAGMA API v2 ($liveCount/6 Modul · $fetchedAt)" else "Data Resmi PVMBG ($fetchedAt)",
                    fetchedAt = fetchedAt,
                    liveModulesCount = liveCount,
                    volcanoes = volcanoes,
                    venEntries = venList,
                    vonaEntries = vonaList,
                    eqEntries = eqList,
                    gmEntries = gmList,
                    prEntries = prList,
                    myLocationSummary = myLocSummary,
                    levelCounts = finalCounts
                )
            }.getOrNull()
        } else null

        Pair(if (hazardsList.isNotEmpty()) hazardsList else null, hubState)
    }

    suspend fun fetchSecurityAudit(serverUrl: String): SecurityAuditState? = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext null
        val raw = httpGet("$base/api/security_audit.php", 5000) ?: return@withContext null
        runCatching {
            val root = JSONObject(raw)
            val a = root.optJSONObject("audit") ?: return@runCatching null
            val magma = a.optJSONObject("magma") ?: JSONObject()
            val ch = a.optJSONObject("channels") ?: JSONObject()
            val nda = a.optJSONObject("nda_compliance") ?: JSONObject()
            SecurityAuditState(
                loaded = true,
                model = a.optString("model", "Zero-Client-Secret BFF Proxy + AES-256-GCM Server Vault"),
                cipher = a.optString("cipher", "AES-256-GCM"),
                masterKeySource = a.optString("master_key_source", "External File / ENV"),
                clientExposure = a.optString("client_secret_exposure", "0 Secret di APK"),
                appIdMasked = magma.optString("app_id_masked", "-"),
                secretStored = magma.optBoolean("secret_key_stored", false),
                loginPolicy = magma.optString("login_policy", "1x Login / 1 Jam / 1 Kredensial"),
                bearerValid = magma.optBoolean("bearer_token_valid", false),
                tokenExpiredAt = magma.optString("token_expired_at", "-").ifBlank { magma.optString("last_login_note", "-") },
                cooldownSec = magma.optInt("cooldown_remaining_sec", 0),
                waReady = ch.optBoolean("whatsapp_fonnte_ready", false),
                emailReady = ch.optBoolean("email_smtp_ready", false),
                ndaPurgeRule = nda.optString("pasal_7_purge", "NDA Pasal 7 Ready")
            )
        }.getOrNull()
    }

    suspend fun fetchServerHazards(serverUrl: String): List<HazardEvent>? = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext null
        val raw = httpGet("$base/api/data.php?type=all", 4000) ?: return@withContext null
        runCatching {
            val root = JSONObject(raw)
            val hz = root.optJSONObject("hazards") ?: return@runCatching null
            val list = mutableListOf<HazardEvent>()
            listOf("earthquake", "volcano", "ground_movement", "tsunami").forEach { type ->
                val arr = hz.optJSONArray(type) ?: JSONArray()
                for (i in 0 until arr.length()) {
                    val o = arr.getJSONObject(i)
                    list.add(
                        HazardEvent(
                            id = o.optString("id", "${type}_$i"),
                            type = type,
                            name = o.optString("name", "Kejadian Geologi"),
                            region = o.optString("region", "Indonesia"),
                            lat = o.optDouble("lat", -5.4292),
                            lng = o.optDouble("lng", 105.2610),
                            mag = o.optDouble("mag", 0.0),
                            depthKm = o.optDouble("depth_km", 15.0),
                            status = o.optString("status", o.optString("susceptibility", "")),
                            krbRadiusKm = o.optDouble("krb_radius_km", o.optDouble("impact_radius_km", 4.0)),
                            tsunamiPotential = o.optBoolean("tsunami_potential", false),
                            recommendation = o.optString("recommendation", o.optString("detail", "")),
                            timeText = o.optString("time", ""),
                            source = o.optString("source", "MAGMA API v2"),
                            pvmbgLevel = o.optInt("pvmbg_level", o.optInt("level_num", 2))
                        )
                    )
                }
            }
            if (list.isEmpty()) null else list
        }.getOrNull()
    }

    suspend fun reverseGeocode(lat: Double, lng: Double): String = withContext(Dispatchers.IO) {
        val raw = httpGet("https://photon.komoot.io/reverse?lat=$lat&lon=$lng", 3000)
        if (raw != null) {
            runCatching {
                val props = JSONObject(raw)
                    .getJSONArray("features")
                    .getJSONObject(0)
                    .getJSONObject("properties")
                val parts = listOf(
                    props.optString("name", ""),
                    props.optString("district", props.optString("city", props.optString("county", ""))),
                    props.optString("state", "")
                ).filter { it.isNotBlank() }.distinct()
                if (parts.isNotEmpty()) return@withContext parts.joinToString(", ")
            }
        }
        String.format(Locale.US, "Lokasi %.4f, %.4f", lat, lng)
    }

    suspend fun computeEmergencyPlan(
        userLat: Double,
        userLng: Double,
        hazard: HazardEvent,
        condition: String = "dalam_gedung"
    ): EmergencyAlertPayload = withContext(Dispatchers.IO) {
        val effectiveMag = if (hazard.type == "earthquake" && hazard.mag > 0) hazard.mag else 6.0
        val effectiveDepth = if (hazard.depthKm > 0) hazard.depthKm else 15.0
        val distEpi = (haversineKm(userLat, userLng, hazard.lat, hazard.lng) * 10.0).roundToInt() / 10.0
        val mmi = estimateMmi(effectiveMag, distEpi, effectiveDepth)
        val severeKm = max(5.0, radiusForMmi(effectiveMag, effectiveDepth, 6.0))
        val modKm = max(severeKm + 12.0, radiusForMmi(effectiveMag, effectiveDepth, 4.5))
        val safeEvalKm = max(modKm + 15.0, radiusForMmi(effectiveMag, effectiveDepth, 3.5))
        val tsunamiRisk = hazard.type == "tsunami" || hazard.tsunamiPotential || (effectiveMag >= 6.5 && effectiveDepth <= 70.0)

        val localClearM = when {
            tsunamiRisk && condition == "pesisir" -> 500
            hazard.type == "volcano" -> 500
            condition == "lereng_gunung" || hazard.type == "ground_movement" -> 400
            mmi >= 5.5 -> 300
            else -> 150
        }

        val riskLevel = when {
            (tsunamiRisk && condition == "pesisir") || mmi >= 6.0 -> "KRITIS"
            mmi >= 4.5 || hazard.type == "volcano" -> "TINGGI"
            mmi >= 3.5 -> "SEDANG"
            else -> "RENDAH"
        }

        val pois = fetchNearbySafePlaces(userLat, userLng)
        val primary = pois.firstOrNull { it.kind == "ruang_terbuka" || it.kind == "titik_kumpul" } ?: pois.first()
        val backup = pois.firstOrNull { it.name != primary.name && (it.kind == "ruang_terbuka" || it.kind == "titik_kumpul") }
        val hospital = pois.firstOrNull { it.kind == "faskes" }

        val routeResult = fetchWalkingRoute(userLat, userLng, primary.lat, primary.lng)
        val rain24 = fetchRainfall24h(userLat, userLng)

        val cascading = mutableListOf<String>()
        if (tsunamiRisk && (condition == "pesisir" || distEpi <= 120.0)) {
            cascading.add("Potensi Gelombang Pesisir / Tsunami (${if (condition == "pesisir") "KRITIS" else "WASPADA"}): Prioritas menjauh dari bibir pantai menuju dataran tinggi.")
        }
        if ((mmi >= 4.5 || condition == "lereng_gunung" || hazard.type == "ground_movement") && rain24 >= 8.0) {
            cascading.add("Potensi Longsor Susulan (TINGGI): Curah hujan 24 jam ${String.format(Locale.US, "%.1f", rain24)} mm di area berisiko.")
        }

        val hazardTitle = when (hazard.type) {
            "volcano" -> "GUNUNG BERAPI"
            "ground_movement" -> "GERAKAN TANAH"
            "tsunami" -> "TSUNAMI / PESISIR"
            else -> "GEMPA BUMI"
        }

        val actionSteps = listOf(
            when (condition) {
                "pesisir" -> "1. Jika di pesisir dan guncangan kuat >20 detik, segera menuju dataran tinggi (>20 m mdpl) tanpa menunggu lanjutan."
                "lereng_gunung" -> "1. Menjauh minimal $localClearM m dari tebing curam, lereng retak, dan alur sungai berhulu gunung."
                "ruang_terbuka" -> "1. Tetap di ruang terbuka menjauhi tiang listrik, pohon tinggi, dan fasad bangunan."
                else -> "1. Saat guncangan terasa: DROP, COVER, HOLD ON (merunduk di bawah meja kokoh, lindungi kepala & leher, jauhi kaca, jangan pakai lift)."
            },
            "2. Setelah guncangan reda, bergerak menuju ${primary.name} (${formatDistance(routeResult.distanceKm)}, ±${routeResult.durationMin} mnt jalan kaki) melalui rute aman.",
            "3. Pantau informasi resmi PVMBG/MAGMA ESDM dan waspadai gempa susulan atau bahaya ikutan."
        )

        val gmapsUrl = String.format(
            Locale.US,
            "https://www.google.com/maps/dir/?api=1&origin=%.5f,%.5f&destination=%.5f,%.5f&travelmode=walking",
            userLat, userLng, primary.lat, primary.lng
        )

        val timeNow = SimpleDateFormat("dd MMM yyyy, HH:mm", idLocale).format(Date()) + " WIB"
        val fullMsg = buildString {
            appendLine("🚨 PERINGATAN DARURAT GEO-SIGAP AI · $hazardTitle")
            appendLine()
            appendLine("📌 1. INFORMASI DASAR KEJADIAN")
            appendLine("• Lokasi: ${hazard.name} (${hazard.region})")
            if (hazard.type == "earthquake") {
                appendLine("• Parameter: M ${String.format(Locale.US, "%.1f", effectiveMag)} · Kedalaman ${effectiveDepth.toInt()} km · $timeNow")
            } else {
                appendLine("• Status: ${hazard.status.ifBlank { "Siaga" }} · $timeNow")
            }
            appendLine("• Status Pesisir: ${if (tsunamiRisk) "BERPOTENSI TSUNAMI / GELOMBANG PESISIR" else "Tidak terindikasi pemicu tsunami utama"}")
            appendLine()
            appendLine("📍 2. ANALISIS LOKASI ANDA SAAT INI (${String.format(Locale.US, "%.4f, %.4f", userLat, userLng)})")
            appendLine("• Jarak dari Sumber Bencana: $distEpi km · Estimasi Dampak: $mmi MMI")
            appendLine("• Tingkat Risiko Lokasi: $riskLevel")
            appendLine("• Radius Dampak: Kuat ≤ ${severeKm.toInt()} km · Waspada ≤ ${modKm.toInt()} km · Aman > ${safeEvalKm.toInt()} km")
            appendLine("• Jarak Menjauh Disarankan: Menjauh minimal $localClearM m dari bangunan tinggi/kaca/lereng/pantai menuju ruang terbuka.")
            appendLine()
            appendLine("🧭 3. LOKASI AMAN DISARANKAN DI SEKITAR ANDA")
            appendLine("1. Prioritas Utama: ${primary.name} (${formatDistance(routeResult.distanceKm)} · ±${routeResult.durationMin} mnt jalan kaki)")
            backup?.let { appendLine("2. Alternatif Titik Kumpul: ${it.name} (${formatDistance(it.distanceKm)})") }
            hospital?.let { appendLine("3. Faskes Darurat Terdekat: ${it.name} (${formatDistance(it.distanceKm)})") }
            if (cascading.isNotEmpty()) {
                appendLine()
                appendLine("⚠️ 4. WASPADA RISIKO BERANTAI")
                cascading.forEach { appendLine("• $it") }
            }
            appendLine()
            appendLine("🛡️ HIMBAUAN & SOLUSI SEGERA")
            actionSteps.forEach { appendLine(it) }
        }

        val spoken = "Peringatan darurat Geo Sigap AI. Terdeteksi $hazardTitle di ${hazard.name}. " +
            "Risiko lokasi Anda $riskLevel. Segera lindungi diri, menjauh minimal $localClearM meter, lalu menuju ${primary.name} berjarak ${formatDistance(routeResult.distanceKm)}."

        EmergencyAlertPayload(
            eventId = hazard.id,
            title = hazardTitle,
            place = hazard.name,
            magnitude = effectiveMag,
            depthKm = effectiveDepth,
            tsunamiPotential = tsunamiRisk,
            quakeLat = hazard.lat,
            quakeLng = hazard.lng,
            userLat = userLat,
            userLng = userLng,
            distanceToEpicenterKm = distEpi,
            mmiAtUser = mmi,
            riskLevel = riskLevel,
            severeRadiusKm = severeKm,
            moderateRadiusKm = modKm,
            safeEvalRadiusKm = safeEvalKm,
            localClearMeters = localClearM,
            primarySafePlace = primary,
            backupSafePlace = backup,
            nearestHospital = hospital,
            routeDistanceKm = routeResult.distanceKm,
            routeDurationMin = routeResult.durationMin,
            routeSource = routeResult.source,
            googleMapsUrl = gmapsUrl,
            cascadingWarnings = cascading,
            actionSteps = actionSteps,
            fullMessageText = fullMsg,
            spokenScript = spoken,
            routeSteps = routeResult.steps,
            routeCoordinates = routeResult.coordinates,
            pvmbgLevel = hazard.pvmbgLevel.coerceIn(1, 4)
        )
    }

    private fun httpPostJson(urlStr: String, body: JSONObject, timeoutMs: Int = 7000): JSONObject? {
        return runCatching {
            val conn = (URL(urlStr).openConnection() as HttpURLConnection).apply {
                requestMethod = "POST"
                connectTimeout = timeoutMs
                readTimeout = timeoutMs
                doOutput = true
                setRequestProperty("Content-Type", "application/json; charset=UTF-8")
                setRequestProperty("User-Agent", "GEO-SIGAP-GEOSIGAP-Mobile/5.0")
            }
            conn.outputStream.use { it.write(body.toString().toByteArray(Charsets.UTF_8)) }
            val stream = if (conn.responseCode in 200..299) conn.inputStream else conn.errorStream
            val text = BufferedReader(InputStreamReader(stream)).use { it.readText() }
            JSONObject(text)
        }.getOrNull()
    }

    // Kirim notifikasi WA (Fonnte) + Email melalui Secure BFF Server (0 kredensial di APK)
    suspend fun dispatchStatusViaBff(
        serverUrl: String,
        level: Int,
        eventTitle: String,
        region: String,
        waPhones: String,
        emails: String,
        lat: Double,
        lng: Double,
        isDailyDigest: Boolean = false,
        radiusKm: Double = 150.0,
        eventLat: Double? = null,
        eventLng: Double? = null
    ): String = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) {
            return@withContext "URL Server BFF belum diatur di Pengaturan."
        }
        val endpoint = if (isDailyDigest) "$base/api/daily_digest.php" else "$base/api/notify_status.php"
        val payload = JSONObject().apply {
            put("level", level.coerceIn(1, 4))
            put("event_title", eventTitle)
            put("region", region)
            put("wa_phones", waPhones)
            put("emails", emails)
            put("lat", lat)
            put("lng", lng)
            put("radius_km", radiusKm)
            put("is_daily_digest", isDailyDigest)
            if (eventLat != null && eventLng != null) {
                put("event_lat", eventLat)
                put("event_lng", eventLng)
            }
        }
        val res = httpPostJson(endpoint, payload, 10000)
        if (res != null && res.optBoolean("ok", false)) {
            val waCount = res.optJSONArray("wa_deliveries")?.length() ?: 0
            val emCount = res.optJSONArray("email_deliveries")?.length() ?: 0
            val isNews = res.optBoolean("is_distant_news", false)
            val dist = res.optDouble("event_distance_km", 0.0)
            if (isNews) {
                "✓ Mode Berita Jarak Jauh (${String.format(Locale.US, "%.0f", dist)} km > ${radiusKm.toInt()} km, 0 Alarm) · Terkirim WA: $waCount · Email: $emCount"
            } else {
                "✓ Terkirim via Secure BFF · WA (Fonnte): $waCount · Email: $emCount · ${pvmbgLevelSpec(level).label}"
            }
        } else {
            "Gagal menghubungi Server BFF ($base). Pastikan HP & PC XAMPP berada di jaringan yang sama."
        }
    }

    suspend fun submitVictimConfirmation(
        serverUrl: String,
        reporterName: String,
        phone: String,
        conditionStatus: String,
        injuredCount: Int,
        casualtyCount: Int,
        lat: Double,
        lng: Double,
        locationLabel: String,
        notes: String,
        eventLevel: Int,
        eventTitle: String,
        beaconUid: String,
        context: Context? = null
    ): Pair<Boolean, String> = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/').ifEmpty { SarBeaconStore.DEFAULT_BFF_SERVER_URL }
        val payload = JSONObject().apply {
            put("reporter_name", reporterName.ifBlank { "Pengguna Android GEO-SIGAP" })
            put("phone", phone)
            put("condition_status", conditionStatus)
            put("injured_count", injuredCount)
            put("casualty_count", casualtyCount)
            put("lat", lat)
            put("lng", lng)
            put("location_label", locationLabel)
            put("notes", notes)
            put("event_level", eventLevel)
            put("event_title", eventTitle)
            put("beacon_uid", beaconUid)
            put("source_platform", "android_apk")
        }
        val res = httpPostJson("$base/api/confirm_status.php", payload, 8000)
        if (res != null && res.optBoolean("ok", false)) {
            val recId = res.optInt("record_id", 0)
            val storage = res.optString("storage", "mysql")
            val tag = if (storage == "mysql" && recId > 0) "✓ Tersimpan di SQL MySQL (ID #$recId)" else "✓ Tersimpan di Server"
            Pair(true, "$tag · ${res.optString("message", "Konfirmasi tersimpan.")}")
        } else {
            // Antrekan untuk auto-sync ke MySQL begitu server terjangkau
            if (context != null) enqueuePendingSqlConfirmation(context, payload)
            Pair(false, "Gagal konek SQL ($base) — diantrekan otomatis untuk disinkronkan ke MySQL saat server aktif.")
        }
    }

    private fun enqueuePendingSqlConfirmation(context: Context, payload: JSONObject) {
        runCatching {
            val prefs = context.getSharedPreferences("geosigap_prefs", Context.MODE_PRIVATE)
            val arr = JSONArray(prefs.getString("pending_sql_confirmations", "[]") ?: "[]")
            arr.put(payload)
            prefs.edit().putString("pending_sql_confirmations", arr.toString()).apply()
        }
    }

    suspend fun flushPendingConfirmations(context: Context, serverUrl: String): Int = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/').ifEmpty { SarBeaconStore.DEFAULT_BFF_SERVER_URL }
        val prefs = context.getSharedPreferences("geosigap_prefs", Context.MODE_PRIVATE)
        val raw = prefs.getString("pending_sql_confirmations", "[]") ?: "[]"
        val arr = runCatching { JSONArray(raw) }.getOrDefault(JSONArray())
        if (arr.length() == 0) return@withContext 0
        val remaining = JSONArray()
        var synced = 0
        for (i in 0 until arr.length()) {
            val item = arr.optJSONObject(i) ?: continue
            val res = httpPostJson("$base/api/confirm_status.php", item, 7000)
            if (res != null && res.optBoolean("ok", false)) {
                synced++
            } else {
                remaining.put(item)
            }
        }
        prefs.edit().putString("pending_sql_confirmations", remaining.toString()).apply()
        synced
    }

    suspend fun fetchSqlConfirmations(serverUrl: String): List<SqlConfirmationRow>? = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/').ifEmpty { SarBeaconStore.DEFAULT_BFF_SERVER_URL }
        val raw = httpGet("$base/api/confirm_status.php", 6000) ?: return@withContext null
        runCatching {
            val root = JSONObject(raw)
            if (!root.optBoolean("ok", false)) return@runCatching null
            val arr = root.optJSONArray("confirmations") ?: JSONArray()
            val out = mutableListOf<SqlConfirmationRow>()
            for (i in 0 until arr.length()) {
                val o = arr.getJSONObject(i)
                out.add(
                    SqlConfirmationRow(
                        id = o.optInt("id", 0),
                        reporterName = o.optString("reporter_name", "Warga"),
                        conditionStatus = o.optString("condition_status", "selamat"),
                        injuredCount = o.optInt("injured_count", 0),
                        casualtyCount = o.optInt("casualty_count", 0),
                        locationLabel = o.optString("location_label", ""),
                        notes = o.optString("notes", ""),
                        createdAt = o.optString("created_at", ""),
                        sourcePlatform = o.optString("source_platform", "")
                    )
                )
            }
            out
        }.getOrNull()
    }

    private fun fetchNearbySafePlaces(lat: Double, lng: Double): List<SafePlace> {
        val delta = 0.04
        val bbox = String.format(Locale.US, "%.4f,%.4f,%.4f,%.4f", lng - delta, lat - delta, lng + delta, lat + delta)
        val queries = listOf(
            "taman" to "ruang_terbuka",
            "lapangan" to "ruang_terbuka",
            "masjid" to "titik_kumpul",
            "rumah sakit" to "faskes"
        )
        val seen = mutableSetOf<String>()
        val results = mutableListOf<SafePlace>()

        for ((q, kind) in queries) {
            val url = "https://photon.komoot.io/api/?q=${URLEncoder.encode(q, "UTF-8")}&lat=$lat&lon=$lng&bbox=$bbox&limit=3"
            val raw = httpGet(url, 3000) ?: continue
            runCatching {
                val features = JSONObject(raw).optJSONArray("features") ?: return@runCatching
                for (i in 0 until features.length()) {
                    val feat = features.getJSONObject(i)
                    val coords = feat.getJSONObject("geometry").getJSONArray("coordinates")
                    val fLng = coords.getDouble(0)
                    val fLat = coords.getDouble(1)
                    val dist = haversineKm(lat, lng, fLat, fLng)
                    if (dist < 0.08 || dist > 4.5) continue
                    val name = feat.getJSONObject("properties").optString("name", "").trim()
                    if (name.length < 3 || !seen.add(name.lowercase())) continue
                    results.add(SafePlace(name, kind, fLat, fLng, (dist * 100.0).roundToInt() / 100.0))
                }
            }
        }

        if (results.isEmpty()) {
            val fallbacks = listOf(
                Triple("Ruang Terbuka Aman (Utara-Timur)", "ruang_terbuka", 35.0 to 0.45),
                Triple("Lapangan / Titik Kumpul Warga", "titik_kumpul", 310.0 to 0.75),
                Triple("Pos Kesehatan / Faskes Terdekat", "faskes", 125.0 to 1.25)
            )
            fallbacks.forEach { (name, kind, pair) ->
                val pt = destinationPoint(lat, lng, pair.first, pair.second)
                results.add(SafePlace(name, kind, pt.first, pt.second, pair.second))
            }
        }
        return results.sortedBy { it.distanceKm }
    }

    private data class RouteCalc(
        val distanceKm: Double,
        val durationMin: Int,
        val source: String,
        val steps: List<String>,
        val coordinates: List<Pair<Double, Double>>
    )

    private fun fetchWalkingRoute(fromLat: Double, fromLng: Double, toLat: Double, toLng: Double): RouteCalc {
        val url = String.format(
            Locale.US,
            "https://router.project-osrm.org/route/v1/foot/%.5f,%.5f;%.5f,%.5f?overview=full&geometries=geojson&steps=true",
            fromLng, fromLat, toLng, toLat
        )
        val raw = httpGet(url, 4000)
        if (raw != null) {
            runCatching {
                val route = JSONObject(raw).getJSONArray("routes").getJSONObject(0)
                val distKm = ((route.getDouble("distance") / 1000.0) * 100.0).roundToInt() / 100.0
                val durationMin = max(1, ((distKm / 4.5) * 60.0).roundToInt())
                val geom = route.getJSONObject("geometry").getJSONArray("coordinates")
                val coords = mutableListOf<Pair<Double, Double>>()
                for (i in 0 until geom.length()) {
                    val pt = geom.getJSONArray(i)
                    coords.add(Pair(pt.getDouble(1), pt.getDouble(0)))
                }
                val maneuverMap = mapOf(
                    "left" to "Belok kiri",
                    "right" to "Belok kanan",
                    "slight left" to "Serong kiri",
                    "slight right" to "Serong kanan",
                    "straight" to "Lurus terus",
                    "uturn" to "Putar balik",
                    "depart" to "Mulai bergerak",
                    "arrive" to "Tiba di titik aman"
                )
                val steps = mutableListOf<String>()
                val legSteps = route.getJSONArray("legs").getJSONObject(0).getJSONArray("steps")
                for (i in 0 until legSteps.length()) {
                    val s = legSteps.getJSONObject(i)
                    val dM = s.optDouble("distance", 0.0).roundToInt()
                    if (dM < 20) continue
                    val man = s.getJSONObject("maneuver")
                    val mod = man.optString("modifier", "").lowercase()
                    val type = man.optString("type", "").lowercase()
                    val act = maneuverMap[mod] ?: maneuverMap[type] ?: "Lurus"
                    val road = s.optString("name", "").ifBlank { "jalan akses lokal" }
                    steps.add("$act melalui $road ($dM m)")
                    if (steps.size >= 5) break
                }
                return RouteCalc(distKm, durationMin, "OSRM Jaringan Jalan", steps, coords)
            }
        }

        val direct = max(0.3, haversineKm(fromLat, fromLng, toLat, toLng) * 1.2)
        val distKm = (direct * 100.0).roundToInt() / 100.0
        val dur = max(2, ((distKm / 4.5) * 60.0).roundToInt())
        return RouteCalc(
            distanceKm = distKm,
            durationMin = dur,
            source = "Vektor Aman Fallback",
            steps = listOf(
                "Keluar dari bangunan ke jalan terbuka menjauhi kaca, tiang listrik, dan tebing.",
                "Bergerak menuju titik aman berjarak sekitar ${formatDistance(distKm)}.",
                "Tetap waspada gempa susulan setibanya di ruang terbuka."
            ),
            coordinates = listOf(Pair(fromLat, fromLng), Pair(toLat, toLng))
        )
    }

    data class ZoneMessagePreview(
        val zoneKey: String,
        val badge: String,
        val subject: String,
        val waText: String,
        val emailPlain: String,
        val shouldAlarm: Boolean,
        val sarActive: Boolean
    )

    data class LiveDeliveryChip(
        val channel: String,
        val target: String,
        val ok: Boolean,
        val status: String,
        val error: String = ""
    )

    data class Broadcast4ZoneResult(
        val ok: Boolean,
        val eventTitle: String,
        val level: Int,
        val totalSql: Int,
        val z1Count: Int,
        val z2Count: Int,
        val z3Count: Int,
        val z4Count: Int,
        val notifiedCount: Int,
        val skippedSafeCount: Int,
        val previews: Map<String, ZoneMessagePreview>,
        val deliveries: List<LiveDeliveryChip>,
        val message: String = "",
        val signalId: String = ""
    )

    data class LiveAlertSignal(
        val signalId: String,
        val level: Int,
        val volcanoName: String,
        val volcanoLat: Double,
        val volcanoLng: Double,
        val eventTitle: String,
        val createdTs: Long
    )

    data class CitizenSqlRow(
        val id: Int,
        val nama: String,
        val kecamatan: String,
        val desa: String,
        val noWa: String,
        val email: String,
        val category: String,
        val titikKumpul: String,
        val gunungRef: String,
        val isLive: Boolean
    )

    data class PopulationZoneOption(
        val id: Int,
        val kecamatan: String,
        val desa: String,
        val kabupaten: String,
        val gunungRef: String,
        val category: String
    )

    data class CitizensSqlSummary(
        val total: Int = 0,
        val zones: Int = 0,
        val waOnly: Int = 0,
        val waEmail: Int = 0,
        val liveCount: Int = 0,
        val rows: List<CitizenSqlRow> = emptyList(),
        val zoneOptions: List<PopulationZoneOption> = emptyList()
    )

    suspend fun broadcastCitizens4Zone(
        serverUrl: String,
        volcanoName: String,
        volcanoLat: Double,
        volcanoLng: Double,
        level: Int,
        extraWa: String,
        extraEmail: String,
        extraZone: String,
        sendLive: Boolean = true
    ): Broadcast4ZoneResult? = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext null
        runCatching {
            val payload = JSONObject().apply {
                put("volcano_name", volcanoName)
                put("volcano_lat", volcanoLat)
                put("volcano_lng", volcanoLng)
                put("level", level)
                put("send_live", sendLive)
                put("extra_wa", extraWa.trim())
                put("extra_email", extraEmail.trim())
                put("extra_zone", extraZone)
            }
            val conn = (URL("$base/api/broadcast_citizens.php").openConnection() as HttpURLConnection).apply {
                requestMethod = "POST"
                connectTimeout = 7000
                readTimeout = 14000
                doOutput = true
                setRequestProperty("Content-Type", "application/json; charset=utf-8")
            }
            conn.outputStream.use { it.write(payload.toString().toByteArray(Charsets.UTF_8)) }
            val stream = if (conn.responseCode in 200..299) conn.inputStream else conn.errorStream
            val raw = stream?.bufferedReader()?.use { it.readText() }.orEmpty()
            conn.disconnect()
            val root = JSONObject(raw)
            if (!root.optBoolean("ok", false)) return@runCatching null

            val seg = root.optJSONObject("segmentation") ?: JSONObject()
            val prevObj = root.optJSONObject("previews") ?: JSONObject()
            val prevMap = mutableMapOf<String, ZoneMessagePreview>()
            listOf("zona_1_dekat", "zona_2_penyangga", "zona_3_regional", "zona_4_jauh").forEach { zk ->
                val o = prevObj.optJSONObject(zk) ?: return@forEach
                prevMap[zk] = ZoneMessagePreview(
                    zoneKey = zk,
                    badge = o.optString("badge", ""),
                    subject = o.optString("subject", ""),
                    waText = o.optString("wa", ""),
                    emailPlain = o.optString("email_plain", o.optString("wa", "")),
                    shouldAlarm = o.optBoolean("should_alarm", false),
                    sarActive = o.optBoolean("sar_tracking_active", false)
                )
            }
            val delivList = mutableListOf<LiveDeliveryChip>()
            val dArr = root.optJSONArray("live_deliveries") ?: JSONArray()
            for (i in 0 until dArr.length()) {
                val o = dArr.getJSONObject(i)
                delivList.add(
                    LiveDeliveryChip(
                        channel = o.optString("channel", "WA"),
                        target = o.optString("target", ""),
                        ok = o.optBoolean("ok", false),
                        status = o.optString("status", ""),
                        error = o.optString("error", "")
                    )
                )
            }
            Broadcast4ZoneResult(
                ok = true,
                eventTitle = root.optString("event_title", "$volcanoName · Level $level"),
                level = root.optInt("level", level),
                totalSql = seg.optInt("total_citizens_sql", 0),
                z1Count = seg.optInt("zona_1_dekat_count", 0),
                z2Count = seg.optInt("zona_2_penyangga_count", 0),
                z3Count = seg.optInt("zona_3_regional_count", 0),
                z4Count = seg.optInt("zona_4_jauh_count", 0),
                notifiedCount = seg.optInt("notified_count", 0),
                skippedSafeCount = seg.optInt("skipped_safe_count", 0),
                previews = prevMap,
                deliveries = delivList,
                signalId = root.optString("signal_id", "")
            )
        }.getOrNull()
    }

    suspend fun fetchLiveAlertSignal(serverUrl: String): LiveAlertSignal? = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext null
        val raw = httpGet("$base/api/alert_signal.php", 3500) ?: return@withContext null
        runCatching {
            val root = JSONObject(raw)
            if (!root.optBoolean("ok", false) || !root.optBoolean("active", false)) return@runCatching null
            val s = root.optJSONObject("signal") ?: return@runCatching null
            val sigId = s.optString("signal_id", "")
            if (sigId.isBlank()) return@runCatching null
            LiveAlertSignal(
                signalId = sigId,
                level = s.optInt("level", 4).coerceIn(1, 4),
                volcanoName = s.optString("volcano_name", "G. Merapi"),
                volcanoLat = s.optDouble("volcano_lat", -7.541),
                volcanoLng = s.optDouble("volcano_lng", 110.446),
                eventTitle = s.optString("event_title", "Peringatan Darurat"),
                createdTs = s.optLong("created_ts", 0L)
            )
        }.getOrNull()
    }

    suspend fun fetchCitizensSql(serverUrl: String): CitizensSqlSummary? = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext null
        val raw = httpGet("$base/api/citizens.php", 6000) ?: return@withContext null
        runCatching {
            val root = JSONObject(raw)
            if (!root.optBoolean("ok", false)) return@runCatching null
            val s = root.optJSONObject("summary") ?: JSONObject()
            val arr = root.optJSONArray("citizens") ?: JSONArray()
            val list = mutableListOf<CitizenSqlRow>()
            for (i in 0 until arr.length()) {
                val o = arr.getJSONObject(i)
                list.add(
                    CitizenSqlRow(
                        id = o.optInt("id", 0),
                        nama = o.optString("nama_lengkap", ""),
                        kecamatan = o.optString("kecamatan", ""),
                        desa = o.optString("desa", ""),
                        noWa = o.optString("no_wa", ""),
                        email = o.optString("email", ""),
                        category = o.optString("zone_category", "dekat_gunung"),
                        titikKumpul = o.optString("titik_kumpul_resmi", ""),
                        gunungRef = o.optString("gunung_referensi", ""),
                        isLive = o.optBoolean("is_verified_live", false)
                    )
                )
            }
            val zArr = root.optJSONArray("zones") ?: JSONArray()
            val zoneList = mutableListOf<PopulationZoneOption>()
            for (i in 0 until zArr.length()) {
                val zo = zArr.getJSONObject(i)
                zoneList.add(
                    PopulationZoneOption(
                        id = zo.optInt("id", 0),
                        kecamatan = zo.optString("kecamatan", ""),
                        desa = zo.optString("desa", ""),
                        kabupaten = zo.optString("kabupaten", ""),
                        gunungRef = zo.optString("gunung_referensi", ""),
                        category = zo.optString("zone_category", "dekat_gunung")
                    )
                )
            }
            CitizensSqlSummary(
                total = s.optInt("total_citizens", list.size),
                zones = s.optInt("total_zones", zoneList.size),
                waOnly = s.optInt("wa_only", 0),
                waEmail = s.optInt("wa_and_email", 0),
                liveCount = s.optInt("verified_live", 0),
                rows = list,
                zoneOptions = zoneList
            )
        }.getOrNull()
    }

    suspend fun addCitizenSql(
        serverUrl: String,
        zoneId: Int,
        nama: String,
        noWa: String,
        email: String,
        kategoriRentan: String,
        isLive: Boolean
    ): Pair<Boolean, String> = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext Pair(false, "Alamat Server BFF belum diatur.")
        runCatching {
            val payload = JSONObject().apply {
                put("action", "add")
                put("zone_id", zoneId)
                put("nama_lengkap", nama.trim())
                put("no_wa", noWa.trim())
                put("email", email.trim())
                put("kategori_rentan", kategoriRentan)
                put("is_verified_live", isLive)
            }
            val conn = (URL("$base/api/citizens.php").openConnection() as HttpURLConnection).apply {
                requestMethod = "POST"
                connectTimeout = 6000
                readTimeout = 8000
                doOutput = true
                setRequestProperty("Content-Type", "application/json; charset=utf-8")
            }
            conn.outputStream.use { it.write(payload.toString().toByteArray(Charsets.UTF_8)) }
            val stream = if (conn.responseCode in 200..299) conn.inputStream else conn.errorStream
            val raw = stream?.bufferedReader()?.use { it.readText() }.orEmpty()
            conn.disconnect()
            val root = JSONObject(raw)
            Pair(root.optBoolean("ok", false), root.optString("message", "Selesai"))
        }.getOrElse { e -> Pair(false, "Gagal menghubungi server: ${e.message ?: "cek Wi-Fi/XAMPP"}") }
    }

    suspend fun deleteCitizenSql(serverUrl: String, citizenId: Int): Pair<Boolean, String> = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext Pair(false, "Alamat Server BFF belum diatur.")
        runCatching {
            val payload = JSONObject().apply {
                put("action", "delete")
                put("id", citizenId)
            }
            val conn = (URL("$base/api/citizens.php").openConnection() as HttpURLConnection).apply {
                requestMethod = "POST"
                connectTimeout = 6000
                readTimeout = 8000
                doOutput = true
                setRequestProperty("Content-Type", "application/json; charset=utf-8")
            }
            conn.outputStream.use { it.write(payload.toString().toByteArray(Charsets.UTF_8)) }
            val stream = if (conn.responseCode in 200..299) conn.inputStream else conn.errorStream
            val raw = stream?.bufferedReader()?.use { it.readText() }.orEmpty()
            conn.disconnect()
            val root = JSONObject(raw)
            Pair(root.optBoolean("ok", false), root.optString("message", "Data dihapus."))
        }.getOrElse { e -> Pair(false, "Gagal menghapus: ${e.message ?: "cek koneksi"}") }
    }

    suspend fun toggleCitizenLiveSql(serverUrl: String, citizenId: Int): Pair<Boolean, String> = withContext(Dispatchers.IO) {
        val base = serverUrl.trim().trimEnd('/')
        if (base.isEmpty()) return@withContext Pair(false, "Alamat Server BFF belum diatur.")
        runCatching {
            val payload = JSONObject().apply {
                put("action", "toggle_live")
                put("id", citizenId)
            }
            val conn = (URL("$base/api/citizens.php").openConnection() as HttpURLConnection).apply {
                requestMethod = "POST"
                connectTimeout = 6000
                readTimeout = 8000
                doOutput = true
                setRequestProperty("Content-Type", "application/json; charset=utf-8")
            }
            conn.outputStream.use { it.write(payload.toString().toByteArray(Charsets.UTF_8)) }
            val stream = if (conn.responseCode in 200..299) conn.inputStream else conn.errorStream
            val raw = stream?.bufferedReader()?.use { it.readText() }.orEmpty()
            conn.disconnect()
            val root = JSONObject(raw)
            Pair(root.optBoolean("ok", false), root.optString("message", "Status live diperbarui."))
        }.getOrElse { e -> Pair(false, "Gagal memperbarui: ${e.message ?: "cek koneksi"}") }
    }

    data class AdminLoginResult(
        val ok: Boolean,
        val message: String,
        val name: String = "",
        val email: String = "",
        val role: String = ""
    )

    suspend fun loginAdminSql(serverUrl: String, email: String, password: String): AdminLoginResult = withContext(Dispatchers.IO) {
        val cleanEmail = email.trim()
        if (cleanEmail.isEmpty() || password.isEmpty()) {
            return@withContext AdminLoginResult(false, "Email dan kata sandi wajib diisi.")
        }
        val base = serverUrl.trim().trimEnd('/')
        if (base.isNotEmpty()) {
            val remote = runCatching {
                val payload = JSONObject().apply {
                    put("email", cleanEmail)
                    put("password", password)
                }
                val conn = (URL("$base/api/admin_login.php").openConnection() as HttpURLConnection).apply {
                    requestMethod = "POST"
                    connectTimeout = 5000
                    readTimeout = 7000
                    doOutput = true
                    setRequestProperty("Content-Type", "application/json; charset=utf-8")
                    setRequestProperty("Accept", "application/json")
                }
                conn.outputStream.use { it.write(payload.toString().toByteArray(Charsets.UTF_8)) }
                val stream = if (conn.responseCode in 200..299) conn.inputStream else conn.errorStream
                val raw = stream?.bufferedReader()?.use { it.readText() }.orEmpty()
                conn.disconnect()
                val root = JSONObject(raw)
                val u = root.optJSONObject("user")
                AdminLoginResult(
                    ok = root.optBoolean("ok", false),
                    message = root.optString("message", if (root.optBoolean("ok", false)) "Login berhasil." else "Login gagal."),
                    name = u?.optString("name", "Administrator").orEmpty(),
                    email = u?.optString("email", cleanEmail).orEmpty(),
                    role = u?.optString("role", "super_admin").orEmpty()
                )
            }.getOrNull()
            if (remote != null) return@withContext remote
        }
        // Fallback offline bila server BFF lokal belum aktif
        if (cleanEmail.equals("admin@geosigap.web.id", ignoreCase = true) && password == "Geosigap2026!") {
            AdminLoginResult(
                ok = true,
                message = "Login administrator (mode offline).",
                name = "Erick Yusiandra",
                email = "admin@geosigap.web.id",
                role = "super_admin"
            )
        } else {
            AdminLoginResult(false, "Email atau kata sandi administrator tidak sesuai (atau server BFF belum terhubung).")
        }
    }

    private fun fetchRainfall24h(lat: Double, lng: Double): Double {
        val url = String.format(
            Locale.US,
            "https://api.open-meteo.com/v1/forecast?latitude=%.4f&longitude=%.4f&hourly=precipitation&forecast_days=1",
            lat, lng
        )
        val raw = httpGet(url, 3000) ?: return 0.0
        return runCatching {
            val arr = JSONObject(raw).getJSONObject("hourly").getJSONArray("precipitation")
            var sum = 0.0
            for (i in 0 until min(24, arr.length())) {
                sum += arr.optDouble(i, 0.0)
            }
            sum
        }.getOrDefault(0.0)
    }
}
