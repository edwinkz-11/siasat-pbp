import { apiRequest } from "./client";

const BASE_PATH = "/admin/fakultas";

export function listFakultasRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createFakultasRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateFakultasRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteFakultasRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
