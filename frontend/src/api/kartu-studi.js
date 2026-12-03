import { apiRequest, downloadPdfFile } from "./client";

export function fetchKartuStudiRequest(idPeriode) {
  const query =
    idPeriode != null ? `?id_periode=${encodeURIComponent(idPeriode)}` : "";

  return apiRequest(`/mahasiswa/kartu-studi${query}`, { method: "GET" });
}

export function deleteKartuStudiItemRequest(idKrs) {
  return apiRequest(`/mahasiswa/kartu-studi/${idKrs}`, { method: "DELETE" });
}

export function downloadKartuStudiPdfRequest(idPeriode) {
  const query =
    idPeriode != null ? `?id_periode=${encodeURIComponent(idPeriode)}` : "";

  return downloadPdfFile(
    `/mahasiswa/kartu-studi/pdf${query}`,
    "kartu-studi-tetap.pdf",
    "Gagal mengunduh Kartu Studi Tetap.",
  );
}
