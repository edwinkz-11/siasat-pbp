<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('judul')</title>
    <style>
        @page { margin: 14mm; }
        body { color: #111111; font-family: Helvetica, Arial, sans-serif; font-size: 9pt; line-height: 1.4; }
        h1 { margin: 0; font-size: 13pt; }
        p { margin: 2px 0 0; }
        table { width: 100%; margin-top: 10px; border-collapse: collapse; font-size: 8.5pt; }
        th, td { padding: 4px 6px; border: 1px solid #999999; text-align: left; vertical-align: top; }
        .angka { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    <h1>@yield('judul')</h1>
    <p>Universitas Kristen Satya Wacana. Periode: {{ $meta['periode'] }}</p>
    <p>Tanggal cetak: {{ $dicetak }}. Dicetak dari SIASAT (tugas kuliah), bukan dokumen resmi universitas.</p>
    @yield('isi')
</body>
</html>
