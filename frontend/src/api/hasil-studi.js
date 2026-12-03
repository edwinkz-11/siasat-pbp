import { apiRequest, downloadPdfFile } from "./client";

export function fetchHasilStudiRequest(idPeriode) {
  const query =
    idPeriode != null ? `?id_periode=${encodeURIComponent(idPeriode)}` : "";

  return apiRequest(`/mahasiswa/hasil-studi${query}`, { method: "GET" });
}

export function downloadHasilStudiPdfRequest(idPeriode) {
  const query =
    idPeriode != null ? `?id_periode=${encodeURIComponent(idPeriode)}` : "";

  return downloadPdfFile(
    `/mahasiswa/hasil-studi/pdf${query}`,
    "kartu-hasil-studi.pdf",
    "Gagal mengunduh Kartu Hasil Studi.",
  );
}

