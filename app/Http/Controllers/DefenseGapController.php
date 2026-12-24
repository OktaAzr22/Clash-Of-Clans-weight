<?php

namespace App\Http\Controllers;

use App\Services\DefenseGapAnalyzerService;
use Illuminate\Http\Request;

class DefenseGapController extends Controller
{
    public function index(Request $request, DefenseGapAnalyzerService $analyzer)
    {
        $selectedTh = $request->filled('th') ? (int) $request->input('th') : null;
        $matrix = $analyzer->buildTownHallMatrix($selectedTh);

        return view('accounts.defense-gap', $matrix);
    }
}