<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('seeds srs demo dataset idempotently with encrypted administration fields and consistent invoices', function () {
    Storage::fake('local');

    $this->seed(SiasatDemoSeeder::class);
    $this->seed(SiasatDemoSeeder::class);

    expect(DB::table('akun')->count())->toBe(8)
        ->and(DB::table('fakultas')->count())->toBe(2)
        ->and(DB::table('prodi')->count())->toBe(2)
        ->and(DB::table('dosen')->count())->toBe(3)
        ->and(DB::table('mahasiswa')->count())->toBe(4)
        ->and(DB::table('skala_nilai')->count())->toBe(7)
        ->and(DB::table('matakuliah')->count())->toBe(10)
        ->and(DB::table('periode_akademik')->count())->toBe(3)
        ->and(DB::table('kelas')->count())->toBe(11)
        ->and(DB::table('tagihan')->count())->toBe(5)
        ->and(DB::table('kategori_keaktifan')->count())->toBe(4)
        ->and(DB::table('keaktifan_mahasiswa')->count())->toBe(3);

    $adminData = DB::table('data_administrasi')->where('nim', '672025001')->first();

    expect($adminData)->not->toBeNull()
        ->and(Crypt::decryptString($adminData->nik))->toBe('3300000000000011')
        ->and(Crypt::decryptString($adminData->no_kk))->toBe('3300000000000001')
        ->and(Crypt::decryptString($adminData->no_rekening))->toBe('1234567890');

    $tagihanTotals = DB::table('tagihan')
        ->select('id_tagihan', 'total_tagihan')
        ->get();

    foreach ($tagihanTotals as $tagihan) {
        $detailSum = (float) DB::table('tagihan_detail')
            ->where('id_tagihan', $tagihan->id_tagihan)
            ->sum('nominal');

        expect((float) $tagihan->total_tagihan)->toBe($detailSum);
    }

    Storage::disk('local')->assertExists('kelas/demo-rps.txt');
});
