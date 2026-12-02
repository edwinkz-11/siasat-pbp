import { apiRequest } from "./client";

const BASE_PATH = "/admin/ruang";

export function listRuangRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createRuangRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateRuangRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteRuangRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
