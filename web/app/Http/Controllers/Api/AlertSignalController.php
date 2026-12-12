<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AlertSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertSignalController extends Controller
{
    public function __construct(private readonly AlertSignalService $signals) {}

    public function show(): JsonResponse
    {
        return response()->json($this->signals->current());
    }

    public function handlePost(Request $request): JsonResponse
    {
        if ((string) $request->input('action', '') === 'clear') {
            return response()->json($this->signals->clear());
        }

        return response()->json(['ok' => false, 'message' => 'Aksi tidak dikenal.'], 400);
    }
}
