import { apiRequest } from "./client";

export function getDasborRequest() {
  return apiRequest("/admin/dasbor", { method: "GET" });
}
