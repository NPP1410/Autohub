<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\ThaiAddress;
use Illuminate\Http\Request;

class ThaiAddressController extends Controller
{
    public function __invoke(Request $request, ThaiAddress $addresses)
    {
        $data = $request->validate(['province'=>['nullable','string','regex:/^\d{2}$/'], 'district'=>['nullable','string','regex:/^\d{4}$/']]);
        return response()->json($addresses->options($data['province'] ?? '', $data['district'] ?? ''));
    }
}
