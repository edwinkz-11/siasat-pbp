import { apiRequest } from "./client";

const BASE_PATH = "/admin/prodi";

export function listProdiRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createProdiRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateProdiRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteProdiRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
