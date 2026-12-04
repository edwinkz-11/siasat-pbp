import { apiRequest, getStoredToken } from "./client";

export function fetchMahasiswaKeaktifanRequest() {
  return apiRequest("/mahasiswa/keaktifan", { method: "GET" });
}

export function createPengajuanKkmRequest(formData) {
  return apiRequest("/mahasiswa/keaktifan/pengajuan", {
    method: "POST",
    body: formData,
  });
}

export async function openBuktiPengajuanRequest(idPengajuan) {
  const token = getStoredToken();
  const response = await fetch(
    `/api/mahasiswa/keaktifan/pengajuan/${idPengajuan}/bukti`,
    {
      method: "GET",
      headers: {
        Accept: "*/*",
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    },
  );

  if (!response.ok) {
    const contentType = response.headers.get("content-type") || "";
    const data = contentType.includes("application/json")
      ? await response.json()
      : null;

    throw new Error(data?.message || "Gagal membuka file bukti.");
  }

  const blob = await response.blob();
  const url = window.URL.createObjectURL(blob);
  window.open(url, "_blank", "noopener,noreferrer");
  // Tunda revoke agar tab baru sempat memuat preview PDF/gambar.
  window.setTimeout(() => window.URL.revokeObjectURL(url), 60_000);
}

