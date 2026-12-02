import { apiRequest } from "./client";

const BASE_PATH = "/admin/skala-nilai";

export function listSkalaNilaiRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createSkalaNilaiRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateSkalaNilaiRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteSkalaNilaiRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
