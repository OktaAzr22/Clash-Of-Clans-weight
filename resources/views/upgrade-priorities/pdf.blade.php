<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Catatan Prioritas Upgrade</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 18px 22px;
        }
        .header {
            border-bottom: 2px solid #334155;
            padding-bottom: 8px;
            margin-bottom: 18px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
            color: #0f172a;
        }
        .header p {
            margin: 3px 0 0;
            font-size: 10px;
            color: #64748b;
        }
        .th-section {
            margin-bottom: 20px;
        }
        .th-title {
            background-color: #1e293b;
            color: #ffffff;
            font-size: 12px;
            font-weight: bold;
            padding: 6px 10px;
            border-radius: 4px 4px 0 0;
            page-break-after: avoid;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
        }
        th.col-acc {
            width: 35%;
        }
        th.col-lvl,
        td.col-lvl {
            text-align: center;
            width: 130px;
        }
        td {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        tr {
            page-break-inside: avoid;
        }
        tr.account-divider td {
            border-top: 1.5px solid #64748b;
        }
        .acc-name {
            font-weight: bold;
            color: #0f172a;
        }
        .lvl-badge {
            font-weight: bold;
            color: #1d4ed8;
        }
        .empty-box {
            text-align: center;
            padding: 24px;
            border: 1px dashed #cbd5e1;
            color: #64748b;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>Catatan Prioritas Upgrade Bangunan</h1>
        <p>
            {{ $selectedTh ? "Town Hall {$selectedTh}" : 'Semua Town Hall' }}
            • Dicetak: {{ $printedAt }}
        </p>
    </div>

    @forelse ($groupedByTh as $th => $items)
        <div class="th-section">
            <div class="th-title">Town Hall {{ $th }}</div>
            <table>
                <thead>
                    <tr>
                        <th class="col-acc">Nama Akun</th>
                        <th>Bangunan</th>
                        <th class="col-lvl">Lv yang Diminta</th>
                    </tr>
                </thead>
                <tbody>
                    @php $prevBuilding = null; @endphp
                    @foreach ($items as $row)
                        @php
                            $acc = $row['account'];
                            $isNewBuilding = ($prevBuilding !== null && strcasecmp($prevBuilding, $row['item_name']) !== 0);
                            $prevBuilding = $row['item_name'];
                        @endphp
                        <tr class="{{ $isNewBuilding ? 'account-divider' : '' }}">
                            <td class="acc-name">{{ $acc->name ?? $acc->tag }}</td>
                            <td>{{ $row['item_name'] }}</td>
                            <td class="col-lvl">
                                <span class="lvl-badge">Lvl {{ $row['target_level'] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="empty-box">
            Belum ada catatan prioritas upgrade yang sesuai filter.
        </div>
    @endforelse

</body>
</html>