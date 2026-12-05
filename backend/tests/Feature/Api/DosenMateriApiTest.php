<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->idKelas = (int) DB::table('pertemuan')->value('id_kelas');
    $this->idPertemuan = (int) DB::table('pertemuan')->max('id_pertemuan');
    $this->actingAs(loginAs('dosen1'));
});

function urlTautan(): string
{
    return '/api/dosen/materi/'.test()->idKelas.'/pertemuan/'.test()->idPertemuan;
}

function unggah(UploadedFile $berkas)
{
    return test()->post('/api/dosen/materi/'.test()->idKelas.'/file', ['file' => $berkas], ['Accept' => 'application/json']);
}

test('links saved by the lecturer reach the enrolled student', function (): void {
    $this->putJson(urlTautan(), ['link_materi' => 'https://contoh.test/materi', 'join_meet' => 'https://meet.contoh.test/abc'])->assertOk();

    $pertemuan = collect($this->actingAs(loginAs('672025001'))
        ->getJson('/api/mahasiswa/kelas/'.$this->idKelas.'/presensi')->assertOk()->json('data.pertemuan'))
        ->keyBy('id_pertemuan')[$this->idPertemuan];

    expect($pertemuan['link_materi'])->toBe('https://contoh.test/materi')
        ->and($pertemuan['join_meet'])->toBe('https://meet.contoh.test/abc');
});

test('empty values remove the links', function (): void {
    DB::table('pertemuan')->where('id_pertemuan', $this->idPertemuan)->update(['link_materi' => 'https://lama.test']);

    $this->putJson(urlTautan(), ['link_materi' => '', 'join_meet' => null])->assertOk();

    expect(DB::table('pertemuan')->where('id_pertemuan', $this->idPertemuan)->value('link_materi'))->toBeNull();
});

test('only web addresses are accepted as links', function (mixed $nilai): void {
    $this->putJson(urlTautan(), ['link_materi' => $nilai, 'join_meet' => null])->assertJsonValidationErrors('link_materi');
})->with([
    'script' => ['javascript:alert(1)'], 'data' => ['data:text/html,x'], 'ftp' => ['ftp://contoh.test/a'],
    'plain text' => ['bukan tautan'], 'number' => [5], 'array' => [['https://a.test']],
    'too long' => ['https://contoh.test/'.str_repeat('a', 240)],
]);

test('both link fields must be sent so one is never erased by accident', function (): void {
    $this->putJson(urlTautan(), ['link_materi' => 'https://contoh.test'])->assertJsonValidationErrors('join_meet');
});

test('an uploaded file can be listed, downloaded by the student and deleted', function (): void {
    $id = unggah(UploadedFile::fake()->create('Modul 1.pdf', 100, 'application/pdf'))->assertCreated()->json('data.id_file');

    $daftar = $this->getJson('/api/dosen/materi/'.$this->idKelas)->assertOk()->json('data');
    expect(array_column($daftar['files'], 'nama_file'))->toContain('Modul 1.pdf')
        ->and($daftar['pertemuan'])->toHaveCount(2);

    $this->actingAs(loginAs('672025001'))
        ->get("/api/mahasiswa/kelas/{$this->idKelas}/files/{$id}")->assertOk();

    $path = DB::table('file_kelas')->where('id_file', $id)->value('url_file');
    $this->actingAs(loginAs('dosen1'))->deleteJson("/api/dosen/materi/{$this->idKelas}/file/{$id}")->assertOk();

    Storage::disk('local')->assertMissing($path);
    expect(DB::table('file_kelas')->where('id_file', $id)->exists())->toBeFalse();
});

test('file size and type are limited', function (string $nama, int $kb, bool $diterima): void {
    $respons = unggah(UploadedFile::fake()->create($nama, $kb));

    $diterima ? $respons->assertCreated() : $respons->assertJsonValidationErrors('file');
})->with([
    ['a.pdf', 5120, true], ['a.pdf', 5121, false], ['a.docx', 1, true], ['a.exe', 1, false], ['a.php', 1, false], ['a.html', 1, false],
]);

test('a very long file name is shortened and keeps its extension', function (): void {
    $nama = unggah(UploadedFile::fake()->create(str_repeat('é', 200).'.pdf', 1))->assertCreated()->json('data.nama_file');

    expect(mb_strlen($nama))->toBe(150)->and($nama)->toEndWith('.pdf');
});

test('a lecturer cannot touch another lecturers class', function (): void {
    $id = unggah(UploadedFile::fake()->create('a.pdf', 1))->json('data.id_file');
    $this->actingAs(loginAs('dosen3'));

    $this->getJson('/api/dosen/materi/'.$this->idKelas)->assertNotFound();
    $this->putJson(urlTautan(), ['link_materi' => null, 'join_meet' => null])->assertNotFound();
    unggah(UploadedFile::fake()->create('b.pdf', 1))->assertNotFound();
    $this->deleteJson("/api/dosen/materi/{$this->idKelas}/file/{$id}")->assertNotFound();
});

test('ids from another class are not found', function (): void {
    $lain = (int) DB::table('dosen_kelas')->where('kode_dosen', 'D001')->where('id_kelas', '!=', $this->idKelas)->value('id_kelas');
    $id = unggah(UploadedFile::fake()->create('a.pdf', 1))->json('data.id_file');

    $this->putJson("/api/dosen/materi/{$lain}/pertemuan/{$this->idPertemuan}", ['link_materi' => null, 'join_meet' => null])->assertNotFound();
    $this->deleteJson("/api/dosen/materi/{$lain}/file/{$id}")->assertNotFound();
    $this->getJson('/api/dosen/materi/9999999999999999999')->assertNotFound();
});

test('materials are for lecturers only', function (string $username): void {
    $this->actingAs(loginAs($username))->getJson('/api/dosen/materi/'.$this->idKelas)->assertForbidden();
})->with(['admin', '672025001']);

test('krs of a student who is not active cannot be approved but can be rejected', function (string $status): void {
    $krs = DB::table('krs')->where('nim', '672025003')->where('status', 'DIAJUKAN')->value('id_krs');
    DB::table('mahasiswa')->where('nim', '672025003')->update(['status_akademik' => $status]);

    $this->postJson("/api/dosen/krs/{$krs}/setujui")->assertUnprocessable()
        ->assertJsonPath('message', 'Mahasiswa ini tidak berstatus aktif sehingga KRS tidak dapat disetujui. KRS masih dapat ditolak.');
    expect(DB::table('krs')->where('id_krs', $krs)->value('status'))->toBe('DIAJUKAN');

    $this->postJson("/api/dosen/krs/{$krs}/tolak")->assertOk();
})->with(['CUTI', 'LULUS', 'DO']);

test('krs of an active student can still be approved', function (): void {
    $krs = DB::table('krs')->where('nim', '672025003')->where('status', 'DIAJUKAN')->value('id_krs');

    $this->postJson("/api/dosen/krs/{$krs}/setujui")->assertOk();
});
