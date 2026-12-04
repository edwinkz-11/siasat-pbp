<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $docTitle }} - {{ $mahasiswa->nim }}</title>
    <style>
        @page {
            margin: 18mm 16mm;
        }

        body {
            margin: 0;
            color: #111111;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.4;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-logo {
            width: 68px;
            vertical-align: middle;
        }

        .header-logo img {
            display: block;
            width: 62px;
            height: 62px;
        }

        .header-text {
            padding-left: 12px;
            vertical-align: middle;
        }

        .inst-name {
            font-size: 16pt;
            font-weight: bold;
            line-height: 1.15;
        }

        .inst-unit {
            margin-top: 2px;
            font-size: 9.5pt;
            font-weight: bold;
            line-height: 1.25;
        }

        .inst-addr {
            font-size: 8.5pt;
            color: #333333;
            line-height: 1.25;
        }

        .doc-title {
            margin-top: 4px;
            font-size: 12pt;
            font-weight: bold;
            line-height: 1.2;
        }

        .divider {
            margin: 10px 0 12px;
            border: 0;
            border-top: 1.5px solid #111111;
        }

        .student-meta {
            margin: 0 0 12px;
            font-size: 9.5pt;
            line-height: 1.45;
        }

        .courses-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        .courses-table th,
        .courses-table td {
            padding: 6px 8px;
            border: 1px solid #999999;
            vertical-align: top;
            text-align: left;
        }

        .courses-table th {
            font-weight: bold;
        }

        .courses-table .col-kode {
            width: 64px;
        }

        .courses-table .col-bu {
            width: 40px;
        }

        .courses-table .col-sks {
            width: 44px;
        }

        .courses-table .col-nilai {
            width: 48px;
        }

        .courses-table .col-ak {
            width: 64px;
        }

        .courses-table td.col-sks,
        .courses-table td.col-nilai {
            text-align: center;
        }

        .courses-table td.col-ak {
            text-align: right;
        }

        .summary-totals {
            margin-top: 12px;
            font-size: 10pt;
            font-weight: bold;
            line-height: 1.5;
            text-align: right;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            @if ($logoBase64 !== null)
                <td class="header-logo">
                    <img src="data:image/png;base64,{{ $logoBase64 }}" alt="Logo Universitas Kristen Satya Wacana">
                </td>
            @endif
            <td class="header-text">
                <div class="inst-name">Universitas Kristen Satya Wacana</div>
                <div class="inst-unit">Biro Administrasi Akademik dan Keuangan</div>
                <div class="inst-addr">Jl. Diponegoro 52-60, Salatiga 50711</div>
                <div class="doc-title">{{ $docTitle }}</div>
            </td>
        </tr>
    </table>

    <hr class="divider">

    <div class="student-meta">
        <div>NIM: {{ $mahasiswa->nim }}</div>
        <div>Nama: {{ $mahasiswa->nama }}</div>
        <div>Program Studi: {{ $mahasiswa->nama_prodi }} ({{ $mahasiswa->nama_fakultas }})</div>
        @if (! empty($periodeLabel))
            <div>Periode: {{ $periodeLabel }}</div>
        @endif
    </div>

    <table class="courses-table">
        <thead>
            <tr>
                <th class="col-kode">Kode</th>
                <th>Mata Kuliah</th>
                <th class="col-bu">B/U</th>
                <th class="col-sks">SKS</th>
                <th class="col-nilai">Nilai</th>
                <th class="col-ak">AK</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td class="col-kode">{{ $item['kode_mk'] }}</td>
                    <td>{{ $item['nama_mk'] }}</td>
                    <td class="col-bu">{{ $item['jenis_ambil'] }}</td>
                    <td class="col-sks">{{ $item['sks'] }}</td>
                    <td class="col-nilai">{{ $item['nilai_huruf'] ?? '' }}</td>
                    <td class="col-ak">{{ $item['ak'] !== null ? number_format($item['ak'], 2, '.', '') : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-totals">
        <div>Total SKS: {{ $totalSks }}</div>
        <div>{{ $indexLabel }}: {{ number_format($indexValue, 2, '.', '') }}</div>
    </div>
</body>
</html>

