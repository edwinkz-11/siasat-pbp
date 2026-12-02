import { apiRequest } from "./client";

const BASE_PATH = "/admin/dosen";

export function listDosenRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createDosenRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateDosenRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteDosenRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
