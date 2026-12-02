import { apiRequest } from "./client";

export function loginRequest(credentials) {
  return apiRequest("/auth/login", {
    method: "POST",
    body: credentials,
  });
}

export function fetchMeRequest() {
  return apiRequest("/auth/me", {
    method: "GET",
  });
}

export function logoutRequest() {
  return apiRequest("/auth/logout", {
    method: "POST",
  });
}

export function forgotPasswordRequest(payload) {
  return apiRequest("/auth/forgot-password", {
    method: "POST",
    body: payload,
  });
}

export function resetPasswordRequest(payload) {
  return apiRequest("/auth/reset-password", {
    method: "POST",
    body: payload,
  });
}

export function changePasswordRequest(payload) {
  return apiRequest("/auth/change-password", {
    method: "POST",
    body: payload,
  });
}

