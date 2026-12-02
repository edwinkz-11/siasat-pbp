import { apiRequest } from "./client";

const BASE_PATH = "/admin/kategori-keaktifan";

export function listKategoriKeaktifanRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createKategoriKeaktifanRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateKategoriKeaktifanRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteKategoriKeaktifanRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
