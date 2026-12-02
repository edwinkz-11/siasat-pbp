export function getRoleHomePath(role) {
  switch (role) {
    case "MAHASISWA":
      return "/mahasiswa";
    case "DOSEN":
      return "/dosen";
    case "ADMIN":
      return "/admin";
    default:
      return "/login";
  }
}

