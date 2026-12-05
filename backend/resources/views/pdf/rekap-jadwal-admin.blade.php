@extends('pdf.rekap-admin-layout')

@section('judul', 'REKAP JADWAL KULIAH')

@section('isi')
    <table>
        <thead>
            <tr>
                <th>Hari</th><th>Jam</th><th>Kode</th><th>Mata kuliah</th><th>Kelas</th><th>SKS</th><th>Ruang</th><th>Dosen</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $baris)
                <tr>
                    <td>{{ $baris['hari_nama'] }}</td>
                    <td>{{ $baris['jam_mulai'] }} - {{ $baris['jam_selesai'] }}</td>
                    <td>{{ $baris['kode_mk'] }}</td>
                    <td>{{ $baris['nama_mk'] }}</td>
                    <td>{{ $baris['kode_kelas'] }}</td>
                    <td>{{ $baris['sks'] }}</td>
                    <td>{{ $baris['kode_ruang'] }}</td>
                    <td>{{ implode('; ', $baris['dosen']) }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Tidak ada jadwal pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
