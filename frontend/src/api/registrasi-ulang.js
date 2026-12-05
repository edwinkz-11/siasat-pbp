import { apiRequest } from "./client";

export function fetchRegistrasiUlangRequest() {
  return apiRequest("/mahasiswa/registrasi-ulang", { method: "GET" });
}

export function confirmRegistrasiUlangRequest() {
  return apiRequest("/mahasiswa/registrasi-ulang", { method: "POST" });
}

