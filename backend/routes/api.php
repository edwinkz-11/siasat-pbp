<?php

use App\Http\Controllers\Api\Admin\AdministrasiController;
use App\Http\Controllers\Api\Admin\AkunController;
use App\Http\Controllers\Api\Admin\DosenController;
use App\Http\Controllers\Api\Admin\FakultasController;
use App\Http\Controllers\Api\Admin\KategoriKeaktifanController;
use App\Http\Controllers\Api\Admin\KeaktifanController;
use App\Http\Controllers\Api\Admin\KelasController;
use App\Http\Controllers\Api\Admin\MahasiswaController;
use App\Http\Controllers\Api\Admin\MatakuliahController;
use App\Http\Controllers\Api\Admin\PeriodeAkademikController;
use App\Http\Controllers\Api\Admin\ProdiController;
use App\Http\Controllers\Api\Admin\RuangController;
use App\Http\Controllers\Api\Admin\SkalaNilaiController;
use App\Http\Controllers\Api\Admin\TagihanController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'status' => 'ok',
        'service' => 'siasat-api',
    ]);
})->name('api.health');

Route::prefix('auth')->name('api.auth.')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login');

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:password-reset')
        ->name('forgot-password');

    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:password-reset')
        ->name('reset-password');

    Route::middleware(['auth:sanctum', 'role'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/change-password', [AuthController::class, 'changePassword'])->name('change-password');
    });
});

Route::middleware(['auth:sanctum', 'role:MAHASISWA'])
    ->prefix('mahasiswa')
    ->name('api.mahasiswa.')
    ->group(function (): void {
        Route::get('/session-check', fn (Request $request): JsonResponse => response()->json([
            'role' => $request->user()?->role,
        ]))->name('session-check');
    });

Route::middleware(['auth:sanctum', 'role:DOSEN'])
    ->prefix('dosen')
    ->name('api.dosen.')
    ->group(function (): void {
        Route::get('/session-check', fn (Request $request): JsonResponse => response()->json([
            'role' => $request->user()?->role,
        ]))->name('session-check');
    });

Route::middleware(['auth:sanctum', 'role:ADMIN'])
    ->prefix('admin')
    ->name('api.admin.')
    ->group(function (): void {
        Route::get('/session-check', fn (Request $request): JsonResponse => response()->json([
            'role' => $request->user()?->role,
        ]))->name('session-check');

        Route::prefix('periode')
            ->name('periode.')
            ->controller(PeriodeAkademikController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idPeriode}', 'update')->whereNumber('idPeriode')->name('update');
                Route::post('/{idPeriode}/aktifkan', 'activate')->whereNumber('idPeriode')->name('activate');
                Route::post('/{idPeriode}/nonaktifkan', 'deactivate')->whereNumber('idPeriode')->name('deactivate');
                Route::delete('/{idPeriode}', 'destroy')->whereNumber('idPeriode')->name('destroy');
            });

        Route::prefix('fakultas')
            ->name('fakultas.')
            ->controller(FakultasController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idFakultas}', 'update')->whereNumber('idFakultas')->name('update');
                Route::delete('/{idFakultas}', 'destroy')->whereNumber('idFakultas')->name('destroy');
            });

        Route::prefix('prodi')
            ->name('prodi.')
            ->controller(ProdiController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idProdi}', 'update')->whereNumber('idProdi')->name('update');
                Route::delete('/{idProdi}', 'destroy')->whereNumber('idProdi')->name('destroy');
            });

        Route::prefix('matakuliah')
            ->name('matakuliah.')
            ->controller(MatakuliahController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{kodeMk}', 'update')->where('kodeMk', '[A-Za-z0-9]+')->name('update');
                Route::delete('/{kodeMk}', 'destroy')->where('kodeMk', '[A-Za-z0-9]+')->name('destroy');
            });

        Route::prefix('ruang')
            ->name('ruang.')
            ->controller(RuangController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idRuang}', 'update')->whereNumber('idRuang')->name('update');
                Route::delete('/{idRuang}', 'destroy')->whereNumber('idRuang')->name('destroy');
            });

        Route::prefix('skala-nilai')
            ->name('skala-nilai.')
            ->controller(SkalaNilaiController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{nilaiHuruf}', 'update')->where('nilaiHuruf', '[A-Za-z]{1,2}')->name('update');
                Route::delete('/{nilaiHuruf}', 'destroy')->where('nilaiHuruf', '[A-Za-z]{1,2}')->name('destroy');
            });

        Route::prefix('tagihan')
            ->name('tagihan.')
            ->controller(TagihanController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/usulan', 'usulan')->name('usulan');
                Route::post('/', 'store')->name('store');
                Route::get('/{idTagihan}', 'show')->whereNumber('idTagihan')->name('show');
                Route::put('/{idTagihan}', 'update')->whereNumber('idTagihan')->name('update');
                Route::post('/{idTagihan}/va', 'terbitkanVa')->whereNumber('idTagihan')->name('va');
                Route::post('/{idTagihan}/pembayaran', 'catatPembayaran')->whereNumber('idTagihan')->name('pembayaran');
                Route::post('/{idTagihan}/batalkan', 'batalkan')->whereNumber('idTagihan')->name('batalkan');
            });

        Route::prefix('kategori-keaktifan')
            ->name('kategori-keaktifan.')
            ->controller(KategoriKeaktifanController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idKategori}', 'update')->whereNumber('idKategori')->name('update');
                Route::delete('/{idKategori}', 'destroy')->whereNumber('idKategori')->name('destroy');
            });

        Route::prefix('keaktifan')
            ->name('keaktifan.')
            ->controller(KeaktifanController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idKeaktifan}', 'update')->whereNumber('idKeaktifan')->name('update');
                Route::delete('/{idKeaktifan}', 'destroy')->whereNumber('idKeaktifan')->name('destroy');
            });

        Route::prefix('administrasi')
            ->name('administrasi.')
            ->controller(AdministrasiController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{nim}', 'show')->where('nim', '[A-Za-z0-9]+')->name('show');
            });

        Route::prefix('dosen')
            ->name('dosen.')
            ->controller(DosenController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{kodeDosen}', 'update')->where('kodeDosen', '[A-Za-z0-9]+')->name('update');
                Route::delete('/{kodeDosen}', 'destroy')->where('kodeDosen', '[A-Za-z0-9]+')->name('destroy');
            });

        Route::prefix('mahasiswa')
            ->name('mahasiswa.')
            ->controller(MahasiswaController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{nim}', 'update')->where('nim', '[A-Za-z0-9]+')->name('update');
                Route::delete('/{nim}', 'destroy')->where('nim', '[A-Za-z0-9]+')->name('destroy');
            });

        Route::prefix('akun')
            ->name('akun.')
            ->controller(AkunController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('/{idAkun}/aktifkan', 'activate')->whereNumber('idAkun')->name('activate');
                Route::post('/{idAkun}/nonaktifkan', 'deactivate')->whereNumber('idAkun')->name('deactivate');
                Route::post('/{idAkun}/reset-password', 'resetPassword')->whereNumber('idAkun')->name('reset-password');
                Route::delete('/{idAkun}', 'destroy')->whereNumber('idAkun')->name('destroy');
            });

        Route::prefix('kelas')
            ->name('kelas.')
            ->controller(KelasController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idKelas}', 'update')->whereNumber('idKelas')->name('update');
                Route::delete('/{idKelas}', 'destroy')->whereNumber('idKelas')->name('destroy');
            });
    });
