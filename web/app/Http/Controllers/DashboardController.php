<?php

namespace App\Http\Controllers;

use App\Services\GeoSigapService;
use Illuminate\View\View;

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
}
