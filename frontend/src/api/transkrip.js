import { apiRequest, downloadPdfFile } from "./client";

export function fetchTranskripRequest() {
  return apiRequest("/mahasiswa/transkrip", { method: "GET" });
}

export function downloadTranskripPdfRequest() {
  return downloadPdfFile(
    "/mahasiswa/transkrip/pdf",
    "transkrip-nilai.pdf",
    "Gagal mengunduh Transkrip Nilai.",
  );
}

