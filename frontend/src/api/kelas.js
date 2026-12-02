import { apiRequest } from "./client";

const BASE_PATH = "/admin/kelas";

/**
 * Daftar kelas. `idPeriode` kosong berarti semua periode.
 */
export function listKelasRequest(idPeriode = "") {
  const query = idPeriode ? `?id_periode=${encodeURIComponent(idPeriode)}` : "";

  return apiRequest(`${BASE_PATH}${query}`, { method: "GET" });
}

export function createKelasRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateKelasRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteKelasRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
