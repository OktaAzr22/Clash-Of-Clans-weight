<?php

namespace App\Http\Controllers;

use App\Services\SupercellJsonSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class JsonSyncController extends Controller
{
    public function index(): View
    {
        return view('sync.index');
    }

    public function process(Request $request, SupercellJsonSyncService $syncService): View|RedirectResponse
    {
        $request->validate([
            'json_file' => ['required', 'file', 'mimes:json,txt', 'max:15360'],
        ], [
            'json_file.required' => 'Silakan pilih file JSON hasil export terlebih dahulu.',
            'json_file.mimes' => 'File harus berformat .json.',
            'json_file.max' => 'Ukuran maksimal file adalah 15 MB.',
        ]);

        try {
            $rawContent = file_get_contents($request->file('json_file')->getRealPath());
            $syncReport = $syncService->syncFromJsonString($rawContent);

            return view('sync.index', [
                'syncReport' => $syncReport,
                'uploadedFileName' => $request->file('json_file')->getClientOriginalName(),
            ]);
        } catch (Throwable $e) {
            return redirect()
                ->route('sync.index')
                ->with('error', $e->getMessage());
        }
    }
}