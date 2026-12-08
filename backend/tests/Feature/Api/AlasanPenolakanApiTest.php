<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
});

test('a student sees why the lecturer rejected a course', function (): void {
    $krs = DB::table('krs')->where('nim', '672025003')->where('status', 'DIAJUKAN')->value('id_krs');
    $this->actingAs(loginAs('dosen1'))
        ->postJson("/api/dosen/krs/{$krs}/tolak", ['keterangan' => 'Prasyarat belum lulus'])
        ->assertOk();

    $items = collect($this->actingAs(loginAs('672025003'))->getJson('/api/mahasiswa/kartu-studi')->assertOk()->json('data.items'))
        ->keyBy('id_krs');

    expect($items[$krs]['status'])->toBe('DITOLAK')
        ->and($items[$krs]['keterangan'])->toBe('Prasyarat belum lulus')
        ->and($items->except($krs)->first()['keterangan'])->toBeNull();
});

test('a student sees why the admin rejected a point submission and nobody elses', function (): void {
    foreach (['672025001' => 'Bukti tidak terbaca', '672025002' => 'Alasan milik orang lain'] as $nim => $alasan) {
        DB::table('pengajuan_kkm')->insert([
            'nim' => $nim, 'jenis_kegiatan' => 'A', 'kegiatan' => 'B', 'posisi' => 'C', 'nama_kegiatan' => 'D',
            'waktu_kegiatan' => '2026-11-01', 'kategori' => 'E', 'file_bukti' => 'x', 'nama_file_bukti' => 'x.pdf',
            'status' => 'DITOLAK', 'alasan_penolakan' => $alasan, 'created_at' => now(),
        ]);
    }

    $respons = $this->actingAs(loginAs('672025001'))->getJson('/api/mahasiswa/keaktifan')->assertOk();

    expect($respons->json('data.pengajuan.0.alasan_penolakan'))->toBe('Bukti tidak terbaca')
        ->and($respons->getContent())->not->toContain('Alasan milik orang lain');
});

test('a student can view keaktifan when the rejection reason column is unavailable', function (): void {
    Schema::table('pengajuan_kkm', function (Blueprint $table): void {
        $table->dropColumn('alasan_penolakan');
    });

    $this->actingAs(loginAs('672025001'))
        ->getJson('/api/mahasiswa/keaktifan')
        ->assertOk()
        ->assertJsonPath('data.pengajuan.0.alasan_penolakan', null);
});
