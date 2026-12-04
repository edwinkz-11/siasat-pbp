<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Jadwal Kuliah - {{ $mahasiswa->nim }}</title>
    <style>
        @page {
            margin: 16mm 16mm 24mm 16mm;
        }

        body {
            margin: 0;
            color: #111111;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9pt;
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
            width: 60px;
            height: 60px;
        }

        .header-text {
            padding-left: 12px;
            vertical-align: middle;
        }

        .inst-name {
            font-size: 14.5pt;
            font-weight: bold;
            line-height: 1.15;
        }

        .inst-unit {
            margin-top: 2px;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.25;
        }

        .inst-addr {
            font-size: 8pt;
            color: #333333;
            line-height: 1.25;
        }

        .doc-title {
            margin-top: 4px;
            font-size: 11pt;
            font-weight: bold;
            line-height: 1.2;
            letter-spacing: 0.2px;
        }

        .divider {
            margin: 10px 0 12px;
            border: 0;
            border-top: 1.5px solid #111111;
        }

        .student-meta {
            margin: 0 0 10px;
            font-size: 9pt;
            line-height: 1.45;
        }

        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .schedule-table th,
        .schedule-table td {
            padding: 5px 7px;
            border: 1px solid #999999;
            vertical-align: top;
            text-align: left;
        }

        .schedule-table th {
            font-weight: bold;
        }

        .schedule-table .col-hari {
            width: 66px;
        }

        .schedule-table .col-jam {
            width: 84px;
            white-space: nowrap;
        }

        .schedule-table .col-kode {
            width: 60px;
        }

        .schedule-table .col-kls {
            width: 38px;
            text-align: center;
        }

        .schedule-table .col-sks {
            width: 36px;
            text-align: center;
        }

        .schedule-table .col-ruang {
            width: 82px;
        }

        .summary-total {
            margin-top: 10px;
            font-size: 9.5pt;
            font-weight: bold;
            text-align: right;
        }

        .pdf-footer {
            position: fixed;
            bottom: -14mm;
            left: 0;
            right: 0;
            padding-top: 6px;
            border-top: 1px solid #999999;
            color: #444444;
            font-size: 7.5pt;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    <div class="pdf-footer">
        <div>Tanggal cetak: {{ $printedAt }}</div>
        <div>Dicetak dari SIASAT (tugas kuliah). Bukan dokumen resmi universitas.</div>
    </div>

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
                <div class="doc-title">JADWAL KULIAH</div>
            </td>
        </tr>
    </table>

    <hr class="divider">

    <div class="student-meta">
        <div>Periode: {{ $periodeLabel }}</div>
        <div>Mahasiswa: {{ $mahasiswa->nim }} - {{ $mahasiswa->nama }} ({{ $mahasiswa->nama_prodi }})</div>
    </div>

    <table class="schedule-table">
        <thead>
            <tr>
                <th class="col-hari">Hari</th>
                <th class="col-jam">Jam</th>
                <th class="col-kode">Kode</th>
                <th>Mata kuliah / kegiatan</th>
                <th class="col-kls">Kelas</th>
                <th class="col-sks">SKS</th>
                <th class="col-ruang">Ruang</th>
                <th>Pengampu</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['hari_nama'] }}</td>
                    <td class="col-jam">{{ $row['jam_mulai'] }} - {{ $row['jam_selesai'] }}</td>
                    <td>{{ $row['kode_mk'] }}</td>
                    <td>{{ $row['nama_mk'] }}</td>
                    <td class="col-kls">{{ $row['kode_kelas'] }}</td>
                    <td class="col-sks">{{ $row['sks'] }}</td>
                    <td>{{ $row['kode_ruang'] }}</td>
                    <td>{{ $row['pengampu'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-total">Jumlah jadwal: {{ count($rows) }}</div>
</body>
</html>

