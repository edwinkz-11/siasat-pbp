<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Link materi, link meet, dan berkas kelas yang dibaca mahasiswa di halaman presensi.
 */
class MateriController extends Controller
{
    private const NAMA_MAKS = 150;

    public function index(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->tidakDitemukan('Kelas');
        }

        return response()->json([
            'data' => [
                'pertemuan' => DB::table('pertemuan')
                    ->where('id_kelas', $idKelas)
                    ->orderBy('pertemuan_ke')
                    ->get(['id_pertemuan', 'pertemuan_ke', 'tanggal', 'materi', 'link_materi', 'join_meet']),
                'files' => DB::table('file_kelas')
                    ->where('id_kelas', $idKelas)
                    ->orderByDesc('id_file')
                    ->get(['id_file', 'nama_file', 'uploaded_at']),
            ],
        ]);
    }

    public function updateTautan(Request $request, int $idKelas, int $idPertemuan): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->tidakDitemukan('Kelas');
        }

        // Hanya http dan https, karena mahasiswa membuka tautan ini langsung.
        $aturan = ['present', 'nullable', 'string', 'max:255', 'url:http,https'];
        $data = $request->validate(['link_materi' => $aturan, 'join_meet' => $aturan], [
            'present' => ':attribute wajib dikirim.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'url' => ':attribute harus berupa alamat http atau https.',
        ], ['link_materi' => 'Link materi', 'join_meet' => 'Link meet']);

        $pertemuan = DB::table('pertemuan')->where('id_pertemuan', $idPertemuan)->where('id_kelas', $idKelas);

        if (! $pertemuan->exists()) {
            return $this->tidakDitemukan('Pertemuan');
        }

        $pertemuan->update(['link_materi' => $data['link_materi'], 'join_meet' => $data['join_meet']]);

        return response()->json(['message' => 'Link pertemuan berhasil disimpan.']);
    }

    public function storeFile(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->tidakDitemukan('Kelas');
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,jpg,jpeg,png', 'max:5120'],
        ], [
            'file.required' => 'Berkas wajib dipilih.',
            'file.file' => 'Berkas tidak valid.',
            'file.uploaded' => 'Berkas gagal diunggah. Ukurannya mungkin melebihi batas server.',
            'file.mimes' => 'Jenis berkas harus pdf, doc, docx, ppt, pptx, xls, xlsx, zip, txt, jpg, atau png.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $berkas = $request->file('file');
        $nama = $this->pendekkan($berkas->getClientOriginalName());
        $path = Storage::disk('local')->putFile("kelas/{$idKelas}", $berkas);

        $id = DB::table('file_kelas')->insertGetId([
            'id_kelas' => $idKelas,
            'nama_file' => $nama,
            'url_file' => $path,
            'uploaded_at' => now(),
        ], 'id_file');

        return response()->json([
            'message' => 'Berkas berhasil diunggah.',
            'data' => ['id_file' => $id, 'nama_file' => $nama],
        ], Response::HTTP_CREATED);
    }

    public function destroyFile(Request $request, int $idKelas, int $idFile): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->tidakDitemukan('Kelas');
        }

        $file = DB::table('file_kelas')->where('id_file', $idFile)->where('id_kelas', $idKelas)->first();

        if ($file === null) {
            return $this->tidakDitemukan('Berkas');
        }

        DB::table('file_kelas')->where('id_file', $idFile)->delete();
        Storage::disk('local')->delete($file->url_file);

        return response()->json(['message' => 'Berkas berhasil dihapus.']);
    }

    private function pendekkan(string $nama): string
    {
        if (mb_strlen($nama) <= self::NAMA_MAKS) {
            return $nama;
        }

        $akhiran = '.'.pathinfo($nama, PATHINFO_EXTENSION);

        return mb_substr($nama, 0, self::NAMA_MAKS - mb_strlen($akhiran)).$akhiran;
    }

    private function kelasMilikDosen(Request $request, int $idKelas): bool
    {
        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        return $dosen !== null && DosenProfil::mengampuKelas($dosen->kode_dosen, $idKelas);
    }

    private function tidakDitemukan(string $apa): JsonResponse
    {
        return response()->json(['message' => "{$apa} tidak ditemukan."], Response::HTTP_NOT_FOUND);
    }
}
