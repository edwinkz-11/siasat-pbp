<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('A-13 respons membawa header keamanan, termasuk respons galat', function (string $jalur) {
    $this->getJson($jalur)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
})->with(['/api/health', '/api/auth/me', '/api/tidak-ada']);

test('N-02 transaksi sqlite memegang kunci tulis sejak dimulai', function () {
    $berkas = tempnam(sys_get_temp_dir(), 'kunci');
    config(['database.connections.uji_kunci' => ['database' => $berkas] + config('database.connections.sqlite')]);
    $lain = new PDO("sqlite:{$berkas}", options: [PDO::ATTR_TIMEOUT => 0, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $lain->exec('create table t (n integer)');
    $koneksi = DB::connection('uji_kunci');

    // Belum ada satu pun kueri di dalam transaksi, tetapi penulis lain sudah harus menunggu.
    $koneksi->beginTransaction();
    expect(fn () => $lain->exec('insert into t values (1)'))->toThrow(PDOException::class, 'database is locked');

    $koneksi->table('t')->insert(['n' => 2]);
    $koneksi->commit();
    $lain->exec('insert into t values (3)');

    $koneksi->beginTransaction();
    $koneksi->table('t')->insert(['n' => 4]);
    $koneksi->rollBack();

    // Transaksi bersarang tetap bekerja memakai savepoint.
    $koneksi->transaction(fn () => $koneksi->transaction(fn () => $koneksi->table('t')->insert(['n' => 5])));

    expect($koneksi->table('t')->orderBy('n')->pluck('n')->all())->toBe([2, 3, 5]);

    DB::purge('uji_kunci');
    unset($lain);
    @unlink($berkas);
});

test('N-02 gagal mendapat kunci tidak meninggalkan transaksi setengah jadi', function () {
    $berkas = tempnam(sys_get_temp_dir(), 'kunci');
    config(['database.connections.uji_kunci' => ['database' => $berkas, 'busy_timeout' => 50] + config('database.connections.sqlite')]);
    $lain = new PDO("sqlite:{$berkas}", options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $lain->exec('create table t (n integer)');
    $koneksi = DB::connection('uji_kunci');

    $lain->exec('begin immediate');
    expect(fn () => $koneksi->beginTransaction())->toThrow(PDOException::class, 'database is locked');
    $lain->exec('commit');

    $koneksi->transaction(fn () => $koneksi->table('t')->insert(['n' => 1]));
    expect($koneksi->transactionLevel())->toBe(0)
        ->and($koneksi->table('t')->count())->toBe(1);

    DB::purge('uji_kunci');
    unset($lain);
    @unlink($berkas);
});
