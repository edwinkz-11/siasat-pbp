import { apiRequest, downloadPdfFile } from "./client";

const BASE_PATH = "/admin/rekap";

function withQuery(path, filters) {
  const params = new URLSearchParams(
    Object.entries(filters).filter(([, value]) => value),
  ).toString();

  return `${path}${params ? `?${params}` : ""}`;
}

/** `jenis` bernilai "pembayaran" atau "jadwal". */
export function getRekapRequest(jenis, filters = {}) {
  return apiRequest(withQuery(`${BASE_PATH}/${jenis}`, filters), {
    method: "GET",
  });
}

export function unduhRekapPdfRequest(jenis, filters = {}) {
  return downloadPdfFile(
    withQuery(`${BASE_PATH}/${jenis}/pdf`, filters),
    `rekap-${jenis}.pdf`,
  );
}
