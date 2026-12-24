@extends('layouts.app')

@section('title', 'Statistik')
@section('breadcrumb', 'Statistik')

@section('content')

<div>
    <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">Statistik</h1>
    <p class="mt-1 text-sm text-slate-500">Analitik performa clan · 30 hari terakhir</p>
</div>

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Perang</p>
        <p class="mt-3 text-2xl font-bold tracking-tight text-white">150</p>
        <p class="mt-1 text-xs font-medium text-emerald-400">▲ +8 minggu ini</p>
    </div>
    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Win Rate</p>
        <p class="mt-3 text-2xl font-bold tracking-tight text-white">68%</p>
        <p class="mt-1 text-xs font-medium text-slate-500">102 W · 41 L · 7 D</p>
    </div>
    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Rata-rata Kehancuran</p>
        <p class="mt-3 text-2xl font-bold tracking-tight text-white">82.4%</p>
        <p class="mt-1 text-xs font-medium text-emerald-400">▲ +2.1%</p>
    </div>
    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Streak Terpanjang</p>
        <p class="mt-3 text-2xl font-bold tracking-tight text-white">12</p>
        <p class="mt-1 text-xs font-medium text-slate-500">Menang berturut-turut</p>
    </div>
</div>

<div class="grid gap-4 xl:grid-cols-2">
    {{-- Bar chart --}}
    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-white">Performa Perang</h2>
                <p class="mt-1 text-xs text-slate-500">Kehancuran 10 perang terakhir</p>
            </div>
            <span class="rounded-lg bg-emerald-400/10 px-2 py-1 text-[10px] font-bold text-emerald-300 ring-1 ring-inset ring-emerald-400/20">Rata-rata 82%</span>
        </div>
        <div class="mt-5">
            <svg viewBox="0 0 400 160" class="h-auto w-full">
                <defs>
                    <linearGradient id="barGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#fbbf24" />
                        <stop offset="100%" stop-color="#f59e0b" />
                    </linearGradient>
                </defs>
                <line x1="0" y1="20" x2="400" y2="20" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
                <line x1="0" y1="60" x2="400" y2="60" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
                <line x1="0" y1="100" x2="400" y2="100" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
                <line x1="0" y1="140" x2="400" y2="140" stroke="rgba(255,255,255,0.1)" stroke-width="1"/>

                <rect x="4"   y="53.6" width="32" height="86.4"  rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="44"  y="38"   width="32" height="102"   rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="84"  y="58.4" width="32" height="81.6"  rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="124" y="30.8" width="32" height="109.2" rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="164" y="46.4" width="32" height="93.6"  rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="204" y="41.6" width="32" height="98.4"  rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="244" y="34.4" width="32" height="105.6" rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="284" y="50"   width="32" height="90"    rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="324" y="27.2" width="32" height="112.8" rx="6" fill="url(#barGrad)" opacity="0.95"/>
                <rect x="364" y="44"   width="32" height="96"    rx="6" fill="url(#barGrad)" opacity="0.95"/>

                @foreach(['W1','W2','W3','W4','W5','W6','W7','W8','W9','W10'] as $i => $lbl)
                    <text x="{{ 20 + $i * 40 }}" y="156" text-anchor="middle" fill="#64748b" font-size="7" font-family="Inter">{{ $lbl }}</text>
                @endforeach
            </svg>
        </div>
    </div>

    {{-- Line chart --}}
    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-white">Tren Donasi</h2>
                <p class="mt-1 text-xs text-slate-500">7 hari terakhir</p>
            </div>
            <span class="rounded-lg bg-amber-400/10 px-2 py-1 text-[10px] font-bold text-amber-300 ring-1 ring-inset ring-amber-400/20">+14.5%</span>
        </div>
        <div class="mt-5">
            <svg viewBox="0 0 400 160" class="h-auto w-full">
                <defs>
                    <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#fbbf24" stop-opacity="0.35" />
                        <stop offset="100%" stop-color="#fbbf24" stop-opacity="0" />
                    </linearGradient>
                </defs>
                <line x1="0" y1="20" x2="400" y2="20" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
                <line x1="0" y1="60" x2="400" y2="60" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
                <line x1="0" y1="100" x2="400" y2="100" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
                <line x1="0" y1="140" x2="400" y2="140" stroke="rgba(255,255,255,0.1)" stroke-width="1"/>

                <path d="M20,75 L80,61 L140,80 L200,53 L260,42 L320,66 L380,25 L380,140 L20,140 Z" fill="url(#areaGrad)" />
                <path d="M20,75 L80,61 L140,80 L200,53 L260,42 L320,66 L380,25" fill="none" stroke="#fbbf24" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />

                <circle cx="20"  cy="75" r="3.5" fill="#fbbf24" stroke="#0A0E15" stroke-width="1.5" />
                <circle cx="80"  cy="61" r="3.5" fill="#fbbf24" stroke="#0A0E15" stroke-width="1.5" />
                <circle cx="140" cy="80" r="3.5" fill="#fbbf24" stroke="#0A0E15" stroke-width="1.5" />
                <circle cx="200" cy="53" r="3.5" fill="#fbbf24" stroke="#0A0E15" stroke-width="1.5" />
                <circle cx="260" cy="42" r="3.5" fill="#fbbf24" stroke="#0A0E15" stroke-width="1.5" />
                <circle cx="320" cy="66" r="3.5" fill="#fbbf24" stroke="#0A0E15" stroke-width="1.5" />
                <circle cx="380" cy="25" r="3.5" fill="#fbbf24" stroke="#0A0E15" stroke-width="1.5" />

                @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $i => $lbl)
                    <text x="{{ 20 + $i * 60 }}" y="156" text-anchor="middle" fill="#64748b" font-size="7" font-family="Inter">{{ $lbl }}</text>
                @endforeach
            </svg>
        </div>
    </div>
</div>

{{-- Partisipasi --}}
<div class="rounded-2xl border border-white/10 bg-white/[0.03] p-6">
    <div class="flex items-center justify-between">
        <h2 class="text-sm font-semibold tracking-tight text-white">Partisipasi Perang</h2>
        <span class="rounded-lg bg-emerald-400/10 px-2 py-1 text-[10px] font-bold text-emerald-300 ring-1 ring-inset ring-emerald-400/20">Rata-rata 78%</span>
    </div>

    <div class="mt-4 space-y-3">
        <div>
            <div class="mb-1.5 flex items-center justify-between text-xs">
                <span class="text-slate-400">Anggota aktif menyerang</span>
                <span class="font-semibold text-white">1 / 1</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500" style="width: 100%"></div>
            </div>
        </div>
        <div>
            <div class="mb-1.5 flex items-center justify-between text-xs">
                <span class="text-slate-400">Serangan digunakan</span>
                <span class="font-semibold text-white">6 / 6</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-orange-500" style="width: 100%"></div>
            </div>
        </div>
        <div>
            <div class="mb-1.5 flex items-center justify-between text-xs">
                <span class="text-slate-400">Rata-rata bintang per serangan</span>
                <span class="font-semibold text-white">2.4 / 3</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full bg-gradient-to-r from-violet-400 to-fuchsia-500" style="width: 80%"></div>
            </div>
        </div>
    </div>
</div>

@endsection