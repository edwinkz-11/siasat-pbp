import { apiRequest, downloadPdfFile } from "./client";

const BASE_PATH = "/admin/tagihan";

/**
 * Daftar tagihan. `filters` boleh berisi id_periode, status, jenis, dan q (nama atau NIM);
 * nilai kosong diabaikan.
 */
export function listTagihanRequest(filters = {}) {
  const params = new URLSearchParams();

  Object.entries(filters).forEach(([key, value]) => {
    if (value) {
      params.set(key, value);
    }
  });

  const query = params.toString();

  return apiRequest(`${BASE_PATH}${query ? `?${query}` : ""}`, {
    method: "GET",
  });
}

export function showTagihanRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "GET" });
}

/**
 * Usulan rincian dari biaya prodi untuk satu mahasiswa, periode, dan jenis tagihan.
 */
export function usulanTagihanRequest({ nim, id_periode, jenis }) {
  const params = new URLSearchParams({ nim, id_periode, jenis });

  return apiRequest(`${BASE_PATH}/usulan?${params.toString()}`, {
    method: "GET",
  });
}

export function createTagihanRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateTagihanRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function terbitkanVaRequest(id, masaBerlakuHari) {
  return apiRequest(`${BASE_PATH}/${id}/va`, {
    method: "POST",
    body: masaBerlakuHari ? { masa_berlaku_hari: Number(masaBerlakuHari) } : {},
  });
}

export function catatPembayaranRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}/pembayaran`, {
    method: "POST",
    body: payload,
  });
}

export function batalkanTagihanRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}/batalkan`, { method: "POST" });
}

export function fetchMahasiswaTagihanRequest() {
  return apiRequest("/mahasiswa/tagihan", { method: "GET" });
}

export function terbitkanVaMahasiswaRequest(idTagihan, bank) {
  return apiRequest(`/mahasiswa/tagihan/${idTagihan}/va`, {
    method: "POST",
    body: { bank },
  });
}

export function simulasiBayarMahasiswaRequest(idTagihan) {
  return apiRequest(`/mahasiswa/tagihan/${idTagihan}/simulasi-bayar`, {
    method: "POST",
  });
}

function buildRekapQuery(filters = {}) {
  const params = new URLSearchParams();
  const mapping = {
    id_periode: filters.idPeriode,
    bulan: filters.bulan,
    dari_tanggal: filters.dariTanggal,
    sampai_tanggal: filters.sampaiTanggal,
    status: filters.status,
  };

  Object.entries(mapping).forEach(([key, value]) => {
    if (value) {
      params.set(key, String(value));
    }
  });

  const query = params.toString();
  return query ? `?${query}` : "";
}

export function fetchMahasiswaRekapPembayaranRequest(filters = {}) {
  return apiRequest(`/mahasiswa/rekap-pembayaran${buildRekapQuery(filters)}`, {
    method: "GET",
  });
}

export function downloadMahasiswaRekapPembayaranPdfRequest(filters = {}) {
  return downloadPdfFile(
    `/mahasiswa/rekap-pembayaran/pdf${buildRekapQuery(filters)}`,
    "rekap-pembayaran.pdf",
    "Gagal mengunduh rekap pembayaran PDF.",
  );
}
