<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->actingAs(loginAs('admin'));
});

/**
 * @param  array<string, mixed>  $overrides
 */
function buatPengajuan(array $overrides = []): int
{
    Storage::disk('local')->put('kkm-bukti/672025001/bukti.pdf', '%PDF-1.4 contoh');

    return DB::table('pengajuan_kkm')->insertGetId($overrides + [
        'nim' => '672025001',
        'jenis_kegiatan' => 'KETERAMPILAN PROFESIONAL',
        'kegiatan' => 'PUBLIKASI',
        'posisi' => 'PENULIS',
        'nama_kegiatan' => 'Artikel jurnal kampus',
        'waktu_kegiatan' => 'Oktober 2026',
        'kategori' => 'Nasional',
        'file_bukti' => 'kkm-bukti/672025001/bukti.pdf',
        'nama_file_bukti' => 'bukti.pdf',
        'status' => 'DIAJUKAN',
        'created_at' => now(),
    ]);
}

function setujui(int $id, array $data = [])
{
    return test()->postJson("/api/admin/pengajuan-kkm/{$id}/setujui", $data + ['tanggal_kegiatan' => '2026-10-01', 'poin' => 20]);
}

test('lists submissions with student data, filtered by status and search', function (): void {
    buatPengajuan();
    buatPengajuan(['status' => 'DITOLAK']);

    $this->getJson('/api/admin/pengajuan-kkm?status=DIAJUKAN')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nim', '672025001')
        ->assertJsonPath('meta.jumlah.DITOLAK', 1);

    $this->getJson('/api/admin/pengajuan-kkm?q=tidakada')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/admin/pengajuan-kkm?status=SALAH')->assertUnprocessable();
});

test('approving records the activity in the transcript once', function (): void {
    $id = buatPengajuan();

    setujui($id)->assertOk()->assertJsonPath('data.status', 'DISETUJUI')->assertJsonPath('data.poin', 20);
    setujui($id)->assertConflict();

    $kegiatan = DB::table('keaktifan_mahasiswa')->where('nama_kegiatan', 'Artikel jurnal kampus')->get();
    expect($kegiatan)->toHaveCount(1)
        ->and($kegiatan[0]->posisi)->toBe('PENULIS')
        ->and($kegiatan[0]->tingkat)->toBe('Nasional')
        ->and(DB::table('kategori_keaktifan')->where('id_kategori', $kegiatan[0]->id_kategori)->value('nama_kategori'))->toBe('KETERAMPILAN PROFESIONAL');
});

test('a missing category is created and a long name is cut to the column size', function (): void {
    DB::table('keaktifan_mahasiswa')->delete();
    DB::table('kategori_keaktifan')->delete();
    $id = buatPengajuan(['nama_kegiatan' => str_repeat('é', 500)]);

    setujui($id)->assertOk();

    expect(DB::table('kategori_keaktifan')->count())->toBe(1)
        ->and(mb_strlen(DB::table('keaktifan_mahasiswa')->value('nama_kegiatan')))->toBe(150);
});

test('approval input is validated', function (array $data, string $field): void {
    setujui(buatPengajuan(), $data)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'poin nol' => [['poin' => 0], 'poin'],
    'poin 101' => [['poin' => 101], 'poin'],
    'poin desimal' => [['poin' => 1.5], 'poin'],
    'poin boolean' => [['poin' => true], 'poin'],
    'tanggal besok' => [['tanggal_kegiatan' => '2999-01-01'], 'tanggal_kegiatan'],
    'tanggal kosong' => [['tanggal_kegiatan' => ''], 'tanggal_kegiatan'],
]);

test('rejecting needs a reason and closes the submission', function (): void {
    $id = buatPengajuan();

    $this->postJson("/api/admin/pengajuan-kkm/{$id}/tolak", ['alasan' => '   '])->assertUnprocessable();
    $this->postJson("/api/admin/pengajuan-kkm/{$id}/tolak", ['alasan' => str_repeat('a', 256)])->assertUnprocessable();
    $this->postJson("/api/admin/pengajuan-kkm/{$id}/tolak", ['alasan' => 'Bukti tidak terbaca'])
        ->assertOk()
        ->assertJsonPath('data.alasan_penolakan', 'Bukti tidak terbaca');

    setujui($id)->assertConflict();
});

test('deleting the recorded activity puts the submission back in the queue', function (): void {
    $id = buatPengajuan();
    setujui($id)->assertOk();
    $kegiatan = DB::table('pengajuan_kkm')->where('id_pengajuan', $id)->value('id_keaktifan');

    $this->deleteJson("/api/admin/keaktifan/{$kegiatan}")->assertOk();

    expect(DB::table('pengajuan_kkm')->where('id_pengajuan', $id)->first())
        ->status->toBe('DIAJUKAN')
        ->id_keaktifan->toBeNull();
});

test('approval is refused when another request processed it first', function (): void {
    $id = buatPengajuan();
    $sudah = false;
    Event::listen(TransactionBeginning::class, function () use (&$sudah, $id): void {
        if (! $sudah) {
            $sudah = true;
            DB::table('pengajuan_kkm')->where('id_pengajuan', $id)->update(['status' => 'DITOLAK']);
        }
    });

    setujui($id)->assertConflict();
});

test('downloads the evidence and answers 404 for unknown ids', function (): void {
    $id = buatPengajuan();

    $this->get("/api/admin/pengajuan-kkm/{$id}/bukti")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->getJson('/api/admin/pengajuan-kkm/999/bukti')->assertNotFound();
    setujui(999)->assertNotFound();
    $this->postJson('/api/admin/pengajuan-kkm/9223372036854775808/tolak', ['alasan' => 'x'])->assertNotFound();
});

test('only admins may review submissions', function (): void {
    $id = buatPengajuan();
    $this->actingAs(loginAs('672025001'));

    $this->getJson('/api/admin/pengajuan-kkm')->assertForbidden();
    setujui($id)->assertForbidden();
});

test('approving twice for the same type reuses one category', function (): void {
    setujui(buatPengajuan())->assertOk();
    setujui(buatPengajuan(['nama_kegiatan' => 'Artikel jurnal kedua']))->assertOk();

    expect(DB::table('kategori_keaktifan')->where('nama_kategori', 'KETERAMPILAN PROFESIONAL')->count())->toBe(1);
});

test('rejects a non-text activity date instead of crashing', function (mixed $tanggal): void {
    $id = buatPengajuan();

    setujui($id, ['tanggal_kegiatan' => $tanggal])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('tanggal_kegiatan');

    expect(DB::table('pengajuan_kkm')->where('id_pengajuan', $id)->value('status'))->toBe('DIAJUKAN');
})->with([
    'huge integer' => [99999999999999999999],
    'huge float' => [1.0e100],
    'integer' => [20261001],
    'array' => [['2026-10-01']],
]);
