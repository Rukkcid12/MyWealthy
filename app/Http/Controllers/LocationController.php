<?php

namespace App\Http\Controllers;

use App\Models\Regency;
use App\Models\District;
use App\Models\Village;

class LocationController extends Controller
{
    // GET /api/locations/regencies/{provinceId}
    public function regencies(string $provinceId)
    {
        return Regency::where('province_id', $provinceId)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    // GET /api/locations/districts/{regencyId}
    public function districts(string $regencyId)
    {
        return District::where('regency_id', $regencyId)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    // GET /api/locations/villages/{districtId}
    public function villages(string $districtId)
    {
        return Village::where('district_id', $districtId)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
