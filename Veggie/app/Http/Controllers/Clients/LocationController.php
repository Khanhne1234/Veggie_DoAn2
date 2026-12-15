<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Services\LocationDirectory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    private function version(Request $request): string
    {
        $data = $request->validate(['version' => ['required', Rule::in(['v1', 'v2']), Rule::in([config('locations.version', 'v2')])]]);

        return $data['version'];
    }

    public function provinces(Request $request, LocationDirectory $locations)
    {
        $version = $this->version($request);

        return response()->json(['data' => $locations->provinces($version), 'version' => $version]);
    }

    public function districts(Request $request, string $province, LocationDirectory $locations)
    {
        $version = $this->version($request);
        abort_unless($version === 'v1', 404);

        return response()->json(['data' => $locations->districts($province), 'version' => $version]);
    }

    public function provinceWards(Request $request, string $province, LocationDirectory $locations)
    {
        $version = $this->version($request);
        abort_unless($version === 'v2', 404);

        return response()->json(['data' => $locations->wards($version, $province), 'version' => $version]);
    }

    public function districtWards(Request $request, string $district, LocationDirectory $locations)
    {
        $version = $this->version($request);
        abort_unless($version === 'v1', 404);

        return response()->json(['data' => $locations->wards($version, $district), 'version' => $version]);
    }
}
