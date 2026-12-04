<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
});

test('only mahasiswa can access jadwal and kelas endpoints', function (?string $username, string $method, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->json($method, $path);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'jadwal' => ['GET', '/api/mahasiswa/jadwal'],
    'unduh-jadwal' => ['GET', '/api/mahasiswa/unduh-jadwal'],
    'unduh-jadwal-pdf' => ['GET', '/api/mahasiswa/unduh-jadwal/pdf'],
    'peserta' => ['GET', '/api/mahasiswa/kelas/1/peserta'],
    'presensi' => ['GET', '/api/mahasiswa/kelas/1/presensi'],
    'hadir' => ['POST', '/api/mahasiswa/kelas/1/pertemuan/1/hadir'],
    'pesan' => ['PUT', '/api/mahasiswa/kelas/1/pertemuan/1/pesan'],
    'file' => ['GET', '/api/mahasiswa/kelas/1/files/1'],
]);

test('returns student schedule with attendance counts, rps files, and period filter', function () {
    $token = loginAs('672025001');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

    $response = $this->withToken($token)
        ->getJson('/api/mahasiswa/jadwal')
        ->assertOk()
        ->assertJsonPath('data.selected_id_periode', $activePeriodeId)
        ->assertJsonPath('data.mahasiswa.nim', '672025001')
        ->assertJsonCount(3, 'data.items')
        ->assertJsonPath('data.items.0.kode_mk', 'TC301')
        ->assertJsonPath('data.items.0.hadir_count', 1)
        ->assertJsonPath('data.items.0.pertemuan_count', 2)
        ->assertJsonPath('data.items.0.rps_files.0.nama_file', 'RPS-Pemrograman-Berbasis-Platform.txt');

    $idKelas = $response->json('data.items.0.id_kelas');
    $idFile = $response->json('data.items.0.rps_files.0.id_file');

    $this->withToken($token)
        ->get("/api/mahasiswa/kelas/{$idKelas}/files/{$idFile}")
        ->assertOk();
});

test('lists approved class participants and blocks unenrolled classes', function () {
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $pbpId = (int) DB::table('kelas')
        ->where('id_periode', $activePeriodeId)
        ->where('kode_mk', 'TC301')
        ->value('id_kelas');
    $otherKelasId = (int) DB::table('kelas')
        ->where('id_periode', $activePeriodeId)
        ->where('kode_mk', 'TC304')
        ->value('id_kelas');

    $this->withToken(loginAs('672025001'))
        ->getJson("/api/mahasiswa/kelas/{$pbpId}/peserta")
        ->assertOk()
        ->assertJsonPath('data.kelas.kode_mk', 'TC301')
        ->assertJsonCount(1, 'data.peserta')
        ->assertJsonPath('data.peserta.0.nim', '672025001')
        ->assertJsonPath('data.peserta.0.is_self', true);

    $this->withToken(loginAs('672025001'))
        ->getJson("/api/mahasiswa/kelas/{$otherKelasId}/peserta")
        ->assertForbidden();

    // Past-period class (e.g. class 1) must not be accessible in presensi or peserta
    $pastKelasId = (int) DB::table('kelas')
        ->where('id_periode', '!=', $activePeriodeId)
        ->value('id_kelas');

    $this->withToken(loginAs('672025001'))
        ->getJson("/api/mahasiswa/kelas/{$pastKelasId}/presensi")
        ->assertForbidden();

    $this->withToken(loginAs('672025001'))
        ->getJson("/api/mahasiswa/kelas/{$pastKelasId}/peserta")
        ->assertForbidden();
});

test('supports saving comment before and after marking hadir on open meeting and blocks closed meetings', function () {
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $pbpId = (int) DB::table('kelas')
        ->where('id_periode', $activePeriodeId)
        ->where('kode_mk', 'TC301')
        ->value('id_kelas');

    $token = loginAs('672025001');

    $presensiResponse = $this->withToken($token)
        ->getJson("/api/mahasiswa/kelas/{$pbpId}/presensi")
        ->assertOk()
        ->assertJsonPath('data.kelas.hadir_count', 1)
        ->assertJsonPath('data.kelas.pertemuan_count', 2)
        ->assertJsonCount(2, 'data.pertemuan')
        ->assertJsonPath('data.pertemuan.0.status', 'HADIR')
        ->assertJsonPath('data.pertemuan.0.can_hadir', false)
        ->assertJsonPath('data.pertemuan.1.status', null)
        ->assertJsonPath('data.pertemuan.1.can_hadir', true)
        ->assertJsonCount(1, 'data.files');

    $meeting1Id = $presensiResponse->json('data.pertemuan.0.id_pertemuan');
    $meeting2Id = $presensiResponse->json('data.pertemuan.1.id_pertemuan');

    // Save comment before marking Hadir on meeting 2
    $this->withToken($token)
        ->putJson("/api/mahasiswa/kelas/{$pbpId}/pertemuan/{$meeting2Id}/pesan", [
            'pesan' => 'Izin telat 5 menit',
        ])
        ->assertOk()
        ->assertJsonPath('data.pesan', 'Izin telat 5 menit');

    // Mark Hadir on open meeting 2 and ensure comment is preserved
    $this->withToken($token)
        ->postJson("/api/mahasiswa/kelas/{$pbpId}/pertemuan/{$meeting2Id}/hadir")
        ->assertOk()
        ->assertJsonPath('data.status', 'HADIR');

    $this->withToken($token)
        ->getJson("/api/mahasiswa/kelas/{$pbpId}/presensi")
        ->assertOk()
        ->assertJsonPath('data.kelas.hadir_count', 2)
        ->assertJsonPath('data.pertemuan.1.status', 'HADIR')
        ->assertJsonPath('data.pertemuan.1.pesan', 'Izin telat 5 menit')
        ->assertJsonPath('data.pertemuan.1.can_hadir', false);

    // Reject duplicate hadir and closed meeting hadir
    $this->withToken($token)
        ->postJson("/api/mahasiswa/kelas/{$pbpId}/pertemuan/{$meeting2Id}/hadir")
        ->assertUnprocessable();

    $this->withToken($token)
        ->postJson("/api/mahasiswa/kelas/{$pbpId}/pertemuan/{$meeting1Id}/hadir")
        ->assertUnprocessable();

    // Update comment after marking Hadir and reject blank comment
    $this->withToken($token)
        ->putJson("/api/mahasiswa/kelas/{$pbpId}/pertemuan/{$meeting1Id}/pesan", [
            'pesan' => 'Catatan pertemuan 1',
        ])
        ->assertOk()
        ->assertJsonPath('data.pesan', 'Catatan pertemuan 1');

    $this->withToken($token)
        ->putJson("/api/mahasiswa/kelas/{$pbpId}/pertemuan/{$meeting1Id}/pesan", [
            'pesan' => '   ',
        ])
        ->assertUnprocessable();
});

test('blocks presensi page for pending diajukan krs', function () {
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $pbpId = (int) DB::table('kelas')
        ->where('id_periode', $activePeriodeId)
        ->where('kode_mk', 'TC301')
        ->value('id_kelas');

    $this->withToken(loginAs('672025003'))
        ->getJson("/api/mahasiswa/kelas/{$pbpId}/presensi")
        ->assertForbidden();
});

test('returns approved schedule rows for unduh jadwal and filters by kelas and semester paket', function () {
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

    // Pending DIAJUKAN KRS must be excluded from unduh-jadwal
    $this->withToken(loginAs('672025003'))
        ->getJson('/api/mahasiswa/unduh-jadwal')
        ->assertOk()
        ->assertJsonPath('data.has_any_schedule', false)
        ->assertJsonCount(0, 'data.items');

    $this->app['auth']->forgetGuards();

    $token = loginAs('672025001');
    $response = $this->withToken($token)
        ->getJson('/api/mahasiswa/unduh-jadwal')
        ->assertOk()
        ->assertJsonPath('data.selected_id_periode', $activePeriodeId)
        ->assertJsonPath('data.has_any_schedule', true)
        ->assertJsonCount(3, 'data.items')
        ->assertJsonPath('data.kelas_options', ['A']);

    $semesterPaket = $response->json('data.semester_paket_options.0');

    $this->withToken($token)
        ->getJson("/api/mahasiswa/unduh-jadwal?kode_kelas=A&semester_paket={$semesterPaket}")
        ->assertOk()
        ->assertJsonCount(3, 'data.items');

    $this->withToken($token)
        ->getJson('/api/mahasiswa/unduh-jadwal?kode_kelas=Z')
        ->assertOk()
        ->assertJsonPath('data.has_any_schedule', true)
        ->assertJsonCount(0, 'data.items');
});

test('exports all approved schedules for selected period as pdf and rejects empty periods', function () {
    $this->withToken(loginAs('672025003'))
        ->getJson('/api/mahasiswa/unduh-jadwal/pdf')
        ->assertUnprocessable();

    $this->app['auth']->forgetGuards();

    $pdfResponse = $this->withToken(loginAs('672025001'))
        ->get('/api/mahasiswa/unduh-jadwal/pdf?kode_kelas=Z');

    $pdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF-');
});

