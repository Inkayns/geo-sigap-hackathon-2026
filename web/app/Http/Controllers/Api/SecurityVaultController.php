<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeoSigapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecurityVaultController extends Controller
{
    public function __construct(private readonly GeoSigapService $geoSigap) {}

    public function audit(): JsonResponse
    {
        $this->geoSigap->boot();

        return response()->json([
            'ok' => true,
            'audit' => vault_security_audit(),
        ]);
    }

    public function handlePost(Request $request): JsonResponse
    {
        $db = $this->geoSigap->mysqli();
        $action = trim((string) $request->input('action', ''));

        if ($action === 'save_vault') {
            $updates = [];
            $allowed = ['magma_base_url', 'magma_app_id', 'magma_secret_key', 'fonnte_token', 'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_from_name'];
            foreach ($allowed as $k) {
                $val = $request->input($k);
                if ($val !== null && trim((string) $val) !== '') {
                    $updates[$k] = trim((string) $val);
                }
            }
            if (empty($updates)) {
                return response()->json(['ok' => false, 'message' => 'Tidak ada kredensial yang dikirim untuk disimpan ke Vault.'], 400);
            }
            vault_set_many($updates);

            return response()->json([
                'ok' => true,
                'message' => 'Kredensial berhasil dienkripsi dengan AES-256-GCM dan disimpan di Server Vault.',
                'audit' => vault_security_audit(),
            ]);
        }

        if ($action === 'test_magma_login') {
            $token = magma_get_bearer_token(false);
            $audit = vault_security_audit();

            return response()->json([
                'ok' => $token !== null,
                'token_ready' => $token !== null,
                'message' => $token !== null
                    ? 'Token MAGMA aktif di Vault terenkripsi dan siap dipakai ulang untuk seluruh permintaan data.'
                    : ('Token belum aktif: '.($audit['magma']['last_login_note'] ?? 'Periksa koneksi ke vsi.esdm.go.id')),
                'audit' => $audit,
            ]);
        }

        if ($action === 'nda_purge') {
            if ((string) $request->input('confirm', '') !== 'PURGE_NDA') {
                return response()->json(['ok' => false, 'message' => 'Konfirmasi PURGE_NDA diperlukan untuk pemusnahan kredensial.'], 400);
            }
            $res = vault_nda_purge($db);
            $res['audit'] = vault_security_audit();

            return response()->json($res);
        }

        return response()->json(['ok' => false, 'message' => 'Action keamanan tidak dikenali.'], 400);
    }
}
