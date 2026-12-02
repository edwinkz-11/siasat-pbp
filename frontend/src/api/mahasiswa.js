import { apiRequest } from "./client";

const BASE_PATH = "/admin/mahasiswa";

export function listMahasiswaRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createMahasiswaRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateMahasiswaRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteMahasiswaRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
