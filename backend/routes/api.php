<?php

use App\Http\Controllers\Api\Admin\AdministrasiController;
use App\Http\Controllers\Api\Admin\AkunController;
use App\Http\Controllers\Api\Admin\DasborController;
use App\Http\Controllers\Api\Admin\DosenController;
use App\Http\Controllers\Api\Admin\FakultasController;
use App\Http\Controllers\Api\Admin\KategoriKeaktifanController;
use App\Http\Controllers\Api\Admin\KeaktifanController;
use App\Http\Controllers\Api\Admin\KelasController;
use App\Http\Controllers\Api\Admin\MahasiswaController;
use App\Http\Controllers\Api\Admin\MatakuliahController;
use App\Http\Controllers\Api\Admin\PemantauanController;
use App\Http\Controllers\Api\Admin\PengajuanKkmController;
use App\Http\Controllers\Api\Admin\RiwayatController;
use App\Http\Controllers\Api\Admin\PeriodeAkademikController;
use App\Http\Controllers\Api\Admin\ProdiController;
use App\Http\Controllers\Api\Admin\RekapController;
use App\Http\Controllers\Api\Admin\RuangController;
use App\Http\Controllers\Api\Admin\SkalaNilaiController;
use App\Http\Controllers\Api\Admin\TagihanController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Mahasiswa\HasilStudiController as MahasiswaHasilStudiController;
use App\Http\Controllers\Api\Mahasiswa\HomeController as MahasiswaHomeController;
use App\Http\Controllers\Api\Mahasiswa\JadwalController as MahasiswaJadwalController;
use App\Http\Controllers\Api\Mahasiswa\KartuStudiController as MahasiswaKartuStudiController;
use App\Http\Controllers\Api\Mahasiswa\KeaktifanController as MahasiswaKeaktifanController;
use App\Http\Controllers\Api\Mahasiswa\RegistrasiMatakuliahController as MahasiswaRegistrasiMatakuliahController;
use App\Http\Controllers\Api\Mahasiswa\RegistrasiUlangController as MahasiswaRegistrasiUlangController;
use App\Http\Controllers\Api\Mahasiswa\RekapPembayaranController as MahasiswaRekapPembayaranController;
use App\Http\Controllers\Api\Mahasiswa\TagihanController as MahasiswaTagihanController;
use App\Http\Controllers\Api\Mahasiswa\TranskripController as MahasiswaTranskripController;
use App\Http\Middleware\CatatRiwayatAdmin;
use App\Http\Middleware\TolakNilaiBoolean;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Dosen\HomeController as DosenHomeController;
use App\Http\Controllers\Api\Dosen\KelasController as DosenKelasController;
use App\Http\Controllers\Api\Dosen\KrsController as DosenKrsController;
use App\Http\Controllers\Api\Dosen\MateriController as DosenMateriController;
use App\Http\Controllers\Api\Dosen\NilaiController as DosenNilaiController;
use App\Http\Controllers\Api\Dosen\PresensiController as DosenPresensiController;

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

Route::middleware(['auth:sanctum', 'role:MAHASISWA', TolakNilaiBoolean::class])
    ->prefix('mahasiswa')
    ->name('api.mahasiswa.')
    ->group(function (): void {
        Route::get('/session-check', fn (Request $request): JsonResponse => response()->json([
            'role' => $request->user()?->role,
        ]))->name('session-check');

        Route::get('/home', [MahasiswaHomeController::class, 'show'])->name('home');
        Route::put('/data-administrasi', [MahasiswaHomeController::class, 'updateAdministrasi'])->name('data-administrasi.update');
        Route::get('/registrasi-ulang', [MahasiswaRegistrasiUlangController::class, 'show'])->name('registrasi-ulang.show');
        Route::post('/registrasi-ulang', [MahasiswaRegistrasiUlangController::class, 'store'])->name('registrasi-ulang.store');
        Route::get('/registrasi-matakuliah', [MahasiswaRegistrasiMatakuliahController::class, 'index'])->name('registrasi-matakuliah.index');
        Route::post('/registrasi-matakuliah', [MahasiswaRegistrasiMatakuliahController::class, 'store'])->name('registrasi-matakuliah.store');
        Route::get('/kartu-studi', [MahasiswaKartuStudiController::class, 'index'])->name('kartu-studi.index');
        Route::get('/kartu-studi/pdf', [MahasiswaKartuStudiController::class, 'pdf'])->name('kartu-studi.pdf');
        Route::delete('/kartu-studi/{idKrs}', [MahasiswaKartuStudiController::class, 'destroy'])->where('idKrs', '[0-9]{1,18}')->name('kartu-studi.destroy');
        Route::get('/hasil-studi', [MahasiswaHasilStudiController::class, 'index'])->name('hasil-studi.index');
        Route::get('/hasil-studi/pdf', [MahasiswaHasilStudiController::class, 'pdf'])->name('hasil-studi.pdf');
        Route::get('/transkrip', [MahasiswaTranskripController::class, 'index'])->name('transkrip.index');
        Route::get('/transkrip/pdf', [MahasiswaTranskripController::class, 'pdf'])->name('transkrip.pdf');
        Route::get('/keaktifan', [MahasiswaKeaktifanController::class, 'index'])->name('keaktifan.index');
        Route::post('/keaktifan/pengajuan', [MahasiswaKeaktifanController::class, 'storePengajuan'])->name('keaktifan.pengajuan.store');
        Route::get('/keaktifan/pengajuan/{idPengajuan}/bukti', [MahasiswaKeaktifanController::class, 'downloadBukti'])->where('idPengajuan', '[0-9]{1,18}')->name('keaktifan.pengajuan.bukti');
        Route::get('/jadwal', [MahasiswaJadwalController::class, 'index'])->name('jadwal.index');
        Route::get('/unduh-jadwal', [MahasiswaJadwalController::class, 'rekap'])->name('unduh-jadwal.index');
        Route::get('/unduh-jadwal/pdf', [MahasiswaJadwalController::class, 'pdf'])->name('unduh-jadwal.pdf');
        Route::get('/kelas/{idKelas}/peserta', [MahasiswaJadwalController::class, 'peserta'])->where('idKelas', '[0-9]{1,18}')->name('kelas.peserta');
        Route::get('/kelas/{idKelas}/presensi', [MahasiswaJadwalController::class, 'presensi'])->where('idKelas', '[0-9]{1,18}')->name('kelas.presensi');
        Route::post('/kelas/{idKelas}/pertemuan/{idPertemuan}/hadir', [MahasiswaJadwalController::class, 'hadir'])->where(['idKelas' => '[0-9]{1,18}', 'idPertemuan' => '[0-9]{1,18}'])->name('kelas.pertemuan.hadir');
        Route::put('/kelas/{idKelas}/pertemuan/{idPertemuan}/pesan', [MahasiswaJadwalController::class, 'updatePesan'])->where(['idKelas' => '[0-9]{1,18}', 'idPertemuan' => '[0-9]{1,18}'])->name('kelas.pertemuan.pesan');
        Route::get('/kelas/{idKelas}/files/{idFile}', [MahasiswaJadwalController::class, 'downloadFile'])->where(['idKelas' => '[0-9]{1,18}', 'idFile' => '[0-9]{1,18}'])->name('kelas.files.download');
        Route::get('/tagihan', [MahasiswaTagihanController::class, 'index'])->name('tagihan.index');
        Route::post('/tagihan/{idTagihan}/va', [MahasiswaTagihanController::class, 'terbitkanVa'])->where('idTagihan', '[0-9]{1,18}')->name('tagihan.va');
        Route::post('/tagihan/{idTagihan}/simulasi-bayar', [MahasiswaTagihanController::class, 'simulasiBayar'])->where('idTagihan', '[0-9]{1,18}')->name('tagihan.simulasi-bayar');
        Route::get('/rekap-pembayaran', [MahasiswaRekapPembayaranController::class, 'index'])->name('rekap-pembayaran.index');
        Route::get('/rekap-pembayaran/pdf', [MahasiswaRekapPembayaranController::class, 'pdf'])->name('rekap-pembayaran.pdf');
    });

Route::middleware(['auth:sanctum', 'role:DOSEN'])
    ->prefix('dosen')
    ->name('api.dosen.')
    ->group(function (): void {
        Route::get('/session-check', fn (Request $request): JsonResponse => response()->json([
            'role' => $request->user()?->role,
        ]))->name('session-check');
    });

Route::middleware(['auth:sanctum', 'role:ADMIN', TolakNilaiBoolean::class, CatatRiwayatAdmin::class])
    ->prefix('admin')
    ->name('api.admin.')
    ->group(function (): void {
        Route::get('/session-check', fn (Request $request): JsonResponse => response()->json([
            'role' => $request->user()?->role,
        ]))->name('session-check');

        Route::get('/dasbor', [DasborController::class, 'show'])->name('dasbor');
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
        Route::put('/pemantauan/{idKelas}/nilai/{idKrs}', [PemantauanController::class, 'koreksiNilai'])
            ->where(['idKelas' => '[0-9]{1,18}', 'idKrs' => '[0-9]{1,18}'])->name('nilai.koreksi');
        Route::post('/pemantauan/{idKelas}/krs/{idKrs}/tarik', [PemantauanController::class, 'tarikKrs'])
            ->where(['idKelas' => '[0-9]{1,18}', 'idKrs' => '[0-9]{1,18}'])->name('krs.tarik');

        Route::prefix('pengajuan-kkm')
            ->name('pengajuan-kkm.')
            ->controller(PengajuanKkmController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/{idPengajuan}/setujui', 'setujui')->where('idPengajuan', '[0-9]{1,18}')->name('setujui');
                Route::post('/{idPengajuan}/tolak', 'tolak')->where('idPengajuan', '[0-9]{1,18}')->name('tolak');
                Route::get('/{idPengajuan}/bukti', 'bukti')->where('idPengajuan', '[0-9]{1,18}')->name('bukti');
            });

        Route::prefix('pemantauan')
            ->name('pemantauan.')
            ->controller(PemantauanController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{idKelas}', 'show')->where('idKelas', '[0-9]{1,18}')->name('show');
            });

        Route::prefix('rekap')
            ->name('rekap.')
            ->controller(RekapController::class)
            ->group(function (): void {
                Route::get('/pembayaran', 'pembayaran')->name('pembayaran');
                Route::get('/pembayaran/pdf', 'pembayaranPdf')->name('pembayaran.pdf');
                Route::get('/jadwal', 'jadwal')->name('jadwal');
                Route::get('/jadwal/pdf', 'jadwalPdf')->name('jadwal.pdf');
            });

        Route::prefix('periode')
            ->name('periode.')
            ->controller(PeriodeAkademikController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idPeriode}', 'update')->where('idPeriode', '[0-9]{1,18}')->name('update');
                Route::post('/{idPeriode}/aktifkan', 'activate')->where('idPeriode', '[0-9]{1,18}')->name('activate');
                Route::post('/{idPeriode}/nonaktifkan', 'deactivate')->where('idPeriode', '[0-9]{1,18}')->name('deactivate');
                Route::delete('/{idPeriode}', 'destroy')->where('idPeriode', '[0-9]{1,18}')->name('destroy');
            });

        Route::prefix('fakultas')
            ->name('fakultas.')
            ->controller(FakultasController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idFakultas}', 'update')->where('idFakultas', '[0-9]{1,18}')->name('update');
                Route::delete('/{idFakultas}', 'destroy')->where('idFakultas', '[0-9]{1,18}')->name('destroy');
            });

        Route::prefix('prodi')
            ->name('prodi.')
            ->controller(ProdiController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idProdi}', 'update')->where('idProdi', '[0-9]{1,18}')->name('update');
                Route::delete('/{idProdi}', 'destroy')->where('idProdi', '[0-9]{1,18}')->name('destroy');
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
                Route::put('/{idRuang}', 'update')->where('idRuang', '[0-9]{1,18}')->name('update');
                Route::delete('/{idRuang}', 'destroy')->where('idRuang', '[0-9]{1,18}')->name('destroy');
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
                Route::get('/{idTagihan}', 'show')->where('idTagihan', '[0-9]{1,18}')->name('show');
                Route::put('/{idTagihan}', 'update')->where('idTagihan', '[0-9]{1,18}')->name('update');
                Route::post('/{idTagihan}/va', 'terbitkanVa')->where('idTagihan', '[0-9]{1,18}')->name('va');
                Route::post('/{idTagihan}/pembayaran', 'catatPembayaran')->where('idTagihan', '[0-9]{1,18}')->name('pembayaran');
                Route::post('/{idTagihan}/batalkan', 'batalkan')->where('idTagihan', '[0-9]{1,18}')->name('batalkan');
            });

        Route::prefix('kategori-keaktifan')
            ->name('kategori-keaktifan.')
            ->controller(KategoriKeaktifanController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idKategori}', 'update')->where('idKategori', '[0-9]{1,18}')->name('update');
                Route::delete('/{idKategori}', 'destroy')->where('idKategori', '[0-9]{1,18}')->name('destroy');
            });

        Route::prefix('keaktifan')
            ->name('keaktifan.')
            ->controller(KeaktifanController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idKeaktifan}', 'update')->where('idKeaktifan', '[0-9]{1,18}')->name('update');
                Route::delete('/{idKeaktifan}', 'destroy')->where('idKeaktifan', '[0-9]{1,18}')->name('destroy');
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
                Route::post('/{idAkun}/aktifkan', 'activate')->where('idAkun', '[0-9]{1,18}')->name('activate');
                Route::post('/{idAkun}/nonaktifkan', 'deactivate')->where('idAkun', '[0-9]{1,18}')->name('deactivate');
                Route::post('/{idAkun}/reset-password', 'resetPassword')->where('idAkun', '[0-9]{1,18}')->name('reset-password');
                Route::delete('/{idAkun}', 'destroy')->where('idAkun', '[0-9]{1,18}')->name('destroy');
            });

        Route::prefix('kelas')
            ->name('kelas.')
            ->controller(KelasController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{idKelas}', 'update')->where('idKelas', '[0-9]{1,18}')->name('update');
                Route::delete('/{idKelas}', 'destroy')->where('idKelas', '[0-9]{1,18}')->name('destroy');
            });

    });

            #Dosen
            Route::middleware(['auth:sanctum', 'role:DOSEN', TolakNilaiBoolean::class])
            ->prefix('dosen')
            ->name('api.dosen.')
            ->group(function (): void {
                Route::get('/session-check', fn (Request $request): JsonResponse => response()->json([
                    'role' => $request->user()?->role,
                ]))->name('session-check');

                Route::get('/home', [DosenHomeController::class, 'show'])->name('home');

                Route::get('/kelas', [DosenKelasController::class, 'index'])->name('kelas.index');
                Route::get('/kelas/{idKelas}', [DosenKelasController::class, 'show'])
                    ->where('idKelas', '[0-9]{1,18}')->name('kelas.show');

                Route::get('/nilai/{idKelas}', [DosenNilaiController::class, 'index'])
                    ->where('idKelas', '[0-9]{1,18}')->name('nilai.index');
                Route::put('/nilai/{idKelas}', [DosenNilaiController::class, 'update'])
                    ->where('idKelas', '[0-9]{1,18}')->name('nilai.update');

                Route::get('/materi/{idKelas}', [DosenMateriController::class, 'index'])
                    ->where('idKelas', '[0-9]{1,18}')->name('materi.index');
                Route::put('/materi/{idKelas}/pertemuan/{idPertemuan}', [DosenMateriController::class, 'updateTautan'])
                    ->where(['idKelas' => '[0-9]{1,18}', 'idPertemuan' => '[0-9]{1,18}'])->name('materi.tautan');
                Route::post('/materi/{idKelas}/file', [DosenMateriController::class, 'storeFile'])
                    ->where('idKelas', '[0-9]{1,18}')->name('materi.file.store');
                Route::delete('/materi/{idKelas}/file/{idFile}', [DosenMateriController::class, 'destroyFile'])
                    ->where(['idKelas' => '[0-9]{1,18}', 'idFile' => '[0-9]{1,18}'])->name('materi.file.destroy');

                Route::get('/krs', [DosenKrsController::class, 'index'])->name('krs.index');
                Route::post('/krs/{idKrs}/setujui', [DosenKrsController::class, 'setujui'])
                    ->where('idKrs', '[0-9]{1,18}')->name('krs.setujui');
                Route::post('/krs/{idKrs}/tolak', [DosenKrsController::class, 'tolak'])
                    ->where('idKrs', '[0-9]{1,18}')->name('krs.tolak');

                Route::get('/presensi/{idKelas}', [DosenPresensiController::class, 'index'])
                    ->where('idKelas', '[0-9]{1,18}')->name('presensi.index');
                Route::post('/presensi/{idKelas}/pertemuan', [DosenPresensiController::class, 'storePertemuan'])
                    ->where('idKelas', '[0-9]{1,18}')->name('presensi.pertemuan.store');
                Route::get('/presensi/{idKelas}/pertemuan/{idPertemuan}', [DosenPresensiController::class, 'show'])
                    ->where(['idKelas' => '[0-9]{1,18}', 'idPertemuan' => '[0-9]{1,18}'])->name('presensi.show');
                Route::put('/presensi/{idKelas}/pertemuan/{idPertemuan}', [DosenPresensiController::class, 'update'])
                    ->where(['idKelas' => '[0-9]{1,18}', 'idPertemuan' => '[0-9]{1,18}'])->name('presensi.update');
                Route::post('/presensi/{idKelas}/pertemuan/{idPertemuan}/buka', [DosenPresensiController::class, 'buka'])
                    ->where(['idKelas' => '[0-9]{1,18}', 'idPertemuan' => '[0-9]{1,18}'])->name('presensi.buka');
                Route::post('/presensi/{idKelas}/pertemuan/{idPertemuan}/tutup', [DosenPresensiController::class, 'tutup'])
                    ->where(['idKelas' => '[0-9]{1,18}', 'idPertemuan' => '[0-9]{1,18}'])->name('presensi.tutup');
                Route::get('/presensi/{idKelas}', [DosenPresensiController::class, 'index'])
                    ->where('idKelas', '[0-9]{1,18}')->name('presensi.index');
                Route::get('/presensi/{idKelas}/rekap', [DosenPresensiController::class, 'rekap'])
                    ->where('idKelas', '[0-9]{1,18}')->name('presensi.rekap');
     });
