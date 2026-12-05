const CSRF_COOKIE_NAME = "XSRF-TOKEN";
const SAFE_METHODS = new Set(["GET", "HEAD", "OPTIONS"]);

function getCookie(name) {
  const prefix = `${name}=`;
  const entry = document.cookie
    .split("; ")
    .find((item) => item.startsWith(prefix));

  return entry ? decodeURIComponent(entry.slice(prefix.length)) : null;
}

async function fetchCsrfCookie() {
  await fetch("/sanctum/csrf-cookie", {
    method: "GET",
    credentials: "include",
    headers: { Accept: "application/json" },
  });
}

export async function apiFetch(path, options = {}) {
  const { body, headers = {}, ...rest } = options;
  const method = (rest.method || "GET").toUpperCase();
  const needsCsrf = !SAFE_METHODS.has(method);
  const isFormData = body instanceof FormData;

  if (needsCsrf && !getCookie(CSRF_COOKIE_NAME)) {
    await fetchCsrfCookie();
  }

  const send = () => {
    const xsrfToken = needsCsrf ? getCookie(CSRF_COOKIE_NAME) : null;
    const requestHeaders = {
      Accept: "application/json",
      ...(body !== undefined && !isFormData
        ? { "Content-Type": "application/json" }
        : {}),
      ...(xsrfToken ? { "X-XSRF-TOKEN": xsrfToken } : {}),
      ...headers,
    };

    return fetch(`/api${path}`, {
      ...rest,
      method,
      credentials: "include",
      headers: requestHeaders,
      body:
        body !== undefined
          ? isFormData
            ? body
            : JSON.stringify(body)
          : undefined,
    });
  };

  let response = await send();

  // Refresh CSRF cookie once if the session/CSRF token rotated or expired.
  if (needsCsrf && response.status === 419) {
    await fetchCsrfCookie();
    response = await send();
  }

  return response;
}

export async function apiRequest(path, options = {}) {
  const response = await apiFetch(path, options);

  const contentType = response.headers.get("content-type") || "";
  const data = contentType.includes("application/json")
    ? await response.json()
    : null;

  if (!response.ok) {
    const error = new Error(
      data?.message || "Terjadi kesalahan saat menghubungi server.",
    );
    error.status = response.status;
    error.errors = data?.errors || null;
    throw error;
  }

  return data;
}

export async function downloadPdfFile(
  path,
  fallbackFilename,
  fallbackErrorMessage = "Gagal mengunduh PDF.",
) {
  const response = await apiFetch(path, {
    method: "GET",
    headers: {
      Accept: "application/pdf, application/json",
    },
  });

  if (!response.ok) {
    const contentType = response.headers.get("content-type") || "";
    const data = contentType.includes("application/json")
      ? await response.json()
      : null;

    throw new Error(data?.message || fallbackErrorMessage);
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
