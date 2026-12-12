<?php

namespace App\Http\Controllers;

use App\Services\GeoSigapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly GeoSigapService $geoSigap) {}

    public function index(): View
    {
        $this->geoSigap->boot();

        return view('dashboard', [
            'nowLabel' => date('d M Y · H:i').' WIB',
        ]);
    }

    public function downloadApk(): BinaryFileResponse|RedirectResponse
    {
        $candidates = [
            public_path('downloads/GEO-SIGAP-AI-Mobile.apk'),
            base_path('../apk/GEO-SIGAP-AI-Mobile.apk'),
        ];

        foreach ($candidates as $file) {
            if (is_file($file) && filesize($file) > 100000) {
                return response()->download($file, 'GEO-SIGAP-AI-Mobile.apk', [
                    'Content-Type' => 'application/vnd.android.package-archive',
                ]);
            }
        }

        // Fallback otomatis ke berkas APK resmi di repositori GitHub bila hosting hanya mengunggah folder web/
        return redirect()->away('https://github.com/Inkayns/geo-sigap-hackathon-2026/raw/main/apk/GEO-SIGAP-AI-Mobile.apk');
    }
}
