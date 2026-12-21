<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Setting::publicBag());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'whatsapp_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s()\-]{6,25}$/'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value !== '' ? $value : null);
        }

        return response()->json(Setting::publicBag());
    }
}
