<?php

namespace App\Http\Controllers;

use App\Services\SupercellJsonSyncService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CocSyncController extends Controller
{
    public function process(Request $request, SupercellJsonSyncService $syncService)
    {
        $request->validate([
            'json_file' => ['required', 'file', 'mimes:json,txt', 'max:10240'],
        ], [
            'json_file.required' => 'Pilih file JSON hasil export terlebih dahulu.',
        ]);

        $file = $request->file('json_file');
        $rawContent = file_get_contents($file->getRealPath());

        try {
            $syncReport = $syncService->syncFromJsonString($rawContent);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        $updated = $syncReport['summary']['updated'] ?? 0;
        $unchanged = $syncReport['summary']['unchanged'] ?? 0;
        $message = "Sinkronisasi selesai ({$updated} diperbarui, {$unchanged} sudah terbaru).";

        if ($request->expectsJson() || $request->ajax()) {
            $html = view('sync.partials.report', [
                'syncReport' => $syncReport,
                'fileName' => $file->getClientOriginalName(),
            ])->render();

            return response()->json([
                'ok' => true,
                'message' => $message,
                'html' => $html,
            ]);
        }

        return back()->with('success', $message);
    }
}