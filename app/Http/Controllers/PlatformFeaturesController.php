<?php

namespace App\Http\Controllers;

use App\Services\PlatformFeatureSyncService;

class PlatformFeaturesController extends Controller
{
    public function index(PlatformFeatureSyncService $featureSync)
    {
        return view('platform-features.index', ['promotedFeatures' => $featureSync->promoted()]);
    }
}
