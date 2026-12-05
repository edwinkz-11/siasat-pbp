import { apiFetch, apiRequest } from "./client";

const BASE_PATH = "/admin/pengajuan-kkm";

/**
 * Daftar pengajuan. `filters` boleh berisi status dan q (nama atau NIM); nilai kosong diabaikan.
 */
export function listPengajuanKkmRequest(filters = {}) {
  const params = new URLSearchParams(
    Object.entries(filters).filter(([, value]) => value),
  ).toString();

  return apiRequest(`${BASE_PATH}${params ? `?${params}` : ""}`, {
    method: "GET",
  });
}

export function setujuiPengajuanKkmRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}/setujui`, {
    method: "POST",
    body: payload,
  });
}

export function tolakPengajuanKkmRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}/tolak`, {
    method: "POST",
    body: payload,
  });
}

/**
 * Mengunduh file bukti (PDF atau gambar). Lewat fetch, bukan tautan biasa: Sanctum hanya mengenali
 * sesi bila permintaan membawa header Referer atau Origin dari aplikasi ini. Nama berkas diambil
 * dari data pengajuan, karena nama yang memuat ";" terpotong bila dibaca dari header respons.
 */
export async function unduhBuktiPengajuanKkmRequest(id, namaFile) {
  const response = await apiFetch(`${BASE_PATH}/${id}/bukti`, { method: "GET" });

  if (!response.ok) {
    throw new Error("File bukti tidak dapat diunduh.");
  }

  const url = window.URL.createObjectURL(await response.blob());
  const link = document.createElement("a");
  link.href = url;
  link.download = namaFile;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
}
