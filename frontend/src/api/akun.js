import { apiRequest } from "./client";

const BASE_PATH = "/admin/akun";

export function listAkunRequest() {
  return apiRequest(BASE_PATH, { method: "GET" });
}

export function createAkunRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function activateAkunRequest(idAkun) {
  return apiRequest(`${BASE_PATH}/${idAkun}/aktifkan`, { method: "POST" });
}

export function deactivateAkunRequest(idAkun) {
  return apiRequest(`${BASE_PATH}/${idAkun}/nonaktifkan`, { method: "POST" });
}

export function resetPasswordAkunRequest(idAkun) {
  return apiRequest(`${BASE_PATH}/${idAkun}/reset-password`, { method: "POST" });
}

export function deleteAkunRequest(idAkun) {
  return apiRequest(`${BASE_PATH}/${idAkun}`, { method: "DELETE" });
}
