<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Analisis Benchmark Town Hall {{ $selectedTh }}</title>
    <style>
        body {
            font-family: sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            margin-bottom: 20px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0 0 5px 0;
            color: #0f172a;
        }
        .header p {
            margin: 0;
            color: #64748b;
            font-size: 10px;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            margin: 15px 0 8px 0;
            color: #1e293b;
            background-color: #f1f5f9;
            padding: 6px 10px;
            border-left: 4px solid #2563eb;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 10px;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        
        .badge-success {
            color: #166534;
            background-color: #dcfce7;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: bold;
        }
        .badge-warning {
            color: #92400e;
            background-color: #fef3c7;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: bold;
        }
        .text-red { color: #dc2626; }
        .text-green { color: #16a34a; }
        .text-amber { color: #d97706; }
        .bg-priority { background-color: #fffbeb; }
    </style>
</head>
<body>

    {{-- Header Dokument --}}
    <div class="header">
        <h1>Laporan Evaluasi & Benchmark Bangunan — Town Hall {{ $selectedTh }}</h1>
        <p>Dicetak Pada: {{ $generatedAt }} WIB | Total Akun Dievaluasi: {{ count($analysisResults) }}</p>
    </div>

    {{-- Ringkasan Benchmark Level Disarankan --}}
    <div class="section-title">1. Acuan Level Disarankan (Sampel Level Tertinggi Akun TH {{ $selectedTh }})</div>
    <table>
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th>Nama Bangunan</th>
                <th class="text-center" style="width: 15%;">Kategori</th>
                <th class="text-center" style="width: 20%;">Level Disarankan</th>
                <th style="width: 30%;">Sampel Dari Akun</th>
            </tr>
        </thead>
        <tbody>
            @foreach($buildingBenchmarks as $buildingId => $info)
                <tr class="{{ $info['is_priority'] ? 'bg-priority' : '' }}">
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="font-bold">{{ $info['building_name'] }}</td>
                    <td class="text-center">
                        {{ $info['is_priority'] ? 'Priority' : 'Non-Priority' }}
                    </td>
                    <td class="text-center font-bold text-amber">
                        Lvl {{ $info['suggested_level'] }}
                    </td>
                    <td>{{ $info['sample_from'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Tabel Perbandingan Level Akun vs Level Disarankan --}}
    <div class="section-title">2. Hasil Evaluasi Perbandingan Level Akun</div>
    <table>
        <thead>
            <tr>
                <th style="width: 20%;">Nama Akun (Tag)</th>
                <th class="text-center" style="width: 15%;">Status</th>
                <th class="text-center" style="width: 12%;">Total Kurang</th>
                <th>Rincian Level Bangunan (Level Sekarang vs Disarankan)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($analysisResults as $item)
                @php $clasher = $item['clasher']; @endphp
                <tr>
                    <td>
                        <strong style="font-size: 12px;">{{ $clasher->name }}</strong><br>
                        <span style="color: #64748b; font-size: 9px;">{{ $clasher->tag }}</span>
                    </td>
                    <td class="text-center">
                        @if($item['needs_upgrade'])
                            <span class="badge-warning">PERLU UP</span>
                        @else
                            <span class="badge-success">SESUAI</span>
                        @endif
                    </td>
                    <td class="text-center font-bold">
                        @if($item['needs_upgrade'])
                            <span class="text-amber">-{{ $item['total_deficit'] }} Lvl</span>
                        @else
                            <span class="text-green">0</span>
                        @endif
                    </td>
                    <td>
                        @if($item['needs_upgrade'])
                            @foreach($item['evaluations'] as $eval)
                                @if($eval['deficit'] > 0)
                                    <div style="margin-bottom: 2px;">
                                        • <strong>{{ $eval['building_name'] }}</strong>: 
                                        <span class="text-red">Lvl {{ $eval['current_level'] }}</span> 
                                        &rarr; Target: 
                                        <span class="text-green font-bold">Lvl {{ $eval['suggested_lvl'] }}</span> 
                                        <span style="color: #94a3b8; font-size: 9px;">(Kurang {{ $eval['deficit'] }} Lvl)</span>
                                    </div>
                                @endif
                            @endforeach
                        @else
                            <span class="text-green">✓ Seluruh bangunan sudah mencapai/melebihi level disarankan.</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center" style="padding: 15px; color: #94a3b8;">
                        Tidak ada data akun aktif pada TH {{ $selectedTh }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>