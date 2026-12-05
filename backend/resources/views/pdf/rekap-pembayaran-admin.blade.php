@extends('pdf.rekap-admin-layout')

@section('judul', 'REKAP PEMBAYARAN')

@section('isi')
    @php
        // Sen hanya ditulis bila memang ada, supaya nominal tidak dibulatkan diam-diam.
        $rupiah = fn (float $nilai): string => 'Rp '.number_format($nilai, fmod(round($nilai * 100), 100) === 0.0 ? 0 : 2, ',', '.');
    @endphp
    <table>
        <thead>
            <tr>
                <th>No</th><th>Tagihan</th><th>NIM</th><th>Nama</th><th>Periode</th><th>Jenis</th>
                <th class="angka">Total</th><th>Status</th><th>Dibayar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $baris)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $baris['no_tagihan'] }}</td>
                    <td>{{ $baris['nim'] }}</td>
                    <td>{{ $baris['nama'] }}</td>
                    <td>{{ $baris['periode'] }}</td>
                    <td>{{ ucfirst(strtolower($baris['jenis'])) }}</td>
                    <td class="angka">{{ $rupiah($baris['total_tagihan']) }}</td>
                    <td>{{ $baris['status'] === 'LUNAS' ? 'Lunas' : 'Belum lunas' }}</td>
                    <td>{{ $baris['waktu_bayar'] ? \Illuminate\Support\Carbon::parse($baris['waktu_bayar'])->format('d/m/Y H:i') : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9">Tidak ada tagihan untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p>Total tagihan: {{ $rupiah($meta['total_tagihan']) }}</p>
    <p>Sudah lunas: {{ $rupiah($meta['total_lunas']) }}</p>
    <p>Belum lunas: {{ $rupiah($meta['total_belum_lunas']) }}</p>
@endsection
