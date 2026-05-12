<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    private const MAX_SIZE_KB = 4096; // 4 MB
    private const ALLOWED_FOLDERS = ['products', 'categories', 'offers'];

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:' . self::MAX_SIZE_KB],
            'folder' => ['nullable', 'string', 'in:' . implode(',', self::ALLOWED_FOLDERS)],
        ]);

        $folder = $request->input('folder', 'products');

        $path = $request->file('file')->store($folder, 'public');

        return response()->json([
            'path' => $path,
            'url' => Storage::url($path),
        ], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'starts_with:' . implode(',', self::ALLOWED_FOLDERS)],
        ]);

        if (Storage::disk('public')->exists($data['path'])) {
            Storage::disk('public')->delete($data['path']);
        }

        return response()->json(null, 204);
    }
}
