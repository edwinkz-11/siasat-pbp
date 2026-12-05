import { apiRequest } from "./client";

/**
 * Status presensi yang diterima backend (PresensiController::STATUS).
 * Kalau enum di tabel presensi berbeda, ubah daftar ini dan PresensiController.
 */
export const PRESENSI_STATUS = ["HADIR", "IZIN", "SAKIT", "ALPA"];

export function fetchDosenHomeRequest() {
  return apiRequest("/dosen/home");
}

/* Kelas Saya */
export function fetchKelasRequest() {
  return apiRequest("/dosen/kelas");
}

export function fetchKelasDetailRequest(idKelas) {
  return apiRequest(`/dosen/kelas/${idKelas}`);
}

/* Input Nilai */
export function fetchNilaiRequest(idKelas) {
  return apiRequest(`/dosen/nilai/${idKelas}`);
}

export function saveNilaiRequest(idKelas, nilai) {
  return apiRequest(`/dosen/nilai/${idKelas}`, {
    method: "PUT",
    body: { nilai },
  });
}

/* Presensi */
export function fetchPertemuanRequest(idKelas) {
  return apiRequest(`/dosen/presensi/${idKelas}`);
}

export function createPertemuanRequest(idKelas, payload) {
  return apiRequest(`/dosen/presensi/${idKelas}/pertemuan`, {
    method: "POST",
    body: payload,
  });
}

export function fetchPresensiRequest(idKelas, idPertemuan) {
  return apiRequest(`/dosen/presensi/${idKelas}/pertemuan/${idPertemuan}`);
}

export function savePresensiRequest(idKelas, idPertemuan, presensi) {
  return apiRequest(`/dosen/presensi/${idKelas}/pertemuan/${idPertemuan}`, {
    method: "PUT",
    body: { presensi },
  });
}

export function bukaPresensiRequest(idKelas, idPertemuan) {
  return apiRequest(
    `/dosen/presensi/${idKelas}/pertemuan/${idPertemuan}/buka`,
    { method: "POST" },
  );
}

export function tutupPresensiRequest(idKelas, idPertemuan) {
  return apiRequest(
    `/dosen/presensi/${idKelas}/pertemuan/${idPertemuan}/tutup`,
    { method: "POST" },
  );
}

/* Persetujuan KRS */
export function fetchKrsMenungguRequest() {
  return apiRequest("/dosen/krs");
}

export function setujuiKrsRequest(idKrs, keterangan) {
  return apiRequest(`/dosen/krs/${idKrs}/setujui`, {
    method: "POST",
    body: keterangan ? { keterangan } : {},
  });
}

export function tolakKrsRequest(idKrs, keterangan) {
  return apiRequest(`/dosen/krs/${idKrs}/tolak`, {
    method: "POST",
    body: keterangan ? { keterangan } : {},
  });
}
