<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Pembayaran - {{ $mahasiswa->nim }}</title>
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
            font-size: 10.5pt;
            font-weight: bold;
            line-height: 1.2;
            letter-spacing: 0.2px;
        }

        .doc-number {
            margin-top: 2px;
            font-size: 8.5pt;
            color: #333333;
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

        .recap-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .recap-table th,
        .recap-table td {
            padding: 5px 7px;
            border: 1px solid #999999;
            vertical-align: top;
            text-align: left;
        }

        .recap-table th {
            font-weight: bold;
        }

        .recap-table .col-no {
            width: 26px;
        }

        .recap-table .col-tanggal {
            width: 96px;
        }

        .recap-table .col-nominal {
            width: 96px;
            text-align: right;
            white-space: nowrap;
        }

        .recap-table th.col-nominal {
            text-align: left;
        }

        .recap-table .col-status {
            width: 68px;
        }

        .summary-totals {
            margin-top: 10px;
            font-size: 9.5pt;
            font-weight: bold;
            line-height: 1.55;
            text-align: right;
        }

        .signature-table {
            width: 100%;
            margin-top: 26px;
            border-collapse: collapse;
            font-size: 9pt;
            page-break-inside: avoid;
        }

        .signature-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
        }

        .signature-spacer-left {
            height: 56px;
        }

        .signature-spacer-right {
            height: 43px;
        }

        .signature-line {
            width: 185px;
            margin: 0 auto 4px;
            border-top: 1px solid #111111;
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
                <div class="doc-title">REKAP PEMBAYARAN MAHASISWA</div>
                <div class="doc-number">Nomor: {{ $nomorDokumen }}</div>
            </td>
        </tr>
    </table>

    <hr class="divider">

    <div class="student-meta">
        <div>NIM: {{ $mahasiswa->nim }}</div>
        <div>Nama: {{ $mahasiswa->nama }}</div>
        <div>Program studi: {{ $mahasiswa->nama_prodi }}</div>
        <div>Periode: {{ $periodeLabel }}</div>
        <div>Status: {{ $statusLabel }}</div>
    </div>

    <table class="recap-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-tanggal">Tanggal</th>
                <th>Jenis pembayaran</th>
                <th class="col-nominal">Nominal</th>
                <th>Metode</th>
                <th class="col-status">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $index => $item)
                <tr>
                    <td class="col-no">{{ $index + 1 }}</td>
                    <td class="col-tanggal">{{ $item['tanggal_panjang'] }}</td>
                    <td>{{ $item['jenis_label'] }}</td>
                    <td class="col-nominal">Rp {{ number_format((float) $item['nominal'], 0, ',', '.') }}</td>
                    <td>{{ $item['metode'] }}</td>
                    <td class="col-status">{{ $item['status_label'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-totals">
        <div>Total tagihan: Rp {{ number_format((float) $summary['total_tagihan'], 0, ',', '.') }}</div>
        <div>Total pembayaran (lunas): Rp {{ number_format((float) $summary['sudah_dibayar'], 0, ',', '.') }}</div>
        <div>Belum dibayar: Rp {{ number_format((float) $summary['belum_dibayar'], 0, ',', '.') }}</div>
    </div>

    <table class="signature-table">
        <tr>
            <td>
                <div>Mahasiswa</div>
                <div class="signature-spacer-left"></div>
                <div class="signature-line"></div>
                <div>{{ $mahasiswa->nama }}</div>
            </td>
            <td>
                <div>Salatiga, {{ $signatureDate }}</div>
                <div>Bagian Keuangan</div>
                <div class="signature-spacer-right"></div>
                <div class="signature-line"></div>
                <div>Nama jelas dan tanda tangan</div>
            </td>
        </tr>
    </table>
</body>
</html>

