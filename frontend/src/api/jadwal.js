import { apiRequest, downloadPdfFile, getStoredToken } from "./client";

export function fetchJadwalRequest(idPeriode) {
  const query =
    idPeriode != null ? `?id_periode=${encodeURIComponent(idPeriode)}` : "";

  return apiRequest(`/mahasiswa/jadwal${query}`, { method: "GET" });
}

export function fetchUnduhJadwalRequest({
  idPeriode,
  kodeKelas,
  semesterPaket,
} = {}) {
  const params = new URLSearchParams();
  if (idPeriode != null) params.set("id_periode", String(idPeriode));
  if (kodeKelas) params.set("kode_kelas", kodeKelas);
  if (semesterPaket) params.set("semester_paket", String(semesterPaket));

  const query = params.toString();
  return apiRequest(`/mahasiswa/unduh-jadwal${query ? `?${query}` : ""}`, {
    method: "GET",
  });
}

export function downloadJadwalPdfRequest(idPeriode) {
  const query =
    idPeriode != null ? `?id_periode=${encodeURIComponent(idPeriode)}` : "";

  return downloadPdfFile(
    `/mahasiswa/unduh-jadwal/pdf${query}`,
    "jadwal-kuliah.pdf",
    "Gagal mengunduh jadwal kuliah PDF.",
  );
}

export function fetchKelasPesertaRequest(idKelas) {
  return apiRequest(`/mahasiswa/kelas/${idKelas}/peserta`, { method: "GET" });
}

export function fetchKelasPresensiRequest(idKelas) {
  return apiRequest(`/mahasiswa/kelas/${idKelas}/presensi`, { method: "GET" });
}

export function markHadirRequest(idKelas, idPertemuan) {
  return apiRequest(
    `/mahasiswa/kelas/${idKelas}/pertemuan/${idPertemuan}/hadir`,
    { method: "POST" },
  );
}

export function savePesanPertemuanRequest(idKelas, idPertemuan, pesan) {
  return apiRequest(
    `/mahasiswa/kelas/${idKelas}/pertemuan/${idPertemuan}/pesan`,
    { method: "PUT", body: { pesan } },
  );
}

export async function downloadKelasFileRequest(
  idKelas,
  idFile,
  fallbackFilename = "berkas-kelas",
) {
  const token = getStoredToken();
  const response = await fetch(`/api/mahasiswa/kelas/${idKelas}/files/${idFile}`, {
    method: "GET",
    headers: {
      Accept: "*/*",
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
  });

  if (!response.ok) {
    const contentType = response.headers.get("content-type") || "";
    const data = contentType.includes("application/json")
      ? await response.json()
      : null;

    throw new Error(data?.message || "Gagal mengunduh berkas.");
  }

  const blob = await response.blob();
  const disposition = response.headers.get("content-disposition") || "";
  const match = disposition.match(/filename="?([^";]+)"?/i);
  const filename = match?.[1] || fallbackFilename;

  const url = window.URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
}

