import { apiRequest } from "./client";

export function listRiwayatRequest() {
  return apiRequest("/admin/riwayat", { method: "GET" });
}
