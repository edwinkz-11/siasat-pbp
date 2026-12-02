import adminModules from "./admin";
import dosenModules from "./dosen";
import mahasiswaModules from "./mahasiswa";

export const roleModules = {
  MAHASISWA: mahasiswaModules,
  DOSEN: dosenModules,
  ADMIN: adminModules,
};

export const roleLabels = {
  MAHASISWA: "Portal Mahasiswa",
  DOSEN: "Portal Dosen",
  ADMIN: "Portal Admin",
};
