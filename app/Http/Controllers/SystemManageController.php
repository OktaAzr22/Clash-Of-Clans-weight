<?php

namespace App\Http\Controllers;

use App\Models\CocAccount;
use App\Models\CocAccountItem;
use App\Models\CocClan;
use App\Models\CocWarRotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SystemManageController extends Controller
{
    public function index()
    {
        return view('system.manage', [
            'accountsCount'  => CocAccount::count(),
            'itemsCount'     => CocAccountItem::count(),
            'clansCount'     => CocClan::count(),
            'rotationsCount' => CocWarRotation::count(),
        ]);
    }

    public function resetAllData(Request $request)
    {
        $request->validate([
            'confirmation' => ['required', 'string', 'in:HAPUS SEMUA'],
        ], [
            'confirmation.in' => 'Ketik persis "HAPUS SEMUA" untuk mengonfirmasi penghapusan seluruh data.',
        ]);

        Schema::disableForeignKeyConstraints();

        try {
            CocWarRotation::truncate();
            CocAccountItem::truncate();
            CocAccount::truncate();
            CocClan::truncate();
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        Cache::forget('coc_last_war_sync_at');

        return redirect()
            ->route('system.manage')
            ->with('success', 'Seluruh data akun, bangunan JSON, clan, dan jadwal rotasi war berhasil dihapus bersih.');
    }
}