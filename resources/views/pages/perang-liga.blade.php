@extends('layouts.app')

@section('title', 'Perang Liga (CWL)')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Perang Liga (CWL)</h1>
        <p class="text-sm text-slate-500 mt-1">
            Daftar akun terdaftar yang siap dipilih untuk line-up Clan War League.
        </p>
    </div>

    <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 shadow-sm">
        <span>Total Akun Tersedia:</span>
        <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 font-bold">
             Akun
        </span>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-800">Daftar Akun Peserta</h2>
        <span class="text-xs text-slate-500">Diurutkan berdasarkan Town Hall tertinggi</span>
    </div>

    
</div>
@endsection