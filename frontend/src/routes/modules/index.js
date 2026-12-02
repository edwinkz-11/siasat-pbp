import adminModules from "./admin";
import dosenModules from "./dosen";
import mahasiswaModules from "./mahasiswa";
import { changePasswordModule, guideModule } from "./shared";

/**
 * Urutan array menentukan urutan menu di sidebar: Panduan (Menu Utama), fitur role,
 * lalu Ganti Password (Pengaturan).
 */
export const roleModules = {
  MAHASISWA: [guideModule, ...mahasiswaModules, changePasswordModule],
  DOSEN: [guideModule, ...dosenModules, changePasswordModule],
  ADMIN: [guideModule, ...adminModules, changePasswordModule],
};

export const roleLabels = {
  MAHASISWA: "Portal Mahasiswa",
  DOSEN: "Portal Dosen",
  ADMIN: "Portal Admin",
};
