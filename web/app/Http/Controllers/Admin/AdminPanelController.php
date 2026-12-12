<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlertDispatchLog;
use App\Models\ApiUsageLog;
use App\Models\CitizenRegistry;
use App\Models\PopulationZone;
use App\Models\SarBeacon;
use App\Models\User;
use App\Models\VictimConfirmation;
use App\Services\GeoSigapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminPanelController extends Controller
{
    public function __construct(private readonly GeoSigapService $geoSigap) {}

    public function index(): View
    {
        $this->geoSigap->boot();

        return view('admin.panel', [
            'adminUser' => Auth::user(),
            'nowLabel' => date('d M Y · H:i').' WIB',
        ]);
    }

    public function overview(): JsonResponse
    {
        $this->geoSigap->boot();

        $totalApi = ApiUsageLog::count();
        $avgMs = (int) round((float) (ApiUsageLog::avg('duration_ms') ?? 0));
        $apiErrors = ApiUsageLog::where('status_code', '>=', 400)->count();

        $victimsTotal = VictimConfirmation::count();
        $victimsSafe = VictimConfirmation::where('condition_status', 'selamat')->count();
        $victimsHelp = VictimConfirmation::where('condition_status', 'butuh_bantuan')->count();
        $victimsCasualtyReports = VictimConfirmation::where('condition_status', 'korban_jiwa')->count();
        $totalInjured = (int) VictimConfirmation::sum('injured_count');
        $totalCasualties = (int) VictimConfirmation::sum('casualty_count');

        $topEndpoints = ApiUsageLog::select('endpoint', DB::raw('COUNT(*) as hits'), DB::raw('ROUND(AVG(duration_ms)) as avg_ms'))
            ->groupBy('endpoint')
            ->orderByDesc('hits')
            ->limit(8)
            ->get();

        return response()->json([
            'ok' => true,
            'kpi' => [
                'api_calls' => $totalApi,
                'api_avg_ms' => $avgMs,
                'api_errors' => $apiErrors,
                'citizens_sql' => CitizenRegistry::count(),
                'zones_sql' => PopulationZone::count(),
                'users_total' => User::count(),
                'users_active' => User::where('is_active', true)->count(),
                'sar_beacons' => SarBeacon::count(),
                'sar_priority' => SarBeacon::where('status', 'unresponsive_sar')->count(),
                'broadcast_logs' => AlertDispatchLog::count(),
                'victims_reports' => $victimsTotal,
                'victims_safe' => $victimsSafe,
                'victims_help' => $victimsHelp,
                'victims_casualty_reports' => $victimsCasualtyReports,
                'total_injured' => $totalInjured,
                'total_casualties' => $totalCasualties,
            ],
            'top_endpoints' => $topEndpoints,
            'vault_audit' => vault_security_audit(),
            'generated_at' => date('d M Y, H:i:s').' WIB',
        ]);
    }

    // --- 1. LOG PENGGUNAAN API ---
    public function apiLogs(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $source = trim((string) $request->query('source', 'all'));
        $statusFilter = trim((string) $request->query('status', 'all'));

        $query = ApiUsageLog::query()->orderByDesc('id');
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('endpoint', 'like', "%{$q}%")
                    ->orWhere('ip_address', 'like', "%{$q}%")
                    ->orWhere('method', 'like', "%{$q}%");
            });
        }
        if ($source !== '' && $source !== 'all') {
            $query->where('source_type', $source);
        }
        if ($statusFilter === 'ok') {
            $query->whereBetween('status_code', [200, 299]);
        } elseif ($statusFilter === 'error') {
            $query->where('status_code', '>=', 400);
        }

        $logs = $query->limit(150)->get();

        return response()->json([
            'ok' => true,
            'summary' => [
                'total' => ApiUsageLog::count(),
                'ok_2xx' => ApiUsageLog::whereBetween('status_code', [200, 299])->count(),
                'err_4xx_5xx' => ApiUsageLog::where('status_code', '>=', 400)->count(),
                'avg_ms' => (int) round((float) (ApiUsageLog::avg('duration_ms') ?? 0)),
            ],
            'logs' => $logs,
        ]);
    }

    public function clearApiLogs(): JsonResponse
    {
        ApiUsageLog::truncate();

        return response()->json(['ok' => true, 'message' => 'Seluruh log penggunaan API telah dibersihkan.']);
    }

    // --- 2. CRUD DATA KORBAN JIWA & KONFIRMASI ---
    public function victimsIndex(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', 'all'));

        $query = VictimConfirmation::query()->orderByDesc('id');
        if ($status !== '' && $status !== 'all') {
            $query->where('condition_status', $status);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('reporter_name', 'like', "%{$q}%")
                    ->orWhere('event_title', 'like', "%{$q}%")
                    ->orWhere('location_label', 'like', "%{$q}%")
                    ->orWhere('notes', 'like', "%{$q}%");
            });
        }

        $rows = $query->limit(150)->get();

        return response()->json([
            'ok' => true,
            'summary' => [
                'total' => VictimConfirmation::count(),
                'selamat' => VictimConfirmation::where('condition_status', 'selamat')->count(),
                'butuh_bantuan' => VictimConfirmation::where('condition_status', 'butuh_bantuan')->count(),
                'korban_jiwa' => VictimConfirmation::where('condition_status', 'korban_jiwa')->count(),
                'total_injured' => (int) VictimConfirmation::sum('injured_count'),
                'total_casualties' => (int) VictimConfirmation::sum('casualty_count'),
            ],
            'victims' => $rows,
        ]);
    }

    public function victimsStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reporter_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:140'],
            'condition_status' => ['required', Rule::in(['selamat', 'butuh_bantuan', 'korban_jiwa'])],
            'injured_count' => ['nullable', 'integer', 'min:0'],
            'casualty_count' => ['nullable', 'integer', 'min:0'],
            'latitude' => ['nullable', 'numeric', 'between:-11.5,6.5'],
            'longitude' => ['nullable', 'numeric', 'between:94.5,141.5'],
            'location_label' => ['nullable', 'string', 'max:200'],
            'event_level' => ['nullable', 'integer', 'min:1', 'max:4'],
            'event_title' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string'],
        ]);

        $record = VictimConfirmation::create([
            'beacon_uid' => 'ADM-'.date('YmdHis').'-'.substr(bin2hex(random_bytes(2)), 0, 4),
            'reporter_name' => trim($data['reporter_name']),
            'phone' => $data['phone'] ?? '',
            'email' => $data['email'] ?? '',
            'condition_status' => $data['condition_status'],
            'injured_count' => (int) ($data['injured_count'] ?? 0),
            'casualty_count' => (int) ($data['casualty_count'] ?? 0),
            'latitude' => (float) ($data['latitude'] ?? -7.5410),
            'longitude' => (float) ($data['longitude'] ?? 110.4460),
            'location_label' => trim((string) ($data['location_label'] ?? 'Posko Lapangan')),
            'event_level' => (int) ($data['event_level'] ?? 4),
            'event_title' => trim((string) ($data['event_title'] ?? 'G. Merapi')),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'source_platform' => 'admin_portal',
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Data korban / konfirmasi berhasil ditambahkan ke MySQL.',
            'victim' => $record,
        ], 201);
    }

    public function victimsUpdate(Request $request, int $id): JsonResponse
    {
        $record = VictimConfirmation::find($id);
        if (! $record) {
            return response()->json(['ok' => false, 'message' => 'Data korban tidak ditemukan.'], 404);
        }

        $data = $request->validate([
            'reporter_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'condition_status' => ['required', Rule::in(['selamat', 'butuh_bantuan', 'korban_jiwa'])],
            'injured_count' => ['nullable', 'integer', 'min:0'],
            'casualty_count' => ['nullable', 'integer', 'min:0'],
            'location_label' => ['nullable', 'string', 'max:200'],
            'event_level' => ['nullable', 'integer', 'min:1', 'max:4'],
            'event_title' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string'],
        ]);

        $record->update([
            'reporter_name' => trim($data['reporter_name']),
            'phone' => $data['phone'] ?? '',
            'condition_status' => $data['condition_status'],
            'injured_count' => (int) ($data['injured_count'] ?? 0),
            'casualty_count' => (int) ($data['casualty_count'] ?? 0),
            'location_label' => trim((string) ($data['location_label'] ?? $record->location_label)),
            'event_level' => (int) ($data['event_level'] ?? $record->event_level),
            'event_title' => trim((string) ($data['event_title'] ?? $record->event_title)),
            'notes' => trim((string) ($data['notes'] ?? '')),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Data korban berhasil diperbarui.',
            'victim' => $record->fresh(),
        ]);
    }

    public function victimsDestroy(int $id): JsonResponse
    {
        $deleted = VictimConfirmation::where('id', $id)->delete();
        if (! $deleted) {
            return response()->json(['ok' => false, 'message' => 'Data korban tidak ditemukan.'], 404);
        }

        return response()->json(['ok' => true, 'message' => 'Data korban berhasil dihapus dari MySQL.']);
    }

    // --- 3. CRUD LOGIN PENGGUNA / OPERATOR ---
    public function usersIndex(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', 'all'));

        $query = User::query()->orderBy('id');
        if ($role !== '' && $role !== 'all') {
            $query->where('role', $role);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        return response()->json([
            'ok' => true,
            'current_user_id' => Auth::id(),
            'users' => $query->get(['id', 'name', 'email', 'role', 'phone', 'is_active', 'last_login_at', 'created_at']),
        ]);
    }

    public function usersStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:140', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['super_admin', 'operator_bpbd', 'tim_sar', 'pengamat_pvmbg'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => $data['password'],
            'role' => $data['role'],
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Akun pengguna {$user->name} ({$user->email}) berhasil dibuat.",
            'user' => $user->only(['id', 'name', 'email', 'role', 'phone', 'is_active', 'last_login_at', 'created_at']),
        ], 201);
    }

    public function usersUpdate(Request $request, int $id): JsonResponse
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json(['ok' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:140', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(['super_admin', 'operator_bpbd', 'tim_sar', 'pengamat_pvmbg'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role' => $data['role'],
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
        if (! empty($data['password'])) {
            $updates['password'] = $data['password'];
        }
        $user->update($updates);

        return response()->json([
            'ok' => true,
            'message' => "Akun pengguna {$user->name} berhasil diperbarui.",
            'user' => $user->fresh()->only(['id', 'name', 'email', 'role', 'phone', 'is_active', 'last_login_at', 'created_at']),
        ]);
    }

    public function usersDestroy(int $id): JsonResponse
    {
        if ($id === (int) Auth::id()) {
            return response()->json(['ok' => false, 'message' => 'Tidak dapat menghapus akun yang sedang digunakan untuk login.'], 422);
        }
        $deleted = User::where('id', $id)->delete();
        if (! $deleted) {
            return response()->json(['ok' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        return response()->json(['ok' => true, 'message' => 'Akun pengguna berhasil dihapus.']);
    }

    // --- 4. LOG BROADCAST & BEACON SAR ---
    public function broadcastLogs(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'logs' => AlertDispatchLog::orderByDesc('id')->limit(120)->get(),
        ]);
    }

    public function sarUpdateStatus(Request $request, int $id): JsonResponse
    {
        $beacon = SarBeacon::find($id);
        if (! $beacon) {
            return response()->json(['ok' => false, 'message' => 'Beacon SAR tidak ditemukan.'], 404);
        }
        $st = (string) $request->input('status', 'rescued');
        if (! in_array($st, ['monitoring', 'unresponsive_sar', 'safe_dismissed', 'rescued'], true)) {
            $st = 'rescued';
        }
        $beacon->status = $st;
        $beacon->last_heartbeat_at = date('Y-m-d H:i:s');
        $beacon->save();

        return response()->json(['ok' => true, 'message' => 'Status Beacon SAR diperbarui menjadi '.$st.'.']);
    }

    public function sarDestroy(int $id): JsonResponse
    {
        SarBeacon::where('id', $id)->delete();

        return response()->json(['ok' => true, 'message' => 'Data Beacon SAR dihapus.']);
    }

    // --- 5. EKSPOR LAPORAN CSV ---
    public function exportCsv(string $type): Response
    {
        $fh = fopen('php://temp', 'r+');
        $ts = date('Ymd_His');

        if ($type === 'victims') {
            fputcsv($fh, ['ID', 'Waktu', 'Nama Pelapor/Korban', 'Telepon', 'Status Kondisi', 'Luka/Terjebak', 'Korban Jiwa', 'Kejadian', 'Level', 'Lokasi', 'Lat', 'Lng', 'Catatan', 'Sumber']);
            foreach (VictimConfirmation::orderByDesc('id')->get() as $r) {
                fputcsv($fh, [$r->id, $r->created_at, $r->reporter_name, $r->phone, $r->condition_status, $r->injured_count, $r->casualty_count, $r->event_title, $r->event_level, $r->location_label, $r->latitude, $r->longitude, $r->notes, $r->source_platform]);
            }
            $filename = "laporan_korban_geosigap_{$ts}.csv";
        } elseif ($type === 'api_logs') {
            fputcsv($fh, ['ID', 'Waktu', 'Method', 'Endpoint', 'Query', 'HTTP Status', 'Latency (ms)', 'Sumber', 'IP']);
            foreach (ApiUsageLog::orderByDesc('id')->limit(1000)->get() as $r) {
                fputcsv($fh, [$r->id, $r->created_at, $r->method, $r->endpoint, $r->query_string, $r->status_code, $r->duration_ms, $r->source_type, $r->ip_address]);
            }
            $filename = "log_penggunaan_api_geosigap_{$ts}.csv";
        } elseif ($type === 'broadcasts') {
            fputcsv($fh, ['ID', 'Waktu', 'Kejadian', 'Mode', 'Channel', 'Target', 'Status', 'Pratinjau', 'Error']);
            foreach (AlertDispatchLog::orderByDesc('id')->limit(1000)->get() as $r) {
                fputcsv($fh, [$r->id, $r->created_at, $r->event_ref, $r->delivery_mode, $r->channel, $r->target_contact, $r->delivery_status, $r->message_preview, $r->error_message]);
            }
            $filename = "laporan_broadcast_geosigap_{$ts}.csv";
        } elseif ($type === 'users') {
            fputcsv($fh, ['ID', 'Nama', 'Email', 'Role', 'Telepon', 'Aktif', 'Login Terakhir', 'Dibuat']);
            foreach (User::orderBy('id')->get() as $r) {
                fputcsv($fh, [$r->id, $r->name, $r->email, $r->role, $r->phone, $r->is_active ? 'Ya' : 'Tidak', $r->last_login_at, $r->created_at]);
            }
            $filename = "daftar_pengguna_admin_geosigap_{$ts}.csv";
        } else {
            fputcsv($fh, ['ID', 'Beacon UID', 'Status', 'Perangkat', 'Kejadian', 'Lat', 'Lng', 'Lokasi', 'Dipicu', 'Eskalasi']);
            foreach (SarBeacon::orderByDesc('id')->get() as $r) {
                fputcsv($fh, [$r->id, $r->beacon_uid, $r->status, $r->user_label, $r->event_title, $r->last_lat, $r->last_lng, $r->location_label, $r->triggered_at, $r->escalated_at]);
            }
            $filename = "laporan_beacon_sar_geosigap_{$ts}.csv";
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
