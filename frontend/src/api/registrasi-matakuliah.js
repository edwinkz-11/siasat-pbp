import { apiRequest } from "./client";

export function fetchRegistrasiMatakuliahRequest() {
  return apiRequest("/mahasiswa/registrasi-matakuliah", { method: "GET" });
}

export function ambilMatakuliahRequest(idKelas) {
  return apiRequest("/mahasiswa/registrasi-matakuliah", {
    method: "POST",
    body: { id_kelas: idKelas },
  });
}

