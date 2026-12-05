<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->admin = loginAs('admin');
});

/**
 * Run $aksi once, right when the next transaction starts. This stands for another request that
 * committed after the controller's first read but before its writes.
 */
function selaSaatTransaksi(Closure $aksi): void
{
    $sudah = false;

    Event::listen(TransactionBeginning::class, function () use (&$sudah, $aksi): void {
        if (! $sudah) {
            $sudah = true;
            $aksi();
        }
    });
}

function payloadTagihanKonkurensi(): array
{
    return [
        'nim' => '672025003',
        'id_periode' => 1,
        'jenis' => 'REGISTRASI',
        'detail' => [['nama_komponen' => 'BPP', 'nominal' => 1500000]],
    ];
}

function tagihanKonkurensi(bool $denganVa = true): int
{
    $id = test()->actingAs(test()->admin)
        ->postJson('/api/admin/tagihan', payloadTagihanKonkurensi())
        ->assertCreated()
        ->json('data.id_tagihan');

    if ($denganVa) {
        test()->actingAs(test()->admin)->postJson("/api/admin/tagihan/{$id}/va")->assertCreated();
    }

    return $id;
}

function catatBayarKonkurensi(int $id, string $ref = 'REF-1')
{
    return test()->actingAs(test()->admin)->postJson("/api/admin/tagihan/{$id}/pembayaran", [
        'channel' => 'ATM',
        'ref_bank' => $ref,
        'nominal_bayar' => 1500000,
    ]);
}

function lunasiLangsung(int $id): void
{
    $va = DB::table('virtual_account')->where('id_tagihan', $id)->where('status', 'AKTIF')->first();

    DB::table('pembayaran')->insert([
        'id_va' => $va->id_va,
        'waktu_bayar' => now(),
        'nominal_bayar' => $va->nominal,
        'channel' => 'ATM',
        'ref_bank' => 'LAIN-'.$va->id_va,
        'created_at' => now(),
    ]);
    DB::table('virtual_account')->where('id_va', $va->id_va)->update(['status' => 'TERBAYAR']);
    DB::table('tagihan')->where('id_tagihan', $id)->update(['status' => 'LUNAS', 'tgl_lunas' => now()]);
}

test('payment is refused when the invoice was settled by a concurrent request', function (): void {
    $id = tagihanKonkurensi();
    selaSaatTransaksi(fn () => lunasiLangsung($id));

    catatBayarKonkurensi($id)->assertConflict();
});

test('payment is refused when the invoice was cancelled by a concurrent request', function (): void {
    $id = tagihanKonkurensi();
    // Only the invoice changes, so the status check alone has to stop the payment.
    selaSaatTransaksi(fn () => DB::table('tagihan')->where('id_tagihan', $id)->update(['status' => 'BATAL']));

    catatBayarKonkurensi($id)->assertConflict();
});

test('payment is refused when the virtual account was cancelled by a concurrent change', function (): void {
    $id = tagihanKonkurensi();
    selaSaatTransaksi(fn () => DB::table('virtual_account')->where('id_tagihan', $id)->update(['status' => 'BATAL']));

    catatBayarKonkurensi($id)->assertConflict();
});

test('bank reference taken by a concurrent payment gives a validation error', function (): void {
    $lain = test()->actingAs($this->admin)
        ->postJson('/api/admin/tagihan', ['jenis' => 'PELUNASAN'] + payloadTagihanKonkurensi())
        ->assertCreated()
        ->json('data.id_tagihan');
    test()->actingAs($this->admin)->postJson("/api/admin/tagihan/{$lain}/va")->assertCreated();
    $id = tagihanKonkurensi();

    selaSaatTransaksi(function () use ($lain): void {
        DB::table('pembayaran')->insert([
            'id_va' => DB::table('virtual_account')->where('id_tagihan', $lain)->value('id_va'),
            'waktu_bayar' => now(),
            'nominal_bayar' => 1500000,
            'channel' => 'ATM',
            'ref_bank' => 'REF-SAMA',
            'created_at' => now(),
        ]);
    });

    catatBayarKonkurensi($id, 'REF-SAMA')->assertUnprocessable()->assertJsonValidationErrors('ref_bank');
});

test('cancel, edit and new virtual account are refused when the invoice was just paid', function (string $aksi): void {
    $id = tagihanKonkurensi();
    selaSaatTransaksi(fn () => lunasiLangsung($id));
    $api = test()->actingAs($this->admin);

    $respons = match ($aksi) {
        'batalkan' => $api->postJson("/api/admin/tagihan/{$id}/batalkan"),
        'ubah' => $api->putJson("/api/admin/tagihan/{$id}", ['detail' => [['nama_komponen' => 'BPP', 'nominal' => 9000000]]]),
    };

    $respons->assertConflict();
})->with(['batalkan', 'ubah']);

test('a second virtual account is refused when one was issued concurrently', function (): void {
    $id = tagihanKonkurensi(false);
    selaSaatTransaksi(function () use ($id): void {
        DB::table('virtual_account')->insert([
            'id_tagihan' => $id,
            'nomor_va' => 'LAIN',
            'nominal' => 1500000,
            'expired_at' => now()->addDay(),
            'status' => 'AKTIF',
            'created_at' => now(),
        ]);
    });

    test()->actingAs($this->admin)->postJson("/api/admin/tagihan/{$id}/va")->assertConflict();
});

test('virtual account is refused when the invoice was cancelled concurrently', function (): void {
    $id = tagihanKonkurensi(false);
    selaSaatTransaksi(fn () => DB::table('tagihan')->where('id_tagihan', $id)->update(['status' => 'BATAL']));

    test()->actingAs($this->admin)->postJson("/api/admin/tagihan/{$id}/va")->assertConflict();
});

test('a duplicate invoice created concurrently gives a validation error', function (): void {
    selaSaatTransaksi(function (): void {
        DB::table('tagihan')->insert([
            'nim' => '672025003',
            'id_periode' => 1,
            'jenis' => 'REGISTRASI',
            'no_tagihan' => 'INV/LAIN',
            'total_tagihan' => 1,
            'status' => 'BELUM_LUNAS',
            'created_at' => now(),
        ]);
    });

    test()->actingAs($this->admin)
        ->postJson('/api/admin/tagihan', payloadTagihanKonkurensi())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('jenis');
});

test('the database allows only one payment per virtual account', function (): void {
    $id = tagihanKonkurensi();
    lunasiLangsung($id);
    $bayar = (array) DB::table('pembayaran')->orderByDesc('id_pembayaran')->first();
    unset($bayar['id_pembayaran']);

    expect(fn () => DB::table('pembayaran')->insert(['ref_bank' => 'KEDUA'] + $bayar))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('non-string identifiers on auth endpoints are validation errors, not server errors', function (string $url, array $payload): void {
    $this->postJson($url, $payload)->assertUnprocessable();
})->with([
    'login' => ['/api/auth/login', ['username' => ['a'], 'password' => 'x']],
    'forgot' => ['/api/auth/forgot-password', ['email' => ['a']]],
    'reset' => ['/api/auth/reset-password', ['email' => ['a' => 1]]],
]);
