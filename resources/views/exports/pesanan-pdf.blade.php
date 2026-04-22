<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Pesanan</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
        }
        h2 {
            text-align: center;
            margin-bottom: 10px;
        }
        .summary {
            margin-bottom: 15px;
        }
        .summary table {
            width: 50%;
            border-collapse: collapse;
        }
        .summary td {
            padding: 4px;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data th, table.data td {
            border: 1px solid #000;
            padding: 6px;
        }
        table.data th {
            background: #eee;
        }
    </style>
</head>
<body>

<h2>LAPORAN PESANAN</h2>

{{-- RINGKASAN --}}
<div class="summary">
    <table>
        <tr>
            <td>Total Pesanan</td>
            <td>: {{ $totalPesanan }}</td>
        </tr>
        <tr>
            <td>Total Omzet</td>
            <td>: Rp {{ number_format($totalOmzet, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total Ongkir</td>
            <td>: Rp {{ number_format($totalOngkir, 0, ',', '.') }}</td>
        </tr>
    </table>
</div>

{{-- DATA --}}
<table class="data">
    <thead>
        <tr>
            <th>ID</th>
            <th>Tanggal</th>
            <th>Pelanggan</th>
            <th>Metode Kirim</th>
            <th>Kurir</th>
            <th>No Resi</th>
            <th>Ongkir</th>
            <th>Total</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($records as $p)
        <tr>
            <td>{{ $p->id }}</td>
            <td>{{ $p->created_at->format('d-m-Y') }}</td>
            <td>{{ $p->user->name ?? '-' }}</td>
            <td>{{ $p->pengiriman->metode_pengiriman ?? '-' }}</td>
            <td>{{ $p->pengiriman->kurir ?? '-' }}</td>
            <td>{{ $p->pengiriman->nomor_resi ?? '-' }}</td>
            <td>Rp {{ number_format($p->pengiriman->ongkir ?? 0, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
            <td>{{ $p->status }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
