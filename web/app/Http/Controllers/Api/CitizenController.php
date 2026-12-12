<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CitizenRegistry;
use App\Services\GeoSigapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CitizenController extends Controller
{
    public function __construct(private readonly GeoSigapService $geoSigap) {}

    public function index(Request $request): JsonResponse
    {
        $db = $this->geoSigap->mysqli();
        if (! $db) {
            return response()->json(['ok' => false, 'message' => 'Koneksi MySQL tidak tersedia.'], 500);
        }
        ensure_citizens_registry_table($db);

        $category = (string) $request->query('category', 'all');
        $zoneId = (int) $request->query('zone_id', 0);
        $search = trim((string) $request->query('q', ''));

        $zones = get_all_population_zones($db);
        $allCitizens = get_all_citizens($db, 'all', 0, '');
        $filteredCitizens = ($category === 'all' && $zoneId === 0 && $search === '')
            ? $allCitizens
            : get_all_citizens($db, $category, $zoneId, $search);

        $dekatCount = 0;
        $jauhCount = 0;
        $waOnlyCount = 0;
        $waEmailCount = 0;
        $liveCount = 0;

        foreach ($allCitizens as $c) {
            if ($c['zone_category'] === 'dekat_gunung') {
                $dekatCount++;
            } else {
                $jauhCount++;
            }
            if ($c['has_email']) {
                $waEmailCount++;
            } else {
                $waOnlyCount++;
            }
            if ($c['is_verified_live']) {
                $liveCount++;
            }
        }

        return response()->json([
            'ok' => true,
            'storage' => 'mysql',
            'summary' => [
                'total_citizens' => count($allCitizens),
                'dekat_gunung' => $dekatCount,
                'jauh_aman' => $jauhCount,
                'wa_only' => $waOnlyCount,
                'wa_and_email' => $waEmailCount,
                'verified_live' => $liveCount,
                'total_zones' => count($zones),
            ],
            'zones' => $zones,
            'citizens' => $filteredCitizens,
        ]);
    }

    public function handlePost(Request $request): JsonResponse
    {
        $db = $this->geoSigap->mysqli();
        if (! $db) {
            return response()->json(['ok' => false, 'message' => 'Koneksi MySQL tidak tersedia.'], 500);
        }
        ensure_citizens_registry_table($db);

        $action = (string) $request->input('action', 'add');

        if ($action === 'add') {
            $zoneId = (int) $request->input('zone_id', 0);
            $nama = trim((string) $request->input('nama_lengkap', ''));
            $rawWa = trim((string) $request->input('no_wa', ''));
            $email = trim((string) $request->input('email', ''));
            $rentan = trim((string) $request->input('kategori_rentan', 'umum'));
            $isLive = (bool) $request->input('is_verified_live', false);

            $wa = normalize_id_phone($rawWa) ?? '';
            if ($zoneId <= 0 || $nama === '' || strlen($wa) < 10) {
                return response()->json(['ok' => false, 'message' => 'Nama warga, wilayah desa/kecamatan, dan nomor WA valid wajib diisi.'], 422);
            }
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return response()->json(['ok' => false, 'message' => 'Format alamat email tidak valid (boleh dikosongkan jika hanya WA).'], 422);
            }
            if (! in_array($rentan, ['umum', 'lansia', 'balita', 'ibu_hamil', 'disabilitas'], true)) {
                $rentan = 'umum';
            }

            $citizen = CitizenRegistry::create([
                'zone_id' => $zoneId,
                'nama_lengkap' => $nama,
                'nik_masked' => 'REG-'.substr((string) time(), -4).'••••',
                'no_wa' => $wa,
                'email' => $email !== '' ? $email : null,
                'kategori_rentan' => $rentan,
                'is_verified_live' => $isLive,
                'is_active' => true,
            ]);

            return response()->json([
                'ok' => true,
                'id' => (int) $citizen->id,
                'message' => "Warga {$nama} (+{$wa}) berhasil disimpan ke database SQL kependudukan.",
            ]);
        }

        if ($action === 'toggle_live') {
            $id = (int) $request->input('id', 0);
            $citizen = CitizenRegistry::find($id);
            if (! $citizen) {
                return response()->json(['ok' => false, 'message' => 'ID warga tidak valid.'], 422);
            }
            $citizen->is_verified_live = ! $citizen->is_verified_live;
            $citizen->save();

            return response()->json(['ok' => true, 'message' => 'Status kirim live warga diperbarui.']);
        }

        if ($action === 'delete') {
            $id = (int) $request->input('id', 0);
            $deleted = CitizenRegistry::where('id', $id)->delete();
            if (! $deleted) {
                return response()->json(['ok' => false, 'message' => 'ID warga tidak valid.'], 422);
            }

            return response()->json(['ok' => true, 'message' => 'Data warga dihapus dari SQL.']);
        }

        return response()->json(['ok' => false, 'message' => 'Aksi tidak dikenal.'], 400);
    }
}
