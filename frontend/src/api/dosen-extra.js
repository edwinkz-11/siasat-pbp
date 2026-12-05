import { apiRequest } from "./client";

/**
 * Daftar kelas dosen. Tanpa idPeriode = periode aktif; dengan idPeriode = periode itu.
 */
export function fetchKelasPeriodeRequest(idPeriode) {
  const query = idPeriode
    ? `?id_periode=${encodeURIComponent(idPeriode)}`
    : "";
  return apiRequest(`/dosen/kelas${query}`);
}

/**
 * Rekap kehadiran per mahasiswa untuk satu kelas.
 */
export function fetchRekapPresensiRequest(idKelas) {
  return apiRequest(`/dosen/presensi/${idKelas}/rekap`);
}
