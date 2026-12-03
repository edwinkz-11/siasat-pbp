import { apiRequest } from "./client";

export function fetchMahasiswaHomeRequest() {
  return apiRequest("/mahasiswa/home", { method: "GET" });
}

export function updateMahasiswaAdministrasiRequest(payload) {
  return apiRequest("/mahasiswa/data-administrasi", {
    method: "PUT",
    body: payload,
  });
}

