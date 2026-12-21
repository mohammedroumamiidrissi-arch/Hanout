<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    /** Public storefront settings (social links, …). */
    public function index(): JsonResponse
    {
        return response()->json(Setting::publicBag());
    }
}
