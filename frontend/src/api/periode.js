import { apiRequest } from "./client";

const BASE_PATH = "/admin/periode";

export function listPeriodeRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createPeriodeRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updatePeriodeRequest(idPeriode, payload) {
  return apiRequest(`${BASE_PATH}/${idPeriode}`, {
    method: "PUT",
    body: payload,
  });
}

export function activatePeriodeRequest(idPeriode) {
  return apiRequest(`${BASE_PATH}/${idPeriode}/aktifkan`, { method: "POST" });
}

export function deactivatePeriodeRequest(idPeriode) {
  return apiRequest(`${BASE_PATH}/${idPeriode}/nonaktifkan`, {
    method: "POST",
  });
}

export function deletePeriodeRequest(idPeriode) {
  return apiRequest(`${BASE_PATH}/${idPeriode}`, { method: "DELETE" });
}
