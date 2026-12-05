import { apiRequest } from "./client";

const BASE_PATH = "/admin/pemantauan";

export function getPemantauanRequest(idPeriode) {
  const query = idPeriode ? `?id_periode=${idPeriode}` : "";

  return apiRequest(`${BASE_PATH}${query}`, { method: "GET" });
}

export function getPemantauanKelasRequest(idKelas) {
  return apiRequest(`${BASE_PATH}/${idKelas}`, { method: "GET" });
}

export function koreksiNilaiRequest(idKelas, idKrs, body) {
  return apiRequest(`${BASE_PATH}/${idKelas}/nilai/${idKrs}`, { method: "PUT", body });
}

export function tarikKrsRequest(idKelas, idKrs, body) {
  return apiRequest(`${BASE_PATH}/${idKelas}/krs/${idKrs}/tarik`, { method: "POST", body });
}
