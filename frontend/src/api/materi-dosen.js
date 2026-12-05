import { apiRequest } from "./client";

const base = (idKelas) => `/dosen/materi/${idKelas}`;

export function fetchMateriRequest(idKelas) {
  return apiRequest(base(idKelas));
}

export function saveTautanRequest(idKelas, idPertemuan, tautan) {
  return apiRequest(`${base(idKelas)}/pertemuan/${idPertemuan}`, {
    method: "PUT",
    body: tautan,
  });
}

export function uploadFileKelasRequest(idKelas, file) {
  const body = new FormData();
  body.append("file", file);

  return apiRequest(`${base(idKelas)}/file`, { method: "POST", body });
}

export function deleteFileKelasRequest(idKelas, idFile) {
  return apiRequest(`${base(idKelas)}/file/${idFile}`, { method: "DELETE" });
}
