import { apiRequest } from "./client";

const BASE_PATH = "/admin/matakuliah";

export function listMatakuliahRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createMatakuliahRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateMatakuliahRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteMatakuliahRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
